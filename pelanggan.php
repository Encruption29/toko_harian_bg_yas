<?php
require 'config/koneksi.php';
requireRole(['admin', 'kasir']);

if (isset($_POST['tambah'])) {
    $stmt = $pdo->prepare("INSERT INTO pelanggan (nama_pelanggan, no_telp, alamat) VALUES (?, ?, ?)");
    $stmt->execute([trim($_POST['nama_pelanggan']), trim($_POST['no_telp']), trim($_POST['alamat'])]);
    setFlash('success', 'Pelanggan berhasil ditambahkan.');
    header('Location: pelanggan.php');
    exit;
}

if (isset($_POST['ubah'])) {
    $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan=?, no_telp=?, alamat=? WHERE id_pelanggan=?");
    $stmt->execute([trim($_POST['nama_pelanggan']), trim($_POST['no_telp']), trim($_POST['alamat']), $_POST['id_pelanggan']]);
    setFlash('success', 'Data pelanggan diperbarui.');
    header('Location: pelanggan.php');
    exit;
}

if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
    $stmt->execute([$_GET['hapus']]);
    setFlash('success', 'Pelanggan dihapus (riwayat nota otomatis menjadi Umum).');
    header('Location: pelanggan.php');
    exit;
}

$data = $pdo->query("SELECT * FROM pelanggan ORDER BY id_pelanggan DESC")->fetchAll();
require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Data Pelanggan</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pelanggan
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Pelanggan</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= $row['id_pelanggan'] ?></td>
                    <td class="fw-semibold"><?= e($row['nama_pelanggan']) ?></td>
                    <td><?= e($row['no_telp']) ?></td>
                    <td><?= e($row['alamat']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $row['id_pelanggan'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?hapus=<?= $row['id_pelanggan'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus pelanggan ini?')">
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
<div class="modal fade" id="edit<?= $row['id_pelanggan'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_pelanggan" value="<?= $row['id_pelanggan'] ?>">
                    <div class="mb-2">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama_pelanggan" class="form-control" value="<?= e($row['nama_pelanggan']) ?>" required>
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
                    <h5 class="modal-title">Tambah Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" class="form-control" required>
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