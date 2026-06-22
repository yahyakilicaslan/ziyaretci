<?php
// =====================================================
// EVO SMART - Kurulum Sihirbazi
// DB bilgilerini test eder, eksik tablolari kurar, ayar dosyasi yazar
// =====================================================

$LOCAL_CFG = __DIR__ . '/config/db.local.php';
$message = '';
$status = '';
$success = false;

function try_pdo($host, $port, $user, $pass, $db = null) {
    $dsn = 'mysql:host=' . $host . ';port=' . (int)$port . ($db ? ';dbname=' . $db : '') . ';charset=utf8mb4';
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 4,
    ]);
}

function ensure_app_tables(PDO $pdo) {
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
      PRIMARY KEY (`id`),
      KEY `idx_giris` (`giris_zamani`),
      KEY `idx_kart` (`kart_no`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `db_app_settings` (
      `skey` varchar(64) NOT NULL,
      `svalue` text NOT NULL,
      `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`skey`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `db_pending_cards` (
      `id` bigint(20) NOT NULL AUTO_INCREMENT,
      `kart_no` varchar(64) NOT NULL,
      `eklenme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `islendi` tinyint(1) NOT NULL DEFAULT 0,
      PRIMARY KEY (`id`),
      KEY `idx_islendi` (`islendi`, `eklenme`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Varsayilan ayarlar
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
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['host'] ?? '127.0.0.1');
    $port = (int)($_POST['port'] ?? 3306);
    $user = trim($_POST['user'] ?? 'root');
    $pass = (string)($_POST['pass'] ?? '');
    $dbname = trim($_POST['dbname'] ?? 'mifare');
    $action = $_POST['action'] ?? 'test';

    try {
        $pdo = try_pdo($host, $port, $user, $pass, $dbname);

        // Kullanici tablolarinin varligini kontrol et
        $needTables = ['db_musteriler', 'db_kisiler', 'db_alan_1', 'db_alan_2', 'db_alan_3'];
        $missing = [];
        foreach ($needTables as $t) {
            $r = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($t))->fetch();
            if (!$r) $missing[] = $t;
        }

        if ($action === 'install') {
            // Eksik app tablolarini olustur
            ensure_app_tables($pdo);

            // Config dosyasini yaz
            $cfg = "<?php\nreturn [\n  'host' => " . var_export($host, true) . ",\n  'port' => $port,\n  'name' => " . var_export($dbname, true) . ",\n  'user' => " . var_export($user, true) . ",\n  'pass' => " . var_export($pass, true) . ",\n];\n";
            if (@file_put_contents($LOCAL_CFG, $cfg) === false) {
                throw new Exception('config/db.local.php dosyasi yazilamadi. Klasor izinlerini kontrol edin.');
            }

            // uploads klasorlerini olustur
            @mkdir(__DIR__ . '/uploads/log', 0777, true);
            @mkdir(__DIR__ . '/uploads/kisiler', 0777, true);

            $message = 'Kurulum tamamlandi! Sisteme yonlendiriliyorsunuz...';
            $status = 'ok';
            $success = true;
            if (empty($missing)) {
                $message .= ' (Tum tablolar mevcut)';
            } else {
                $message .= ' (Uyari: ' . count($missing) . ' kullanici tablosu bulunamadi: ' . implode(', ', $missing) . ' — mifare.sql import edilmemis olabilir, ama uygulama yine de calisir.)';
            }
        } else {
            // Sadece test
            $tableCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=" . $pdo->quote($dbname))->fetchColumn();
            $message = "Baglanti basarili. Veritabani '$dbname' icinde $tableCount tablo bulundu.";
            if (!empty($missing)) {
                $message .= " (Eksik: " . implode(', ', $missing) . ")";
            }
            $status = 'ok';
        }
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        // Eger DB yoksa, otomatik olusturmayi dene
        if ($action === 'install' && (strpos($msg, 'Unknown database') !== false || strpos($msg, '1049') !== false)) {
            try {
                $root = try_pdo($host, $port, $user, $pass, null);
                $root->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $dbname) . "` DEFAULT CHARACTER SET utf8mb4");
                $pdo = try_pdo($host, $port, $user, $pass, $dbname);
                ensure_app_tables($pdo);
                $cfg = "<?php\nreturn [\n  'host' => " . var_export($host, true) . ",\n  'port' => $port,\n  'name' => " . var_export($dbname, true) . ",\n  'user' => " . var_export($user, true) . ",\n  'pass' => " . var_export($pass, true) . ",\n];\n";
                @file_put_contents($LOCAL_CFG, $cfg);
                @mkdir(__DIR__ . '/uploads/log', 0777, true);
                @mkdir(__DIR__ . '/uploads/kisiler', 0777, true);
                $message = "Veritabani olusturuldu ve kurulum tamamlandi. UYARI: '$dbname' bos — lutfen mifare.sql dosyanizi phpMyAdmin'den import edin, aksi takdirde kart sorgulamalari calismaz.";
                $status = 'ok';
                $success = true;
            } catch (PDOException $e2) {
                $message = 'Veritabani olusturulamadi: ' . $e2->getMessage();
                $status = 'err';
            }
        } else {
            $message = 'Baglanti hatasi: ' . $msg;
            $status = 'err';
        }
    } catch (Exception $e) {
        $message = 'Hata: ' . $e->getMessage();
        $status = 'err';
    }
} else {
    // GET — formu mevcut konfig ile doldur
    if (file_exists($LOCAL_CFG)) {
        $cfg = include $LOCAL_CFG;
    } else {
        $cfg = ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'mifare', 'user' => 'root', 'pass' => ''];
    }
}
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>EVO SMART — Kurulum Sihirbazi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=6">
<style>
  .setup-wrap { max-width: 720px; margin: 60px auto; padding: 0 20px; }
  .setup-card { background: linear-gradient(180deg, rgba(15,24,34,0.92), rgba(11,17,24,0.95)); border: 1px solid var(--line-strong); border-radius: var(--radius-l); padding: 36px; box-shadow: var(--shadow-2); }
  .setup-header { display: flex; align-items: center; gap: 16px; margin-bottom: 28px; }
  .setup-header .icn { width: 56px; height: 56px; border-radius: 14px; background: linear-gradient(135deg, #1a3447, #0b1a26); display: grid; place-items: center; color: var(--ok); font-size: 26px; border: 1px solid var(--line-strong); box-shadow: 0 6px 24px rgba(37,208,145,0.25); }
  .setup-header h1 { margin: 0; font-size: 22px; font-weight: 800; }
  .setup-header p { margin: 2px 0 0; color: var(--ink-2); font-size: 13px; }
  .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 18px; font-size: 14px; line-height: 1.55; }
  .alert.ok { background: rgba(37,208,145,0.10); border: 1px solid rgba(37,208,145,0.35); color: #b6f3d8; }
  .alert.err { background: rgba(255,74,74,0.10); border: 1px solid rgba(255,74,74,0.35); color: #ffc8c8; }
  .row2 { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; }
  .help-box { background: rgba(24,180,255,0.06); border: 1px solid rgba(24,180,255,0.25); border-radius: 10px; padding: 14px 16px; font-size: 13px; color: var(--ink-1); margin-top: 18px; line-height: 1.6; }
  .help-box code { background: rgba(255,255,255,0.06); padding: 1px 6px; border-radius: 4px; font-family: 'JetBrains Mono', monospace; font-size: 12px; color: var(--accent); }
</style>
</head>
<body class="kiosk">
<div class="setup-wrap">
  <div class="setup-card">
    <div class="setup-header">
      <div class="icn"><i class="fa-solid fa-database"></i></div>
      <div>
        <h1>EVO SMART — Kurulum Sihirbazi</h1>
        <p>Veritabani bilgilerini girin, sistem otomatik kurulsun.</p>
      </div>
    </div>

    <?php if ($message): ?>
      <div class="alert <?= $status==='ok' ? 'ok' : 'err' ?>">
        <i class="fa-solid <?= $status==='ok' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <script>setTimeout(() => location.href = 'index.php', 3500);</script>
      <div style="background: rgba(255,176,32,0.10); border: 1px solid rgba(255,176,32,0.4); border-radius: 12px; padding: 16px 18px; margin: 14px 0; color: #ffe5b3;">
        <i class="fa-solid fa-key"></i>
        <b>Varsayılan yönetici şifresi: <span class="mono" style="color:var(--accent);font-size:18px;">1234</span></b><br>
        <span style="font-size:13px; opacity:.85;">Bu şifre düzenle/sil/ayar kaydet işlemlerinde sorulur. <b>Ayarlar → Yönetici Şifresi</b> bölümünden değiştirin.</span>
      </div>
      <div style="text-align: center; padding: 20px;">
        <a href="index.php" class="btn btn--primary"><i class="fa-solid fa-arrow-right"></i> Ana Ekrana Git</a>
      </div>
    <?php else: ?>

    <form method="POST" autocomplete="off">
      <div class="form-grid" style="grid-template-columns: 2fr 1fr; gap: 14px;">
        <div class="form-field">
          <label>Veritabani Sunucusu (Host / IP)</label>
          <input class="input mono" name="host" value="<?= htmlspecialchars($cfg['host']) ?>" placeholder="127.0.0.1 veya 192.168.1.50" required>
          <span class="hint">XAMPP yerelse: 127.0.0.1 — Uzak PC ise IP adresi</span>
        </div>
        <div class="form-field">
          <label>Port</label>
          <input class="input mono" name="port" value="<?= htmlspecialchars($cfg['port']) ?>" placeholder="3306" required>
        </div>
      </div>

      <div class="form-grid" style="grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 14px;">
        <div class="form-field">
          <label>Kullanici Adi</label>
          <input class="input mono" name="user" value="<?= htmlspecialchars($cfg['user']) ?>" placeholder="root" required>
        </div>
        <div class="form-field">
          <label>Sifre</label>
          <input class="input mono" type="text" name="pass" value="<?= htmlspecialchars($cfg['pass']) ?>" placeholder="(bos olabilir)">
          <span class="hint">XAMPP varsayilan: bos</span>
        </div>
      </div>

      <div class="form-field" style="margin-top: 14px;">
        <label>Veritabani Adi</label>
        <input class="input mono" name="dbname" value="<?= htmlspecialchars($cfg['name']) ?>" placeholder="mifare" required>
        <span class="hint">Yoksa otomatik olusturulur. Mevcut mifare.sql dosyaniz phpMyAdmin'den bu veritabanina import edilmis olmalidir.</span>
      </div>

      <div style="display: flex; gap: 10px; margin-top: 22px; justify-content: flex-end;">
        <button class="btn btn--ghost" name="action" value="test"><i class="fa-solid fa-flask"></i> Baglantiyi Test Et</button>
        <button class="btn btn--primary" name="action" value="install"><i class="fa-solid fa-bolt"></i> Kur ve Baslat</button>
      </div>
    </form>

    <div class="help-box">
      <b><i class="fa-solid fa-circle-info"></i> Kurulum Adimlari</b><br>
      1. XAMPP'i ac, Apache + MySQL'i baslat.<br>
      2. <code>http://localhost/phpmyadmin</code> ac, mevcut <code>mifare.sql</code> dosyanizi import et (yoksa bu sihirbaz bos DB olusturur).<br>
      3. Yukaridaki formu doldur, <b>Kur ve Baslat</b>'a bas.<br>
      4. Eksik 3 sistem tablosu (<code>db_app_settings</code>, <code>db_giris_log</code>, <code>db_pending_cards</code>) otomatik olusturulur.<br>
      5. <code>config/db.local.php</code> dosyasi yazilir — bir daha bu ekran gosterilmez.<br>
      <br>
      <b>Uzak DB?</b> Diger PC'de MySQL'in dis baglantiya acik oldugundan ve <code>3306</code> portunun firewall'da serbest oldugundan emin olun.
    </div>

    <?php endif; ?>
  </div>
</div>
</body>
</html>
