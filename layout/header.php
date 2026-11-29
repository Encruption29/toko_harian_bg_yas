<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userLogin   = currentUser();
$userRole    = $userLogin['role'] ?? '';
$initials    = strtoupper(substr($userLogin['nama_pengguna'] ?? 'U', 0, 2));

$pageTitles = [
    'index.php'       => 'Ringkasan Operasional',
    'barang.php'      => 'Inventaris & Master Barang',
    'kategori.php'    => 'Kategori Produk',
    'pelanggan.php'   => 'Data Pelanggan Tetap',
    'pemasok.php'     => 'Daftar Pemasok',
    'pengguna.php'    => 'Manajemen Akun & Role',
    'penjualan.php'   => 'Kasir & Transaksi Penjualan',
    'pembelian.php'   => 'Kulakan & Barang Masuk',
    'penyesuaian.php' => 'Stok Opname & Penyesuaian',
    'laporan.php'     => 'Laporan Analitik Relasional',
];
$activeTitle = $pageTitles[$currentPage] ?? 'Sistem Toko';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($activeTitle) ?> &mdash; Toko Harian Bg Yas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0">
        <!-- Sidebar Desktop -->
        <aside class="col-lg-2 d-none d-lg-flex app-sidebar p-3 position-sticky top-0" style="height: 100vh; overflow-y: auto;">
            <div class="w-100">
                <div class="brand-box">
                    <div class="brand-icon"><i class="bi bi-shop"></i></div>
                    <div>
                        <div class="fw-bold text-white lh-sm">Toko Bg Yas</div>
                        <small class="text-secondary" style="font-size: 0.72rem;">POS &amp; Inventory DB</small>
                    </div>
                </div>

                <div class="user-pill-card">
                    <div class="user-avatar"><?= e($initials) ?></div>
                    <div class="overflow-hidden">
                        <div class="small fw-semibold text-white text-truncate"><?= e($userLogin['nama_pengguna'] ?? '-') ?></div>
                        <span class="badge bg-primary text-uppercase" style="font-size: 0.64rem; padding: 2px 6px;">
                            <?= e($userRole) ?>
                        </span>
                    </div>
                </div>

                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">
                            <i class="bi bi-grid-1x2-fill"></i>Dashboard
                        </a>
                    </li>

                    <div class="sidebar-section-label">Master Data</div>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'barang.php' ? 'active' : '' ?>" href="barang.php">
                            <i class="bi bi-box-seam-fill"></i>Data Barang
                        </a>
                    </li>

                    <?php if (hasRole(['admin', 'gudang'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'kategori.php' ? 'active' : '' ?>" href="kategori.php">
                            <i class="bi bi-tags-fill"></i>Kategori Barang
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (hasRole(['admin', 'kasir'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'pelanggan.php' ? 'active' : '' ?>" href="pelanggan.php">
                            <i class="bi bi-people-fill"></i>Pelanggan
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (hasRole(['admin', 'gudang'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'pemasok.php' ? 'active' : '' ?>" href="pemasok.php">
                            <i class="bi bi-truck"></i>Pemasok
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (hasRole(['admin'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'pengguna.php' ? 'active' : '' ?>" href="pengguna.php">
                            <i class="bi bi-shield-lock-fill"></i>Pengguna
                        </a>
                    </li>
                    <?php endif; ?>

                    <div class="sidebar-section-label">Operasional</div>
                    <?php if (hasRole(['admin', 'kasir'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'penjualan.php' ? 'active' : '' ?>" href="penjualan.php">
                            <i class="bi bi-receipt-cutoff"></i>Penjualan
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (hasRole(['admin', 'gudang'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'pembelian.php' ? 'active' : '' ?>" href="pembelian.php">
                            <i class="bi bi-bag-plus-fill"></i>Pembelian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'penyesuaian.php' ? 'active' : '' ?>" href="penyesuaian.php">
                            <i class="bi bi-sliders2"></i>Penyesuaian Stok
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (hasRole(['admin'])): ?>
                    <div class="sidebar-section-label">Analitik</div>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'laporan.php' ? 'active' : '' ?>" href="laporan.php">
                            <i class="bi bi-bar-chart-line-fill"></i>Laporan Relasional
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 w-100">
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100 d-flex align-items-center justify-content-center gap-2" onclick="return confirm('Keluar dari sistem?')">
                    <i class="bi bi-box-arrow-left"></i>Keluar Sesi
                </a>
            </div>
        </aside>

        <!-- Konten Utama -->
        <div class="col-lg-10 d-flex flex-column min-vh-100">
            <!-- Topbar -->
            <header class="app-topbar d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                        <i class="bi bi-list"></i>
                    </button>
                    <div>
                        <span class="text-muted small d-none d-sm-inline">Toko Harian Bg Yas / </span>
                        <span class="fw-semibold text-dark small"><?= e($activeTitle) ?></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted small d-none md-inline d-md-inline">
                        <i class="bi bi-calendar3 me-1"></i><?= date('d M Y') ?>
                    </span>
                    <span class="badge bg-dark">db_toko_bg_yas</span>
                </div>
            </header>

            <!-- Drawer Mobile -->
            <div class="offcanvas offcanvas-start app-sidebar text-white" tabindex="-1" id="mobileSidebar" style="width: 260px;">
                <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
                    <h6 class="offcanvas-title fw-bold"><i class="bi bi-shop text-success me-2"></i>Toko Bg Yas</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column p-3">
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php"><i class="bi bi-grid-1x2-fill"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'barang.php' ? 'active' : '' ?>" href="barang.php"><i class="bi bi-box-seam-fill"></i>Data Barang</a></li>
                        <?php if (hasRole(['admin', 'gudang'])): ?>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'kategori.php' ? 'active' : '' ?>" href="kategori.php"><i class="bi bi-tags-fill"></i>Kategori Barang</a></li>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'pemasok.php' ? 'active' : '' ?>" href="pemasok.php"><i class="bi bi-truck"></i>Pemasok</a></li>
                        <?php endif; ?>
                        <?php if (hasRole(['admin', 'kasir'])): ?>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'pelanggan.php' ? 'active' : '' ?>" href="pelanggan.php"><i class="bi bi-people-fill"></i>Pelanggan</a></li>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'penjualan.php' ? 'active' : '' ?>" href="penjualan.php"><i class="bi bi-receipt-cutoff"></i>Penjualan</a></li>
                        <?php endif; ?>
                        <?php if (hasRole(['admin', 'gudang'])): ?>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'pembelian.php' ? 'active' : '' ?>" href="pembelian.php"><i class="bi bi-bag-plus-fill"></i>Pembelian</a></li>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'penyesuaian.php' ? 'active' : '' ?>" href="penyesuaian.php"><i class="bi bi-sliders2"></i>Penyesuaian Stok</a></li>
                        <?php endif; ?>
                        <?php if (hasRole(['admin'])): ?>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'pengguna.php' ? 'active' : '' ?>" href="pengguna.php"><i class="bi bi-shield-lock-fill"></i>Pengguna</a></li>
                        <li class="nav-item"><a class="nav-link <?= $currentPage === 'laporan.php' ? 'active' : '' ?>" href="laporan.php"><i class="bi bi-bar-chart-line-fill"></i>Laporan Relasional</a></li>
                        <?php endif; ?>
                    </ul>
                    <div class="mt-auto pt-3">
                        <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">Keluar Sesi</a>
                    </div>
                </div>
            </div>

            <main class="p-3 p-md-4 flex-grow-1">
                <?php showFlash(); ?>