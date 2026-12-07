<?php
require 'config/koneksi.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if (isset($_POST['login'])) {
    $username = strtolower(trim($_POST['username']));
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        $isValid = password_verify($password, $user['password']) || ($password === $user['password']);
        if ($isValid) {
            if ($password === $user['password']) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?");
                $upd->execute([$hashed, $user['id_pengguna']]);
            }

            $_SESSION['user'] = [
                'id_pengguna'   => $user['id_pengguna'],
                'nama_pengguna' => $user['nama_pengguna'],
                'username'      => $user['username'],
                'role'          => $user['role'],
            ];
            setFlash('success', "Selamat datang kembali, <strong>" . e($user['nama_pengguna']) . "</strong> (Role: " . strtoupper($user['role']) . ").");
            header('Location: index.php');
            exit;
        }
    }
    $error = 'Username atau password tidak sesuai.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem &mdash; Toko Harian Bg Yas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-white">
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Panel Kiri (Visual & Arsitektur Sistem) -->
        <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5 text-white" style="background: radial-gradient(circle at top right, #064e3b 0%, #0f172a 55%);">
            <div class="d-flex align-items-center gap-3">
                <div class="brand-icon"><i class="bi bi-shop"></i></div>
                <div>
                    <div class="fw-bold fs-5">Toko Harian Bg Yas</div>
                    <div class="text-secondary small">Sistem Basis Data Penjualan &amp; Inventaris</div>
                </div>
            </div>

            <div class="my-auto py-4" style="max-width: 480px;">
                <span class="badge bg-primary mb-3">10 Tabel Relasional &bull; 3NF &bull; Otomatisasi Stok</span>
                <h2 class="fw-bold display-6 mb-3">Kontrol stok dan transaksi harian dalam satu sistem terintegrasi.</h2>
                <p class="text-secondary mb-4">
                    Dirancang dengan pembagian hak akses berbasis peran (Admin, Kasir, Gudang), sinkronisasi stok otomatis pada setiap transaksi, serta pemantauan query SQL secara langsung.
                </p>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08);">
                            <div class="fw-semibold text-white small mb-1"><i class="bi bi-shield-check text-success me-1"></i>Role-Based Access</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">Pemisahan menu kasir, gudang, dan admin.</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08);">
                            <div class="fw-semibold text-white small mb-1"><i class="bi bi-terminal text-warning me-1"></i>Live SQL Monitor</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">Inspeksi query CRUD &amp; transaksi real-time.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="small text-secondary font-mono">
                Database: db_toko_bg_yas &bull; PHP PDO &amp; MySQL
            </div>
        </div>

        <!-- Panel Kanan (Form Login) -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5" style="background-color: #f8fafc;">
            <div class="w-100" style="max-width: 410px;">
                <div class="mb-4">
                    <div class="d-lg-none d-flex align-items-center gap-2 mb-3">
                        <div class="brand-icon"><i class="bi bi-shop"></i></div>
                        <span class="fw-bold fs-5">Toko Harian Bg Yas</span>
                    </div>
                    <h3 class="fw-bold mb-1">Masuk ke Dasbor</h3>
                    <p class="text-muted small mb-0">Gunakan akun petugas sesuai peran operasional Anda.</p>
                </div>

                <?php showFlash(); ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                        <i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" id="inputUser" name="username" class="form-control" placeholder="Contoh: raihan" required autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" id="inputPass" name="password" class="form-control" placeholder="Masukkan password" required>
                            </div>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100 py-2">
                            Masuk ke Sistem <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </form>
                </div>

                <!-- Quick Demo Login untuk Presentasi -->
                <div class="card mt-3 p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold text-secondary">Isi Cepat Akun Demo</span>
                        <span class="badge bg-secondary">Pass: 123456</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-light border w-100 text-start" onclick="isiDemo('raihan')">
                                <span class="badge bg-primary me-1">Admin</span>raihan
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-light border w-100 text-start" onclick="isiDemo('gunawan')">
                                <span class="badge bg-info me-1">Kasir</span>gunawan
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-light border w-100 text-start" onclick="isiDemo('ilham')">
                                <span class="badge bg-info me-1">Kasir</span>ilham
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-light border w-100 text-start" onclick="isiDemo('aji')">
                                <span class="badge bg-warning me-1">Gudang</span>aji
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function isiDemo(username) {
    document.getElementById('inputUser').value = username;
    document.getElementById('inputPass').value = '123456';
}
</script>
</body>
</html>