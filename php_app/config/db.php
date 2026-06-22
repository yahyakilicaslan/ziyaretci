<?php
// =====================================================
// EVO SMART Geçiş Kontrol Sistemi
// Veritabanı yapılandırması
// =====================================================
// XAMPP varsayılan ayarları için: kullanıcı=root, şifre=''

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'mifare');
define('DB_USER', 'root');
define('DB_PASS', '');

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'DB bağlantı hatası: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

function get_setting($key, $default = '') {
    $stmt = db()->prepare("SELECT svalue FROM db_app_settings WHERE skey=?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['svalue'] : $default;
}

function set_setting($key, $value) {
    $stmt = db()->prepare("INSERT INTO db_app_settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)");
    $stmt->execute([$key, $value]);
}
