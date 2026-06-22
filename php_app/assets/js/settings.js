// EVO SMART — Ayarlar
const FIELDS = [
  'site_title', 'footer_text',
  'photo_log_path', 'photo_kisi_path',
  'serial_port', 'serial_baud',
  'welcome_duration_ms', 'warning_duration_ms'
];

async function loadSettings() {
  const r = await fetch(API + 'settings_get.php');
  const j = await r.json();
  const s = j.settings || {};
  FIELDS.forEach(k => { const el = document.getElementById(k); if (el && s[k] !== undefined) el.value = s[k]; });
}
loadSettings();

document.getElementById('saveBtn').addEventListener('click', async () => {
  const pwd = await askPassword();
  if (!pwd) return;
  const payload = { admin_password: pwd };
  FIELDS.forEach(k => { payload[k] = document.getElementById(k).value; });
  const newPwd = document.getElementById('new_admin_password').value.trim();
  if (newPwd) payload.new_admin_password = newPwd;

  try {
    const r = await fetch(API + 'settings_save.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const j = await r.json();
    if (j.error) { showToast('Hata', j.error, 'err'); return; }
    showToast('Kaydedildi', 'Ayarlar güncellendi (' + (j.updated || []).length + ' alan)', 'ok');
    if (newPwd) document.getElementById('new_admin_password').value = '';
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
});

document.getElementById('cleanupBtn').addEventListener('click', async () => {
  const days = Number(document.getElementById('cleanupDays').value) || 30;
  if (!confirm(`${days} günden eski tüm log kayıtlarını ve fotoğrafları SİLMEK istediğinize emin misiniz? Bu işlem geri alınamaz.`)) return;
  const pwd = await askPassword();
  if (!pwd) return;
  try {
    const r = await fetch(API + 'cleanup_logs.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ admin_password: pwd, days })
    });
    const j = await r.json();
    if (j.error) { showToast('Hata', j.error, 'err'); return; }
    showToast('Temizlendi', `${j.deleted_rows} log, ${j.deleted_files} foto silindi`, 'ok');
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
});
