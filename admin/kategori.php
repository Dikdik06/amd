<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Delete Logic
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $used = $db->query("SELECT COUNT(*) c FROM buku WHERE kategori_id=$id")->fetch_assoc()['c'];
    if ($used > 0) { 
        setFlash('danger', "MISSION FAILED: Kategori masih digunakan oleh $used buku!"); 
    }
    else { 
        $db->query("DELETE FROM kategori WHERE id=$id"); 
        setFlash('success', 'CATEGORY ERASED: Data telah dihapus dari database.'); 
    }
    header('Location: kategori.php'); exit;
}

// Add / Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int)($_POST['id'] ?? 0);
    $nama = clean($_POST['nama_kategori'] ?? '');
    $desk = clean($_POST['deskripsi'] ?? '');
    if (empty($nama)) { 
        setFlash('danger', 'Nama kategori tidak boleh kosong!'); 
    }
    elseif ($id > 0) {
        $stmt = $db->prepare("UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id=?");
        $stmt->bind_param('ssi', $nama, $desk, $id);
        $stmt->execute();
        setFlash('success', 'DATABASE UPDATED: Kategori berhasil diubah.');
    } else {
        $stmt = $db->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?,?)");
        $stmt->bind_param('ss', $nama, $desk);
        $stmt->execute();
        setFlash('success', 'NEW CATEGORY UNLOCKED: Kategori baru telah ditambahkan.');
    }
    header('Location: kategori.php'); exit;
}

$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_data = $db->query("SELECT * FROM kategori WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

$kategoris = $db->query("SELECT k.*, COUNT(b.id) as jumlah_buku FROM kategori k LEFT JOIN buku b ON k.id=b.kategori_id GROUP BY k.id ORDER BY k.nama_kategori");

$page_title = 'Kelola Kategori';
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

    /* Manga Panel Grid */
    .manga-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 30px;
        align-items: start;
    }

    @media (max-width: 992px) {
        .manga-grid { grid-template-columns: 1fr; }
    }

    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        padding: 0;
        overflow: hidden;
    }

    .card-header {
        background: var(--m-ink);
        color: white;
        padding: 15px;
        border-bottom: var(--border-bold) solid var(--m-ink);
    }

    .card-title {
        font-weight: 900;
        text-transform: uppercase;
        font-style: italic;
        margin: 0;
        font-size: 1.2rem;
    }

    /* Tables */
    table { width: 100%; border-collapse: collapse; }
    th { 
        background: var(--m-yellow); 
        color: var(--m-ink);
        padding: 12px; 
        text-transform: uppercase; 
        font-weight: 900;
        border-bottom: 3px solid var(--m-ink);
        text-align: left;
    }
    td { 
        padding: 12px; 
        border-bottom: 2px solid var(--m-ink); 
        font-weight: 700;
        background: white;
    }

    /* Form Styling */
    form { padding: 20px; }
    .form-group label {
        display: block;
        font-weight: 900;
        text-transform: uppercase;
        font-size: 0.8rem;
        margin-bottom: 5px;
    }
    .form-group input, .form-group textarea {
        width: 100%;
        border: 3px solid var(--m-ink);
        padding: 10px;
        font-weight: 700;
        margin-bottom: 15px;
    }

    .btn {
        border-radius: 0 !important;
        border: 2px solid var(--m-ink) !important;
        font-weight: 900 !important;
        text-transform: uppercase;
        box-shadow: 4px 4px 0px var(--m-ink);
        transition: 0.1s;
    }
    .btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0px var(--m-ink); }
    .btn-primary { background: var(--m-ink) !important; color: white !important; }
    .btn-gold { background: var(--m-yellow) !important; color: var(--m-ink) !important; }
    .btn-danger { background: var(--m-accent) !important; color: white !important; }

    .badge-count {
        background: var(--m-ink);
        color: white;
        padding: 2px 10px;
        font-weight: 900;
        border: 2px solid var(--m-ink);
    }
</style>

<div class="manga-grid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">🏷️ Archive: Categories</h3>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>CATEGORY NAME</th>
                        <th>SYNOPSIS</th>
                        <th>COUNT</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no=1; while ($row = $kategoris->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="color: var(--m-accent); font-size: 1.1rem;"><?= htmlspecialchars($row['nama_kategori']) ?></td>
                    <td style="font-size:.82rem; line-height: 1.2;"><?= htmlspecialchars($row['deskripsi'] ?: 'No description provided...') ?></td>
                    <td><span class="badge-count"><?= $row['jumlah_buku'] ?></span></td>
                    <td>
                        <div style="display:flex; gap:5px">
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-gold" title="Edit">✏️</a>
                            <a href="?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori ini?')">🗑️</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; background: var(--m-accent);">
            <h3 class="card-title"><?= $edit_data ? '✏️ Modify Category' : '+ Register Category' ?></h3>
            <?php if ($edit_data): ?>
                <a href="kategori.php" class="btn btn-sm btn-secondary" style="background:white; color:black;">X</a>
            <?php endif; ?>
        </div>
        <form method="POST">
            <?php if ($edit_data): ?>
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Category Title *</label>
                <input type="text" name="nama_kategori" required 
                       placeholder="e.g. Shounen, Seinen, Romance..."
                       value="<?= htmlspecialchars($edit_data['nama_kategori'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label>Description / Synopsis</label>
                <textarea name="deskripsi" rows="4" 
                          placeholder="What is this category about?"><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%; padding: 12px;">
                <?= $edit_data ? '💾 SAVE CHANGES' : '➕ CREATE CATEGORY' ?>
            </button>

            <?php if (!$edit_data): ?>
            <div style="margin-top: 20px; font-size: 0.75rem; font-weight: 800; border: 2px dashed var(--m-ink); padding: 10px; background: #f9f9f9;">
                💡 TIPS: Pastikan nama kategori unik untuk memudahkan pengelompokan koleksi perpustakaan.
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>