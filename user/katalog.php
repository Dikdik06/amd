<?php
require_once '../includes/auth.php';
requireUser();
$db = getDB();
$uid = (int)$_SESSION['user_id'];

// --- LOGIKA PHP (Tetap Sama, Tidak Ada Perubahan Signifikan) ---
if (isset($_GET['pinjam']) && is_numeric($_GET['pinjam'])) {
    $buku_id = (int)$_GET['pinjam'];
    $buku = $db->query("SELECT * FROM buku WHERE id=$buku_id")->fetch_assoc();
    if (!$buku) { setFlash('danger', 'Buku tidak ditemukan.'); } 
    elseif ($buku['stok_tersedia'] < 1) { setFlash('danger', 'Stok buku habis.'); } 
    else {
        $sudah = $db->query("SELECT id FROM peminjaman WHERE user_id=$uid AND buku_id=$buku_id AND status IN ('menunggu','dipinjam','terlambat')")->num_rows;
        if ($sudah > 0) { setFlash('warning', 'Anda sudah meminjam buku ini.'); }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_pinjam') {
    $buku_id = (int)$_POST['buku_id'];
    $tgl_pinjam   = clean($_POST['tanggal_pinjam'] ?? date('Y-m-d'));
    $tgl_kembali  = clean($_POST['tanggal_kembali_rencana'] ?? '');
    $buku = $db->query("SELECT * FROM buku WHERE id=$buku_id")->fetch_assoc();
    if ($buku && !empty($tgl_kembali) && strtotime($tgl_kembali) > strtotime($tgl_pinjam)) {
        $kode = generateKodePinjam();
        $stmt = $db->prepare("INSERT INTO peminjaman (kode_pinjam,user_id,buku_id,tanggal_pinjam,tanggal_kembali_rencana,status) VALUES (?,?,?,?,?,'menunggu')");
        $stmt->bind_param('siiss', $kode,$uid,$buku_id,$tgl_pinjam,$tgl_kembali);
        $stmt->execute();
        header('Location: katalog.php'); exit;
    }
}

// Detail, Filter, & Paginasi
$search = clean($_GET['q'] ?? '');
$kat_filter = (int)($_GET['kategori'] ?? 0);
$tersedia = $_GET['tersedia'] ?? '';
$where = "WHERE 1=1";
if ($search) $where .= " AND (b.judul LIKE '%$search%' OR b.pengarang LIKE '%$search%')";
if ($kat_filter) $where .= " AND b.kategori_id=$kat_filter";
if ($tersedia === '1') $where .= " AND b.stok_tersedia > 0";

$per_page = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total = $db->query("SELECT COUNT(*) c FROM buku b $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per_page);

$books = $db->query("SELECT b.*, k.nama_kategori, AVG(u.rating) as avg_rating FROM buku b LEFT JOIN kategori k ON b.kategori_id=k.id LEFT JOIN ulasan u ON b.id=u.buku_id $where GROUP BY b.id ORDER BY b.created_at DESC LIMIT $per_page OFFSET $offset");
$kategoris = $db->query("SELECT * FROM kategori ORDER BY nama_kategori");

$buku_pinjam_modal = isset($_GET['pinjam']) && is_numeric($_GET['pinjam']) ? $db->query("SELECT * FROM buku WHERE id=".(int)$_GET['pinjam'])->fetch_assoc() : null;

$page_title = 'Katalog Buku';
$base = '../';
include '../includes/header.php';
?>

<style>
    /* Manga/Minimalist UI Adjustments */
    .book-card {
        background: #fff;
        border: 3px solid #1a1a1a;
        border-radius: 0; /* Manga style uses sharp corners */
        overflow: hidden;
        transition: 0.2s;
        position: relative;
        display: flex;
        flex-direction: column;
    }
    .book-card:hover {
        transform: translate(-4px, -4px);
        box-shadow: 8px 8px 0px #1a1a1a;
    }
    .book-cover-area {
        height: 160px;
        background: #f0f0f0;
        border-bottom: 3px solid #1a1a1a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 4rem;
        position: relative;
    }
    .badge-kat {
        position: absolute;
        top: 10px;
        left: 10px;
        background: #1a1a1a;
        color: #fff;
        font-size: 0.65rem;
        padding: 2px 8px;
        font-weight: 900;
        text-transform: uppercase;
    }
    .btn-manga {
        border-radius: 0;
        border: 2px solid #1a1a1a;
        font-weight: 900;
        text-transform: uppercase;
        font-size: 0.75rem;
        padding: 5px 10px;
    }
    .btn-gold-manga { background: #feca57; color: #1a1a1a; }
    .btn-gold-manga:hover { background: #ff9f43; }
    
    .search-container {
        border: 4px solid #1a1a1a;
        box-shadow: 6px 6px 0px #eee;
        padding: 20px;
        margin-bottom: 30px;
    }
    
    input[type="text"], select {
        border: 2px solid #1a1a1a;
        padding: 8px;
        font-weight: 700;
    }
</style>

<div class="search-container bg-white">
    <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <div style="flex:1; min-width:250px;">
            <input type="text" name="q" placeholder="Cari judul atau pengarang..." value="<?= htmlspecialchars($search) ?>" style="width:100%">
        </div>
        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php $kategoris->data_seek(0); while ($k = $kategoris->fetch_assoc()): ?>
            <option value="<?= $k['id'] ?>" <?= $kat_filter==$k['id']?'selected':'' ?>><?= strtoupper(htmlspecialchars($k['nama_kategori'])) ?></option>
            <?php endwhile; ?>
        </select>
        <label style="font-weight:900; font-size:0.8rem; cursor:pointer">
            <input type="checkbox" name="tersedia" value="1" <?= $tersedia?'checked':'' ?>> TERSEDIA SAJA
        </label>
        <button type="submit" class="btn-manga btn-gold-manga" style="padding:10px 25px">CARI</button>
        <a href="katalog.php" class="btn-manga" style="background:#eee; text-decoration:none; padding:10px">RESET</a>
    </form>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:25px">
    <?php if ($books->num_rows === 0): ?>
        <div style="grid-column:1/-1; text-align:center; padding:50px; font-weight:900">DATA TIDAK DITEMUKAN ❌</div>
    <?php else: while ($row = $books->fetch_assoc()): ?>
        <div class="book-card">
            <div class="book-cover-area">
                <span class="badge-kat"><?= htmlspecialchars($row['nama_kategori'] ?? 'UMUM') ?></span>
                📚
                <?php if($row['stok_tersedia'] <= 0): ?>
                    <div style="position:absolute; inset:0; background:rgba(255,255,255,0.7); display:flex; align-items:center; justify-content:center; font-weight:900; color:#ff4757; transform:rotate(-15deg); font-size:1.5rem">HABIS</div>
                <?php endif; ?>
            </div>
            <div style="padding:15px; flex:1; display:flex; flex-direction:column;">
                <h3 style="font-size:0.9rem; font-weight:900; margin:0 0 5px 0; text-transform:uppercase; min-height:2.4em; display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical; overflow:hidden;">
                    <?= htmlspecialchars($row['judul']) ?>
                </h3>
                <p style="font-size:0.75rem; color:#666; margin-bottom:10px">Oleh: <?= htmlspecialchars($row['pengarang']) ?></p>
                
                <div style="margin-top:auto">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px">
                        <span style="font-size:0.7rem; font-weight:900; color:<?= $row['stok_tersedia']>0?'#2ecc71':'#e74c3c' ?>">
                            <?= $row['stok_tersedia'] > 0 ? "STOK: {$row['stok_tersedia']}" : 'TIDAK TERSEDIA' ?>
                        </span>
                        <span style="font-size:0.8rem"><?= $row['avg_rating'] ? '⭐ '.round($row['avg_rating'],1) : '' ?></span>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:8px">
                        <a href="?detail=<?= $row['id'] ?>" class="btn-manga" style="text-align:center; text-decoration:none; background:white; color:#1a1a1a">DETAIL</a>
                        <?php if ($row['stok_tersedia'] > 0): ?>
                            <a href="?pinjam=<?= $row['id'] ?>" class="btn-manga btn-gold-manga" style="text-align:center; text-decoration:none;">PINJAM</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<?php if ($buku_pinjam_modal): ?>
<div style="position:fixed;inset:0;background:rgba(0,0,0,.8);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px">
    <div style="background:#fff; border:5px solid #1a1a1a; max-width:450px; width:100%; padding:30px; box-shadow:15px 15px 0px #feca57">
        <h3 style="font-weight:900; text-transform:uppercase; margin-top:0">Konfirmasi Pinjam</h3>
        <p style="font-weight:700"><?= htmlspecialchars($buku_pinjam_modal['judul']) ?></p>
        <form method="POST">
            <input type="hidden" name="action" value="request_pinjam">
            <input type="hidden" name="buku_id" value="<?= $buku_pinjam_modal['id'] ?>">
            <div style="margin-bottom:15px">
                <label style="display:block; font-weight:900; font-size:0.7rem">TANGGAL PINJAM</label>
                <input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" style="width:100%">
            </div>
            <div style="margin-bottom:20px">
                <label style="display:block; font-weight:900; font-size:0.7rem">RENCANA KEMBALI</label>
                <input type="date" name="tanggal_kembali_rencana" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" style="width:100%">
            </div>
            <div style="display:flex; gap:10px">
                <button type="submit" class="btn-manga btn-gold-manga" style="flex:2; padding:12px">KIRIM PERMINTAAN</button>
                <a href="katalog.php" class="btn-manga" style="flex:1; text-align:center; text-decoration:none; background:#eee; color:black; padding:12px">BATAL</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>