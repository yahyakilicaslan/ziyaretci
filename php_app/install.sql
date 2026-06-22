-- =====================================================
-- EVO SMART Geçiş Kontrol Sistemi - Ek Kurulum
-- Mevcut "mifare" veritabanı üzerine çalıştırın
-- =====================================================

USE `mifare`;

-- Giriş logları tablosu
CREATE TABLE IF NOT EXISTS `db_giris_log` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Uygulama ayarları (anahtar-değer)
CREATE TABLE IF NOT EXISTS `db_app_settings` (
  `skey` varchar(64) NOT NULL,
  `svalue` text NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seri portta okunan kartlar için kuyruk (Python servisi → PHP)
CREATE TABLE IF NOT EXISTS `db_pending_cards` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `kart_no` varchar(64) NOT NULL,
  `eklenme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `islendi` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_islendi` (`islendi`, `eklenme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Varsayılan ayarlar
INSERT INTO `db_app_settings` (`skey`, `svalue`) VALUES
  ('site_title', 'CAN ATABILGE SITESI GEÇIŞ KONTROL'),
  ('footer_text', 'EDIM Evo Smart Geçiş Kontrol Sistemi'),
  ('admin_password', '1234'),
  ('photo_log_path', 'uploads/log/'),
  ('photo_kisi_path', 'uploads/kisiler/'),
  ('serial_port', 'COM3'),
  ('serial_baud', '9600'),
  ('welcome_duration_ms', '5000'),
  ('warning_duration_ms', '4000')
ON DUPLICATE KEY UPDATE skey = skey;
