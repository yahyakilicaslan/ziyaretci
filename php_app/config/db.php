<?php
// =====================================================
// EVO SMART - Veritabani konfigurasyonu (self-healing)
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

function ensure_app_tables_if_missing(PDO $pdo) {
    // 3 sistem tablosu yoksa otomatik olustur (uzak DB'de izin varsa)
    static $checked = false;
    if ($checked) return;
    $checked = true;
    try {
        $r = $pdo->query("SHOW TABLES LIKE 'db_app_settings'")->fetch();
        if ($r) return; // mevcut

        $pdo->exec("CREATE TABLE IF NOT EXISTS `db_giris_log` (
          `id` bigint(20) NOT NULL AUTO_INCREMENT,
          `kart_no` varchar(64) NOT NULL,
          `musteri_id` int(11) DEFAULT NULL,
          `kAdi` varchar(128) DEFAULT NULL,
          `kSoyadi` varchar(128) DEFAULT NULL,
          `alan1` varchar(100) DEFAULT NULL,
          `alan2` varchar(100) DEFAULT NULL,
          `alan3` varchar(100) DEFAULT NULL,
          `foto` varchar(255) DEFAULT NULL,
          `durum` enum('izinli','izinsiz') NOT NULL DEFAULT 'izinsiz',
          `giris_zamani` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`), KEY `idx_giris` (`giris_zamani`), KEY `idx_kart` (`kart_no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `db_app_settings` (
          `skey` varchar(64) NOT NULL, `svalue` text NOT NULL,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`skey`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `db_pending_cards` (
          `id` bigint(20) NOT NULL AUTO_INCREMENT,
          `kart_no` varchar(64) NOT NULL,
          `eklenme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `islendi` tinyint(1) NOT NULL DEFAULT 0,
          PRIMARY KEY (`id`), KEY `idx_islendi` (`islendi`, `eklenme`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $defaults = [
            ['site_title', 'CAN ATABILGE SITESI GEÇIŞ KONTROL'],
            ['footer_text', 'EDIM Evo Smart Geçiş Kontrol Sistemi'],
            ['admin_password', '1234'],
            ['photo_log_path', 'uploads/log/'],
            ['photo_kisi_path', 'uploads/kisiler/'],
            ['serial_port', 'COM3'],
            ['serial_baud', '9600'],
            ['welcome_duration_ms', '5000'],
            ['warning_duration_ms', '4000'],
        ];
        $st = $pdo->prepare("INSERT IGNORE INTO db_app_settings (skey, svalue) VALUES (?, ?)");
        foreach ($defaults as $d) $st->execute($d);
    } catch (Exception $e) {
        // Yetki yoksa sessiz gec
        error_log('[evo] auto-create tables failed: ' . $e->getMessage());
    }
}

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
        ensure_app_tables_if_missing($pdo);
        return $pdo;
    } catch (PDOException $e) {
        if ($throw) throw $e;
        if (php_sapi_name() !== 'cli') {
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($uri, '/api/') !== false) {
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'error' => 'Veritabani baglantisi yok. Kurulumu tamamlayin.',
                    'detail' => $e->getMessage(),
                    'setup_url' => 'setup.php',
                ]);
                exit;
            }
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
