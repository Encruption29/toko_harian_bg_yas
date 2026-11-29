<?php
require 'config/koneksi.php';
requireRole(['admin', 'gudang']);

if (isset($_POST['tambah'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO kategori_barang (nama_kategori) VALUES (?)");
        $stmt->execute([trim($_POST['nama_kategori'])]);
        setFlash('success', 'Kategori berhasil ditambahkan.');
    } catch (PDOException $e) {
        setFlash('danger', 'Nama kategori sudah ada.');
    }
    header('Location: kategori.php');
    exit;
}

if (isset($_POST['ubah'])) {
    $stmt = $pdo->prepare("UPDATE kategori_barang SET nama_kategori = ? WHERE id_kategori = ?");
    $stmt->execute([trim($_POST['nama_kategori']), $_POST['id_kategori']]);
    setFlash('success', 'Kategori berhasil diperbarui.');
    header('Location: kategori.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM kategori_barang WHERE id_kategori = ?");
        $stmt->execute([$_GET['hapus']]);
        setFlash('success', 'Kategori berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Kategori tidak dapat dihapus karena masih memiliki data barang.');
    }
    header('Location: kategori.php');
    exit;
}

$data = $pdo->query("SELECT k.*, COUNT(b.kode_barang) AS jumlah_barang FROM kategori_barang k LEFT JOIN barang b ON k.id_kategori = b.id_kategori GROUP BY k.id_kategori ORDER BY k.id_kategori ASC")->fetchAll();
require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Kategori Barang</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Jumlah Produk</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= $row['id_kategori'] ?></td>
                    <td class="fw-semibold"><?= e($row['nama_kategori']) ?></td>
                    <td><span class="badge bg-secondary"><?= $row['jumlah_barang'] ?> item</span></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $row['id_kategori'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?hapus=<?= $row['id_kategori'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori ini?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit -->
<?php foreach ($data as $row): ?>
<div class="modal fade" id="edit<?= $row['id_kategori'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_kategori" value="<?= $row['id_kategori'] ?>">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" value="<?= e($row['nama_kategori']) ?>" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="ubah" class="btn btn-primary">Simpan</button>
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
                    <h5 class="modal-title">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require 'layout/footer.php'; ?>