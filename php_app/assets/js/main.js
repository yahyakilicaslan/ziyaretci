// =====================================================
// EVO SMART — Kiosk Ekranı JS
// =====================================================

const API = 'api/';
const POLL_INTERVAL = 600;        // ms
const PHOTO_CAPTURE_DELAY = 350;  // ms
let SETTINGS = {};
let lastCardAt = 0;
let cooldownMs = 1500;

// ----------- Clock -----------
function tickClock() {
  const d = new Date();
  const pad = n => String(n).padStart(2, '0');
  document.getElementById('clock').textContent =
    `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  const months = ['Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'];
  const days = ['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'];
  document.getElementById('date').textContent =
    `${days[d.getDay()]}  ${pad(d.getDate())} ${months[d.getMonth()]} ${d.getFullYear()}`;
}
setInterval(tickClock, 1000); tickClock();

// ----------- Fullscreen -----------
const fsBtn = document.getElementById('fsBtn');
function toggleFullscreen() {
  if (!document.fullscreenElement) {
    (document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen || function(){}).call(document.documentElement);
  } else {
    (document.exitFullscreen || document.webkitExitFullscreen || function(){}).call(document);
  }
}
if (fsBtn) fsBtn.addEventListener('click', toggleFullscreen);
document.addEventListener('fullscreenchange', () => {
  if (fsBtn) fsBtn.classList.toggle('is-fs', !!document.fullscreenElement);
});

// ----------- Side menu -----------
const sideMenu = document.getElementById('sideMenu');
const trigger = document.getElementById('menuTrigger');
const closeBtn = document.getElementById('sideMenuClose');
const backdrop = document.createElement('div');
backdrop.className = 'side-backdrop';
document.body.appendChild(backdrop);

function openMenu() { sideMenu.classList.add('is-open'); backdrop.classList.add('is-open'); }
function closeMenu() { sideMenu.classList.remove('is-open'); backdrop.classList.remove('is-open'); }
trigger.addEventListener('click', openMenu);
closeBtn.addEventListener('click', closeMenu);
backdrop.addEventListener('click', closeMenu);

// ----------- Webcam -----------
const video = document.getElementById('webcam');
const canvas = document.getElementById('snapCanvas');
const camStatus = document.getElementById('camStatus');
const camLed = document.getElementById('camLed');

async function startWebcam() {
  // Önce güvenlik bağlamını kontrol et
  const host = location.hostname;
  const isLocalhost = ['localhost', '127.0.0.1', '::1'].includes(host) || host.endsWith('.localhost');
  const isSecure = window.isSecureContext || isLocalhost;
  const hasAPI = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);

  if (!hasAPI || !isSecure) {
    camStatus.textContent = 'Güvensiz adres';
    camLed.className = 'led led--red';
    const currentUrl = location.href;
    const fixedUrl = location.protocol + '//localhost' + location.pathname + location.search;
    showCamError(`
      <div style="text-align:left;">
        <p style="font-size:15px;margin:0 0 14px;"><b>Tarayıcı kameraya yalnızca <code style="background:rgba(255,176,32,0.15);color:var(--accent);padding:2px 8px;border-radius:6px">localhost</code> veya <code style="background:rgba(255,176,32,0.15);color:var(--accent);padding:2px 8px;border-radius:6px">HTTPS</code> üzerinden izin verir.</b></p>
        <p style="margin:0 0 10px;">Şu anki adres: <code style="color:var(--danger)">${escapeHtmlSafe(currentUrl)}</code></p>
        <p style="margin:0 0 14px;"><b style="color:var(--ok)">ÇÖZÜM 1 (Tavsiye edilen):</b><br>
        Adres çubuğuna şunu yazıp Enter'a basın:<br>
        <a href="${escapeHtmlSafe(fixedUrl)}" style="color:var(--accent-2);font-weight:700;font-size:16px;">${escapeHtmlSafe(fixedUrl)}</a></p>
        <p style="margin:0 0 6px;"><b style="color:var(--accent)">ÇÖZÜM 2 (Ağdan açıyorsanız - Chrome/Edge):</b></p>
        <ol style="margin:0 0 8px 18px; padding:0; font-size:13px; line-height:1.7;">
          <li>Adres çubuğuna yazın: <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code> <span style="opacity:.7">(Edge için: edge://flags/...)</span></li>
          <li>Açılan alana yazın: <code>${escapeHtmlSafe(location.origin)}</code></li>
          <li>"Enabled" yapın → Tarayıcıyı yeniden başlatın</li>
        </ol>
      </div>
    `);
    return;
  }

  const constraints = [
    { video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' }, audio: false },
    { video: { width: { ideal: 640 }, height: { ideal: 480 } }, audio: false },
    { video: true, audio: false },
  ];

  for (let i = 0; i < constraints.length; i++) {
    try {
      const stream = await navigator.mediaDevices.getUserMedia(constraints[i]);
      video.srcObject = stream;
      await video.play();
      document.getElementById('camResolution').textContent = `${video.videoWidth || '?'}×${video.videoHeight || '?'}`;
      camStatus.textContent = 'Bağlı';
      camLed.className = 'led led--green';
      hideCamError();
      return;
    } catch (e) {
      console.warn('Webcam attempt', i, e.name, e.message);
      if (i === constraints.length - 1) {
        camStatus.textContent = 'Erişim engellendi';
        camLed.className = 'led led--red';
        let msg = 'Kamera açılamadı.';
        if (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError') {
          msg = '<b>Tarayıcı kamera iznini reddetti.</b><br><br>Chrome: adres çubuğunun başındaki <b>🔒 kilit</b> ikonuna tıklayın → <b>Site ayarları</b> → <b>Kamera: İzin ver</b> → sayfayı yenileyin (F5).';
        } else if (e.name === 'NotFoundError' || e.name === 'DevicesNotFoundError') {
          msg = '<b>Kamera bulunamadı.</b><br>Bilgisayara webcam takılı mı? Aygıt Yöneticisi → Kameralar bölümünden kontrol edin.';
        } else if (e.name === 'NotReadableError' || e.name === 'TrackStartError') {
          msg = '<b>Kamera başka bir uygulama tarafından kullanılıyor.</b><br>Skype/Zoom/Teams/Kamera uygulamasını kapatıp yenileyin.';
        } else {
          msg = `<b>Hata:</b> ${e.name || ''}<br>${e.message || ''}`;
        }
        showCamError(msg);
      }
    }
  }
}

function escapeHtmlSafe(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function showCamError(html) {
  let el = document.getElementById('camErrorBox');
  if (!el) {
    el = document.createElement('div');
    el.id = 'camErrorBox';
    el.className = 'cam-error';
    el.innerHTML = `
      <div class="cam-error__icon"><i class="fa-solid fa-video-slash"></i></div>
      <div class="cam-error__title">Kamera Açılamadı</div>
      <div class="cam-error__body"></div>
      <button class="btn btn--primary" id="camRetryBtn"><i class="fa-solid fa-rotate-right"></i> Tekrar Dene</button>
    `;
    document.querySelector('.cam-wrap').appendChild(el);
    document.getElementById('camRetryBtn').addEventListener('click', () => {
      hideCamError();
      startWebcam();
    });
  }
  el.querySelector('.cam-error__body').innerHTML = html;
  el.style.display = 'flex';
}
function hideCamError() {
  const el = document.getElementById('camErrorBox');
  if (el) el.style.display = 'none';
}
startWebcam();

function snapPhotoBase64() {
  if (!video.videoWidth) return null;
  const w = video.videoWidth, h = video.videoHeight;
  canvas.width = w; canvas.height = h;
  const ctx = canvas.getContext('2d');
  // Aynalı görüntüyü düzelt — disk'e doğal hali kaydedelim
  ctx.save();
  ctx.scale(-1, 1);
  ctx.drawImage(video, -w, 0, w, h);
  ctx.restore();
  return canvas.toDataURL('image/jpeg', 0.82);
}

// ----------- Settings load -----------
async function loadSettings() {
  try {
    const r = await fetch(API + 'settings_get.php');
    const j = await r.json();
    SETTINGS = j.settings || {};
    if (SETTINGS.site_title) document.getElementById('siteTitle').textContent = SETTINGS.site_title;
    if (SETTINGS.footer_text) document.getElementById('footerText').textContent = SETTINGS.footer_text;
  } catch (e) { console.warn('settings_get error', e); }
}
loadSettings();

// ----------- Card handling -----------
async function handleCardRead(card) {
  const now = Date.now();
  if (now - lastCardAt < cooldownMs) return;
  lastCardAt = now;

  // 350ms sonra foto çekelim (kullanıcı pozisyon alsın)
  await new Promise(r => setTimeout(r, PHOTO_CAPTURE_DELAY));
  const photo = snapPhotoBase64();

  try {
    const r = await fetch(API + 'process_entry.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ card, photo })
    });
    const j = await r.json();

    if (j.authorized) {
      showWelcome(j);
    } else {
      showAlert(j.card);
    }
    refreshLogs();
  } catch (e) {
    console.error('process_entry error', e);
    showToast('Bağlantı hatası', String(e), 'err');
  }
}

// ----------- Poll loop -----------
async function pollLoop() {
  try {
    const r = await fetch(API + 'poll_card.php', { cache: 'no-store' });
    const j = await r.json();
    if (j.pending && j.card) {
      handleCardRead(j.card);
    }
    document.getElementById('serviceDot').className = 'status-dot online';
    document.getElementById('serviceText').textContent = 'Servis bağlı';
  } catch (e) {
    document.getElementById('serviceDot').className = 'status-dot';
    document.getElementById('serviceText').textContent = 'Servis kapalı';
  } finally {
    setTimeout(pollLoop, POLL_INTERVAL);
  }
}
pollLoop();

// ----------- Welcome modal -----------
function showWelcome(j) {
  const m = j.musteri;
  const fullName = ((m.ad || '') + ' ' + (m.soyad || '')).trim().toUpperCase() || '—';
  document.getElementById('welcomeName').textContent = fullName;
  // kalan2 + kalan3
  const area = [m.alan2, m.alan3].filter(x => x && String(x).trim() !== '' && String(x).trim() !== '0').join(' • ') || '—';
  document.getElementById('welcomeArea').textContent = area;
  document.getElementById('welcomeTime').textContent = j.giris;

  const img = document.getElementById('welcomePhoto');
  // Önce çekilen anlık foto, yoksa kayıtlı foto
  if (j.log_photo) {
    img.src = j.log_photo + '?t=' + Date.now();
  } else if (m.foto) {
    img.src = (SETTINGS.photo_kisi_path || 'uploads/kisiler/') + m.foto;
  } else {
    img.src = '';
  }

  const overlay = document.getElementById('welcomeOverlay');
  overlay.classList.add('is-open');
  const dur = parseInt(SETTINGS.welcome_duration_ms || 5000, 10);
  clearTimeout(showWelcome._t);
  showWelcome._t = setTimeout(() => overlay.classList.remove('is-open'), dur);
}
function showAlert(card) {
  document.getElementById('alertCard').textContent = card || '—';
  const overlay = document.getElementById('alertOverlay');
  overlay.classList.add('is-open');
  const dur = parseInt(SETTINGS.warning_duration_ms || 4000, 10);
  clearTimeout(showAlert._t);
  showAlert._t = setTimeout(() => overlay.classList.remove('is-open'), dur);
}

// ----------- Log list -----------
async function refreshLogs() {
  try {
    const r = await fetch(API + 'recent_logs.php?limit=30', { cache: 'no-store' });
    const j = await r.json();
    renderLogs(j.logs || []);
  } catch (e) { /* sessiz */ }
}
function renderLogs(logs) {
  const list = document.getElementById('logList');
  document.getElementById('logCount').textContent = logs.length;
  if (!logs.length) {
    list.innerHTML = `<div class="log-empty"><i class="fa-solid fa-hourglass-half"></i><p>Henüz geçiş kaydı yok</p></div>`;
    return;
  }
  list.innerHTML = logs.map(l => {
    const cls = l.durum === 'izinli' ? 'is-ok' : 'is-bad';
    const ad = l.kAdi || '';
    const soy = l.kSoyadi || '';
    const photoHtml = l.foto
      ? `<img src="${escapeHtml(l.foto)}" alt="">`
      : `<i class="fa-solid fa-user"></i>`;
    const name = l.durum === 'izinli'
      ? `${escapeHtml(ad)} ${escapeHtml(soy)}`.trim()
      : 'Tanımsız Kart';
    return `
      <div class="log-row ${cls}">
        <div class="log-row__photo">${photoHtml}</div>
        <div class="log-row__info">
          <div class="log-row__name">${name}</div>
          <div class="log-row__meta"><span class="mono">${escapeHtml(l.kart_no)}</span></div>
        </div>
        <div class="log-row__side">
          <div class="log-row__time">${escapeHtml(l.giris_text)}</div>
          <div class="log-row__badge">${l.durum === 'izinli' ? 'İzinli' : 'Kayıt yok'}</div>
        </div>
      </div>`;
  }).join('');
}
function escapeHtml(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
refreshLogs();
setInterval(refreshLogs, 8000);

// ----------- Test / Manual card -----------
document.getElementById('testCardBtn').addEventListener('click', async () => {
  // Bilinen test UID kullan — db'de var
  await fetch(API + 'test_card.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ card: 'FACFF7E4' })
  });
  showToast('Test kartı gönderildi', 'FACFF7E4', 'ok');
});

const manualModal = document.getElementById('manualModal');
document.getElementById('manualCardBtn').addEventListener('click', () => {
  manualModal.classList.add('is-open');
  setTimeout(() => document.getElementById('manualCardInput').focus(), 50);
});
document.querySelectorAll('[data-close-modal]').forEach(b => {
  b.addEventListener('click', () => document.getElementById(b.dataset.closeModal).classList.remove('is-open'));
});
document.getElementById('manualSubmitBtn').addEventListener('click', async () => {
  const v = document.getElementById('manualCardInput').value.trim();
  if (!v) return;
  await fetch(API + 'test_card.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ card: v })
  });
  manualModal.classList.remove('is-open');
  document.getElementById('manualCardInput').value = '';
});

// ----------- Toast -----------
let toastWrap = document.querySelector('.toast-wrap');
if (!toastWrap) { toastWrap = document.createElement('div'); toastWrap.className = 'toast-wrap'; document.body.appendChild(toastWrap); }
function showToast(title, body, kind = 'ok') {
  const el = document.createElement('div');
  el.className = 'toast ' + (kind === 'err' ? 'err' : 'ok');
  el.innerHTML = `<div class="toast__title">${escapeHtml(title)}</div><div class="toast__body">${escapeHtml(body || '')}</div>`;
  toastWrap.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transform = 'translateX(40px)'; }, 3000);
  setTimeout(() => el.remove(), 3400);
}

// ESC kapatma
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal.is-open, .welcome-overlay.is-open, .alert-overlay.is-open, .side-menu.is-open').forEach(el => {
      el.classList.remove('is-open');
    });
    backdrop.classList.remove('is-open');
  }
});
