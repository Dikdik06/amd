<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Handle hapus
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $check = $db->query("SELECT COUNT(*) c FROM peminjaman WHERE buku_id=$id AND status IN ('menunggu','dipinjam')")->fetch_assoc()['c'];
    if ($check > 0) {
        setFlash('danger', 'Buku tidak bisa dihapus karena masih ada peminjaman aktif.');
    } else {
        $db->query("DELETE FROM buku WHERE id=$id");
        setFlash('success', 'Buku berhasil dihapus.');
    }
    header('Location: buku.php'); exit;
}

// Handle tambah/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $isbn   = clean($_POST['isbn'] ?? '');
    $judul  = clean($_POST['judul'] ?? '');
    $pengarang = clean($_POST['pengarang'] ?? '');
    $penerbit  = clean($_POST['penerbit'] ?? '');
    $tahun     = (int)($_POST['tahun_terbit'] ?? 0);
    $kategori  = (int)($_POST['kategori_id'] ?? 0);
    $stok      = (int)($_POST['stok'] ?? 0);
    $deskripsi = clean($_POST['deskripsi'] ?? '');
    $lokasi    = clean($_POST['lokasi_rak'] ?? '');

    if (empty($judul) || empty($pengarang)) {
        setFlash('danger', 'Judul dan pengarang wajib diisi.');
    } else {
        if ($id > 0) {
            $old = $db->query("SELECT stok, stok_tersedia FROM buku WHERE id=$id")->fetch_assoc();
            $diff = $stok - $old['stok'];
            $new_tersedia = max(0, $old['stok_tersedia'] + $diff);
            $stmt = $db->prepare("UPDATE buku SET isbn=?,judul=?,pengarang=?,penerbit=?,tahun_terbit=?,kategori_id=?,stok=?,stok_tersedia=?,deskripsi=?,lokasi_rak=? WHERE id=?");
            $stmt->bind_param('ssssiiiissi', $isbn,$judul,$pengarang,$penerbit,$tahun,$kategori,$stok,$new_tersedia,$deskripsi,$lokasi,$id);
            $stmt->execute();
            setFlash('success', 'Data buku berhasil diperbarui.');
        } else {
            $stmt = $db->prepare("INSERT INTO buku (isbn,judul,pengarang,penerbit,tahun_terbit,kategori_id,stok,stok_tersedia,deskripsi,lokasi_rak) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('ssssiiiiss', $isbn,$judul,$pengarang,$penerbit,$tahun,$kategori,$stok,$stok,$deskripsi,$lokasi);
            $stmt->execute();
            setFlash('success', 'Buku baru berhasil ditambahkan.');
        }
    }
    header('Location: buku.php'); exit;
}

$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_data = $db->query("SELECT * FROM buku WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

$search = clean($_GET['q'] ?? '');
$kat_filter = (int)($_GET['kategori'] ?? 0);
$where = "WHERE 1=1";
if ($search) $where .= " AND (b.judul LIKE '%$search%' OR b.pengarang LIKE '%$search%' OR b.isbn LIKE '%$search%')";
if ($kat_filter) $where .= " AND b.kategori_id=$kat_filter";

$per_page = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total = $db->query("SELECT COUNT(*) c FROM buku b $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per_page);

$books = $db->query("SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.kategori_id=k.id $where ORDER BY b.created_at DESC LIMIT $per_page OFFSET $offset");
$kategoris = $db->query("SELECT * FROM kategori ORDER BY nama_kategori");

$page_title = 'Kelola Buku';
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

    /* Manga Header */
    .manga-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 25px;
        padding: 15px;
        border-left: 10px solid var(--m-ink);
        background: var(--m-paper);
    }

    .manga-header h2 {
        font-family: 'Playfair Display', serif;
        font-weight: 900;
        font-style: italic;
        text-transform: uppercase;
        margin: 0;
        font-size: 2rem;
        -webkit-text-stroke: 1px var(--m-ink);
    }

    /* Panels */
    .card {
        background: var(--m-paper);
        border: var(--border-bold) solid var(--m-ink);
        box-shadow: 10px 10px 0px var(--m-ink);
        border-radius: 0;
        margin-bottom: 30px;
    }

    /* Buttons */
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

    /* Tables ala Comic List */
    table { width: 100%; border-collapse: collapse; }
    th { 
        background: var(--m-ink); color: white; 
        padding: 15px; text-transform: uppercase; font-weight: 900; letter-spacing: 1px;
    }
    td { padding: 15px; border-bottom: 2px solid var(--m-ink); font-weight: 600; }
    tr:hover { background: rgba(0,0,0,0.05); }

    /* Search/Filter Wrapper */
    .filter-panel {
        display: flex; gap: 15px; flex-wrap: wrap; background: var(--m-paper);
    }
    .search-input-wrap input, select {
        border: 3px solid var(--m-ink);
        padding: 10px;
        font-weight: 900;
        outline: none;
    }

    /* Modal Styling */
    #modal-overlay {
        display:none; position:fixed; inset:0; 
        background: rgba(0,0,0,0.8) url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCI+PGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMSIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjIpIi8+PC9zdmc+');
        z-index:999; padding:20px;
    }
    .manga-modal {
        background: white; border: 6px solid var(--m-ink);
        max-width: 750px; margin: 2% auto; padding: 30px;
        position: relative; box-shadow: 20px 20px 0px var(--m-accent);
    }

    .form-group label { font-weight: 900; text-transform: uppercase; font-size: 0.8rem; display: block; margin-bottom: 5px; }
    .form-group input, textarea, select { width: 100%; border: 3px solid var(--m-ink); padding: 10px; font-family: inherit; font-weight: 700; }
    
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
    .full { grid-column: span 2; }

    .sfx-text {
        position: absolute; font-weight: 900; font-style: italic; color: var(--m-accent);
        font-size: 3rem; opacity: 0.4; pointer-events: none;
    }
</style>

<div class="manga-header">
    <div>
        <h2>CATALOGUE VOL. <?= $page ?></h2>
        <p style="font-weight:900; margin:0">TOTAL: <?= number_format($total) ?> UNITS FOUND</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">+ ADD NEW MANGA/BOOK</button>
</div>

<div class="card" style="padding:20px; margin-bottom:20px;">
    <form method="GET" class="filter-panel">
        <div class="search-input-wrap" style="flex:1">
            <input type="text" name="q" placeholder="CARI JUDUL / ISBN..." value="<?= htmlspecialchars($search) ?>" style="width:100%">
        </div>
        <select name="kategori">
            <option value="">SEMUA KATEGORI</option>
            <?php $kategoris->data_seek(0); while ($k = $kategoris->fetch_assoc()): ?>
            <option value="<?= $k['id'] ?>" <?= $kat_filter==$k['id']?'selected':'' ?>><?= strtoupper(htmlspecialchars($k['nama_kategori'])) ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-gold">FILTER</button>
        <a href="buku.php" class="btn btn-secondary">RESET</a>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>NO</th>
                    <th>IDENTITAS</th>
                    <th>JUDUL & PENGARANG</th>
                    <th>STOK</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($books->num_rows === 0): ?>
                <tr><td colspan="5" style="text-align:center; padding:50px; font-weight:900; font-size:1.5rem">EMPTY PANEL! 📚</td></tr>
            <?php else: $no = $offset + 1; while ($row = $books->fetch_assoc()): ?>
                <tr>
                    <td style="text-align:center; font-size:1.2rem; font-weight:900">#<?= $no++ ?></td>
                    <td>
                        <div style="font-size:0.7rem; color:gray">ISBN: <?= htmlspecialchars($row['isbn'] ?: '-') ?></div>
                        <div style="font-weight:900; color:var(--m-accent)">RAK: <?= htmlspecialchars($row['lokasi_rak'] ?: '-') ?></div>
                    </td>
                    <td>
                        <div style="font-size:1.1rem; font-weight:900; text-transform:uppercase"><?= htmlspecialchars($row['judul']) ?></div>
                        <div style="font-style:italic; font-size:0.85rem">by <?= htmlspecialchars($row['pengarang']) ?></div>
                        <span style="background:var(--m-ink); color:white; font-size:0.6rem; padding:2px 5px;"><?= strtoupper(htmlspecialchars($row['nama_kategori'] ?? 'UNCATEGORIZED')) ?></span>
                    </td>
                    <td>
                        <div style="font-size:0.8rem">TOTAL: <?= $row['stok'] ?></div>
                        <div style="font-size:1.2rem; font-weight:900; color:<?= $row['stok_tersedia']>0?'var(--m-ink)':'var(--m-accent)' ?>">
                            READY: <?= $row['stok_tersedia'] ?>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; gap:10px">
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-gold" title="Edit">✏️</a>
                            <a href="?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('HAPUS DATA INI?!')" title="Hapus">🗑️</a>
                        </div>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div style="padding:20px; display:flex; gap:5px; justify-content:center">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&kategori=<?= $kat_filter ?>" 
           class="btn <?= $i==$page?'btn-primary':'btn-secondary' ?>" style="padding:5px 12px">
           <?= $i ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<div id="modal-overlay">
    <div class="manga-modal">
        <div class="sfx-text" style="top:-20px; right:10px;">ドドド</div>
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:4px solid var(--m-ink); padding-bottom:10px; margin-bottom:20px;">
            <h3 style="font-weight:900; text-transform:uppercase; margin:0">
                <?= $edit_data ? '✏️ EDIT ARCHIVE' : '➕ NEW ARCHIVE' ?>
            </h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:1.5rem; cursor:pointer; font-weight:900;">✕</button>
        </div>

        <form method="POST">
            <?php if ($edit_data): ?><input type="hidden" name="id" value="<?= $edit_data['id'] ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="form-group full">
                    <label>Judul Buku / Manga *</label>
                    <input type="text" name="judul" required value="<?= htmlspecialchars($edit_data['judul'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pengarang *</label>
                    <input type="text" name="pengarang" required value="<?= htmlspecialchars($edit_data['pengarang'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" value="<?= htmlspecialchars($edit_data['isbn'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Penerbit</label>
                    <input type="text" name="penerbit" value="<?= htmlspecialchars($edit_data['penerbit'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Tahun Terbit</label>
                    <input type="number" name="tahun_terbit" value="<?= $edit_data['tahun_terbit'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id">
                        <option value="">-- PILIH --</option>
                        <?php $kategoris->data_seek(0); while ($k = $kategoris->fetch_assoc()): ?>
                        <option value="<?= $k['id'] ?>" <?= ($edit_data['kategori_id']??0)==$k['id']?'selected':'' ?>>
                            <?= strtoupper(htmlspecialchars($k['nama_kategori'])) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah Stok</label>
                    <input type="number" name="stok" min="0" value="<?= $edit_data['stok'] ?? 1 ?>">
                </div>
                <div class="form-group full">
                    <label>Lokasi Rak</label>
                    <input type="text" name="lokasi_rak" placeholder="Contoh: A-01" value="<?= htmlspecialchars($edit_data['lokasi_rak'] ?? '') ?>">
                </div>
                <div class="form-group full">
                    <label>Deskripsi / Sinopsis</label>
                    <textarea name="deskripsi" rows="3"><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="text-align:right">
                <button type="submit" class="btn btn-gold" style="padding:10px 30px">
                    <?= $edit_data ? 'SAVE CHANGES' : 'DEPLOY DATA' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modal-overlay').style.display = 'block';
    document.body.style.overflow = 'hidden';
}
function closeModal() {
    document.getElementById('modal-overlay').style.display = 'none';
    document.body.style.overflow = 'auto';
    // Clean URL if editing
    if(window.location.search.indexOf('edit=') > -1) {
        window.location.href = 'buku.php';
    }
}
<?php if ($edit_data): ?>
    openModal();
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>