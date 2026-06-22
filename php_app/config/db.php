<?php
// =====================================================
// EVO SMART - Veritabani konfigurasyonu
// Bilgiler: config/db.local.php icinde saklanir
// Eger dosya yoksa kurulum sihirbazi (setup.php) acilir
// =====================================================

$LOCAL_CFG = __DIR__ . '/db.local.php';

if (file_exists($LOCAL_CFG)) {
    $cfg = include $LOCAL_CFG;
} else {
    $cfg = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'mifare',
        'user' => 'root',
        'pass' => '',
    ];
}

define('DB_HOST', $cfg['host']);
define('DB_PORT', (int)$cfg['port']);
define('DB_NAME', $cfg['name']);
define('DB_USER', $cfg['user']);
define('DB_PASS', $cfg['pass']);

function db_connect($throw = false) {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
            PDO::ATTR_TIMEOUT => 4,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        if ($throw) throw $e;
        // Kurulu degilse setup'a yonlendir
        if (php_sapi_name() !== 'cli') {
            // API cagrisi mi?
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($uri, '/api/') !== false) {
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'error' => 'Veritabani baglantisi yok. Lutfen kurulumu tamamlayin.',
                    'detail' => $e->getMessage(),
                    'setup_url' => 'setup.php',
                ]);
                exit;
            }
            // Sayfa cagrisi: setup'a yonlendir
            $self = basename($_SERVER['PHP_SELF'] ?? '');
            if ($self !== 'setup.php') {
                header('Location: setup.php');
                exit;
            }
        }
        return null;
    }
}

function db() { return db_connect(); }

function get_setting($key, $default = '') {
    try {
        $pdo = db();
        if (!$pdo) return $default;
        $stmt = $pdo->prepare("SELECT svalue FROM db_app_settings WHERE skey=?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['svalue'] : $default;
    } catch (Exception $e) { return $default; }
}

function set_setting($key, $value) {
    $pdo = db();
    if (!$pdo) return false;
    $stmt = $pdo->prepare("INSERT INTO db_app_settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)");
    return $stmt->execute([$key, (string)$value]);
}
