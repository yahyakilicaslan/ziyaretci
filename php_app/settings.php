<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-page">
  <div class="admin-page__header">
    <h1 class="admin-page__title"><i class="fa-solid fa-sliders"></i> Ayarlar</h1>
  </div>

  <div class="card">
    <h2 style="margin-top:0; font-size:18px;"><i class="fa-solid fa-pen-ruler"></i> Görünüm</h2>
    <div class="form-grid">
      <div class="form-field">
        <label>Site Başlığı</label>
        <input type="text" class="input" id="site_title" placeholder="CAN ATABILGE SITESI GEÇIŞ KONTROL">
        <span class="hint">Üst başlıkta görünür</span>
      </div>
      <div class="form-field">
        <label>Alt Bilgi (Footer)</label>
        <input type="text" class="input" id="footer_text" placeholder="EDIM Evo Smart Geçiş Kontrol Sistemi">
        <span class="hint">Sol alt köşede görünür</span>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:18px;">
    <h2 style="margin-top:0; font-size:18px;"><i class="fa-solid fa-folder-open"></i> Dosya Yolları</h2>
    <div class="form-grid">
      <div class="form-field">
        <label>Giriş Fotoğrafları Klasörü</label>
        <input type="text" class="input mono" id="photo_log_path" placeholder="uploads/log/">
        <span class="hint">Webcam'den çekilen fotoğraflar buraya kaydedilir (göreceli yol)</span>
      </div>
      <div class="form-field">
        <label>Kişi Fotoğrafları Klasörü</label>
        <input type="text" class="input mono" id="photo_kisi_path" placeholder="uploads/kisiler/">
        <span class="hint">db_musteriler.foto için bakılan klasör</span>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:18px;">
    <h2 style="margin-top:0; font-size:18px;"><i class="fa-solid fa-microchip"></i> Seri Port (Kart Okuyucu)</h2>
    <div class="form-grid">
      <div class="form-field">
        <label>Port</label>
        <input type="text" class="input mono" id="serial_port" placeholder="COM3 (Windows) veya /dev/ttyUSB0 (Linux)">
        <span class="hint">Python servisi bu portu dinler</span>
      </div>
      <div class="form-field">
        <label>Baud Rate</label>
        <input type="number" class="input" id="serial_baud" placeholder="9600">
      </div>
    </div>
    <div style="background:rgba(24,180,255,0.06); border:1px solid rgba(24,180,255,0.25); border-radius:10px; padding:12px 16px; margin-top:14px; font-size:13px; color:var(--ink-1);">
      <i class="fa-solid fa-circle-info" style="color:var(--accent-2)"></i>
      Ayarları kaydettikten sonra <code class="mono">python_service/serial_reader.py</code> servisini yeniden başlatın.
    </div>
  </div>

  <div class="card" style="margin-top:18px;">
    <h2 style="margin-top:0; font-size:18px;"><i class="fa-solid fa-clock"></i> Modal Süreleri</h2>
    <div class="form-grid">
      <div class="form-field">
        <label>Hoşgeldiniz süresi (ms)</label>
        <input type="number" class="input" id="welcome_duration_ms" placeholder="5000">
      </div>
      <div class="form-field">
        <label>Kayıt Yok uyarı süresi (ms)</label>
        <input type="number" class="input" id="warning_duration_ms" placeholder="4000">
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:18px;">
    <h2 style="margin-top:0; font-size:18px;"><i class="fa-solid fa-key"></i> Yönetici Şifresi</h2>
    <div class="form-grid">
      <div class="form-field">
        <label>Yeni Şifre (değiştirmek için)</label>
        <input type="password" class="input" id="new_admin_password" placeholder="Boş bırakılırsa değişmez">
        <span class="hint">Varsayılan şifre: <b style="color:var(--accent)">1234</b> — düzenleme/silme/ayar kayıt işlemlerinde sorulur</span>
      </div>
    </div>
  </div>

  <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:22px;">
    <button class="btn btn--primary" id="saveBtn" data-testid="settings-save"><i class="fa-solid fa-floppy-disk"></i> Tüm Ayarları Kaydet</button>
  </div>

  <div class="card" style="margin-top:22px; border-color: rgba(255,74,74,0.25);">
    <h2 style="margin-top:0; font-size:18px; color: var(--danger);"><i class="fa-solid fa-broom"></i> Bakım</h2>
    <p style="color:var(--ink-2); font-size:14px; margin: 0 0 14px;">30 günden eski giriş log kayıtlarını ve ilgili fotoğrafları kalıcı olarak siler.</p>
    <div style="display:flex; gap:10px; align-items:center;">
      <input type="number" class="input" id="cleanupDays" value="30" style="max-width:120px;">
      <span style="color:var(--ink-2);">günden eski logları sil</span>
      <button class="btn btn--danger" id="cleanupBtn" data-testid="cleanup-btn" style="margin-left:auto;"><i class="fa-solid fa-trash-can"></i> Logları Temizle</button>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/settings.js?v=4"></script>
