<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

$bulan = (int)($_GET['bulan'] ?? date('m'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$bulan_str = sprintf('%04d-%02d', $tahun, $bulan);

// Statistik bulan ini
$stats_bulan = [
    'total_pinjam' => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE DATE_FORMAT(tanggal_pinjam,'%Y-%m')='$bulan_str'")->fetch_assoc()['c'],
    'dikembalikan' => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='dikembalikan' AND DATE_FORMAT(tanggal_kembali_aktual,'%Y-%m')='$bulan_str'")->fetch_assoc()['c'],
    'terlambat'    => $db->query("SELECT COUNT(*) c FROM peminjaman WHERE status='terlambat'")->fetch_assoc()['c'],
    'total_denda'  => $db->query("SELECT COALESCE(SUM(denda),0) c FROM peminjaman WHERE status='dikembalikan' AND DATE_FORMAT(tanggal_kembali_aktual,'%Y-%m')='$bulan_str'")->fetch_assoc()['c'],
    'anggota_baru' => $db->query("SELECT COUNT(*) c FROM users WHERE role='user' AND DATE_FORMAT(created_at,'%Y-%m')='$bulan_str'")->fetch_assoc()['c'],
];

// Buku terpopuler bulan ini
$top_buku = $db->query("SELECT b.judul, b.pengarang, COUNT(p.id) as total
    FROM peminjaman p JOIN buku b ON p.buku_id=b.id
    WHERE DATE_FORMAT(p.tanggal_pinjam,'%Y-%m')='$bulan_str'
    GROUP BY b.id ORDER BY total DESC LIMIT 10");

// Anggota teraktif
$top_user = $db->query("SELECT u.nama, u.email, COUNT(p.id) as total
    FROM peminjaman p JOIN users u ON p.user_id=u.id
    WHERE DATE_FORMAT(p.tanggal_pinjam,'%Y-%m')='$bulan_str'
    GROUP BY u.id ORDER BY total DESC LIMIT 10");

// Rekap per kategori
$per_kategori = $db->query("SELECT k.nama_kategori, COUNT(p.id) as total
    FROM peminjaman p JOIN buku b ON p.buku_id=b.id
    LEFT JOIN kategori k ON b.kategori_id=k.id
    WHERE DATE_FORMAT(p.tanggal_pinjam,'%Y-%m')='$bulan_str'
    GROUP BY k.id ORDER BY total DESC");

$nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$page_title = 'Laporan';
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
        --m-green: #1dd1a1;
        --border-bold: 4px;
    }

    body {
        background-color: var(--m-paper);
        background-image: radial-gradient(var(--m-ink) 0.6px, transparent 0.6px);
        background-size: 10px 10px;
    }

    /* Manga Stats Cards */
    .manga-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .m-stat-card {
        background: white;
        border: var(--border-bold) solid var(--m-ink);
        padding: 15px;
        position: relative;
        box-shadow: 6px 6px 0px var(--m-ink);
        transition: transform 0.1s;
    }

    .m-stat-card:hover { transform: translate(-2px, -2px); box-shadow: 8px 8px 0px var(--m-ink); }

    .m-stat-value { font-size: 2rem; font-weight: 900; line-height: 1; margin: 5px 0; }
    .m-stat-label { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: #555; }
    
    /* Manga Tables */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
        overflow: hidden;
    }

    .card-header {
        background: var(--m-ink);
        color: white;
        padding: 12px 20px;
        border-bottom: var(--border-bold) solid var(--m-ink);
    }

    .card-title { font-weight: 900; text-transform: uppercase; font-style: italic; font-size: 1.1rem; margin: 0; }

    table { width: 100%; border-collapse: collapse; }
    th { background: #f0f0f0; padding: 12px; font-weight: 900; text-transform: uppercase; text-align: left; border-bottom: 3px solid var(--m-ink); }
    td { padding: 12px; border-bottom: 2px solid #eee; font-weight: 700; }

    .rank-num { font-size: 1.2rem; font-weight: 900; font-style: italic; color: var(--m-accent); }

    .badge-manga {
        background: var(--m-yellow);
        border: 2px solid var(--m-ink);
        padding: 2px 8px;
        font-weight: 900;
        display: inline-block;
    }

    .form-control-m {
        border: 3px solid var(--m-ink);
        padding: 8px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .btn-m {
        background: var(--m-yellow);
        border: 3px solid var(--m-ink);
        padding: 8px 20px;
        font-weight: 900;
        text-transform: uppercase;
        box-shadow: 4px 4px 0px var(--m-ink);
        cursor: pointer;
    }
</style>

<div class="card" style="padding:20px; margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap">
        <div>
            <label style="display:block; font-weight:900; font-size:0.7rem; text-transform:uppercase;">Month</label>
            <select name="bulan" class="form-control-m">
                <?php for ($i=1;$i<=12;$i++): ?>
                <option value="<?= $i ?>" <?= $bulan==$i?'selected':'' ?>><?= strtoupper($nama_bulan[$i]) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label style="display:block; font-weight:900; font-size:0.7rem; text-transform:uppercase;">Year</label>
            <select name="tahun" class="form-control-m">
                <?php for ($y=date('Y'); $y>=2020; $y--): ?>
                <option value="<?= $y ?>" <?= $tahun==$y?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="btn-m">VIEW REPORT</button>
    </form>
</div>

<div style="border-left: 10px solid var(--m-ink); padding-left: 15px; margin-bottom: 25px;">
    <h2 style="font-weight:900; text-transform:uppercase; font-style:italic; margin:0">Data Intelligence Report</h2>
    <p style="font-weight:700; margin:0; opacity:0.6"><?= strtoupper($nama_bulan[$bulan]) ?> <?= $tahun ?></p>
</div>

<div class="manga-stats">
    <div class="m-stat-card" style="border-color: var(--m-blue)">
        <div class="m-stat-label">Total Missions</div>
        <div class="m-stat-value"><?= $stats_bulan['total_pinjam'] ?></div>
        <div style="font-size:0.6rem; font-weight:900; color:var(--m-blue)">TOTAL LOANS</div>
    </div>
    <div class="m-stat-card" style="border-color: var(--m-green)">
        <div class="m-stat-label">Success</div>
        <div class="m-stat-value"><?= $stats_bulan['dikembalikan'] ?></div>
        <div style="font-size:0.6rem; font-weight:900; color:var(--m-green)">RETURNED</div>
    </div>
    <div class="m-stat-card" style="border-color: var(--m-accent)">
        <div class="m-stat-label">Critical</div>
        <div class="m-stat-value"><?= $stats_bulan['terlambat'] ?></div>
        <div style="font-size:0.6rem; font-weight:900; color:var(--m-accent)">OVERDUE</div>
    </div>
    <div class="m-stat-card" style="border-color: var(--m-yellow)">
        <div class="m-stat-label">Bounty</div>
        <div class="m-stat-value" style="font-size: 1.4rem; padding: 6px 0;"><?= formatRupiah($stats_bulan['total_denda']) ?></div>
        <div style="font-size:0.6rem; font-weight:900; color:#b08d00;">TOTAL FINES</div>
    </div>
    <div class="m-stat-card">
        <div class="m-stat-label">New Ally</div>
        <div class="m-stat-value"><?= $stats_bulan['anggota_baru'] ?></div>
        <div style="font-size:0.6rem; font-weight:900;">NEW MEMBERS</div>
    </div>
</div>

<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap:30px">
    <div class="card">
        <div class="card-header"><h3 class="card-title">🔥 Most Wanted Manga</h3></div>
        <?php if ($top_buku->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead><tr><th style="width:40px">#</th><th>Manga Title</th><th>Hits</th></tr></thead>
                <tbody>
                <?php $i=1; while ($row=$top_buku->fetch_assoc()): ?>
                <tr>
                    <td class="rank-num"><?= $i++ ?></td>
                    <td>
                        <div style="text-transform:uppercase; font-size:0.9rem;"><?= htmlspecialchars($row['judul']) ?></div>
                        <div style="font-size:0.7rem; font-weight:400; font-style:italic">By: <?= htmlspecialchars($row['pengarang']) ?></div>
                    </td>
                    <td><span class="badge-manga"><?= $row['total'] ?>x</span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?><div style="padding:40px; text-align:center; font-weight:900;">NO DATA RECORDED</div><?php endif; ?>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">🌟 Top Active Members</h3></div>
            <?php if ($top_user->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead><tr><th style="width:40px">#</th><th>Member</th><th>Activity</th></tr></thead>
                    <tbody>
                    <?php $i=1; while ($row=$top_user->fetch_assoc()): ?>
                    <tr>
                        <td class="rank-num"><?= $i++ ?></td>
                        <td>
                            <div style="text-transform:uppercase; font-size:0.9rem;"><?= htmlspecialchars($row['nama']) ?></div>
                            <div style="font-size:0.65rem; opacity:0.6; font-weight:400;"><?= htmlspecialchars($row['email']) ?></div>
                        </td>
                        <td><span class="badge-manga"><?= $row['total'] ?>x</span></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?><div style="padding:40px; text-align:center; font-weight:900;">NO DATA RECORDED</div><?php endif; ?>
        </div>

        <div class="card" style="padding-bottom: 10px;">
            <div class="card-header"><h3 class="card-title">📊 Category Distribution</h3></div>
            <div style="padding: 15px;">
                <?php if ($per_kategori->num_rows > 0): ?>
                <?php while ($row=$per_kategori->fetch_assoc()): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:2px dashed #ddd">
                    <span style="font-weight:900; text-transform:uppercase; font-size:0.8rem;"><?= htmlspecialchars($row['nama_kategori']??'UNCATEGORIZED') ?></span>
                    <span class="badge-manga" style="background:var(--m-ink); color:white;"><?= $row['total'] ?></span>
                </div>
                <?php endwhile; ?>
                <?php else: ?><p style="text-align:center; font-weight:900; padding:20px;">NO DATA</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>