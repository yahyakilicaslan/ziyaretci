// EVO SMART — Hızlı arama
const TABLE = 'db_musteriler';
let CURRENT_COLS = [];

async function loadColumns() {
  const r = await fetch(API + 'records_list.php?table=' + TABLE + '&per_page=1&page=1');
  const j = await r.json();
  CURRENT_COLS = j.columns || [];
}
loadColumns();

const qInput = document.getElementById('qInput');
qInput.addEventListener('input', debounce(doSearch, 250));
function debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

async function doSearch() {
  const q = qInput.value.trim();
  const results = document.getElementById('results');
  const empty = document.getElementById('empty');
  if (q.length < 2) { results.innerHTML = ''; empty.style.display = 'none'; return; }

  try {
    const r = await fetch(API + 'search.php?q=' + encodeURIComponent(q));
    const j = await r.json();
    const list = j.results || [];
    if (!list.length) {
      results.innerHTML = '';
      empty.style.display = 'block';
      return;
    }
    empty.style.display = 'none';
    results.innerHTML = list.map(m => {
      const ad = m.kAdi || '';
      const soy = m.kSoyadi || '';
      const photo = m.foto ? `<img src="uploads/kisiler/${escapeHtml(m.foto)}" onerror="this.parentNode.innerHTML='<i class=\\'fa-solid fa-user\\'></i>'">` : `<i class="fa-solid fa-user"></i>`;
      return `<div class="result-card">
        <div class="result-card__photo">${photo}</div>
        <div class="result-card__info">
          <div class="result-card__name">${escapeHtml(ad)} ${escapeHtml(soy)}</div>
          <div class="result-card__meta">${escapeHtml(m.kalan1 || '')} • ${escapeHtml(m.kalan2 || '')} • ${escapeHtml(m.kalan3 || '')}</div>
          <span class="result-card__card-no">${escapeHtml(m.kSonEkKart || '—')}</span>
        </div>
        <div class="result-card__acts">
          <button class="ico-btn" title="Düzenle" onclick='editMusteri(${m.id})'><i class="fa-solid fa-pen"></i></button>
          <button class="ico-btn danger" title="Sil" onclick="deleteMusteri(${m.id})"><i class="fa-solid fa-trash"></i></button>
        </div>
      </div>`;
    }).join('');
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
}

window.editMusteri = async (id) => {
  const fr = await fetch(API + 'search.php?q=' + id);
  const fj = await fr.json();
  let row = (fj.results || []).find(r => Number(r.id) === Number(id));
  if (!row) {
    // q ile id eşleşemeyebilir; tüm tabloda dolaşmak çok pahalı.
    // Bunun yerine search.php'yi id'ye göre bulamadığımızdan, kullanıcının arattığı sonucun objesini parametre olarak alalım
    // Pratik çözüm: ilk arama sonuçlarından id bul (zaten görünüyor)
    const cards = document.querySelectorAll('.result-card');
    showToast('Uyarı', 'Kayıt yenilemek için tekrar arayın', 'err');
    return;
  }
  openEdit(row);
};

function openEdit(row) {
  document.getElementById('editTitle').textContent = `Kayıt #${row.id}`;
  const form = document.getElementById('editForm');
  form.innerHTML = '';
  CURRENT_COLS.forEach(c => {
    if (c.Field === 'id') return;
    const val = row[c.Field] ?? '';
    const type = (c.Type || '').toLowerCase();
    let html;
    if (type.startsWith('enum')) {
      const opts = (c.Type.match(/'([^']+)'/g) || []).map(s => s.replace(/'/g, ''));
      html = `<select class="select" name="${c.Field}">${opts.map(o => `<option value="${o}" ${o === val ? 'selected' : ''}>${o}</option>`).join('')}</select>`;
    } else if (type.includes('text')) {
      html = `<textarea class="textarea" name="${c.Field}">${escapeHtml(val)}</textarea>`;
    } else if (type.includes('int')) {
      html = `<input type="number" class="input" name="${c.Field}" value="${escapeHtml(val)}">`;
    } else {
      html = `<input type="text" class="input" name="${c.Field}" value="${escapeHtml(val)}">`;
    }
    form.insertAdjacentHTML('beforeend', `
      <div class="form-field">
        <label>${escapeHtml(c.Field)}</label>
        ${html}
        <span class="hint">${escapeHtml(c.Type)}</span>
      </div>
    `);
  });
  form.dataset.editingId = row.id;
  document.getElementById('editModal').classList.add('is-open');
}

document.getElementById('editCancel').addEventListener('click', () => {
  document.getElementById('editModal').classList.remove('is-open');
});

document.getElementById('editSave').addEventListener('click', async () => {
  const pwd = await askPassword();
  if (!pwd) return;
  const form = document.getElementById('editForm');
  const data = {};
  form.querySelectorAll('input, textarea, select').forEach(el => data[el.name] = el.value);
  const id = Number(form.dataset.editingId);
  const r = await fetch(API + 'records_save.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ table: TABLE, id, data, admin_password: pwd })
  });
  const j = await r.json();
  if (j.error) { showToast('Hata', j.error, 'err'); return; }
  document.getElementById('editModal').classList.remove('is-open');
  showToast('Güncellendi', 'Kayıt kaydedildi', 'ok');
  doSearch();
});

window.deleteMusteri = async (id) => {
  if (!confirm('Bu kaydı silmek istediğinize emin misiniz?')) return;
  const pwd = await askPassword();
  if (!pwd) return;
  const r = await fetch(API + 'records_delete.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ table: TABLE, id, admin_password: pwd })
  });
  const j = await r.json();
  if (j.error) { showToast('Hata', j.error, 'err'); return; }
  showToast('Silindi', 'Kayıt silindi', 'ok');
  doSearch();
};
