<?php
require 'config/koneksi.php';
requireRole(['admin', 'gudang']);

if (isset($_POST['tambah'])) {
    $stmt = $pdo->prepare("INSERT INTO penyesuaian_stok (tgl_penyesuaian, kode_barang, id_pengguna, jumlah_selisih, alasan) VALUES (NOW(), ?, ?, ?, ?)");
    $stmt->execute([$_POST['kode_barang'], currentUser()['id_pengguna'], (int)$_POST['jumlah_selisih'], trim($_POST['alasan'])]);
    setFlash('success', 'Penyesuaian stok berhasil dicatat & stok barang diperbarui.');
    header('Location: penyesuaian.php');
    exit;
}

if (isset($_GET['hapus'])) {
    $pdo->beginTransaction();
    $row = $pdo->prepare("SELECT kode_barang, jumlah_selisih FROM penyesuaian_stok WHERE id_penyesuaian = ?");
    $row->execute([$_GET['hapus']]);
    if ($item = $row->fetch()) {
        $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE kode_barang = ?")->execute([$item['jumlah_selisih'], $item['kode_barang']]);
        $pdo->prepare("DELETE FROM penyesuaian_stok WHERE id_penyesuaian = ?")->execute([$_GET['hapus']]);
    }
    $pdo->commit();
    setFlash('success', 'Catatan penyesuaian dihapus dan stok dikembalikan.');
    header('Location: penyesuaian.php');
    exit;
}

$barangList = $pdo->query("SELECT kode_barang, nama_barang, stok FROM barang ORDER BY nama_barang ASC")->fetchAll();
$data = $pdo->query("
    SELECT ps.*, b.nama_barang, u.nama_pengguna
    FROM penyesuaian_stok ps
    JOIN barang b ON ps.kode_barang = b.kode_barang
    JOIN pengguna u ON ps.id_pengguna = u.id_pengguna
    ORDER BY ps.tgl_penyesuaian DESC
")->fetchAll();

require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Penyesuaian Stok (Stok Opname)</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Catat Penyesuaian
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Waktu</th><th>Barang</th><th>Selisih</th><th>Alasan</th><th>Petugas</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($row['tgl_penyesuaian'])) ?></td>
                    <td class="fw-semibold"><?= e($row['nama_barang']) ?></td>
                    <td>
                        <?php $pos = $row['jumlah_selisih'] > 0; ?>
                        <span class="badge bg-<?= $pos ? 'success' : 'danger' ?>">
                            <?= $pos ? '+' . $row['jumlah_selisih'] : $row['jumlah_selisih'] ?>
                        </span>
                    </td>
                    <td><?= e($row['alasan']) ?></td>
                    <td><?= e($row['nama_pengguna']) ?></td>
                    <td>
                        <a href="?hapus=<?= $row['id_penyesuaian'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus catatan ini?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Penyesuaian Stok</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Barang</label>
                        <select name="kode_barang" class="form-select" required>
                            <?php foreach ($barangList as $b): ?>
                                <option value="<?= e($b['kode_barang']) ?>"><?= e($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Jumlah Selisih (Gunakan minus `-` jika berkurang/rusak)</label>
                        <input type="number" name="jumlah_selisih" class="form-control" placeholder="Contoh: -2 atau 5" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Alasan</label>
                        <input type="text" name="alasan" class="form-control" placeholder="Barang rusak / selisih stok opname" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Petugas Pencatat</label>
                        <input type="text" class="form-control bg-light" value="<?= e(currentUser()['nama_pengguna']) ?>" readonly>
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