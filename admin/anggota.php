<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Toggle status (Active / Non-active)
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $db->query("UPDATE users SET status = IF(status='aktif','nonaktif','aktif') WHERE id=$id AND role='user'");
    setFlash('success', 'STATUS UPDATED! Karakter telah diperbarui.');
    header('Location: anggota.php'); exit;
}

// Reset password
if (isset($_GET['reset_pw']) && is_numeric($_GET['reset_pw'])) {
    $id = (int)$_GET['reset_pw'];
    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $db->query("UPDATE users SET password='$hash' WHERE id=$id");
    setFlash('info', 'SKILL RESET: Password kembali ke default.');
    header('Location: anggota.php'); exit;
}

// Tambah anggota POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = clean($_POST['nama'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $no_hp = clean($_POST['no_hp'] ?? '');
    $alamat = clean($_POST['alamat'] ?? '');

    $check = $db->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param('s', $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        setFlash('danger', 'ERROR: Email sudah terdaftar di realm ini.');
    } elseif (empty($nama) || empty($email)) {
        setFlash('danger', 'Data tidak lengkap!');
    } else {
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (nama,email,password,no_hp,alamat,role) VALUES (?,?,?,?,?,'user')");
        $stmt->bind_param('sssss', $nama,$email,$hash,$no_hp,$alamat);
        $stmt->execute();
        setFlash('success', "NEW CHARACTER UNLOCKED: $nama!");
    }
    header('Location: anggota.php'); exit;
}

// Search & Filter
$search = clean($_GET['q'] ?? '');
$status_filter = clean($_GET['status'] ?? '');
$where = "WHERE role='user'";
if ($search) $where .= " AND (nama LIKE '%$search%' OR email LIKE '%$search%' OR no_hp LIKE '%$search%')";
if ($status_filter) $where .= " AND status='$status_filter'";

$per_page = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total = $db->query("SELECT COUNT(*) c FROM users $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per_page);

$members = $db->query("SELECT u.*, 
    (SELECT COUNT(*) FROM peminjaman WHERE user_id=u.id) as total_pinjam,
    (SELECT COUNT(*) FROM peminjaman WHERE user_id=u.id AND status IN ('dipinjam','terlambat')) as aktif_pinjam
    FROM users u $where ORDER BY u.created_at DESC LIMIT $per_page OFFSET $offset");

$page_title = 'Kelola Anggota';
$base = '../';
include '../includes/header.php';
?>

<style>
    :root {
        --m-ink: #1a1a1a;
        --m-paper: #ffffff;
        --m-accent: #ff4757;
        --m-yellow: #feca57;
        --border-bold: 4px;
    }

    body {
        background-color: var(--m-paper);
        background-image: radial-gradient(var(--m-ink) 0.6px, transparent 0.6px);
        background-size: 10px 10px;
    }

    /* Manga Character Card Style */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
    }

    /* Table override */
    table { width: 100%; border-collapse: collapse; }
    th { 
        background: var(--m-ink); color: white; 
        padding: 15px; text-transform: uppercase; font-weight: 900;
    }
    td { padding: 15px; border-bottom: 2px solid var(--m-ink); font-weight: 600; }

    /* Avatar Box */
    .manga-avatar {
        width: 45px; height: 45px;
        background: var(--m-yellow);
        border: 3px solid var(--m-ink);
        display: flex; align-items: center; justify-content: center;
        font-weight: 900; font-size: 1.2rem;
        box-shadow: 3px 3px 0px var(--m-ink);
    }

    /* Buttons */
    .btn {
        border-radius: 0 !important;
        border: 2px solid var(--m-ink) !important;
        font-weight: 900 !important;
        text-transform: uppercase;
        box-shadow: 3px 3px 0px var(--m-ink);
    }
    .btn:active { transform: translate(1px, 1px); box-shadow: 1px 1px 0px var(--m-ink); }
    .btn-primary { background: var(--m-ink) !important; color: white !important; }
    .btn-gold { background: var(--m-yellow) !important; color: var(--m-ink) !important; }
    .btn-danger { background: var(--m-accent) !important; color: white !important; }

    /* Modal */
    #modal-anggota {
        display:none; position:fixed; inset:0; 
        background: rgba(0,0,0,0.85); z-index:999; padding:20px;
    }
    .manga-form-container {
        background: white; border: 6px solid var(--m-ink);
        max-width: 500px; margin: 5% auto; padding: 30px;
        box-shadow: 15px 15px 0px var(--m-accent);
        position: relative;
    }

    .status-active { color: #1dd1a1; text-shadow: 1px 1px 0 var(--m-ink); }
    .status-nonactive { color: var(--m-accent); text-shadow: 1px 1px 0 var(--m-ink); }

    .search-panel {
        display: flex; gap: 10px; background: white; padding: 15px;
        border: 3px solid var(--m-ink); margin-bottom: 25px;
    }
    .search-panel input, .search-panel select {
        border: 2px solid var(--m-ink); padding: 8px; font-weight: 700;
    }
</style>

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:20px; border-left: 10px solid var(--m-ink); padding-left: 15px;">
    <div>
        <h2 style="font-weight:900; font-style:italic; text-transform:uppercase; margin:0">Member Directory</h2>
        <p style="font-weight:800; margin:0; opacity:0.6"><?= number_format($total) ?> CHARACTERS REGISTERED</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('modal-anggota').style.display='block'">+ ADD CHARACTER</button>
</div>

<div class="card" style="padding:15px; margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap">
        <input type="text" name="q" placeholder="SEARCH NAME, EMAIL, HP..." value="<?= htmlspecialchars($search) ?>" 
               style="flex:1; border:3px solid var(--m-ink); padding:10px; font-weight:900;">
        <select name="status" style="border:3px solid var(--m-ink); font-weight:900; padding:0 10px;">
            <option value="">ALL STATUS</option>
            <option value="aktif" <?= $status_filter==='aktif'?'selected':'' ?>>ACTIVE</option>
            <option value="nonaktif" <?= $status_filter==='nonaktif'?'selected':'' ?>>BANNED</option>
        </select>
        <button type="submit" class="btn btn-gold">SCAN</button>
        <a href="anggota.php" class="btn btn-secondary">RESET</a>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>NO</th>
                    <th>CHARACTER PROFILE</th>
                    <th>MISSION STATS</th>
                    <th>JOIN DATE</th>
                    <th>STATUS</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($members->num_rows === 0): ?>
                <tr><td colspan="6" style="text-align:center; padding:50px; font-weight:900;">NO MEMBERS FOUND IN THIS SECTOR!</td></tr>
            <?php else: $no = $offset + 1; while ($row = $members->fetch_assoc()): ?>
                <tr>
                    <td style="text-align:center; font-weight:900;">#<?= $no++ ?></td>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px">
                            <div class="manga-avatar"><?= strtoupper(substr($row['nama'],0,1)) ?></div>
                            <div>
                                <div style="font-weight:900; font-size:1rem; text-transform:uppercase"><?= htmlspecialchars($row['nama']) ?></div>
                                <div style="font-size:0.75rem; color:#555"><?= htmlspecialchars($row['email']) ?></div>
                                <div style="font-size:0.75rem; font-weight:900">HP: <?= htmlspecialchars($row['no_hp'] ?: '-') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:0.8rem">TOTAL LOANS: <b><?= $row['total_pinjam'] ?></b></div>
                        <div style="font-size:0.8rem">ON-GOING: <b style="color:var(--m-accent)"><?= $row['aktif_pinjam'] ?></b></div>
                    </td>
                    <td style="font-size:0.8rem; font-weight:900;"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <span class="badge" style="background:<?= $row['status']==='aktif'?'#1dd1a1':'#ff4757' ?>; border:2px solid var(--m-ink); color:white; font-weight:900; padding:2px 8px;">
                            <?= strtoupper($row['status']) ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:8px">
                            <a href="?toggle=<?= $row['id'] ?>" 
                               class="btn btn-sm <?= $row['status']==='aktif'?'btn-danger':'btn-success' ?>"
                               onclick="return confirm('Change status?')">
                                <?= $row['status']==='aktif' ? 'BAN' : 'UNBAN' ?>
                            </a>
                            <a href="?reset_pw=<?= $row['id'] ?>" class="btn btn-sm btn-secondary" 
                               title="Reset Password" onclick="return confirm('Reset password?')">🔑</a>
                        </div>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div style="padding:20px; display:flex; gap:5px; justify-content:center">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= $status_filter ?>" 
           class="btn <?= $i==$page?'btn-primary':'btn-secondary' ?>" style="padding:5px 12px"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<div id="modal-anggota">
    <div class="manga-form-container">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:4px solid var(--m-ink); margin-bottom:20px; padding-bottom:10px">
            <h3 style="font-weight:900; text-transform:uppercase; margin:0">Unlock New Member</h3>
            <button onclick="document.getElementById('modal-anggota').style.display='none'" style="background:none; border:none; font-weight:900; cursor:pointer">X</button>
        </div>
        <form method="POST">
            <div style="margin-bottom:15px">
                <label style="display:block; font-weight:900; font-size:0.8rem;">FULL NAME *</label>
                <input type="text" name="nama" required style="width:100%; border:3px solid var(--m-ink); padding:10px; font-weight:700;">
            </div>
            <div style="margin-bottom:15px">
                <label style="display:block; font-weight:900; font-size:0.8rem;">EMAIL ADDRESS *</label>
                <input type="email" name="email" required style="width:100%; border:3px solid var(--m-ink); padding:10px; font-weight:700;">
            </div>
            <div style="margin-bottom:15px">
                <label style="display:block; font-weight:900; font-size:0.8rem;">PHONE NUMBER</label>
                <input type="text" name="no_hp" style="width:100%; border:3px solid var(--m-ink); padding:10px; font-weight:700;">
            </div>
            <div style="margin-bottom:15px">
                <label style="display:block; font-weight:900; font-size:0.8rem;">HOME ADDRESS</label>
                <textarea name="alamat" rows="2" style="width:100%; border:3px solid var(--m-ink); padding:10px; font-weight:700;"></textarea>
            </div>
            <div style="background: #eee; border: 2px dashed var(--m-ink); padding: 10px; margin-bottom: 20px; font-size: 0.8rem; font-weight: 900;">
                SYSTEM NOTICE: Default password is 'password123'
            </div>
            <div style="text-align:right">
                <button type="submit" class="btn btn-gold" style="padding:10px 30px">SAVE CHARACTER</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>