<?php
require 'config/koneksi.php';
requireRole(['admin', 'gudang']);

if (isset($_POST['tambah'])) {
    $stmt = $pdo->prepare("INSERT INTO pemasok (nama_pemasok, alamat, no_telp) VALUES (?, ?, ?)");
    $stmt->execute([trim($_POST['nama_pemasok']), trim($_POST['alamat']), trim($_POST['no_telp'])]);
    setFlash('success', 'Pemasok berhasil ditambahkan.');
    header('Location: pemasok.php');
    exit;
}

if (isset($_POST['ubah'])) {
    $stmt = $pdo->prepare("UPDATE pemasok SET nama_pemasok=?, alamat=?, no_telp=? WHERE id_pemasok=?");
    $stmt->execute([trim($_POST['nama_pemasok']), trim($_POST['alamat']), trim($_POST['no_telp']), $_POST['id_pemasok']]);
    setFlash('success', 'Data pemasok diperbarui.');
    header('Location: pemasok.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM pemasok WHERE id_pemasok = ?");
        $stmt->execute([$_GET['hapus']]);
        setFlash('success', 'Pemasok berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Pemasok tidak dapat dihapus karena masih terkait dengan faktur pembelian.');
    }
    header('Location: pemasok.php');
    exit;
}

$data = $pdo->query("SELECT * FROM pemasok ORDER BY id_pemasok ASC")->fetchAll();
require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Data Pemasok</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pemasok
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Pemasok</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= $row['id_pemasok'] ?></td>
                    <td class="fw-semibold"><?= e($row['nama_pemasok']) ?></td>
                    <td><?= e($row['no_telp']) ?></td>
                    <td><?= e($row['alamat']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $row['id_pemasok'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?hapus=<?= $row['id_pemasok'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus pemasok ini?')">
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
<div class="modal fade" id="edit<?= $row['id_pemasok'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pemasok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_pemasok" value="<?= $row['id_pemasok'] ?>">
                    <div class="mb-2">
                        <label class="form-label">Nama Pemasok</label>
                        <input type="text" name="nama_pemasok" class="form-control" value="<?= e($row['nama_pemasok']) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">No. Telp</label>
                        <input type="text" name="no_telp" class="form-control" value="<?= e($row['no_telp']) ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control"><?= e($row['alamat']) ?></textarea>
                    </div>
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
                    <h5 class="modal-title">Tambah Pemasok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Nama Pemasok</label>
                        <input type="text" name="nama_pemasok" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">No. Telp</label>
                        <input type="text" name="no_telp" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require 'layout/footer.php'; ?>