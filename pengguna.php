<?php
require 'config/koneksi.php';
requireRole(['admin']);

if (isset($_POST['tambah'])) {
    try {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO pengguna (nama_pengguna, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim($_POST['nama_pengguna']), strtolower(trim($_POST['username'])), $hashed, $_POST['role']]);
        setFlash('success', 'Pengguna berhasil ditambahkan.');
    } catch (PDOException $e) {
        setFlash('danger', 'Username sudah terdaftar.');
    }
    header('Location: pengguna.php');
    exit;
}

if (isset($_POST['ubah'])) {
    if (!empty($_POST['password'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE pengguna SET nama_pengguna=?, username=?, password=?, role=? WHERE id_pengguna=?");
        $stmt->execute([trim($_POST['nama_pengguna']), strtolower(trim($_POST['username'])), $hashed, $_POST['role'], $_POST['id_pengguna']]);
    } else {
        $stmt = $pdo->prepare("UPDATE pengguna SET nama_pengguna=?, username=?, role=? WHERE id_pengguna=?");
        $stmt->execute([trim($_POST['nama_pengguna']), strtolower(trim($_POST['username'])), $_POST['role'], $_POST['id_pengguna']]);
    }
    setFlash('success', 'Data pengguna diperbarui.');
    header('Location: pengguna.php');
    exit;
}

if (isset($_GET['hapus'])) {
    if ((int)$_GET['hapus'] === (int)currentUser()['id_pengguna']) {
        setFlash('danger', 'Anda tidak dapat menghapus akun yang sedang login.');
        header('Location: pengguna.php');
        exit;
    }
    try {
        $stmt = $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ?");
        $stmt->execute([$_GET['hapus']]);
        setFlash('success', 'Pengguna berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Pengguna tidak dapat dihapus karena memiliki riwayat transaksi.');
    }
    header('Location: pengguna.php');
    exit;
}

$data = $pdo->query("SELECT id_pengguna, nama_pengguna, username, role FROM pengguna ORDER BY id_pengguna ASC")->fetchAll();
require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Data Pengguna</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pengguna
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Pengguna</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= $row['id_pengguna'] ?></td>
                    <td class="fw-semibold"><?= e($row['nama_pengguna']) ?></td>
                    <td><code><?= e($row['username']) ?></code></td>
                    <td><span class="badge bg-primary text-uppercase"><?= e($row['role']) ?></span></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $row['id_pengguna'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if ((int)$row['id_pengguna'] !== (int)currentUser()['id_pengguna']): ?>
                        <a href="?hapus=<?= $row['id_pengguna'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus pengguna ini?')">
                            <i class="bi bi-trash"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit -->
<?php foreach ($data as $row): ?>
<div class="modal fade" id="edit<?= $row['id_pengguna'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_pengguna" value="<?= $row['id_pengguna'] ?>">
                    <div class="mb-2">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_pengguna" class="form-control" value="<?= e($row['nama_pengguna']) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= e($row['username']) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                        <input type="password" name="password" class="form-control" placeholder="******">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <?php foreach (['admin', 'kasir', 'gudang'] as $r): ?>
                                <option value="<?= $r ?>" <?= $row['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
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
                    <h5 class="modal-title">Tambah Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_pengguna" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="kasir">Kasir</option>
                            <option value="gudang">Gudang</option>
                            <option value="admin">Admin</option>
                        </select>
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