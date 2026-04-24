<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Update status terlambat otomatis
$db->query("UPDATE peminjaman SET status='terlambat' WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE()");

// logic Approve peminjaman
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $pinjam = $db->query("SELECT * FROM peminjaman WHERE id=$id AND status='menunggu'")->fetch_assoc();
    if ($pinjam) {
        $stok = $db->query("SELECT stok_tersedia FROM buku WHERE id={$pinjam['buku_id']}")->fetch_assoc()['stok_tersedia'];
        if ($stok > 0) {
            $db->query("UPDATE peminjaman SET status='dipinjam', admin_id={$_SESSION['user_id']} WHERE id=$id");
            $db->query("UPDATE buku SET stok_tersedia=stok_tersedia-1 WHERE id={$pinjam['buku_id']}");
            
            $pesan = "Peminjaman buku Anda telah disetujui. Silakan ambil buku di perpustakaan.";
            $db->query("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES ({$pinjam['user_id']}, 'Peminjaman Disetujui', '$pesan', 'success')");
            setFlash('success', 'MISSION START! Peminjaman berhasil disetujui.');
        } else {
            setFlash('danger', 'OUT OF STOCK! Stok buku tidak tersedia.');
        }
    }
    header('Location: peminjaman.php'); exit;
}

// Reject peminjaman
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $pinjam = $db->query("SELECT * FROM peminjaman WHERE id=$id AND status='menunggu'")->fetch_assoc();
    if ($pinjam) {
        $db->query("UPDATE peminjaman SET status='ditolak', admin_id={$_SESSION['user_id']} WHERE id=$id");
        $pesan = "Maaf, permintaan peminjaman buku Anda ditolak. Hubungi petugas untuk informasi lebih lanjut.";
        $db->query("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES ({$pinjam['user_id']}, 'Peminjaman Ditolak', '$pesan', 'danger')");
        setFlash('warning', 'MISSION REJECTED! Peminjaman ditolak.');
    }
    header('Location: peminjaman.php'); exit;
}

// Kembalikan buku
if (isset($_GET['kembali']) && is_numeric($_GET['kembali'])) {
    $id = (int)$_GET['kembali'];
    $pinjam = $db->query("SELECT * FROM peminjaman WHERE id=$id AND status IN ('dipinjam','terlambat')")->fetch_assoc();
    if ($pinjam) {
        $denda = hitungDenda($pinjam['tanggal_kembali_rencana']);
        $today = date('Y-m-d');
        $db->query("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali_aktual='$today', denda=$denda WHERE id=$id");
        $db->query("UPDATE buku SET stok_tersedia=stok_tersedia+1 WHERE id={$pinjam['buku_id']}");
        
        $msg = $denda > 0 ? "Buku dikembalikan. Denda: " . formatRupiah($denda) : "Buku berhasil dikembalikan tepat waktu.";
        $tipe = $denda > 0 ? 'warning' : 'success';
        $db->query("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES ({$pinjam['user_id']}, 'Buku Dikembalikan', '$msg', '$tipe')");
        setFlash('success', 'MISSION COMPLETE! Buku berhasil dikembalikan.');
    }
    header('Location: peminjaman.php'); exit;
}

// Tambah manual post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $user_id    = (int)$_POST['user_id'];
    $buku_id    = (int)$_POST['buku_id'];
    $tgl_pinjam = clean($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
    $tgl_kembali = clean($_POST['tanggal_kembali_rencana'] ?? '');
    $catatan    = clean($_POST['catatan'] ?? '');

    $stok = $db->query("SELECT stok_tersedia FROM buku WHERE id=$buku_id")->fetch_assoc()['stok_tersedia'] ?? 0;
    if ($stok < 1) {
        setFlash('danger', 'OUT OF STOCK!');
    } elseif (empty($tgl_kembali)) {
        setFlash('danger', 'Tanggal kembali wajib diisi.');
    } else {
        $kode = generateKodePinjam();
        $stmt = $db->prepare("INSERT INTO peminjaman (kode_pinjam,user_id,buku_id,tanggal_pinjam,tanggal_kembali_rencana,status,catatan,admin_id) VALUES (?,?,?,?,?,'dipinjam',?,?)");
        $stmt->bind_param('siisssi', $kode,$user_id,$buku_id,$tgl_pinjam,$tgl_kembali,$catatan,$_SESSION['user_id']);
        $stmt->execute();
        $db->query("UPDATE buku SET stok_tersedia=stok_tersedia-1 WHERE id=$buku_id");
        setFlash('success', "NEW LOG CREATED: $kode");
    }
    header('Location: peminjaman.php'); exit;
}

// Filter logic
$filter = clean($_GET['filter'] ?? 'semua');
$search = clean($_GET['q'] ?? '');
$where = "WHERE 1=1";
if ($filter !== 'semua') $where .= " AND p.status='$filter'";
if ($search) $where .= " AND (u.nama LIKE '%$search%' OR b.judul LIKE '%$search%' OR p.kode_pinjam LIKE '%$search%')";

$per_page = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total = $db->query("SELECT COUNT(*) c FROM peminjaman p JOIN users u ON p.user_id=u.id JOIN buku b ON p.buku_id=b.id $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per_page);

$loans = $db->query("SELECT p.*,u.nama as nama_user,b.judul as judul_buku,b.pengarang FROM peminjaman p JOIN users u ON p.user_id=u.id JOIN buku b ON p.buku_id=b.id $where ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset");
$users  = $db->query("SELECT id,nama FROM users WHERE role='user' AND status='aktif' ORDER BY nama");
$books  = $db->query("SELECT id,judul,stok_tersedia FROM buku ORDER BY judul");

$status_opts = ['semua','menunggu','dipinjam','dikembalikan','terlambat','ditolak'];
$page_title = 'Kelola Peminjaman';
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

    /* Manga Panels */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
    }

    /* Filter Tabs ala Manga */
    .manga-tabs {
        display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px;
    }
    .tab-item {
        border: 3px solid var(--m-ink);
        padding: 8px 16px;
        background: white;
        font-weight: 900;
        text-transform: uppercase;
        text-decoration: none;
        color: var(--m-ink);
        box-shadow: 4px 4px 0px var(--m-ink);
        transition: 0.1s;
    }
    .tab-item.active {
        background: var(--m-ink);
        color: white;
        transform: translate(2px, 2px);
        box-shadow: 2px 2px 0px var(--m-ink);
    }

    /* Buttons */
    .btn {
        border-radius: 0 !important;
        border: 2px solid var(--m-ink) !important;
        font-weight: 900 !important;
        text-transform: uppercase;
        box-shadow: 4px 4px 0px var(--m-ink);
    }
    .btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0px var(--m-ink); }
    .btn-primary { background: var(--m-ink) !important; color: white !important; }
    .btn-gold { background: var(--m-yellow) !important; color: var(--m-ink) !important; }

    /* Tables */
    table { width: 100%; border-collapse: collapse; }
    th { background: var(--m-yellow); border-bottom: 4px solid var(--m-ink); padding: 15px; font-weight: 900; text-transform: uppercase; }
    td { padding: 15px; border-bottom: 2px solid var(--m-ink); font-weight: 600; vertical-align: top; }

    /* Modal Manga */
    #modal-tambah {
        display:none; position:fixed; inset:0; 
        background: rgba(0,0,0,0.8); z-index:999; padding:20px;
    }
    .manga-modal-content {
        background: white; border: 6px solid var(--m-ink);
        max-width: 600px; margin: 5% auto; padding: 30px;
        box-shadow: 15px 15px 0px var(--m-yellow);
    }

    .form-group label { display: block; font-weight: 900; text-transform: uppercase; margin-bottom: 5px; font-size: 0.8rem; }
    .form-group select, .form-group input, .form-group textarea {
        width: 100%; border: 3px solid var(--m-ink); padding: 10px; font-weight: 700;
    }

    .badge {
        border: 2px solid var(--m-ink);
        border-radius: 0;
        font-weight: 900;
        text-transform: uppercase;
        padding: 4px 8px;
    }
    .badge-menunggu { background: #48dbfb; color: #000; }
    .badge-dipinjam { background: var(--m-yellow); color: #000; }
    .badge-terlambat { background: var(--m-accent); color: #fff; }
    .badge-dikembalikan { background: #1dd1a1; color: #fff; }
</style>

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:20px; border-left: 10px solid var(--m-ink); padding-left: 15px;">
    <div>
        <h2 style="font-weight:900; font-style:italic; text-transform:uppercase; margin:0">Loan Archives</h2>
        <p style="font-weight:800; margin:0; opacity:0.6"><?= number_format($total) ?> RECORDS FOUND</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('modal-tambah').style.display='block'">+ NEW LOG</button>
</div>

<div class="manga-tabs">
    <?php foreach ($status_opts as $s): ?>
    <a href="?filter=<?= $s ?>&q=<?= urlencode($search) ?>"
       class="tab-item <?= $filter===$s ? 'active' : '' ?>">
       <?= $s ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card" style="padding:15px; margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px">
        <input type="hidden" name="filter" value="<?= $filter ?>">
        <input type="text" name="q" placeholder="SEARCH MEMBER, BOOK, OR CODE..." 
               value="<?= htmlspecialchars($search) ?>" 
               style="flex:1; border:3px solid var(--m-ink); padding:10px; font-weight:900;">
        <button type="submit" class="btn btn-gold">SCAN</button>
        <a href="peminjaman.php" class="btn btn-secondary">RESET</a>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>CODE/USER</th>
                    <th>BOOK TITLE</th>
                    <th>TIMELINE</th>
                    <th>FINES</th>
                    <th>STATUS</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($loans->num_rows === 0): ?>
                <tr><td colspan="6" style="text-align:center; padding:50px; font-weight:900;">NO MISSIONS FOUND!</td></tr>
            <?php else: while ($row = $loans->fetch_assoc()):
                $denda = ($row['status'] === 'dipinjam' || $row['status'] === 'terlambat') ? hitungDenda($row['tanggal_kembali_rencana']) : $row['denda'];
            ?>
                <tr>
                    <td>
                        <div style="font-family:monospace; font-weight:900; color:var(--m-accent)">#<?= $row['kode_pinjam'] ?></div>
                        <div style="font-weight:900; text-transform:uppercase"><?= htmlspecialchars($row['nama_user']) ?></div>
                    </td>
                    <td>
                        <div style="font-weight:900;"><?= htmlspecialchars($row['judul_buku']) ?></div>
                        <div style="font-size:0.7rem; font-style:italic">Author: <?= htmlspecialchars($row['pengarang']) ?></div>
                    </td>
                    <td style="font-size:0.85rem">
                        <div>Pinjam: <b><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></b></div>
                        <div>Target: <b><?= date('d/m/Y', strtotime($row['tanggal_kembali_rencana'])) ?></b></div>
                        <?php if ($row['tanggal_kembali_aktual']): ?>
                        <div style="color:#1dd1a1">Finish: <?= date('d/m/Y', strtotime($row['tanggal_kembali_aktual'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:900; color:<?= $denda>0?'var(--m-accent)':'#1dd1a1' ?>">
                        <?= $denda > 0 ? formatRupiah($denda) : '¥ 0' ?>
                    </td>
                    <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:5px">
                        <?php if ($row['status'] === 'menunggu'): ?>
                            <a href="?approve=<?= $row['id'] ?>" class="btn btn-sm btn-success" style="background:#1dd1a1!important; font-size:0.7rem">APPROVE</a>
                            <a href="?reject=<?= $row['id'] ?>" class="btn btn-sm btn-danger" style="background:var(--m-accent)!important; color:white!important; font-size:0.7rem">REJECT</a>
                        <?php elseif (in_array($row['status'], ['dipinjam','terlambat'])): ?>
                            <a href="?kembali=<?= $row['id'] ?>" class="btn btn-sm btn-gold" style="font-size:0.7rem">RETURN BOOK</a>
                        <?php else: ?>
                            <span style="opacity:0.3">CLOSED</span>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modal-tambah">
    <div class="manga-modal-content">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:4px solid var(--m-ink); margin-bottom:20px; padding-bottom:10px">
            <h3 style="font-weight:900; text-transform:uppercase; margin:0">Record New Mission</h3>
            <button onclick="document.getElementById('modal-tambah').style.display='none'" style="background:none; border:none; font-weight:900; cursor:pointer">X</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="form-group" style="margin-bottom:15px">
                <label>Target Member</label>
                <select name="user_id" required>
                    <?php $users->data_seek(0); while ($u = $users->fetch_assoc()): ?>
                    <option value="<?= $u['id'] ?>"><?= strtoupper(htmlspecialchars($u['nama'])) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:15px">
                <label>Select Manga/Book</label>
                <select name="buku_id" required>
                    <?php $books->data_seek(0); while ($b = $books->fetch_assoc()): ?>
                    <option value="<?= $b['id'] ?>" <?= $b['stok_tersedia']<1?'disabled':'' ?>>
                        <?= strtoupper(htmlspecialchars($b['judul'])) ?> (STOCK: <?= $b['stok_tersedia'] ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:15px">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Deadline</label>
                    <input type="date" name="tanggal_kembali_rencana" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                </div>
            </div>
            <div class="form-group" style="margin-bottom:20px">
                <label>Notes (Optional)</label>
                <textarea name="catatan" rows="2"></textarea>
            </div>
            <div style="text-align:right">
                <button type="submit" class="btn btn-gold" style="padding:10px 30px">SAVE DATA</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>