<?php
require 'config/koneksi.php';
requireRole(['admin']);

// 1. Relasi barang & kategori_barang (INNER JOIN 2 Tabel)
$q1 = "SELECT 
    b.kode_barang,
    b.nama_barang,
    k.nama_kategori,
    b.harga_beli,
    b.harga_jual,
    (b.harga_jual - b.harga_beli) AS margin_keuntungan,
    b.stok,
    b.satuan
FROM barang b
INNER JOIN kategori_barang k ON b.id_kategori = k.id_kategori
ORDER BY k.nama_kategori ASC, b.nama_barang ASC";
$lapMargin = $pdo->query($q1)->fetchAll();

// 2. Relasi penjualan, pelanggan & pengguna (LEFT JOIN & INNER JOIN 3 Tabel)
$q2 = "SELECT 
    p.no_nota,
    p.tgl_penjualan,
    COALESCE(pl.nama_pelanggan, 'Pelanggan Umum') AS nama_pelanggan,
    u.nama_pengguna AS nama_kasir,
    p.metode_bayar,
    p.total_bayar
FROM penjualan p
LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
INNER JOIN pengguna u ON p.id_pengguna = u.id_pengguna
ORDER BY p.tgl_penjualan DESC";
$lapPenjualan = $pdo->query($q2)->fetchAll();

// 3. Relasi pembelian, pemasok, detail_pembelian & barang (INNER JOIN 4 Tabel)
$q3 = "SELECT 
    pb.no_faktur,
    pb.tgl_pembelian,
    pm.nama_pemasok,
    b.nama_barang,
    dp.jumlah,
    b.satuan,
    dp.harga_satuan,
    dp.subtotal
FROM pembelian pb
INNER JOIN pemasok pm ON pb.id_pemasok = pm.id_pemasok
INNER JOIN detail_pembelian dp ON pb.no_faktur = dp.no_faktur
INNER JOIN barang b ON dp.kode_barang = b.kode_barang
ORDER BY pb.tgl_pembelian DESC, pb.no_faktur ASC";
$lapPembelian = $pdo->query($q3)->fetchAll();

// 4. Relasi detail_penjualan, barang & kategori_barang (INNER JOIN + GROUP BY)
$q4 = "SELECT 
    b.kode_barang,
    b.nama_barang,
    k.nama_kategori,
    SUM(dp.jumlah) AS total_terjual,
    b.satuan,
    SUM(dp.subtotal) AS total_pendapatan
FROM detail_penjualan dp
INNER JOIN barang b ON dp.kode_barang = b.kode_barang
INNER JOIN kategori_barang k ON b.id_kategori = k.id_kategori
GROUP BY b.kode_barang, b.nama_barang, k.nama_kategori, b.satuan
ORDER BY total_pendapatan DESC";
$lapProdukLaris = $pdo->query($q4)->fetchAll();

// 5. Relasi penyesuaian_stok, barang & pengguna (INNER JOIN 3 Tabel)
$q5 = "SELECT 
    ps.id_penyesuaian,
    ps.tgl_penyesuaian,
    b.kode_barang,
    b.nama_barang,
    ps.jumlah_selisih,
    ps.alasan,
    u.nama_pengguna AS petugas,
    u.role
FROM penyesuaian_stok ps
INNER JOIN barang b ON ps.kode_barang = b.kode_barang
INNER JOIN pengguna u ON ps.id_pengguna = u.id_pengguna
ORDER BY ps.tgl_penyesuaian DESC";
$lapAuditStok = $pdo->query($q5)->fetchAll();

require 'layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Laporan Relasional Toko</h3>
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="bi bi-printer me-1"></i>Cetak Halaman
    </button>
</div>

<!-- Navigasi Tab 5 Laporan -->
<ul class="nav nav-pills mb-3 gap-2" id="laporanTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab1" type="button">
            1. Margin Barang (2 Tabel)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab2" type="button">
            2. Penjualan & Kasir (3 Tabel)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab3" type="button">
            3. Rincian Kulakan (4 Tabel)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab4" type="button">
            4. Omzet per Produk (GROUP BY)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab5" type="button">
            5. Audit Stok (3 Tabel)
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1 -->
    <div class="tab-pane fade show active" id="tab1">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Relasi <code>barang</code> &amp; <code>kategori_barang</code> (INNER JOIN)</span>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#sql1">Lihat SQL</button>
            </div>
            <div class="collapse bg-dark text-light p-3" id="sql1"><pre class="mb-0 small"><?= e($q1) ?></pre></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Harga Beli</th>
                            <th>Harga Jual</th>
                            <th>Margin / Unit</th>
                            <th>Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lapMargin as $r): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?= e($r['kode_barang']) ?></span></td>
                            <td class="fw-semibold"><?= e($r['nama_barang']) ?></td>
                            <td><?= e($r['nama_kategori']) ?></td>
                            <td><?= rupiah($r['harga_beli']) ?></td>
                            <td><?= rupiah($r['harga_jual']) ?></td>
                            <td class="text-success fw-semibold">+<?= rupiah($r['margin_keuntungan']) ?></td>
                            <td><?= $r['stok'] ?> <?= e($r['satuan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2 -->
    <div class="tab-pane fade" id="tab2">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Relasi <code>penjualan</code>, <code>pelanggan</code> &amp; <code>pengguna</code> (LEFT JOIN &amp; INNER JOIN)</span>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#sql2">Lihat SQL</button>
            </div>
            <div class="collapse bg-dark text-light p-3" id="sql2"><pre class="mb-0 small"><?= e($q2) ?></pre></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Nota</th>
                            <th>Waktu Transaksi</th>
                            <th>Pelanggan</th>
                            <th>Kasir</th>
                            <th>Metode</th>
                            <th>Total Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lapPenjualan as $r): ?>
                        <tr>
                            <td class="fw-bold"><?= e($r['no_nota']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['tgl_penjualan'])) ?></td>
                            <td><?= e($r['nama_pelanggan']) ?></td>
                            <td><?= e($r['nama_kasir']) ?></td>
                            <td><span class="badge bg-info text-dark text-uppercase"><?= e($r['metode_bayar']) ?></span></td>
                            <td class="fw-semibold text-success"><?= rupiah($r['total_bayar']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3 -->
    <div class="tab-pane fade" id="tab3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Relasi <code>pembelian</code>, <code>pemasok</code>, <code>detail_pembelian</code> &amp; <code>barang</code> (4 Tabel)</span>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#sql3">Lihat SQL</button>
            </div>
            <div class="collapse bg-dark text-light p-3" id="sql3"><pre class="mb-0 small"><?= e($q3) ?></pre></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Faktur</th>
                            <th>Tanggal</th>
                            <th>Pemasok</th>
                            <th>Barang</th>
                            <th>Qty</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lapPembelian as $r): ?>
                        <tr>
                            <td class="fw-bold"><?= e($r['no_faktur']) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['tgl_pembelian'])) ?></td>
                            <td><?= e($r['nama_pemasok']) ?></td>
                            <td><?= e($r['nama_barang']) ?></td>
                            <td><?= $r['jumlah'] ?> <?= e($r['satuan']) ?></td>
                            <td><?= rupiah($r['harga_satuan']) ?></td>
                            <td class="fw-semibold text-primary"><?= rupiah($r['subtotal']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4 -->
    <div class="tab-pane fade" id="tab4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Relasi <code>detail_penjualan</code>, <code>barang</code> &amp; <code>kategori_barang</code> (Agregasi GROUP BY)</span>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#sql4">Lihat SQL</button>
            </div>
            <div class="collapse bg-dark text-light p-3" id="sql4"><pre class="mb-0 small"><?= e($q4) ?></pre></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Total Terjual</th>
                            <th>Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lapProdukLaris as $r): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= e($r['kode_barang']) ?></span></td>
                            <td class="fw-semibold"><?= e($r['nama_barang']) ?></td>
                            <td><?= e($r['nama_kategori']) ?></td>
                            <td><span class="badge bg-primary"><?= $r['total_terjual'] ?> <?= e($r['satuan']) ?></span></td>
                            <td class="fw-bold text-success"><?= rupiah($r['total_pendapatan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5 -->
    <div class="tab-pane fade" id="tab5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">Relasi <code>penyesuaian_stok</code>, <code>barang</code> &amp; <code>pengguna</code> (INNER JOIN 3 Tabel)</span>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#sql5">Lihat SQL</button>
            </div>
            <div class="collapse bg-dark text-light p-3" id="sql5"><pre class="mb-0 small"><?= e($q5) ?></pre></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Waktu</th>
                            <th>Barang</th>
                            <th>Selisih</th>
                            <th>Alasan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lapAuditStok as $r): ?>
                        <tr>
                            <td>#<?= $r['id_penyesuaian'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['tgl_penyesuaian'])) ?></td>
                            <td><span class="badge bg-dark me-1"><?= e($r['kode_barang']) ?></span> <?= e($r['nama_barang']) ?></td>
                            <td>
                                <?php $pos = $r['jumlah_selisih'] > 0; ?>
                                <span class="badge bg-<?= $pos ? 'success' : 'danger' ?>">
                                    <?= $pos ? '+' . $r['jumlah_selisih'] : $r['jumlah_selisih'] ?>
                                </span>
                            </td>
                            <td><?= e($r['alasan']) ?></td>
                            <td><?= e($r['petugas']) ?> <span class="text-muted small">(<?= e($r['role']) ?>)</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'layout/footer.php'; ?>