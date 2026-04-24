<?php
require_once '../includes/auth.php';
requireUser();
$db = getDB();
$uid = (int)$_SESSION['user_id'];

// 1. Update status terlambat secara otomatis saat halaman dibuka
$db->query("UPDATE peminjaman SET status='terlambat' WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE() AND user_id=$uid");

// 2. Batalkan permintaan peminjaman (hanya jika status 'menunggu')
if (isset($_GET['batal']) && is_numeric($_GET['batal'])) {
    $id = (int)$_GET['batal'];
    $r  = $db->query("SELECT id FROM peminjaman WHERE id=$id AND user_id=$uid AND status='menunggu'")->fetch_assoc();
    if ($r) {
        $db->query("UPDATE peminjaman SET status='ditolak' WHERE id=$id");
        setFlash('success', 'Permintaan peminjaman berhasil dibatalkan.');
    }
    header('Location: peminjaman.php'); exit;
}

// 3. FITUR BARU: Proses Pengembalian Pinjaman
if (isset($_GET['kembali']) && is_numeric($_GET['kembali'])) {
    $id = (int)$_GET['kembali'];
    
    // Validasi data pinjaman
    $pjm = $db->query("SELECT * FROM peminjaman WHERE id=$id AND user_id=$uid AND status IN ('dipinjam','terlambat')")->fetch_assoc();
    
    if ($pjm) {
        $buku_id = $pjm['buku_id'];
        $tgl_kembali_aktual = date('Y-m-d');
        $denda = hitungDenda($pjm['tanggal_kembali_rencana']); // Pastikan fungsi ini ada di auth.php atau helpers.php

        // Update status peminjaman
        $stmt = $db->prepare("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali_aktual=?, denda=? WHERE id=?");
        $stmt->bind_param('sii', $tgl_kembali_aktual, $denda, $id);
        
        if ($stmt->execute()) {
            // Tambahkan kembali stok buku (+1)
            $db->query("UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id=$buku_id");
            
            $msg = "Buku berhasil dikembalikan.";
            if ($denda > 0) $msg .= " Denda Anda sebesar " . formatRupiah($denda) . " telah tercatat.";
            setFlash('success', $msg);
        }
    }
    header('Location: peminjaman.php'); exit;
}

// Konfigurasi Filter & Paginasi
$filter = clean($_GET['filter'] ?? 'semua');
$where  = "WHERE p.user_id=$uid";
if ($filter !== 'semua') $where .= " AND p.status='$filter'";

$per_page = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total  = $db->query("SELECT COUNT(*) c FROM peminjaman p $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per_page);

// Query Data Pinjaman
$loans  = $db->query("SELECT p.*, b.judul, b.pengarang, b.lokasi_rak FROM peminjaman p JOIN buku b ON p.buku_id=b.id $where ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset");

$status_opts = ['semua','menunggu','dipinjam','dikembalikan','terlambat','ditolak'];

// Data Summary
$total_denda = $db->query("SELECT COALESCE(SUM(denda),0) c FROM peminjaman WHERE user_id=$uid AND status='dikembalikan'")->fetch_assoc()['c'];
$denda_aktif = 0;
$aktif_loans = $db->query("SELECT tanggal_kembali_rencana FROM peminjaman WHERE user_id=$uid AND status IN ('dipinjam','terlambat')");
while ($r = $aktif_loans->fetch_assoc()) {
    $denda_aktif += hitungDenda($r['tanggal_kembali_rencana']);
}

$page_title = 'Pinjaman Saya';
$base = '../';
include '../includes/header.php'; // Menggunakan header bertema Manga milikmu
?>

<style>
    .summary-box { background: #fff; border: 3px solid #1a1a1a; padding: 20px; box-shadow: 6px 6px 0px #1a1a1a; }
    .status-pill { border: 2px solid #1a1a1a; padding: 6px 15px; text-decoration: none; color: #1a1a1a; font-weight: 900; text-transform: uppercase; font-size: 0.75rem; transition: 0.2s; }
    .status-pill.active { background: #feca57; box-shadow: 4px 4px 0px #1a1a1a; transform: translate(-2px, -2px); }
    .loan-item { background: #fff; border: 3px solid #1a1a1a; margin-bottom: 20px; padding: 20px; display: flex; gap: 20px; transition: 0.2s; }
    .loan-item:hover { box-shadow: 8px 8px 0px #eee; }
    .icon-box { width: 60px; height: 80px; border: 2px solid #1a1a1a; display: flex; align-items: center; justify-content: center; font-size: 2rem; background: #f0f0f0; }
    .badge-status { font-weight: 900; text-transform: uppercase; font-size: 0.7rem; padding: 4px 10px; border: 2px solid #1a1a1a; }
    .btn-action { border: 2px solid #1a1a1a; font-weight: 900; padding: 8px 15px; text-decoration: none; font-size: 0.75rem; transition: 0.2s; }
    .btn-action:hover { transform: translate(-2px, -2px); box-shadow: 3px 3px 0px #1a1a1a; }
</style>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:20px; margin-bottom:30px">
    <div class="summary-box" style="border-top: 10px solid #1a1a1a">
        <div style="font-size:.7rem; font-weight:900; color:#888">TOTAL PINJAM</div>
        <div style="font-size:2rem; font-weight:900"><?= $total ?></div>
    </div>
    <div class="summary-box" style="border-top: 10px solid <?= $denda_aktif > 0 ? '#ff4757' : '#2ed573' ?>">
        <div style="font-size:.7rem; font-weight:900; color:#888">DENDA BERJALAN</div>
        <div style="font-size:1.5rem; font-weight:900; color:<?= $denda_aktif > 0 ? '#ff4757' : '#2ed573' ?>">
            <?= $denda_aktif > 0 ? formatRupiah($denda_aktif) : 'RP 0' ?>
        </div>
    </div>
    <div class="summary-box" style="border-top: 10px solid #54a0ff">
        <div style="font-size:.7rem; font-weight:900; color:#888">TOTAL DENDA DIBAYAR</div>
        <div style="font-size:1.5rem; font-weight:900"><?= formatRupiah($total_denda) ?></div>
    </div>
</div>

<div style="display:flex; gap:10px; margin-bottom:25px; flex-wrap:wrap">
    <?php foreach ($status_opts as $s): ?>
    <a href="?filter=<?= $s ?>" class="status-pill <?= $filter===$s ? 'active' : '' ?>">
        <?= $s ?>
    </a>
    <?php endforeach; ?>
</div>

<div style="margin-top: 20px;">
    <?php if ($loans->num_rows === 0): ?>
    <div class="summary-box" style="text-align:center; padding:50px">
        <div style="font-size:3rem">📭</div>
        <p style="font-weight:900">BELUM ADA DATA PEMINJAMAN</p>
        <a href="katalog.php" class="status-pill active" style="display:inline-block; margin-top:10px">CARI BUKU</a>
    </div>
    <?php else: while ($row = $loans->fetch_assoc()): 
        $denda = in_array($row['status'],['dipinjam','terlambat']) ? hitungDenda($row['tanggal_kembali_rencana']) : $row['denda'];
    ?>
    <div class="loan-item">
        <div class="icon-box">
            <?= $row['status']==='dikembalikan' ? '✅' : ($row['status']==='terlambat' ? '⏰' : '📖') ?>
        </div>
        <div style="flex:1">
            <div style="display:flex; justify-content:space-between; align-items:flex-start">
                <div>
                    <h4 style="margin:0; font-weight:900; text-transform:uppercase"><?= htmlspecialchars($row['judul']) ?></h4>
                    <span style="font-size:0.75rem; color:#666"><?= htmlspecialchars($row['pengarang']) ?></span>
                </div>
                <div class="badge-status" style="background: 
                    <?= $row['status']==='menunggu'?'#feca57':
                       ($row['status']==='dipinjam'?'#54a0ff':
                       ($row['status']==='dikembalikan'?'#2ed573':'#ff4757')) ?>; color:#000">
                    <?= $row['status'] ?>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap:15px; margin-top:15px; border-top:1px dashed #ccc; padding-top:10px">
                <div>
                    <small style="display:block; font-weight:900; color:#aaa; font-size:0.6rem">KODE PINJAM</small>
                    <span style="font-family:monospace; font-weight:bold"><?= $row['kode_pinjam'] ?></span>
                </div>
                <div>
                    <small style="display:block; font-weight:900; color:#aaa; font-size:0.6rem">TGL PINJAM</small>
                    <span style="font-size:0.8rem; font-weight:700"><?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?></span>
                </div>
                <div>
                    <small style="display:block; font-weight:900; color:#aaa; font-size:0.6rem">BATAS KEMBALI</small>
                    <span style="font-size:0.8rem; font-weight:700; color:<?= ($row['status']==='terlambat')?'#ff4757':'#000' ?>">
                        <?= date('d/m/Y', strtotime($row['tanggal_kembali_rencana'])) ?>
                    </span>
                </div>
                <?php if ($denda > 0): ?>
                <div>
                    <small style="display:block; font-weight:900; color:#ff4757; font-size:0.6rem">DENDA</small>
                    <span style="font-size:0.8rem; font-weight:900; color:#ff4757"><?= formatRupiah($denda) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($row['lokasi_rak']): ?>
                <div>
                    <small style="display:block; font-weight:900; color:#aaa; font-size:0.6rem">LOKASI RAK</small>
                    <span style="font-size:0.8rem; font-weight:700">📍 <?= htmlspecialchars($row['lokasi_rak']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="align-self:center; display:flex; flex-direction:column; gap:8px">
            <?php if ($row['status'] === 'menunggu'): ?>
                <a href="?batal=<?= $row['id'] ?>" class="btn-action" style="background:#ff4757; color:#fff" onclick="return confirm('Batalkan pesanan ini?')">BATAL</a>
            
            <?php elseif (in_array($row['status'], ['dipinjam', 'terlambat'])): ?>
                <a href="?kembali=<?= $row['id'] ?>" class="btn-action" style="background:#2ed573; color:#fff" onclick="return confirm('Kembalikan buku ini sekarang?')">KEMBALIKAN</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; endif; ?>
</div>

<?php if ($total_pages > 1): ?>
<div style="margin-top:30px; display:flex; gap:5px">
    <?php for ($i=1;$i<=$total_pages;$i++): ?>
    <a href="?filter=<?= $filter ?>&page=<?= $i ?>" class="status-pill <?= $i==$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>