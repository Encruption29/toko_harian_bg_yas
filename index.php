<?php
require 'config/koneksi.php';
requireLogin();

$totalBarang    = $pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();
$totalPelanggan = $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
$totalOmzet     = $pdo->query("SELECT COALESCE(SUM(total_bayar), 0) FROM penjualan")->fetchColumn();
$totalBelanja   = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM pembelian")->fetchColumn();

$stokMenipis = $pdo->query("
    SELECT b.*, k.nama_kategori 
    FROM barang b 
    JOIN kategori_barang k ON b.id_kategori = k.id_kategori 
    WHERE b.stok <= b.stok_min 
    ORDER BY b.stok ASC
")->fetchAll();

$transaksiTerbaru = $pdo->query("
    SELECT p.*, COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan, u.nama_pengguna 
    FROM penjualan p
    LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    JOIN pengguna u ON p.id_pengguna = u.id_pengguna
    ORDER BY p.tgl_penjualan DESC LIMIT 5
")->fetchAll();

require 'layout/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Halo, <?= e(currentUser()['nama_pengguna']) ?></h3>
        <p class="text-muted small mb-0">Ringkasan inventaris dan aktivitas transaksi Toko Harian Bg Yas hari ini.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hasRole(['admin', 'kasir'])): ?>
            <a href="penjualan.php" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Transaksi Penjualan
            </a>
        <?php endif; ?>
        <?php if (hasRole(['admin', 'gudang'])): ?>
            <a href="pembelian.php" class="btn btn-light border">
                <i class="bi bi-bag-plus me-1"></i>Kulakan Barang
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- 4 Kartu KPI -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Produk</div>
                    <h4 class="fw-bold mb-1 tabular-nums"><?= $totalBarang ?> <span class="fs-6 fw-normal text-muted">item</span></h4>
                    <small class="text-secondary" style="font-size: 0.75rem;">Terdaftar di katalog</small>
                </div>
                <div class="kpi-icon-wrap" style="background: #f1f5f9; color: #334155;">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Pelanggan Tetap</div>
                    <h4 class="fw-bold mb-1 tabular-nums"><?= $totalPelanggan ?> <span class="fs-6 fw-normal text-muted">orang</span></h4>
                    <small class="text-secondary" style="font-size: 0.75rem;">Relasi opsional di nota</small>
                </div>
                <div class="kpi-icon-wrap" style="background: #e0f2fe; color: #0369a1;">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Omzet Penjualan</div>
                    <h5 class="fw-bold text-success mb-1 tabular-nums"><?= rupiah($totalOmzet) ?></h5>
                    <small class="text-secondary" style="font-size: 0.75rem;">Akumulasi seluruh nota</small>
                </div>
                <div class="kpi-icon-wrap" style="background: #dcfce7; color: #15803d;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Pembelian Stok</div>
                    <h5 class="fw-bold mb-1 tabular-nums" style="color: #0369a1;"><?= rupiah($totalBelanja) ?></h5>
                    <small class="text-secondary" style="font-size: 0.75rem;">Kulakan dari pemasok</small>
                </div>
                <div class="kpi-icon-wrap" style="background: #fef3c7; color: #b45309;">
                    <i class="bi bi-truck"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2 Tabel Utama -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Peringatan Stok Menipis
                </span>
                <span class="badge bg-danger"><?= count($stokMenipis) ?> perlu restock</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Sisa</th>
                            <th>Batas Min</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stokMenipis as $item): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?= e($item['kode_barang']) ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= e($item['nama_barang']) ?></div>
                                <small class="text-muted"><?= e($item['nama_kategori']) ?></small>
                            </td>
                            <td><span class="badge bg-danger"><?= $item['stok'] ?> <?= e($item['satuan']) ?></span></td>
                            <td class="text-muted tabular-nums"><?= $item['stok_min'] ?> <?= e($item['satuan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$stokMenipis): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle text-success fs-5 d-block mb-1"></i>
                                Semua stok barang berada di atas batas minimum.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-clock-history text-primary me-2"></i>5 Penjualan Terakhir
                </span>
                <?php if (hasRole(['admin', 'kasir'])): ?>
                    <a href="penjualan.php" class="small text-decoration-none fw-semibold" style="color: var(--brand-primary);">Lihat Semua &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Nota</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiTerbaru as $trx): ?>
                        <tr>
                            <td>
                                <span class="font-mono fw-semibold small"><?= e($trx['no_nota']) ?></span>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= date('d/m H:i', strtotime($trx['tgl_penjualan'])) ?></div>
                            </td>
                            <td><?= e($trx['nama_pelanggan']) ?></td>
                            <td><span class="badge bg-info text-uppercase"><?= e($trx['metode_bayar']) ?></span></td>
                            <td class="fw-semibold text-end tabular-nums"><?= rupiah($trx['total_bayar']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require 'layout/footer.php'; ?>