<?php
// includes/header.php
$base = $base ?? '../';
$notif_count = countUnreadNotif();
$user = getCurrentUser();
$is_admin = isAdmin();
$nav_items = $is_admin ? [
    ['icon' => '📊', 'label' => 'Dashboard',    'href' => 'dashboard.php'],
    ['icon' => '📚', 'label' => 'Kelola Buku',  'href' => 'buku.php'],
    ['icon' => '📋', 'label' => 'Peminjaman',   'href' => 'peminjaman.php'],
    ['icon' => '👥', 'label' => 'Anggota',      'href' => 'anggota.php'],
    ['icon' => '🏷️', 'label' => 'Kategori',    'href' => 'kategori.php'],
    ['icon' => '📈', 'label' => 'Laporan',      'href' => 'laporan.php'],
] : [
    ['icon' => '🏠', 'label' => 'Beranda',      'href' => 'dashboard.php'],
    ['icon' => '📚', 'label' => 'Katalog Buku', 'href' => 'katalog.php'],
    ['icon' => '📋', 'label' => 'Pinjaman Saya','href' => 'peminjaman.php'],
    ['icon' => '🔔', 'label' => 'Notifikasi',   'href' => 'notifikasi.php'],
    ['icon' => '👤', 'label' => 'Profil',       'href' => 'profil.php'],
];
$current_file = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ($page_title ?? 'Halaman') . ' — ' . APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@1,900&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --m-ink: #1a1a1a;
            --m-paper: #ffffff;
            --m-accent: #ff4757;
            --m-yellow: #feca57;
            --m-blue: #54a0ff;
            --sidebar-w: 260px;
            --header-h: 70px;
            --border-bold: 4px;
            --shadow-manga: 8px 8px 0px var(--m-ink);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--m-paper);
            background-image: radial-gradient(var(--m-ink) 0.6px, transparent 0.6px);
            background-size: 15px 15px; /* Tekstur Dot Comic */
            color: var(--m-ink);
            min-height: 100vh;
            display: flex;
        }

        /* ===== SIDEBAR MANGA STYLE ===== */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--m-paper);
            border-right: var(--border-bold) solid var(--m-ink);
            min-height: 100vh;
            position: fixed;
            left: 0; top: 0;
            display: flex; flex-direction: column;
            z-index: 100;
        }

        .sidebar-logo {
            padding: 25px 20px;
            background: var(--m-ink);
            color: #fff;
            clip-path: polygon(0 0, 100% 0, 100% 85%, 0% 100%); /* Efek miring panel komik */
            margin-bottom: 20px;
        }

        .sidebar-logo h1 {
            font-family: 'Montserrat', sans-serif;
            font-style: italic;
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: -1px;
        }

        .role-badge {
            background: var(--m-yellow);
            color: var(--m-ink);
            padding: 2px 8px;
            font-weight: 900;
            font-size: 0.6rem;
            display: inline-block;
            border: 2px solid var(--m-ink);
            margin-top: 5px;
        }

        .sidebar-nav { flex: 1; padding: 10px 15px; }

        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 15px;
            color: var(--m-ink);
            text-decoration: none;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.85rem;
            margin-bottom: 8px;
            border: 3px solid transparent;
            transition: 0.1s;
        }

        .nav-item:hover {
            transform: translate(-3px, -3px);
            border: 3px solid var(--m-ink);
            box-shadow: 4px 4px 0px var(--m-ink);
            background: var(--m-paper);
        }

        .nav-item.active {
            background: var(--m-ink);
            color: #fff;
            transform: translate(-3px, -3px);
            box-shadow: 4px 4px 0px var(--m-yellow);
        }

        .nav-icon { font-size: 1.2rem; }

        .sidebar-footer {
            padding: 20px;
            border-top: var(--border-bold) solid var(--m-ink);
        }

        .user-card {
            display: flex; align-items: center; gap: 10px;
            padding: 10px;
            background: #fff;
            border: 3px solid var(--m-ink);
            text-decoration: none;
            color: var(--m-ink);
            box-shadow: 4px 4px 0 var(--m-ink);
        }

        .user-avatar {
            width: 40px; height: 40px;
            background: var(--m-accent);
            border: 3px solid var(--m-ink);
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; color: #fff;
        }

        .logout-btn {
            display: block; text-align: center;
            background: var(--m-ink); color: #fff;
            padding: 10px; margin-top: 15px;
            text-decoration: none; font-weight: 900;
            text-transform: uppercase; font-size: 0.8rem;
        }

        /* ===== MAIN CONTENT AREA ===== */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex; flex-direction: column;
        }

        .topbar {
            height: var(--header-h);
            background: var(--m-paper);
            border-bottom: var(--border-bold) solid var(--m-ink);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 30px;
            position: sticky; top: 0; z-index: 50;
        }

        .page-title {
            font-family: 'Montserrat', sans-serif;
            font-style: italic; font-weight: 900;
            text-transform: uppercase; font-size: 1.5rem;
            letter-spacing: -1px;
            color: var(--m-ink);
            position: relative;
        }

        /* Manga Alert / Flash Message */
        .alert {
            padding: 15px 20px;
            border: var(--border-bold) solid var(--m-ink);
            background: #fff;
            font-weight: 800;
            box-shadow: var(--shadow-manga);
            margin-bottom: 30px;
            text-transform: uppercase;
        }
        .alert-success { background: var(--m-yellow); }
        .alert-danger { background: var(--m-accent); color: #fff; }

        /* Card / Panel Komik */
        .card {
            background: #fff;
            border: var(--border-bold) solid var(--m-ink);
            padding: 25px;
            box-shadow: var(--shadow-manga);
            margin-bottom: 30px;
            border-radius: 0;
        }

        .card-header {
            border-bottom: var(--border-bold) solid var(--m-ink);
            margin-bottom: 20px; padding-bottom: 10px;
        }

        .card-title {
            font-family: 'Montserrat', sans-serif;
            text-transform: uppercase; font-style: italic; font-weight: 900;
        }

        /* Table Manga Style */
        th {
            background: var(--m-ink);
            color: #fff;
            padding: 12px;
            text-transform: uppercase;
            font-weight: 900;
            border: 2px solid var(--m-ink);
        }
        td {
            border: 2px solid var(--m-ink);
            padding: 12px;
            font-weight: 700;
        }

        /* Button Manga Style */
        .btn {
            border-radius: 0;
            border: 3px solid var(--m-ink);
            font-weight: 900;
            text-transform: uppercase;
            padding: 10px 20px;
            box-shadow: 4px 4px 0 var(--m-ink);
            cursor: pointer;
            transition: 0.1s;
        }
        .btn:hover {
            transform: translate(2px, 2px);
            box-shadow: 2px 2px 0 var(--m-ink);
        }
        .btn-primary { background: var(--m-ink); color: #fff; }
        .btn-gold { background: var(--m-yellow); }

        /* Badge Manga Style */
        .badge {
            border: 2px solid var(--m-ink);
            border-radius: 0;
            padding: 4px 10px;
            font-weight: 900;
        }

        .content { padding: 40px; }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: 0.3s; }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; }
            .topbar { padding: 0 15px; }
        }
    </style>
</head>
<body>
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <h1><?= APP_NAME ?></h1>
        <div class="role-badge"><?= $is_admin ? 'ADMIN OPS' : 'MEMBER' ?></div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($nav_items as $item): 
            $is_active = basename($_SERVER['PHP_SELF']) === $item['href'];
        ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= $is_active ? 'active' : '' ?>">
            <span class="nav-icon"><?= $item['icon'] ?></span>
            <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="profil.php" class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($user['nama'], 0, 1)) ?></div>
            <div class="user-info">
                <div style="font-weight:900; font-size:0.8rem"><?= htmlspecialchars($user['nama']) ?></div>
            </div>
        </a>
        <a href="<?= $base ?>logout.php" class="logout-btn" onclick="return confirm('LOGOUT FROM SYSTEM?')">
            EXIT SYSTEM
        </a>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <div style="display:flex;align-items:center;gap:14px">
            <button class="btn btn-sm" style="padding:5px 10px" onclick="toggleSidebar()">☰</button>
            <span class="page-title"><?= $page_title ?? 'STATUS' ?></span>
        </div>
        <div class="topbar-right">
            <a href="notifikasi.php" style="text-decoration:none; position:relative; font-size:1.5rem">
                🔔
                <?php if ($notif_count > 0): ?>
                    <span style="position:absolute; top:-5px; right:-5px; background:var(--m-accent); border:2px solid var(--m-ink); color:white; font-size:0.6rem; padding:2px 5px; font-weight:900">
                        <?= $notif_count ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </header>
    <div class="content">
        <?php showFlash(); ?>