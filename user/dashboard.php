<?php
require_once '../includes/auth.php';
requireUser();
$db = getDB();
$uid = (int)$_SESSION['user_id'];

// Update terlambat
$db->query("UPDATE peminjaman SET status='terlambat' WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE() AND user_id=$uid");

$stats = [
    'dipinjam'     => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid AND status='dipinjam'")->fetch_assoc()['c'],
    'menunggu'     => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid AND status='menunggu'")->fetch_assoc()['c'],
    'terlambat'    => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid AND status='terlambat'")->fetch_assoc()['c'],
    'total_pinjam' => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid")->fetch_assoc()['c'],
];

// Pinjaman aktif
$aktif = $db->query("SELECT p.*, b.judul, b.pengarang, b.lokasi_rak FROM peminjaman p JOIN buku b ON p.buku_id=b.id WHERE p.user_id=$uid AND p.status IN ('dipinjam','terlambat','menunggu') ORDER BY p.created_at DESC");

// Buku baru (katalog)
$buku_baru = $db->query("SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.kategori_id=k.id ORDER BY b.created_at DESC LIMIT 6");

$page_title = 'Beranda';
$base = '../';
include '../includes/header.php';
?>

<style>
    /* Stats Grid Layout */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: #fff;
        padding: 20px;
        border: 3px solid #1a1a1a;
        box-shadow: 6px 6px 0px #1a1a1a;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        font-size: 2rem;
        background: #f0f0f0;
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #1a1a1a;
    }

    .stat-label {
        font-size: 0.8rem;
        font-weight: 900;
        text-transform: uppercase;
        color: #666;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 900;
        color: #1a1a1a;
    }

    /* Warna variasi untuk stat card */
    .blue { border-color: #3498db; box-shadow: 6px 6px 0px #3498db; }
    .orange { border-color: #f39c12; box-shadow: 6px 6px 0px #f39c12; }
    .red { border-color: #e74c3c; box-shadow: 6px 6px 0px #e74c3c; }
    .green { border-color: #2ecc71; box-shadow: 6px 6px 0px #2ecc71; }

    /* Layout Utama */
    .main-grid {
        display: grid;
        grid-template-columns: 3fr 2fr;
        gap: 24px;
    }

    @media (max-width: 992px) {
        .main-grid { grid-template-columns: 1fr; }
    }

    .card {
        background: #fff;
        border: 3px solid #1a1a1a;
        padding: 20px;
        box-shadow: 8px 8px 0px #eee;
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid #1a1a1a;
        margin-bottom: 15px;
        padding-bottom: 10px;
    }

    .card-title {
        font-weight: 900;
        text-transform: uppercase;
        margin: 0;
        font-size: 1.1rem;
    }

    .badge {
        padding: 4px 8px;
        font-size: 0.7rem;
        font-weight: 900;
        text-transform: uppercase;
        border: 1px solid #1a1a1a;
    }
    .badge-dipinjam { background: #3498db; color: white; }
    .badge-menunggu { background: #f39c12; color: white; }
    .badge-terlambat { background: #e74c3c; color: white; }
</style>

<div style="background:#1a1a1a; border: 4px solid #1a1a1a; padding:30px; margin-bottom:24px; color:#fff; position:relative; box-shadow: 10px 10px 0px var(--m-yellow, #feca57);">
    <div style="position:absolute; right:20px; top:10px; font-size:6rem; opacity:.2">📚</div>
    <h2 style="font-weight:900; text-transform:uppercase; margin:0; font-size:2rem;">Halo, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</h2>
    <p style="opacity:.8; margin: 10px 0 20px 0;">Sistem LibraryKu siap melayani hobi membacamu hari ini.</p>
    <a href="katalog.php" class="btn btn-gold" style="text-decoration:none; padding:10px 20px; display:inline-block; font-weight:900;">JELAJAHI KATALOG →</a>
</div>

<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon">📖</div><div><div class="stat-label">Sedang Dipinjam</div><div class="stat-value"><?= $stats['dipinjam'] ?></div></div></div>
    <div class="stat-card orange"><div class="stat-icon">⏳</div><div><div class="stat-label">Menunggu</div><div class="stat-value"><?= $stats['menunggu'] ?></div></div></div>
    <div class="stat-card red"><div class="stat-icon">⚠️</div><div><div class="stat-label">Terlambat</div><div class="stat-value"><?= $stats['terlambat'] ?></div></div></div>
    <div class="stat-card green"><div class="stat-icon">📚</div><div><div class="stat-label">Total Riwayat</div><div class="stat-value"><?= $stats['total_pinjam'] ?></div></div></div>
</div>

<?php if ($stats['terlambat'] > 0): ?>
<div style="background:#ff4757; color:white; padding:15px; border:3px solid #1a1a1a; margin-bottom:20px; font-weight:bold;">
    ⚠️ PERHATIAN: Kamu punya <?= $stats['terlambat'] ?> buku yang terlambat dikembalikan! Segera kembalikan ke perpustakaan.
</div>
<?php endif; ?>

<div class="main-grid">

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📋 Pinjaman Aktif</h3>
            <a href="peminjaman.php" class="btn btn-sm btn-secondary" style="font-size:0.7rem; text-decoration:none; border:2px solid #1a1a1a; padding:2px 8px; color:#1a1a1a;">Lihat Semua</a>
        </div>
        <?php if ($aktif->num_rows > 0): ?>
            <?php while ($row = $aktif->fetch_assoc()): 
                $denda = in_array($row['status'],['dipinjam','terlambat']) ? hitungDenda($row['tanggal_kembali_rencana']) : 0;
            ?>
            <div style="display:flex; gap:15px; padding:15px 0; border-bottom:2px dashed #eee;">
                <div style="font-size:1.5rem;">📘</div>
                <div style="flex:1">
                    <div style="font-weight:900; text-transform:uppercase; font-size:0.9rem;"><?= htmlspecialchars($row['judul']) ?></div>
                    <div style="font-size:0.75rem; color:#777;">Oleh: <?= htmlspecialchars($row['pengarang']) ?></div>
                    <div style="margin-top:8px;">
                        <span class="badge badge-<?= $row['status'] ?>"><?= $row['status'] ?></span>
                        <small style="margin-left:10px; font-weight:bold; color:#555;">📅 Kembali: <?= date('d M Y', strtotime($row['tanggal_kembali_rencana'])) ?></small>
                    </div>
                </div>
                <?php if($denda > 0): ?>
                    <div style="color:#ff4757; font-weight:900; font-size:0.8rem;">Denda: Rp<?= number_format($denda) ?></div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align:center; padding:30px; opacity:0.5;">
                <p>Belum ada pinjaman aktif. Yuk mulai membaca!</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">✨ Buku Terbaru</h3>
            <a href="katalog.php" class="btn btn-sm btn-secondary" style="font-size:0.7rem; text-decoration:none; border:2px solid #1a1a1a; padding:2px 8px; color:#1a1a1a;">Semua</a>
        </div>
        <?php while ($row = $buku_baru->fetch_assoc()): ?>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid #eee;">
            <div>
                <div style="font-weight:700; font-size:0.85rem;"><?= htmlspecialchars($row['judul']) ?></div>
                <div style="font-size:0.7rem; color:#888;"><?= htmlspecialchars($row['pengarang']) ?></div>
            </div>
            <?php if ($row['stok_tersedia'] > 0): ?>
                <a href="katalog.php?pinjam=<?= $row['id'] ?>" class="btn btn-sm btn-gold" style="padding:4px 10px; font-size:0.7rem; text-decoration:none; color:#1a1a1a; border:2px solid #1a1a1a; background:#feca57;">PINJAM</a>
            <?php else: ?>
                <span style="font-size:0.7rem; color:#ff4757; font-weight:900;">KOSONG</span>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>