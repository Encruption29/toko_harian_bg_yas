<?php
require 'config/koneksi.php';
requireRole(['admin', 'gudang']);

if (isset($_POST['simpan_faktur'])) {
    try {
        $pdo->beginTransaction();

        $noFaktur   = trim($_POST['no_faktur']);
        $tglBeli    = $_POST['tgl_pembelian'];
        $idPemasok  = $_POST['id_pemasok'];
        $idPengguna = currentUser()['id_pengguna'];

        $kodeList   = $_POST['kode_barang'] ?? [];
        $jumlahList = $_POST['jumlah'] ?? [];
        $hargaList  = $_POST['harga_satuan'] ?? [];

        $total = 0;
        $items = [];
        for ($i = 0; $i < count($kodeList); $i++) {
            if ($kodeList[$i] === '' || (int)$jumlahList[$i] <= 0) continue;
            $qty = (int)$jumlahList[$i];
            $hrg = (float)$hargaList[$i];
            $sub = $qty * $hrg;
            $total += $sub;
            $items[] = ['kode' => $kodeList[$i], 'qty' => $qty, 'hrg' => $hrg, 'sub' => $sub];
        }

        if (empty($items)) {
            throw new Exception("Minimal pilih 1 barang untuk faktur pembelian.");
        }

        $stmt = $pdo->prepare("INSERT INTO pembelian (no_faktur, tgl_pembelian, id_pemasok, id_pengguna, total) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$noFaktur, $tglBeli, $idPemasok, $idPengguna, $total]);

        $stmtDet = $pdo->prepare("INSERT INTO detail_pembelian (no_faktur, kode_barang, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $stmtDet->execute([$noFaktur, $it['kode'], $it['qty'], $it['hrg'], $it['sub']]);
        }

        $pdo->commit();
        setFlash('success', "Faktur $noFaktur berhasil disimpan & stok otomatis bertambah.");
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', "Gagal menyimpan pembelian: " . $e->getMessage());
    }
    header('Location: pembelian.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $pdo->beginTransaction();
        $faktur = $_GET['hapus'];
        $pdo->prepare("DELETE FROM detail_pembelian WHERE no_faktur = ?")->execute([$faktur]);
        $pdo->prepare("DELETE FROM pembelian WHERE no_faktur = ?")->execute([$faktur]);
        $pdo->commit();
        setFlash('success', "Faktur $faktur dihapus dan stok telah disesuaikan kembali.");
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', "Gagal menghapus faktur.");
    }
    header('Location: pembelian.php');
    exit;
}

$fakturOtomatis = 'FK-' . date('Ymd') . '-' . str_pad(rand(1, 99), 2, '0', STR_PAD_LEFT);
$barangList     = $pdo->query("SELECT kode_barang, nama_barang, harga_beli, stok FROM barang ORDER BY nama_barang ASC")->fetchAll();
$pemasokList    = $pdo->query("SELECT id_pemasok, nama_pemasok FROM pemasok ORDER BY nama_pemasok ASC")->fetchAll();

$pembelianList = $pdo->query("
    SELECT pb.*, pm.nama_pemasok, u.nama_pengguna
    FROM pembelian pb
    JOIN pemasok pm ON pb.id_pemasok = pm.id_pemasok
    JOIN pengguna u ON pb.id_pengguna = u.id_pengguna
    ORDER BY pb.tgl_pembelian DESC, pb.no_faktur DESC
")->fetchAll();

require 'layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Transaksi Pembelian (Kulakan)</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalFaktur">
        <i class="bi bi-bag-plus me-1"></i>Input Pembelian Baru
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Faktur</th>
                    <th>Tanggal</th>
                    <th>Pemasok</th>
                    <th>Petugas</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pembelianList as $pb): ?>
                <tr>
                    <td class="fw-bold"><?= e($pb['no_faktur']) ?></td>
                    <td><?= date('d/m/Y', strtotime($pb['tgl_pembelian'])) ?></td>
                    <td><?= e($pb['nama_pemasok']) ?></td>
                    <td><?= e($pb['nama_pengguna']) ?></td>
                    <td class="fw-semibold text-primary"><?= rupiah($pb['total']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#detail<?= e($pb['no_faktur']) ?>">
                            <i class="bi bi-eye"></i> Detail
                        </button>
                        <a href="?hapus=<?= urlencode($pb['no_faktur']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus faktur ini?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail Faktur -->
<?php foreach ($pembelianList as $pb): ?>
<div class="modal fade" id="detail<?= e($pb['no_faktur']) ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-white">
            <div class="modal-header">
                <h5 class="modal-title">Detail Faktur <?= e($pb['no_faktur']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php
                $stmtD = $pdo->prepare("SELECT d.*, b.nama_barang, b.satuan FROM detail_pembelian d JOIN barang b ON d.kode_barang = b.kode_barang WHERE d.no_faktur = ?");
                $stmtD->execute([$pb['no_faktur']]);
                $details = $stmtD->fetchAll();
                ?>
                <table class="table table-sm">
                    <thead><tr><th>Barang</th><th>Harga Beli</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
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

<!-- Modal Tambah Faktur -->
<div class="modal fade" id="modalFaktur" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-white">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Input Faktur Pembelian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">No. Faktur</label>
                            <input type="text" name="no_faktur" class="form-control" value="<?= $fakturOtomatis ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tgl_pembelian" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Pemasok</label>
                            <select name="id_pemasok" class="form-select" required>
                                <?php foreach ($pemasokList as $pm): ?>
                                    <option value="<?= $pm['id_pemasok'] ?>"><?= e($pm['nama_pemasok']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Petugas Gudang</label>
                            <input type="text" class="form-control bg-light" value="<?= e(currentUser()['nama_pengguna']) ?>" readonly>
                        </div>
                    </div>

                    <table class="table table-bordered" id="tabelBeli">
                        <thead class="table-light">
                            <tr><th>Pilih Barang</th><th width="140">Harga Beli</th><th width="100">Qty</th><th width="50"></th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <select name="kode_barang[]" class="form-select" onchange="isiHargaBeli(this)" required>
                                        <option value="" data-harga="0">-- Pilih Barang --</option>
                                        <?php foreach ($barangList as $b): ?>
                                            <option value="<?= e($b['kode_barang']) ?>" data-harga="<?= (int)$b['harga_beli'] ?>">
                                                <?= e($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="harga_satuan[]" class="form-control harga-input" required></td>
                                <td><input type="number" name="jumlah[]" class="form-control" min="1" value="1" required></td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusBarisBeli(this)">X</button></td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="tambahBarisBeli()">+ Tambah Item</button>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="simpan_faktur" class="btn btn-primary">Simpan Faktur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function isiHargaBeli(selectEl) {
    const harga = selectEl.options[selectEl.selectedIndex].getAttribute('data-harga') || 0;
    selectEl.closest('tr').querySelector('.harga-input').value = harga;
}
function tambahBarisBeli() {
    const tbody = document.querySelector('#tabelBeli tbody');
    const clone = tbody.rows[0].cloneNode(true);
    clone.querySelector('select').selectedIndex = 0;
    clone.querySelector('.harga-input').value = '';
    clone.querySelector('input[type="number"]:not(.harga-input)').value = 1;
    tbody.appendChild(clone);
}
function hapusBarisBeli(btn) {
    const tbody = document.querySelector('#tabelBeli tbody');
    if (tbody.rows.length > 1) btn.closest('tr').remove();
}
</script>
<?php require 'layout/footer.php'; ?>