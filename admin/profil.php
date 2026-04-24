<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();
$uid = (int)$_SESSION['user_id'];
$user = getCurrentUser();

// Update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profil') {
    $nama  = clean($_POST['nama'] ?? '');
    $no_hp = clean($_POST['no_hp'] ?? '');
    if (empty($nama)) { setFlash('danger', 'Nama tidak boleh kosong.'); }
    else {
        $stmt = $db->prepare("UPDATE users SET nama=?, no_hp=? WHERE id=?");
        $stmt->bind_param('ssi', $nama, $no_hp, $uid);
        $stmt->execute();
        $_SESSION['nama'] = $nama;
        setFlash('success', 'PROFILE UPDATED: Status karakter berhasil diperbarui.');
    }
    header('Location: profil.php'); exit;
}

// Ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ganti_password') {
    $lama  = $_POST['password_lama'] ?? '';
    $baru  = $_POST['password_baru'] ?? '';
    $konf  = $_POST['konfirmasi'] ?? '';

    if (!password_verify($lama, $user['password'])) {
        setFlash('danger', 'SKILL FAILED: Password lama tidak sesuai.');
    } elseif (strlen($baru) < 6) {
        setFlash('danger', 'WEAK PASSWORD: Minimal 6 karakter.');
    } elseif ($baru !== $konf) {
        setFlash('danger', 'MISMATCH: Konfirmasi tidak cocok.');
    } else {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $db->query("UPDATE users SET password='$hash' WHERE id=$uid");
        setFlash('success', 'SKILL UPGRADED: Password berhasil diganti.');
    }
    header('Location: profil.php'); exit;
}

// Statistik sistem
$sys = [
    'total_buku'      => $db->query("SELECT COUNT(*) c FROM buku")->fetch_assoc()['c'],
    'total_anggota'   => $db->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'],
    'total_pinjam'    => $db->query("SELECT COUNT(*) c FROM peminjaman")->fetch_assoc()['c'],
    'total_denda'     => $db->query("SELECT COALESCE(SUM(denda),0) c FROM peminjaman WHERE status='dikembalikan'")->fetch_assoc()['c'],
    'pending_today'   => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='menunggu'")->fetch_assoc()['c'],
    'terlambat'       => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='terlambat'")->fetch_assoc()['c'],
];

// Aktivitas admin
$my_activity = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE admin_id=$uid")->fetch_assoc()['c'];

$page_title = 'Profil Admin';
$base = '../';
include '../includes/header.php';
?>

<style>
    :root {
        --m-ink: #1a1a1a;
        --m-paper: #ffffff;
        --m-accent: #ff4757;
        --m-yellow: #feca57;
        --m-blue: #54a0ff;
        --border-bold: 4px;
    }

    body {
        background-color: var(--m-paper);
        background-image: radial-gradient(var(--m-ink) 0.6px, transparent 0.6px);
        background-size: 10px 10px;
    }

    /* Manga Panel Design */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
        position: relative;
    }

    .card-header {
        background: var(--m-ink);
        color: white;
        padding: 10px 15px;
        border-bottom: var(--border-bold) solid var(--m-ink);
    }

    .card-title {
        font-weight: 900;
        text-transform: uppercase;
        font-style: italic;
        font-size: 1.1rem;
        margin: 0;
    }

    /* Admin Avatar Status */
    .manga-profile-box {
        text-align: center;
        padding: 40px 20px;
        background: repeating-linear-gradient(45deg, #f9f9f9, #f9f9f9 10px, #fff 10px, #fff 20px);
    }

    .avatar-frame {
        width: 110px; height: 110px;
        background: var(--m-yellow);
        border: 5px solid var(--m-ink);
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 20px;
        font-size: 3rem; font-weight: 900;
        box-shadow: 6px 6px 0 var(--m-ink);
        transform: rotate(-2deg);
    }

    /* Stats Progress Style */
    .stat-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 10px 0; border-bottom: 2px dashed #ccc;
    }
    .stat-label { font-weight: 900; text-transform: uppercase; font-size: 0.75rem; }
    .stat-val { font-weight: 900; color: var(--m-accent); }

    /* Buttons */
    .btn {
        border-radius: 0 !important;
        border: 3px solid var(--m-ink) !important;
        font-weight: 900 !important;
        text-transform: uppercase;
        box-shadow: 4px 4px 0px var(--m-ink);
        transition: 0.1s;
    }
    .btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0px var(--m-ink); }
    .btn-primary { background: var(--m-ink) !important; color: white !important; }
    .btn-gold { background: var(--m-yellow) !important; color: var(--m-ink) !important; }
    .btn-danger { background: var(--m-accent) !important; color: white !important; }
    .btn-outline { background: white !important; color: var(--m-ink) !important; }

    /* Input Style */
    input {
        border: 3px solid var(--m-ink) !important;
        border-radius: 0 !important;
        font-weight: 700 !important;
    }

    .activity-bubble {
        background: var(--m-ink);
        color: white;
        padding: 15px;
        display: inline-block;
        margin-top: 15px;
        clip-path: polygon(0% 0%, 100% 0%, 100% 75%, 75% 75%, 75% 100%, 50% 75%, 0% 75%);
        width: 80%;
    }
</style>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:30px">

    <div>
        <div class="card">
            <div class="manga-profile-box">
                <div class="avatar-frame">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
                <h2 style="font-weight:900; text-transform:uppercase; margin:0"><?= htmlspecialchars($user['nama']) ?></h2>
                <div style="font-weight:800; font-size:0.8rem; color:var(--m-accent); margin-bottom:15px">LEVEL: ADMINISTRATOR</div>
                
                <div class="activity-bubble">
                    <div style="font-size:1.8rem; font-weight:900;"><?= $my_activity ?></div>
                    <div style="font-size:0.6rem; text-transform:uppercase; font-weight:800;">Missions Handled</div>
                </div>

                <div style="text-align:left; padding:25px 10px 0">
                    <div style="background:var(--m-ink); color:white; padding:5px 10px; font-weight:900; font-size:0.7rem; display:inline-block; transform:skew(-10deg); margin-bottom:10px">SYSTEM OVERVIEW</div>
                    
                    <?php 
                    $stat_items = [
                        ['icon'=>'📚','label'=>'Buku','val'=>$sys['total_buku']],
                        ['icon'=>'👥','label'=>'Anggota','val'=>$sys['total_anggota']],
                        ['icon'=>'📋','label'=>'Pinjam','val'=>$sys['total_pinjam']],
                        ['icon'=>'⏳','label'=>'Pending','val'=>$sys['pending_today']],
                        ['icon'=>'⚠️','label'=>'Terlambat','val'=>$sys['terlambat']],
                    ];
                    foreach ($stat_items as $si): ?>
                    <div class="stat-row">
                        <span class="stat-label"><?= $si['icon'] ?> <?= $si['label'] ?></span>
                        <span class="stat-val"><?= $si['val'] ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="stat-row" style="border:none">
                        <span class="stat-label">💰 Total Denda</span>
                        <span class="stat-val" style="color:var(--m-blue)"><?= formatRupiah($sys['total_denda']) ?></span>
                    </div>
                </div>
            </div>
            <div style="background:var(--m-ink); color:white; text-align:center; padding:10px; font-size:0.7rem; font-weight:900;">
                SINCE: <?= strtoupper(date('M Y', strtotime($user['created_at']))) ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">✏️ Edit Character Info</h3>
            </div>
            <div style="padding:20px">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profil">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px">
                        <div class="form-group">
                            <label style="font-weight:900; font-size:0.7rem;">DISPLAY NAME *</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label style="font-weight:900; font-size:0.7rem;">COMM-LINK (HP)</label>
                            <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:15px">
                        <label style="font-weight:900; font-size:0.7rem;">EMAIL ID (LOCK)</label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background:#eee; cursor:not-allowed">
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top:10px">💾 Update Status</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="background:var(--m-accent)">
                <h3 class="card-title">🔒 Security Skill Reset</h3>
            </div>
            <div style="padding:20px">
                <form method="POST">
                    <input type="hidden" name="action" value="ganti_password">
                    <div class="form-group">
                        <label style="font-weight:900; font-size:0.7rem;">CURRENT PASSWORD *</label>
                        <input type="password" name="password_lama" class="form-control" required>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-top:15px">
                        <div class="form-group">
                            <label style="font-weight:900; font-size:0.7rem;">NEW PASSWORD *</label>
                            <input type="password" name="password_baru" id="pw-baru" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label style="font-weight:900; font-size:0.7rem;">CONFIRM *</label>
                            <input type="password" name="konfirmasi" id="pw-konf" class="form-control" required>
                        </div>
                    </div>
                    <div id="pw-msg" style="font-weight:900; font-size:0.7rem; margin:10px 0; display:none"></div>
                    <button type="submit" class="btn btn-outline" style="margin-top:10px">🔑 Upgrade Security</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="background:var(--m-yellow); color:var(--m-ink)">
                <h3 class="card-title">⚡ Command Center</h3>
            </div>
            <div style="padding:20px; display:grid; grid-template-columns:1fr 1fr; gap:15px">
                <a href="peminjaman.php?filter=menunggu" class="btn btn-gold" style="display:flex; justify-content:space-between; align-items:center">
                    PENDING REQUESTS
                    <span style="background:var(--m-accent); color:white; padding:2px 8px; font-size:0.7rem; border:2px solid var(--m-ink)"><?= $sys['pending_today'] ?></span>
                </a>
                <a href="peminjaman.php?filter=terlambat" class="btn btn-danger" style="display:flex; justify-content:space-between; align-items:center">
                    OVERDUE BOOKS
                    <span style="background:white; color:black; padding:2px 8px; font-size:0.7rem; border:2px solid var(--m-ink)"><?= $sys['terlambat'] ?></span>
                </a>
                <a href="buku.php" class="btn btn-primary" style="text-align:center">MANAGE LIBRARY</a>
                <a href="laporan.php" class="btn btn-outline" style="text-align:center">VIEW INTEL/STATS</a>
            </div>
        </div>
    </div>

</div>

<script>
const pwBaru = document.getElementById('pw-baru');
const pwKonf = document.getElementById('pw-konf');
const msg = document.getElementById('pw-msg');
function checkMatch() {
    if (!pwKonf.value) { msg.style.display='none'; return; }
    msg.style.display='block';
    if (pwBaru.value === pwKonf.value) {
        msg.style.color='#1dd1a1'; msg.textContent='MATCH: READY TO UPGRADE';
    } else {
        msg.style.color='#ff4757'; msg.textContent='ERROR: PASSWORD MISMATCH';
    }
}
pwBaru.addEventListener('input', checkMatch);
pwKonf.addEventListener('input', checkMatch);
</script>

<?php include '../includes/footer.php'; ?>