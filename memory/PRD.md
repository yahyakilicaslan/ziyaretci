# EVO SMART — Geçiş Kontrol Sistemi (PHP / XAMPP)

## Problem Statement (Orijinal)
Kullanıcı XAMPP üzerinde çalışacak, MIFARE seri-port kart okuyuculu, webcam destekli, mevcut `mifare` veritabanını kullanan, modern TV-uyumlu, PHP tabanlı bir geçiş kontrol sistemi istedi.

## Mimari
- **PHP 8 + MySQL/MariaDB (XAMPP)** — Web UI ve REST API
- **Python servisi** — pyserial ile seri porttan ASCII kart UID okur, PHP API'ye POST eder
- **Frontend** — Vanilla JS + getUserMedia (webcam) + polling
- **DB** — Mevcut `mifare` şeması + yeni 3 tablo (`db_app_settings`, `db_giris_log`, `db_pending_cards`)

## Tamamlananlar (Faz 1 — 2026-01)
- [x] Kiosk ekranı (sol webcam + sağ canlı log, üst başlık, alt firma)
- [x] Otomatik webcam foto çekimi + diske kayıt
- [x] db_musteriler + db_kisiler `kSonEkKart` UID eşleştirme
- [x] Yeşil "Hoşgeldiniz" modali (foto + AD SOYAD..... + alanlar + saat)
- [x] Kırmızı "Kayıt Yok" uyarı modali (kart no görüntüsü)
- [x] Yandan kayar gizli menü (Geçiş / Kayıtlar / Hızlı Arama / Ayarlar)
- [x] Tüm tablolar için CRUD (records.php) — sayfalı, aranabilir
- [x] Hızlı arama (search.php) — isim/soyisim/kart no
- [x] Ayarlar paneli (başlık, footer, foto yolları, COM port, baud, modal süreleri, admin şifre)
- [x] Düzenle/sil/kaydet işlemlerinde yönetici şifresi sorgulama
- [x] 30+ gün eski log + foto temizleme butonu
- [x] Python serial_reader.py servisi (config.ini, debounce, auto-reconnect, port listeleme)
- [x] Modern kontrol-odası teması (Bricolage Grotesque + JetBrains Mono, koyu lacivert/zümrüt)
- [x] Test/Manuel kart gönderme butonları (servisten bağımsız test için)
- [x] Tüm API endpoint'leri test edildi (curl + playwright)

## Backlog / Faz 2
- [ ] WebSocket ile gerçek-zamanlı push (polling yerine — daha düşük gecikme)
- [ ] Çoklu kullanıcı / rol bazlı yetkilendirme (sadece tek admin şifre var)
- [ ] Giriş loglarını dışa aktarma (Excel/CSV)
- [ ] İstatistik dashboard (saatlik/günlük geçiş grafikleri)
- [ ] Kara liste / yasaklı kart yönetimi
- [ ] SMS/E-posta uyarı (yetkisiz giriş denendiğinde)
- [ ] Kapı/role kontrolü entegrasyonu (Wiegand, IP röle vb.)
- [ ] Otomatik gece temizlemesi (cron / Görev Zamanlayıcı)

## Klasör
`/app/php_app/` — tam paket. `gecis_kontrol.zip` indirilebilir hâli mevcut.

## Persona
- Sitenin nizamiye memuru / güvenlik personeli (kioskta sadece izler)
- Site yöneticisi (records, search, settings sayfalarını kullanır)
