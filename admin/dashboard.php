<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Statistik
$stats = [];
$stats['total_buku']     = $db->query("SELECT COUNT(*) c FROM buku")->fetch_assoc()['c'];
$stats['total_anggota']  = $db->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
$stats['dipinjam']       = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='dipinjam'")->fetch_assoc()['c'];
$stats['menunggu']       = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='menunggu'")->fetch_assoc()['c'];
$stats['terlambat']      = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='terlambat'")->fetch_assoc()['c'];
$stats['dikembalikan']   = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='dikembalikan'")->fetch_assoc()['c'];

// Peminjaman terbaru
$recent_loans = $db->query("
    SELECT p.*, u.nama as nama_user, b.judul as judul_buku, b.pengarang
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    ORDER BY p.created_at DESC
    LIMIT 8
");

// Permintaan pending
$pending = $db->query("
    SELECT p.*, u.nama as nama_user, b.judul as judul_buku
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    WHERE p.status = 'menunggu'
    ORDER BY p.created_at ASC
");

// Buku populer
$popular = $db->query("
    SELECT b.judul, b.pengarang, COUNT(p.id) as total_pinjam, b.stok_tersedia
    FROM buku b
    LEFT JOIN peminjaman p ON b.id = p.buku_id
    GROUP BY b.id
    ORDER BY total_pinjam DESC
    LIMIT 5
");

// Update status terlambat otomatis
$db->query("UPDATE peminjaman SET status='terlambat' 
    WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE()");

$page_title = 'Dashboard Admin';
$base = '../';
include '../includes/header.php';
?>

<style>
    /* MANGA SYSTEM OVERRIDE */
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
        background-size: 12px 12px; /* Screentone effect */
        font-family: 'DM Sans', sans-serif;
    }

    /* Decorative Speed Lines & SFX */
    .sfx {
        position: fixed;
        font-family: 'Playfair Display', serif;
        font-weight: 900;
        font-style: italic;
        color: var(--m-ink);
        opacity: 0.08;
        z-index: -1;
        text-transform: uppercase;
        pointer-events: none;
    }

    /* Stats Grid ala Manga Panels */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        padding: 20px;
        box-shadow: 10px 10px 0px var(--m-ink);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: 0.1s;
    }

    .stat-card:hover { transform: translate(-3px, -3px); box-shadow: 13px 13px 0px var(--m-ink); }
    
    .stat-icon { font-size: 2.5rem; filter: drop-shadow(3px 3px 0 var(--m-ink)); }
    .stat-label { font-weight: 900; text-transform: uppercase; font-size: 0.75rem; color: #555; }
    .stat-value { font-size: 2.2rem; font-weight: 900; line-height: 1; }

    /* Layout Panels */
    .manga-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }

    @media (max-width: 768px) { .manga-row { grid-template-columns: 1fr; } }

    /* Card & Tables */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 12px 12px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
        overflow: hidden;
    }

    .card-header {
        background: var(--m-ink);
        color: var(--m-paper);
        padding: 12px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: var(--border-bold) solid var(--m-ink);
    }

    .card-title { font-weight: 900; text-transform: uppercase; font-style: italic; letter-spacing: 1px; }

    table { width: 100%; border-collapse: collapse; }
    th { 
        background: var(--m-yellow); 
        color: var(--m-ink); 
        text-transform: uppercase; 
        font-weight: 900; 
        padding: 12px;
        border-bottom: var(--border-bold) solid var(--m-ink);
    }
    td { padding: 12px; border-bottom: 2px solid var(--m-ink); font-weight: 600; }

    /* Badges & Buttons */
    .btn {
        border-radius: 0 !important;
        border: 2px solid var(--m-ink) !important;
        font-weight: 900 !important;
        text-transform: uppercase;
        box-shadow: 4px 4px 0px var(--m-ink);
        transition: 0.1s;
    }
    .btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0px var(--m-ink); }
    
    .btn-success { background: #55efc4 !important; color: var(--m-ink) !important; }
    .btn-danger { background: #ff7675 !important; color: var(--m-paper) !important; }

    .badge {
        border-radius: 0;
        border: 2px solid var(--m-ink);
        padding: 4px 8px;
        font-weight: 900;
        text-transform: uppercase;
    }
    .badge-dipinjam { background: var(--m-yellow); color: var(--m-ink); }
</style>

<div class="sfx" style="top:10%; left:2%; font-size: 8rem;">ドンッ!!</div>
<div class="sfx" style="bottom:10%; right:2%; font-size: 6rem;">ゴゴゴ</div>

<div class="stats-grid">
    <div class="stat-card" style="border-color: #0984e3;">
        <div class="stat-icon">📚</div>
        <div>
            <div class="stat-label">Total Buku</div>
            <div class="stat-value"><?= number_format($stats['total_buku']) ?></div>
        </div>
    </div>
    <div class="stat-card" style="border-color: #00b894;">
        <div class="stat-icon">👥</div>
        <div>
            <div class="stat-label">Anggota</div>
            <div class="stat-value"><?= number_format($stats['total_anggota']) ?></div>
        </div>
    </div>
    <div class="stat-card" style="border-color: var(--m-yellow);">
        <div class="stat-icon">📖</div>
        <div>
            <div class="stat-label">Dipinjam</div>
            <div class="stat-value"><?= number_format($stats['dipinjam']) ?></div>
        </div>
    </div>
    <div class="stat-card" style="border-color: var(--m-accent);">
        <div class="stat-icon">⚠️</div>
        <div>
            <div class="stat-label">Terlambat</div>
            <div class="stat-value"><?= number_format($stats['terlambat']) ?></div>
        </div>
    </div>
</div>

<div class="manga-row">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">⏳ Pending Request</h3>
            <a href="peminjaman.php?filter=menunggu" class="btn btn-sm btn-secondary">ALL</a>
        </div>
        <?php if ($pending->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Member</th><th>Book</th><th>Action</th></tr></thead>
                <tbody>
                <?php while ($row = $pending->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['nama_user']) ?></strong></td>
                    <td><?= htmlspecialchars($row['judul_buku']) ?></td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <a href="peminjaman.php?approve=<?= $row['id'] ?>&token=<?= md5($row['id'].$_SESSION['user_id']) ?>"
                               class="btn btn-sm btn-success">✓</a>
                            <a href="peminjaman.php?reject=<?= $row['id'] ?>&token=<?= md5($row['id'].$_SESSION['user_id']) ?>"
                               class="btn btn-sm btn-danger">✗</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding:40px; text-align:center; font-weight:900;">ALL CLEAR! ✅</div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🔥 Top Rankings</h3>
            <a href="buku.php" class="btn btn-sm btn-secondary">LIST</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Rank</th><th>Book Title</th><th>Stats</th></tr></thead>
                <tbody>
                <?php $i = 1; while ($row = $popular->fetch_assoc()): ?>
                <tr>
                    <td style="text-align:center; font-size:1.5rem;">#<?= $i++ ?></td>
                    <td>
                        <div style="font-weight:900;"><?= htmlspecialchars($row['judul']) ?></div>
                        <div style="font-size:.7rem; opacity:0.7;"><?= htmlspecialchars($row['pengarang']) ?></div>
                    </td>
                    <td><span class="badge badge-dipinjam"><?= $row['total_pinjam'] ?> PIN</span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">📋 Recent Mission Log</h3>
        <a href="peminjaman.php" class="btn btn-sm btn-secondary">VIEW ALL LOGS</a>
    </div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>ID</th><th>Member</th><th>Book</th><th>Return Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php while ($row = $recent_loans->fetch_assoc()): ?>
            <tr>
                <td><small>#<?= $row['kode_pinjam'] ?></small></td>
                <td><strong><?= htmlspecialchars($row['nama_user']) ?></strong></td>
                <td><?= htmlspecialchars($row['judul_buku']) ?></td>
                <td><?= date('d/m/Y', strtotime($row['tanggal_kembali_rencana'])) ?></td>
                <td>
                    <?php 
                        $statusClass = [
                            'dipinjam' => 'background:#feca57; color:#000',
                            'menunggu' => 'background:#48dbfb; color:#000',
                            'terlambat' => 'background:#ff6b6b; color:#fff',
                            'dikembalikan' => 'background:#1dd1a1; color:#fff'
                        ];
                        $style = $statusClass[$row['status']] ?? '';
                    ?>
                    <span class="badge" style="<?= $style ?>"><?= strtoupper($row['status']) ?></span>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>