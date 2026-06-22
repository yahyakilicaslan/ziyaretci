# EVO SMART — Geçiş Kontrol Sistemi (PHP / XAMPP)

## Problem Statement (Orijinal)
Kullanıcı XAMPP üzerinde çalışacak, MIFARE seri-port kart okuyuculu, webcam destekli, mevcut `mifare` veritabanını kullanan, modern TV-uyumlu, PHP tabanlı bir geçiş kontrol sistemi istedi.

## Mimari
- **PHP 8 + MySQL/MariaDB (XAMPP)** — Web UI ve REST API
- **Python servisi (Windows .bat ile tek tıkla kurulum)** — pyserial ile seri porttan ASCII kart UID okur, PHP API'ye POST eder
- **Frontend** — Vanilla JS + getUserMedia (webcam) + polling
- **DB** — Mevcut `mifare` şeması (kullanıcının) + sihirbaz tarafından otomatik kurulan 3 sistem tablosu

## Tamamlananlar

### Faz 1 (ilk teslim, 2026-01)
- [x] Kiosk ekranı (sol webcam + sağ canlı log)
- [x] db_musteriler + db_kisiler `kSonEkKart` UID eşleştirme
- [x] Hoşgeldiniz / Kayıt Yok modalleri
- [x] CRUD tüm tablolar / hızlı arama / ayarlar paneli / 30+ gün log temizleme
- [x] Python serial_reader.py (config.ini, debounce, auto-reconnect)

### Faz 2 (iyileştirmeler, 2026-01)
- [x] **Otomatik kurulum sihirbazı** (`setup.php`) — DB bilgilerini formdan al, test et, kur, config dosyasına yaz
- [x] **`config/db.local.php`** — DB bilgileri kalıcı saklanır (gitignore edilebilir)
- [x] DB bağlantısı yoksa otomatik setup'a yönlendirme (kullanıcının `mifare` DB'yi manuel kurma zorunluluğu yok)
- [x] **Uzak DB desteği** — başka PC'deki MySQL'e bağlanmak için sadece host/IP gir
- [x] Eksik 3 sistem tablosu (`db_app_settings`, `db_giris_log`, `db_pending_cards`) sihirbaz tarafından otomatik oluşturulur
- [x] **Welcome modal güncellendi:** kAdi + kSoyadi (tam, kısaltma yok) + kalan2 + kalan3
- [x] **Tam ekran açma/kapama düğmesi** üst sağ köşede (icon değişiyor: expand ↔ compress)
- [x] **Windows install.bat** — Python yoksa indirip kurar, pyserial yükler, config.ini oluşturur (Türkçesiz)
- [x] **start.bat** — servisi başlatır

## Backlog / Faz 3
- [ ] WebSocket ile gerçek-zamanlı push (polling yerine)
- [ ] Çoklu kullanıcı / rol bazlı yetkilendirme
- [ ] Giriş loglarını dışa aktarma (Excel/CSV)
- [ ] İstatistik dashboard (saatlik/günlük geçiş grafikleri)
- [ ] Kara liste / yasaklı kart yönetimi
- [ ] SMS/E-posta uyarı (yetkisiz giriş)
- [ ] Kapı/röle (Wiegand veya IP röle) entegrasyonu
- [ ] Otomatik gece temizlemesi (cron / Görev Zamanlayıcı)

## Klasör
`/app/php_app/` — tam paket. `gecis_kontrol.zip` (~54 KB) indirilebilir hâli mevcut.

## Persona
- Site nizamiye memuru / güvenlik personeli (kioskta sadece izler)
- Site yöneticisi (records, search, settings sayfalarını kullanır)
