<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Reset log query jika bukan hasil redirect dari aksi sebelumnya
if (empty($_SESSION['sql_keep_next'])) {
    $_SESSION['sql_history'] = [];
}
$_SESSION['sql_keep_next'] = false;

register_shutdown_function(function () {
    foreach (headers_list() as $header) {
        if (stripos($header, 'Location:') === 0) {
            $_SESSION['sql_keep_next'] = true;
            break;
        }
    }
});

function logSqlQuery(string $sql, float $durationMs): void {
    $cleanSql = trim($sql);
    $firstWord = strtoupper(strtok($cleanSql, " \t\n\r("));
    $type = in_array($firstWord, ['SELECT', 'INSERT', 'UPDATE', 'DELETE']) ? $firstWord : 'TCL';

    $triggerNote = null;
    if ($type === 'INSERT' && stripos($cleanSql, 'INTO detail_penjualan') !== false) {
        $triggerNote = 'Trigger aktif: trg_dpenjualan_ai (otomatis mengurangi stok barang)';
    } elseif ($type === 'DELETE' && stripos($cleanSql, 'FROM detail_penjualan') !== false) {
        $triggerNote = 'Trigger aktif: trg_dpenjualan_ad (otomatis mengembalikan stok barang)';
    } elseif ($type === 'INSERT' && stripos($cleanSql, 'INTO detail_pembelian') !== false) {
        $triggerNote = 'Trigger aktif: trg_dpembelian_ai (otomatis menambah stok barang)';
    } elseif ($type === 'DELETE' && stripos($cleanSql, 'FROM detail_pembelian') !== false) {
        $triggerNote = 'Trigger aktif: trg_dpembelian_ad (otomatis mengurangi stok barang)';
    } elseif ($type === 'INSERT' && stripos($cleanSql, 'INTO penyesuaian_stok') !== false) {
        $triggerNote = 'Trigger aktif: trg_penyesuaian_ai (otomatis menyesuaikan stok sesuai selisih)';
    }

    $_SESSION['sql_history'][] = [
        'sql'     => $cleanSql,
        'type'    => $type,
        'time'    => round($durationMs, 2),
        'trigger' => $triggerNote,
    ];
}

class LoggedStatement {
    private PDOStatement $stmt;
    private string $sql;

    public function __construct(PDOStatement $stmt, string $sql) {
        $this->stmt = $stmt;
        $this->sql  = $sql;
    }

    public function execute(?array $params = null): bool {
        $start  = microtime(true);
        $result = $this->stmt->execute($params);
        $ms     = (microtime(true) - $start) * 1000;

        $renderedSql = $this->interpolateSql($this->sql, $params ?? []);
        logSqlQuery($renderedSql, $ms);

        return $result;
    }

    private function interpolateSql(string $sql, array $params): string {
        if (empty($params)) {
            return $sql;
        }
        $index = 0;
        return preg_replace_callback('/\?/', function () use ($params, &$index) {
            if (!array_key_exists($index, $params)) {
                return '?';
            }
            $val = $params[$index++];
            if ($val === null) {
                return 'NULL';
            }
            if (is_int($val) || is_float($val)) {
                return (string)$val;
            }
            return "'" . str_replace("'", "''", (string)$val) . "'";
        }, $sql);
    }

    public function __call(string $name, array $args) {
        return $this->stmt->$name(...$args);
    }
}

class DbLogger {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function prepare(string $sql): LoggedStatement {
        return new LoggedStatement($this->pdo->prepare($sql), $sql);
    }

    public function query(string $sql) {
        $start = microtime(true);
        $res   = $this->pdo->query($sql);
        $ms    = (microtime(true) - $start) * 1000;
        logSqlQuery($sql, $ms);
        return $res;
    }

    public function beginTransaction(): bool {
        logSqlQuery('START TRANSACTION;', 0);
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool {
        logSqlQuery('COMMIT;', 0);
        return $this->pdo->commit();
    }

    public function rollBack(): bool {
        logSqlQuery('ROLLBACK;', 0);
        return $this->pdo->rollBack();
    }
}

$host = '127.0.0.1';
$db   = 'db_toko_bg_yas';
$user = 'root';
$pass = '';

try {
    $rawPdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo = new DbLogger($rawPdo);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function showFlash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo "<div class='alert alert-{$f['type']} alert-dismissible fade show' role='alert'>
                {$f['message']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        unset($_SESSION['flash']);
    }
}

// --- HELPER AUTENTIKASI & HAK AKSES ROLE ---
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function hasRole(array $roles): bool {
    $u = currentUser();
    return $u !== null && in_array($u['role'], $roles, true);
}

function requireLogin(): void {
    if (currentUser() === null) {
        setFlash('warning', 'Silakan login terlebih dahulu.');
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $roles): void {
    requireLogin();
    if (!hasRole($roles)) {
        setFlash('danger', 'Akses ditolak: Role <strong>' . strtoupper(currentUser()['role']) . '</strong> tidak memiliki izin ke halaman tersebut.');
        header('Location: index.php');
        exit;
    }
}