# EVO SMART — Geçiş Kontrol Sistemi

Modern, TV-ekran dostu, kart okuyuculu PHP+MySQL+Python geçiş kontrol sistemi.

## Özellikler

- **Webcam destekli kiosk ekranı** — Sol canlı kamera, sağ son geçiş kayıtları
- **MIFARE kart okuyucu** — Python servisi seri porttan ASCII kart UID'sini okur
- **Otomatik foto + log** — Kart okundukça anlık webcam fotoğrafı çekilir ve kaydedilir
- **Büyük modal** — İzinli kişi için yeşil "Hoşgeldiniz" (foto + ad SOYAD.....), izinsiz için kırmızı "Kayıt Yok" uyarısı
- **Hızlı arama** — İsim/soyisim/kart no ile anında arama
- **Tam CRUD** — Tüm veritabanı tabloları üzerinde listele/ekle/düzenle/sil (yöneticilik şifresi ile)
- **Esnek ayarlar** — Site başlığı, footer, foto klasörleri, seri port, baud, modal süreleri, admin şifresi
- **Bakım butonu** — 30+ gün eski logları ve fotoğraflarını tek tıkla temizler
- **Kontrol odası temalı modern UI** — Bricolage Grotesque + JetBrains Mono, koyu lacivert/zümrüt aksanlı

## Kurulum

### 1) XAMPP üzerine kopyala
```
htdocs/
└── gecis_kontrol/        ← bu klasörü oraya kopyalayın
    ├── index.php
    ├── records.php
    ├── search.php
    ├── settings.php
    ├── api/
    ├── assets/
    ├── config/
    ├── includes/
    ├── uploads/
    ├── python_service/
    └── install.sql
```

### 2) Veritabanı
1. XAMPP'te Apache + MySQL'i başlatın.
2. `http://localhost/phpmyadmin` adresinde `mifare` veritabanını oluşturun (`utf8mb4_general_ci`).
3. Önce orijinal **mifare.sql** dosyasını içe aktarın (sizin yedek).
4. Sonra **install.sql** dosyasını içe aktarın (yeni log, settings, queue tabloları + varsayılan ayarlar).

### 3) DB bağlantısı (config/db.php)
XAMPP varsayılan ayarları zaten yapılı: `root / boş şifre`. Farklı ise `config/db.php` içinde değiştirin.

### 4) İlk açılış
- `http://localhost/gecis_kontrol/` adresine gidin.
- Tarayıcı (Chrome/Edge) kamera izni isteyecektir → İzin verin.
- Sol üst menü ikonundan **Ayarlar**'a girip site başlığı / footer / seri port / şifre belirleyin.
- **Varsayılan yönetici şifresi**: `1234` — kesinlikle değiştirin!

### 5) Python kart okuyucu servisi
```cmd
cd htdocs\gecis_kontrol\python_service
pip install -r requirements.txt
python serial_reader.py
```
- İlk çalıştırmada `config.ini` oluşturulur ve mevcut COM portları listelenir.
- `config.ini` içinde `port = COMx` ve `baud` ayarlayın.
- Servisi tekrar çalıştırın: kart okundukça PHP'ye otomatik POST edilir.
- Sistemi Windows'ta açılışta otomatik başlatmak için `NSSM` veya `Görev Zamanlayıcı` kullanılabilir.

### 6) Test
- Kiosk ekranında **"Test Kartı Gönder"** veya **"Manuel Kart Gir"** butonlarıyla servis olmadan test yapabilirsiniz.
- Bilinen test UID: `FACFF7E4` (db'de Mehmet KILIC kayıtlı).

## Sayfalar

| URL                 | İçerik |
|---------------------|--------|
| `/index.php`        | Kiosk ekranı (webcam + canlı log) |
| `/records.php`      | Tüm tablo CRUD'u (db_musteriler, db_kisiler, db_alan_*, db_gruplar, vb.) |
| `/search.php`       | Hızlı isim/kart arama |
| `/settings.php`     | Sistem ayarları + 30+ gün log temizleme |

## API Endpoint'leri (api/)

- `serial_push.php` — Python servisi kart UID'sini buraya POST eder
- `poll_card.php` — Frontend bekleyen kart için polling yapar
- `process_entry.php` — Kart + webcam fotoğrafı işler, db_giris_log'a kaydeder
- `recent_logs.php` — Son N giriş kaydını döner
- `records_list.php` / `records_save.php` / `records_delete.php` — CRUD
- `search.php` — Hızlı arama (kAdi, kSoyadi, kSonEkKart)
- `settings_get.php` / `settings_save.php` — Ayarlar
- `auth_check.php` — Şifre doğrulama
- `cleanup_logs.php` — Eski log temizleme
- `test_card.php` — Manuel test kartı gönderme

## Notlar

- Veritabanı başka bir PC'de çalışıyor olsa bile çalışır — yalnızca `config/db.php` içindeki `DB_HOST` ve credential'ları o sunucuya işaret edecek şekilde ayarlayın.
- Python servisi de farklı PC'de olabilir; `python_service/config.ini` içindeki `server.url` PHP sunucusunu gösterecek şekilde değiştirin.
- Eski SQL'deki Windows yolları (`E:\Kisiler2\`) artık göreceli web yolları (`uploads/...`) ile değiştirildi — sürücü değişikliği etkilenmez.
- Tarayıcı **HTTPS** veya **localhost** gereksinimi: getUserMedia (webcam) yalnızca güvenli bağlamda çalışır. XAMPP localhost'ta sorunsuz.

## Klasör İzinleri (Linux/Mac için)
```bash
chmod -R 777 uploads/
```
