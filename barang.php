<?php
require 'config/koneksi.php';
requireRole(['admin', 'kasir', 'gudang']);
$canEdit = hasRole(['admin', 'gudang']);

// CREATE
if (isset($_POST['tambah']) && $canEdit) {
    try {
        $stmt = $pdo->prepare("INSERT INTO barang (kode_barang, nama_barang, id_kategori, satuan, harga_beli, harga_jual, stok, stok_min) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            strtoupper(trim($_POST['kode_barang'])),
            trim($_POST['nama_barang']),
            $_POST['id_kategori'],
            trim($_POST['satuan']),
            $_POST['harga_beli'],
            $_POST['harga_jual'],
            $_POST['stok'],
            $_POST['stok_min']
        ]);
        setFlash('success', 'Barang baru berhasil ditambahkan.');
    } catch (PDOException $e) {
        setFlash('danger', 'Gagal menambah barang (pastikan Kode Barang belum dipakai).');
    }
    header('Location: barang.php');
    exit;
}

// UPDATE
if (isset($_POST['ubah']) && $canEdit) {
    $stmt = $pdo->prepare("UPDATE barang SET nama_barang=?, id_kategori=?, satuan=?, harga_beli=?, harga_jual=?, stok=?, stok_min=? WHERE kode_barang=?");
    $stmt->execute([
        trim($_POST['nama_barang']),
        $_POST['id_kategori'],
        trim($_POST['satuan']),
        $_POST['harga_beli'],
        $_POST['harga_jual'],
        $_POST['stok'],
        $_POST['stok_min'],
        $_POST['kode_barang']
    ]);
    setFlash('success', 'Data barang berhasil diperbarui.');
    header('Location: barang.php');
    exit;
}

// DELETE
if (isset($_GET['hapus']) && $canEdit) {
    try {
        $stmt = $pdo->prepare("DELETE FROM barang WHERE kode_barang = ?");
        $stmt->execute([$_GET['hapus']]);
        setFlash('success', 'Barang berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Barang tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi.');
    }
    header('Location: barang.php');
    exit;
}

$kategoriList = $pdo->query("SELECT * FROM kategori_barang ORDER BY nama_kategori ASC")->fetchAll();
$filterKat    = $_GET['kategori'] ?? '';
$cari         = trim($_GET['cari'] ?? '');

$conditions = [];
$params     = [];

if ($filterKat !== '') {
    $conditions[] = "b.id_kategori = ?";
    $params[]     = $filterKat;
}
if ($cari !== '') {
    $conditions[] = "(b.kode_barang LIKE ? OR b.nama_barang LIKE ?)";
    $params[]     = "%$cari%";
    $params[]     = "%$cari%";
}

$sqlBarang = "SELECT b.*, k.nama_kategori FROM barang b INNER JOIN kategori_barang k ON b.id_kategori = k.id_kategori";
if (!empty($conditions)) {
    $sqlBarang .= " WHERE " . implode(" AND ", $conditions);
}
$sqlBarang .= " ORDER BY b.kode_barang ASC";

$stmt = $pdo->prepare($sqlBarang);
$stmt->execute($params);
$barangList = $stmt->fetchAll();

require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Data Barang</h3>
    <?php if ($canEdit): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Barang
    </button>
    <?php endif; ?>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="kategori" class="form-select" onchange="this.form.submit()">
            <option value="">-- Semua Kategori --</option>
            <?php foreach ($kategoriList as $k): ?>
                <option value="<?= $k['id_kategori'] ?>" <?= $filterKat == $k['id_kategori'] ? 'selected' : '' ?>>
                    <?= e($k['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-5">
        <div class="input-group">
            <input type="text" name="cari" class="form-control" placeholder="Cari kode atau nama barang..." value="<?= e($cari) ?>">
            <button class="btn btn-dark" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
            <?php if ($cari !== '' || $filterKat !== ''): ?>
                <a href="barang.php" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <?php if ($canEdit): ?><th>Harga Beli</th><?php endif; ?>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <?php if ($canEdit): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($barangList as $b): ?>
                <tr>
                    <td><span class="badge bg-dark"><?= e($b['kode_barang']) ?></span></td>
                    <td class="fw-semibold"><?= e($b['nama_barang']) ?></td>
                    <td><?= e($b['nama_kategori']) ?></td>
                    <?php if ($canEdit): ?><td><?= rupiah($b['harga_beli']) ?></td><?php endif; ?>
                    <td><?= rupiah($b['harga_jual']) ?></td>
                    <td>
                        <?php $menipis = $b['stok'] <= $b['stok_min']; ?>
                        <span class="badge bg-<?= $menipis ? 'danger' : 'success' ?>">
                            <?= $b['stok'] ?> <?= e($b['satuan']) ?>
                        </span>
                    </td>
                    <?php if ($canEdit): ?>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= e($b['kode_barang']) ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?hapus=<?= urlencode($b['kode_barang']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus barang ini?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($barangList)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">Data barang tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canEdit): ?>
<!-- Modal Edit -->
<?php foreach ($barangList as $b): ?>
<div class="modal fade" id="modalEdit<?= e($b['kode_barang']) ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Barang (<?= e($b['kode_barang']) ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <input type="hidden" name="kode_barang" value="<?= e($b['kode_barang']) ?>">
                    <div class="col-12">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="nama_barang" class="form-control" value="<?= e($b['nama_barang']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kategori</label>
                        <select name="id_kategori" class="form-select" required>
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= $k['id_kategori'] ?>" <?= $k['id_kategori'] == $b['id_kategori'] ? 'selected' : '' ?>>
                                    <?= e($k['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" class="form-control" value="<?= e($b['satuan']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Harga Beli</label>
                        <input type="number" name="harga_beli" class="form-control" value="<?= (int)$b['harga_beli'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Harga Jual</label>
                        <input type="number" name="harga_jual" class="form-control" value="<?= (int)$b['harga_jual'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok" class="form-control" value="<?= $b['stok'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stok Minimum</label>
                        <input type="number" name="stok_min" class="form-control" value="<?= $b['stok_min'] ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="ubah" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Barang Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kode Barang</label>
                        <input type="text" name="kode_barang" class="form-control" placeholder="BMB-005" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="nama_barang" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kategori</label>
                        <select name="id_kategori" class="form-select" required>
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= $k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" class="form-control" placeholder="pak / botol / kg" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Harga Beli</label>
                        <input type="number" name="harga_beli" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Harga Jual</label>
                        <input type="number" name="harga_jual" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stok" class="form-control" value="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stok Minimum</label>
                        <input type="number" name="stok_min" class="form-control" value="10" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require 'layout/footer.php'; ?>