# EVO SMART — Geçiş Kontrol Sistemi (PHP / XAMPP)

Modern, TV-ekran dostu, MIFARE kart okuyuculu, webcam destekli **PHP + MySQL + Python** geçiş kontrol sistemi.

## ⚡ HIZLI KURULUM (3 adım)

### 1) Web uygulamasını XAMPP'e at
`php_app/` klasörünün **içindeki tüm dosyaları** XAMPP'in `htdocs/gecis_kontrol/` klasörüne kopyalayın.

Sonuç şöyle olmalı:
```
C:\xampp\htdocs\gecis_kontrol\
    ├── index.php
    ├── setup.php       ← kurulum sihirbazı
    ├── records.php
    ├── search.php
    ├── settings.php
    ├── api\
    ├── assets\
    ├── config\
    ├── includes\
    ├── uploads\
    └── python_service\
```

### 2) Tarayıcıdan kurulumu başlat
1. XAMPP Control Panel'i aç → **Apache** ve **MySQL**'i **Start** et.
2. Tarayıcıyı aç → `http://localhost/gecis_kontrol/` adresine git.
3. **Otomatik olarak kurulum sihirbazına yönlendirileceksin.**
4. Veritabanı bilgilerini gir:
   - **Host:** `127.0.0.1` (yerel XAMPP) **veya** diğer PC'nin IP'si (örn. `192.168.1.50`)
   - **Port:** `3306`
   - **Kullanıcı:** `root`
   - **Şifre:** boş (XAMPP varsayılan)
   - **Veritabanı adı:** `mifare`
5. **"Bağlantıyı Test Et"** ile test edebilirsin → ardından **"Kur ve Başlat"**.
6. Sihirbaz otomatik olarak:
   - Veritabanına bağlanır (yoksa oluşturur)
   - Gerekli 3 sistem tablosunu kurar (`db_app_settings`, `db_giris_log`, `db_pending_cards`)
   - Varsayılan ayarları ekler
   - `config/db.local.php` dosyasını yazar
   - Seni ana ekrana yönlendirir

> 💡 **Mevcut `mifare.sql` dosyanız** varsa, **sihirbazdan ÖNCE** veya **SONRA** `phpMyAdmin`'den (`http://localhost/phpmyadmin`) içe aktarın. Sihirbaz boş bir DB üzerinde de çalışır ama kart sorgulama için kişi tablolarınız (`db_musteriler`, `db_kisiler`) gereklidir.

> 💡 **Uzak PC'deki MySQL kullanımı:** Diğer bilgisayardaki MySQL'in dış bağlantılara açık olduğundan ve **3306** portunun firewall'da serbest olduğundan emin olun. Sonra sihirbaza o PC'nin IP'sini girin — `config/db.local.php` o adresi kaydeder, sistem hep o uzak DB ile konuşur.

### 3) Python kart okuyucu servisini kur
`htdocs\gecis_kontrol\python_service\` klasörüne git, **`install.bat`**'a çift tıkla.

`install.bat` otomatik olarak:
- Bilgisayarda Python kontrol eder
- Yoksa **Python 3.11**'i indirip kurar (PATH'e ekleyerek)
- `pyserial` paketini yükler
- İlk çalıştırma yapıp `config.ini` dosyasını oluşturur

Kurulum bitince:
1. `python_service\config.ini` dosyasını aç:
   ```ini
   [server]
   url = http://localhost/gecis_kontrol

   [serial]
   port = COM3       ← kart okuyucunuzun portu
   baud = 9600
   ```
2. **`start.bat`**'a çift tıkla → servis çalışmaya başlar, kart okudukça otomatik PHP'ye gönderir.

> Windows başlangıçta otomatik çalıştırmak için `start.bat` kısayolunu **Başlangıç** klasörüne (`shell:startup`) atın.

---

## 🎯 Özellikler

- **Kiosk ekranı** — Sol canlı kamera, sağ son geçişler (yeşil/kırmızı badge)
- **Otomatik foto** — Kart okundukça anlık webcam fotoğrafı çekilir ve diske kaydedilir
- **Büyük modal** — İzinli için: foto + **AD SOYAD** + **alan2 • alan3** + **HOŞGELDİNİZ** + saat; izinsiz için: kırmızı "KAYIT BULUNAMADI" + UID
- **Tam ekran düğmesi** — Üst sağ köşede tek tıkla tam ekrana geçer / çıkar (F11 alternatifi)
- **Gizli yan menü** — Geçiş / Kayıtlar / Hızlı Arama / Ayarlar (hamburger ikonu sol üstte)
- **Tam CRUD** — Tüm veritabanı tabloları üzerinde listele/ekle/düzenle/sil (yöneticilik şifresi ile)
- **Hızlı arama** — İsim, soyisim veya kart numarasından anında arama, fotoğraflı sonuç kartları
- **Ayarlar** — Başlık, footer, foto klasörleri, COM port + baud, modal süreleri, **admin şifresi**
- **Bakım** — 30+ gün eski logları + fotoğrafları tek tıkla sil
- **Kontrol-odası teması** — Koyu lacivert + zümrüt aksanlı, Bricolage Grotesque + JetBrains Mono fontları

## 🔐 Varsayılan Yönetici Şifresi
**`1234`** — `Ayarlar → Yönetici Şifresi` bölümünden değiştirin. Bu şifre düzenleme / silme / ayar kaydetme / log temizleme işlemlerinde sorulur.

## 🧪 Bilinen Test Kartları
| Kart UID    | Kişi                      |
|-------------|---------------------------|
| `FACFF7E4`  | Mehmet KILIC              |
| `15DBDFEB`  | HAYDAR MURAT YURDAKUL     |
| `D6C2584A`  | HATICE YURDAKUL           |

Servis çalışmadan da `index.php`'de **"Test Kartı Gönder"** ve **"Manuel Kart Gir"** düğmeleriyle test edebilirsiniz.

## 🛠️ Sorun Giderme

**Sorun:** Kurulum sihirbazından "Bağlantı hatası" alıyorum.
- MySQL servisi XAMPP Control Panel'den **Start** edilmiş mi?
- Uzak DB ise: 3306 portu o PC'de firewall'da açık mı? MySQL'in `bind-address` ayarı `0.0.0.0` mı?

**Sorun:** Kamera açılmıyor.
- Tarayıcı **localhost** veya **HTTPS** üzerinden çalışmalı. `http://localhost/gecis_kontrol/` doğru. IP üzerinden açtıysanız Chrome güvenlik nedeniyle reddeder.
- Tarayıcı izinlerinden kamera erişimine izin verin.

**Sorun:** Tablolar bulunamadı / boş.
- phpMyAdmin'den `mifare.sql` (orijinal yedeğiniz) içe aktarılmış mı? `db_musteriler` tablosunun dolu olduğunu kontrol edin.

**Sorun:** Python servisi seri portu açamıyor.
- `config.ini`'deki `port` doğru mu? (Aygıt Yöneticisi → Bağlantı Noktaları (COM ve LPT))
- Kart okuyucu sürücüsü kurulu mu (CH340, FTDI, vb.)?
- Aynı portu başka bir program (PuTTY, Arduino IDE) kullanıyor olabilir → kapatın.

## 📂 Dosyalar
```
gecis_kontrol/
├── setup.php              ← Kurulum sihirbazı (otomatik açılır)
├── index.php              ← Kiosk ekranı
├── records.php            ← Kayıt yönetimi (tüm tablolar CRUD)
├── search.php             ← Hızlı arama
├── settings.php           ← Ayarlar paneli
├── config/
│   ├── db.php             ← DB bağlantı bootstrap
│   └── db.local.php       ← Sihirbaz tarafından yazılır (kullanıcı bilgileri)
├── api/                   ← Tüm REST endpoint'leri
├── assets/css|js/         ← Frontend
├── includes/              ← header/footer/helpers
├── uploads/log/           ← Otomatik çekilen giriş fotoları
├── uploads/kisiler/       ← Kişi fotoları
└── python_service/
    ├── install.bat        ← TEK TIKLAMA KURULUM (Windows)
    ├── start.bat          ← Servisi başlat
    ├── serial_reader.py   ← Seri port okuyucu
    ├── config.ini         ← (ilk çalıştırmada oluşur)
    └── requirements.txt
```
