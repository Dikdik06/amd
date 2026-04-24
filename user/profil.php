<?php
require_once '../includes/auth.php';
requireUser();
$db = getDB();
$uid = (int)$_SESSION['user_id'];
$user = getCurrentUser();

// --- PROSES UPLOAD FOTO PROFIL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_foto') {
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $target_dir = "../assets/uploads/"; 
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $file_extension = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
        $new_filename = "profile_" . $uid . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_extension, $allowed_types)) {
            if (move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
                if (!empty($user['foto']) && file_exists($target_dir . $user['foto'])) {
                    unlink($target_dir . $user['foto']);
                }
                $db->query("UPDATE users SET foto='$new_filename' WHERE id=$uid");
                setFlash('success', 'Foto profil berhasil diperbarui.');
            } else {
                setFlash('danger', 'Gagal mengunggah file.');
            }
        } else {
            setFlash('danger', 'Format file tidak didukung.');
        }
    }
    header('Location: profil.php'); exit;
}

// --- UPDATE PROFIL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profil') {
    $nama   = clean($_POST['nama'] ?? '');
    $no_hp  = clean($_POST['no_hp'] ?? '');
    $alamat = clean($_POST['alamat'] ?? '');

    if (!empty($nama)) {
        $stmt = $db->prepare("UPDATE users SET nama=?, no_hp=?, alamat=? WHERE id=?");
        $stmt->bind_param('sssi', $nama, $no_hp, $alamat, $uid);
        $stmt->execute();
        $_SESSION['nama'] = $nama;
        setFlash('success', 'Profil berhasil diperbarui.');
    }
    header('Location: profil.php'); exit;
}

// Statistik
$total_pinjam   = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid")->fetch_assoc()['c'];
$total_selesai  = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE user_id=$uid AND status='dikembalikan'")->fetch_assoc()['c'];

$page_title = 'Profil Saya';
$base = '../';
include '../includes/header.php';
?>

<style>
    :root {
        --manga-border: 3px solid #1a1a1a;
        --manga-shadow: 8px 8px 0px #1a1a1a;
    }
    .manga-card {
        background: #fff;
        border: var(--manga-border);
        box-shadow: var(--manga-shadow);
        padding: 25px;
        margin-bottom: 30px;
    }
    .profile-img-container {
        width: 150px;
        height: 150px;
        margin: 0 auto 20px;
        border: var(--manga-border);
        position: relative;
        background: #f0f0f0;
        overflow: hidden;
    }
    .profile-img-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .upload-label {
        position: absolute;
        bottom: 0;
        right: 0;
        background: #feca57;
        border-left: var(--manga-border);
        border-top: var(--manga-border);
        padding: 5px 10px;
        cursor: pointer;
        font-size: 1.2rem;
    }
    .form-group { margin-bottom: 20px; }
    .form-group label {
        display: block;
        font-weight: 900;
        text-transform: uppercase;
        font-size: 0.8rem;
        margin-bottom: 8px;
    }
    .form-control {
        width: 100%;
        padding: 12px;
        border: var(--manga-border);
        font-family: inherit;
        font-weight: bold;
    }
    .btn-manga {
        background: #1a1a1a;
        color: #fff;
        border: none;
        padding: 12px 25px;
        font-weight: 900;
        text-transform: uppercase;
        cursor: pointer;
        transition: 0.2s;
    }
    .btn-manga:hover {
        background: #feca57;
        color: #1a1a1a;
        transform: translate(-2px, -2px);
        box-shadow: 4px 4px 0px #1a1a1a;
    }
    .stat-box {
        border-top: var(--manga-border);
        padding-top: 15px;
        display: flex;
        justify-content: space-around;
        text-align: center;
    }
</style>

<div style="display:grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start;">
    
    <div class="manga-card" style="text-align:center;">
        <div class="profile-img-container">
            <?php 
            $foto_path = "../assets/uploads/" . ($user['foto'] ?? '');
            if (!empty($user['foto']) && file_exists($foto_path)): ?>
                <img src="<?= $foto_path ?>" alt="Foto Profil">
            <?php else: ?>
                <div style="height:100%; display:flex; align-items:center; justify-content:center; font-size:4rem; font-weight:900; background:#eee;">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            
            <label for="upload-foto" class="upload-label">📸</label>
            <form id="form-foto" method="POST" enctype="multipart/form-data" style="display:none">
                <input type="hidden" name="action" value="update_foto">
                <input type="file" id="upload-foto" name="foto" onchange="document.getElementById('form-foto').submit()">
            </form>
        </div>

        <h2 style="margin:0; font-weight:900;"><?= htmlspecialchars($user['nama']) ?></h2>
        <p style="color:#666; margin-bottom:20px;"><?= htmlspecialchars($user['email']) ?></p>
        
        <div class="stat-box">
            <div>
                <div style="font-size:1.5rem; font-weight:900;"><?= $total_pinjam ?></div>
                <small style="font-weight:bold; color:#888;">TOTAL PINJAM</small>
            </div>
            <div style="border-left: 2px solid #eee; height: 40px;"></div>
            <div>
                <div style="font-size:1.5rem; font-weight:900; color:#2ed573;"><?= $total_selesai ?></div>
                <small style="font-weight:bold; color:#888;">SELESAI</small>
            </div>
        </div>
    </div>

    <div>
        <div class="manga-card">
            <h3 style="margin-top:0; border-bottom: 3px solid #1a1a1a; padding-bottom:10px;">✏️ EDIT PROFIL</h3>
            <form method="POST">
                <input type="hidden" name="action" value="update_profil">
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>No. WhatsApp</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>" placeholder="08...">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat Rumah</label>
                    <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($user['alamat'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn-manga">💾 Simpan Perubahan</button>
            </form>
        </div>

        <div class="manga-card">
            <h3 style="margin-top:0; border-bottom: 3px solid #1a1a1a; padding-bottom:10px;">🔒 KEAMANAN</h3>
            <form method="POST">
                <input type="hidden" name="action" value="ganti_password">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" class="form-control" required>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="password_baru" id="pw-baru" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password</label>
                        <input type="password" name="konfirmasi" id="pw-konfirmasi" class="form-control" required>
                    </div>
                </div>
                <div id="pw-match-msg" style="font-weight:bold; margin-bottom:15px; display:none;"></div>
                <button type="submit" class="btn-manga" style="background:#eee; color:#000;">🔑 Ganti Password</button>
            </form>
        </div>
    </div>
</div>

<script>
    // Logika Validasi Password
    const pwBaru = document.getElementById('pw-baru');
    const pwKonfirmasi = document.getElementById('pw-konfirmasi');
    const msg = document.getElementById('pw-match-msg');

    function checkMatch() {
        if (!pwKonfirmasi.value) { msg.style.display = 'none'; return; }
        msg.style.display = 'block';
        if (pwBaru.value === pwKonfirmasi.value) {
            msg.style.color = '#2ed573';
            msg.textContent = '✓ Password Cocok';
        } else {
            msg.style.color = '#ff4757';
            msg.textContent = '✗ Password Tidak Cocok';
        }
    }
    pwBaru.addEventListener('input', checkMatch);
    pwKonfirmasi.addEventListener('input', checkMatch);
</script>

<?php include '../includes/footer.php'; ?>