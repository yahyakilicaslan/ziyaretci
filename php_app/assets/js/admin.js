// =====================================================
// EVO SMART — Yönetim paneli ortak JS
// =====================================================

const API = 'api/';

// ----------- Clock -----------
function tickClock() {
  const d = new Date();
  const pad = n => String(n).padStart(2, '0');
  const c = document.getElementById('clock');
  if (c) c.textContent = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  const months = ['Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'];
  const days = ['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'];
  const dt = document.getElementById('date');
  if (dt) dt.textContent = `${days[d.getDay()]} ${pad(d.getDate())} ${months[d.getMonth()]} ${d.getFullYear()}`;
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
if (trigger) trigger.addEventListener('click', openMenu);
if (closeBtn) closeBtn.addEventListener('click', closeMenu);
backdrop.addEventListener('click', closeMenu);

// ----------- Toast -----------
function escapeHtml(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function showToast(title, body, kind = 'ok') {
  const wrap = document.querySelector('.toast-wrap') || (() => { const w = document.createElement('div'); w.className = 'toast-wrap'; document.body.appendChild(w); return w; })();
  const el = document.createElement('div');
  el.className = 'toast ' + (kind === 'err' ? 'err' : 'ok');
  el.innerHTML = `<div class="toast__title">${escapeHtml(title)}</div><div class="toast__body">${escapeHtml(body || '')}</div>`;
  wrap.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transform = 'translateX(40px)'; }, 3000);
  setTimeout(() => el.remove(), 3400);
}
window.showToast = showToast;
window.escapeHtml = escapeHtml;

// ----------- Şifre modal -----------
let pwdResolver = null;
const pwdModal = document.getElementById('pwdModal');
const pwdInput = document.getElementById('pwdInput');
const pwdError = document.getElementById('pwdError');

function askPassword() {
  return new Promise(resolve => {
    pwdResolver = resolve;
    pwdInput.value = '';
    pwdError.style.display = 'none';
    pwdModal.classList.add('is-open');
    setTimeout(() => pwdInput.focus(), 60);
  });
}
function closePwdModal(value) {
  pwdModal.classList.remove('is-open');
  if (pwdResolver) { pwdResolver(value); pwdResolver = null; }
}
window.__closePwd = closePwdModal;
document.getElementById('pwdCancel').addEventListener('click', () => closePwdModal(null));
document.getElementById('pwdOk').addEventListener('click', async () => {
  const v = pwdInput.value.trim();
  if (!v) { pwdError.textContent = 'Şifre boş olamaz'; pwdError.style.display = 'block'; return; }
  // Doğrula
  try {
    const r = await fetch(API + 'auth_check.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ admin_password: v })
    });
    const j = await r.json();
    if (j.ok) { closePwdModal(v); }
    else { pwdError.textContent = 'Şifre hatalı'; pwdError.style.display = 'block'; pwdInput.select(); }
  } catch (e) {
    pwdError.textContent = 'Bağlantı hatası'; pwdError.style.display = 'block';
  }
});
pwdInput.addEventListener('keydown', e => { if (e.key === 'Enter') document.getElementById('pwdOk').click(); });
window.askPassword = askPassword;

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal.is-open, .side-menu.is-open').forEach(el => el.classList.remove('is-open'));
    backdrop.classList.remove('is-open');
  }
});
