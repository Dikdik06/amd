<?php
require_once 'includes/auth.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$error = '';
$success = '';
$tab = $_GET['tab'] ?? 'login';

// Handle Login
if ($_POST['action'] ?? '' === 'login') {
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'aktif'");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['foto'] = $user['foto'];
            header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            exit;
        } else {
            $error = 'Email atau password salah, atau akun tidak aktif.';
        }
    }
}

// Handle Register
if ($_POST['action'] ?? '' === 'register') {
    $nama = clean($_POST['nama'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $no_hp = clean($_POST['no_hp'] ?? '');

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi.';
        $tab = 'register';
    } elseif ($password !== $konfirmasi) {
        $error = 'Password dan konfirmasi tidak cocok.';
        $tab = 'register';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
        $tab = 'register';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email sudah terdaftar.';
            $tab = 'register';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->bind_param('ssss', $nama, $email, $hash, $no_hp);
            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login.';
                $tab = 'login';
            } else {
                $error = 'Gagal mendaftar. Coba lagi.';
                $tab = 'register';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
   <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        
        :root {
            --ink: #1a1a1a;
            --paper: #ffffff;
            --gray-panel: #f0f0f0;
            --accent: #ff4757; /* Sedikit aksen merah Shonen */
            --border-thick: 4px;
        }

        body {
            min-height: 100vh;
            background-color: var(--paper);
            /* Efek Halftone/Screentone khas komik */
            background-image: radial-gradient(var(--ink) 0.8px, transparent 0.8px);
            background-size: 12px 12px;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Speed lines background effect */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: repeating-conic-gradient(from 0deg at 50% 50%, 
                transparent 0% 1%, rgba(0,0,0,0.03) 1% 2%);
            pointer-events: none;
        }

        .deco {
            position: fixed;
            font-size: 6rem;
            font-weight: 900;
            color: var(--ink);
            opacity: 0.1;
            font-family: 'Playfair Display', serif;
            font-style: italic;
            pointer-events: none;
            text-transform: uppercase;
        }
        .deco-1 { top: 5%; left: 2%; transform: rotate(-15deg); }
        .deco-2 { bottom: 5%; right: 2%; transform: rotate(10deg); }

        .container {
            width: 100%;
            max-width: 460px;
            padding: 20px;
            z-index: 10;
        }

        .logo {
            text-align: center;
            margin-bottom: 40px;
            transform: rotate(-3deg); /* Efek panel dinamis */
        }

        .logo h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            font-weight: 900;
            color: var(--paper);
            text-transform: uppercase;
            letter-spacing: -2px;
            /* Efek outline tebal ala judul Manga */
            -webkit-text-stroke: var(--border-thick) var(--ink);
            text-shadow: 6px 6px 0px var(--ink);
        }

        .logo p {
            background: var(--ink);
            color: var(--paper);
            display: inline-block;
            padding: 2px 12px;
            font-weight: 700;
            margin-top: 10px;
            transform: skewX(-15deg);
        }

        /* Card bergaya Panel Manga */
        .card {
            background: var(--paper);
            border: var(--border-thick) solid var(--ink);
            box-shadow: 15px 15px 0px var(--ink); /* Hard shadow */
            position: relative;
        }

        .tabs {
            display: flex;
            background: var(--ink);
            gap: 2px;
        }

        .tab-btn {
            flex: 1;
            padding: 15px;
            background: var(--ink);
            border: none;
            color: var(--paper);
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.2s;
        }

        .tab-btn.active {
            background: var(--paper);
            color: var(--ink);
        }

        .tab-content { display: none; padding: 30px; }
        .tab-content.active { display: block; }

        .alert {
            border: 2px solid var(--ink);
            padding: 12px;
            font-weight: 700;
            margin-bottom: 20px;
            box-shadow: 4px 4px 0px var(--ink);
        }
        .alert-danger { background: #ff7675; color: #fff; }
        .alert-success { background: #55efc4; color: #1a1a1a; }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 900;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-size: 0.8rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 3px solid var(--ink);
            font-family: inherit;
            font-weight: 700;
            outline: none;
            background: #fafafa;
        }

        .form-group input:focus {
            background: #fff;
            box-shadow: 5px 5px 0px var(--accent);
        }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        .btn-primary {
            width: 100%;
            padding: 16px;
            background: var(--ink);
            color: var(--paper);
            border: none;
            font-weight: 900;
            font-size: 1.2rem;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 6px 6px 0px var(--accent);
            transition: 0.1s;
        }

        .btn-primary:active {
            transform: translate(3px, 3px);
            box-shadow: 3px 3px 0px var(--accent);
        }

        .demo-info {
            margin-top: 25px;
            border-top: 3px dashed var(--ink);
            padding-top: 15px;
        }

        .demo-item {
            border: 2px solid var(--ink);
            padding: 8px;
            margin-top: 8px;
            background: var(--gray-panel);
            font-family: monospace;
            font-size: 0.75rem;
        }

        .badge-admin { color: var(--accent); font-weight: 900; }
    </style>
</head>
<body>
<div class="deco deco-1">ドン!</div> <div class="deco deco-2">読書</div> <div class="container">
    <div class="logo">
        <h1>Dikdik</h1>
        <p>MANGA EDITION VOL. 1</p>
    </div>

    <div class="card">
        <div class="tabs">
            <button class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login', event)">Log In</button>
            <button class="tab-btn <?= $tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register', event)">Sign Up</button>
        </div>

        <div class="tab-content <?= $tab === 'login' ? 'active' : '' ?>" id="tab-login">
            <?php if ($error && $tab === 'login'): ?>
                <div class="alert alert-danger">!! <?= $error ?> !!</div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">SUCCESS! <?= $success ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>User Email</label>
                    <input type="email" name="email" placeholder="email@manga.com" required
                           value="<?= clean($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Security Key</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-primary">Enter Now →</button>
            </form>

            <div class="demo-info">
                <strong>[ DEMO ACCESS ]</strong>
                <div class="demo-grid">
                    <div class="demo-item"><span class="badge-admin">CHIEF</span><br>admin@library.com</div>
                    <div class="demo-item"><span>MEMBER</span><br>budi@mail.com</div>
                </div>
            </div>
        </div>

        <div class="tab-content <?= $tab === 'register' ? 'active' : '' ?>" id="tab-register">
            <?php if ($error && $tab === 'register'): ?>
                <div class="alert alert-danger">!! <?= $error ?> !!</div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="nama" placeholder="Your Name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="mail@box.com" required>
                    </div>
                    <div class="form-group">
                        <label>Contact</label>
                        <input type="text" name="no_hp" placeholder="08xxx">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Min 6 chars" required>
                    </div>
                    <div class="form-group">
                        <label>Verify</label>
                        <input type="password" name="konfirmasi" placeholder="Repeat" required>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Join Squad →</button>
            </form>
        </div>
    </div>
</div>

<script>
function switchTab(tab, event) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelector('#tab-' + tab).classList.add('active');
    event.currentTarget.classList.add('active');
}
</script>
</body>
</html>