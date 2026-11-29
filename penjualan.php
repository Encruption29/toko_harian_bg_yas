<?php
require 'config/koneksi.php';
requireRole(['admin', 'kasir']);

if (isset($_POST['simpan_nota'])) {
    try {
        $pdo->beginTransaction();

        $noNota      = trim($_POST['no_nota']);
        $idPelanggan = $_POST['id_pelanggan'] !== '' ? $_POST['id_pelanggan'] : null;
        $idPengguna  = currentUser()['id_pengguna'];
        $metodeBayar = $_POST['metode_bayar'];

        $kodeList   = $_POST['kode_barang'] ?? [];
        $jumlahList = $_POST['jumlah'] ?? [];
        $hargaList  = $_POST['harga_satuan'] ?? [];

        $totalBayar = 0;
        $items = [];
        for ($i = 0; $i < count($kodeList); $i++) {
            if ($kodeList[$i] === '' || (int)$jumlahList[$i] <= 0) continue;
            $qty = (int)$jumlahList[$i];
            $hrg = (float)$hargaList[$i];
            $sub = $qty * $hrg;
            $totalBayar += $sub;
            $items[] = ['kode' => $kodeList[$i], 'qty' => $qty, 'hrg' => $hrg, 'sub' => $sub];
        }

        if (empty($items)) {
            throw new Exception("Minimal pilih 1 barang untuk disimpan.");
        }

        $stmt = $pdo->prepare("INSERT INTO penjualan (no_nota, tgl_penjualan, id_pelanggan, id_pengguna, metode_bayar, total_bayar) VALUES (?, NOW(), ?, ?, ?, ?)");
        $stmt->execute([$noNota, $idPelanggan, $idPengguna, $metodeBayar, $totalBayar]);

        $stmtDet = $pdo->prepare("INSERT INTO detail_penjualan (no_nota, kode_barang, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $stmtDet->execute([$noNota, $it['kode'], $it['qty'], $it['hrg'], $it['sub']]);
        }

        $pdo->commit();
        setFlash('success', "Transaksi $noNota berhasil disimpan & stok otomatis berkurang.");
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', "Gagal menyimpan transaksi: " . $e->getMessage());
    }
    header('Location: penjualan.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $pdo->beginTransaction();
        $nota = $_GET['hapus'];
        $pdo->prepare("DELETE FROM detail_penjualan WHERE no_nota = ?")->execute([$nota]);
        $pdo->prepare("DELETE FROM penjualan WHERE no_nota = ?")->execute([$nota]);
        $pdo->commit();
        setFlash('success', "Nota $nota dihapus dan stok barang telah dikembalikan.");
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', "Gagal menghapus nota.");
    }
    header('Location: penjualan.php');
    exit;
}

$notaOtomatis  = 'NT-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
$barangList    = $pdo->query("SELECT kode_barang, nama_barang, harga_jual, stok, satuan FROM barang ORDER BY nama_barang ASC")->fetchAll();
$pelangganList = $pdo->query("SELECT id_pelanggan, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC")->fetchAll();

$penjualanList = $pdo->query("
    SELECT p.*, COALESCE(pl.nama_pelanggan, 'Umum') AS nama_pelanggan, u.nama_pengguna
    FROM penjualan p
    LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    ORDER BY p.tgl_penjualan DESC
")->fetchAll();

require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Transaksi Penjualan</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNota">
        <i class="bi bi-cart-plus me-1"></i>Buat Nota Baru
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Nota</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Total Bayar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penjualanList as $p): ?>
                <tr>
                    <td class="fw-bold"><?= e($p['no_nota']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['tgl_penjualan'])) ?></td>
                    <td><?= e($p['nama_pelanggan']) ?></td>
                    <td><?= e($p['nama_pengguna']) ?></td>
                    <td><span class="badge bg-info text-dark text-uppercase"><?= e($p['metode_bayar']) ?></span></td>
                    <td class="fw-semibold text-success"><?= rupiah($p['total_bayar']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#detail<?= e($p['no_nota']) ?>">
                            <i class="bi bi-eye"></i> Detail
                        </button>
                        <a href="?hapus=<?= urlencode($p['no_nota']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus nota ini? Stok akan dikembalikan.')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail Item Nota -->
<?php foreach ($penjualanList as $p): ?>
<div class="modal fade" id="detail<?= e($p['no_nota']) ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-white">
            <div class="modal-header">
                <h5 class="modal-title">Detail Nota <?= e($p['no_nota']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php
                $stmtD = $pdo->prepare("SELECT d.*, b.nama_barang, b.satuan FROM detail_penjualan d JOIN barang b ON d.kode_barang = b.kode_barang WHERE d.no_nota = ?");
                $stmtD->execute([$p['no_nota']]);
                $details = $stmtD->fetchAll();
                ?>
                <table class="table table-sm">
                    <thead><tr><th>Barang</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($details as $d): ?>
                        <tr>
                            <td><?= e($d['nama_barang']) ?></td>
                            <td><?= rupiah($d['harga_satuan']) ?></td>
                            <td><?= $d['jumlah'] ?> <?= e($d['satuan']) ?></td>
                            <td><?= rupiah($d['subtotal']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Modal Tambah Nota -->
<div class="modal fade" id="modalNota" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Input Penjualan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">No. Nota</label>
                            <input type="text" name="no_nota" class="form-control" value="<?= $notaOtomatis ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Pelanggan</label>
                            <select name="id_pelanggan" class="form-select">
                                <option value="">-- Umum --</option>
                                <?php foreach ($pelangganList as $pl): ?>
                                    <option value="<?= $pl['id_pelanggan'] ?>"><?= e($pl['nama_pelanggan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kasir Bertugas</label>
                            <input type="text" class="form-control bg-light" value="<?= e(currentUser()['nama_pengguna']) ?>" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Metode Bayar</label>
                            <select name="metode_bayar" class="form-select">
                                <option value="tunai">Tunai</option>
                                <option value="qris">QRIS</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>
                    </div>

                    <table class="table table-bordered" id="tabelItem">
                        <thead class="table-light">
                            <tr><th>Pilih Barang</th><th width="140">Harga</th><th width="100">Qty</th><th width="50"></th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <select name="kode_barang[]" class="form-select pilih-barang" onchange="isiHarga(this)" required>
                                        <option value="" data-harga="0">-- Pilih Barang --</option>
                                        <?php foreach ($barangList as $b): ?>
                                            <option value="<?= e($b['kode_barang']) ?>" data-harga="<?= (int)$b['harga_jual'] ?>">
                                                <?= e($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="harga_satuan[]" class="form-control harga-input" readonly required></td>
                                <td><input type="number" name="jumlah[]" class="form-control" min="1" value="1" required></td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusBaris(this)">X</button></td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="tambahBaris()">+ Tambah Item</button>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="simpan_nota" class="btn btn-success">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function isiHarga(selectEl) {
    const harga = selectEl.options[selectEl.selectedIndex].getAttribute('data-harga') || 0;
    selectEl.closest('tr').querySelector('.harga-input').value = harga;
}
function tambahBaris() {
    const tbody = document.querySelector('#tabelItem tbody');
    const clone = tbody.rows[0].cloneNode(true);
    clone.querySelector('select').selectedIndex = 0;
    clone.querySelector('.harga-input').value = '';
    clone.querySelector('input[type="number"]:not(.harga-input)').value = 1;
    tbody.appendChild(clone);
}
function hapusBaris(btn) {
    const tbody = document.querySelector('#tabelItem tbody');
    if (tbody.rows.length > 1) btn.closest('tr').remove();
}
</script>
<?php require 'layout/footer.php'; ?>