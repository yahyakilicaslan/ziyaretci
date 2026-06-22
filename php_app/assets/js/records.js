// =====================================================
// EVO SMART — Kayıt Yönetimi
// =====================================================

let CURRENT_TABLE = null;
let CURRENT_PAGE = 1;
let CURRENT_PER = 30;
let CURRENT_Q = '';
let CURRENT_COLS = [];

const tabs = document.querySelectorAll('#tabs .tab');
tabs.forEach(t => t.addEventListener('click', () => {
  tabs.forEach(x => x.classList.remove('is-active'));
  t.classList.add('is-active');
  CURRENT_TABLE = t.dataset.table;
  CURRENT_PAGE = 1;
  CURRENT_Q = '';
  document.getElementById('searchInput').value = '';
  loadTable();
}));
// İlk tab varsayılan açık (db_musteriler)
if (tabs[0]) tabs[0].click();

document.getElementById('searchInput').addEventListener('input', debounce(() => {
  CURRENT_Q = document.getElementById('searchInput').value.trim();
  CURRENT_PAGE = 1;
  loadTable();
}, 350));

function debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

async function loadTable() {
  if (!CURRENT_TABLE) return;
  const url = new URL(API + 'records_list.php', location.href);
  url.searchParams.set('table', CURRENT_TABLE);
  url.searchParams.set('page', CURRENT_PAGE);
  url.searchParams.set('per_page', CURRENT_PER);
  if (CURRENT_Q) url.searchParams.set('q', CURRENT_Q);

  try {
    const r = await fetch(url);
    const j = await r.json();
    if (j.error) { showToast('Hata', j.error, 'err'); return; }
    CURRENT_COLS = j.columns;
    renderTable(j);
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
}

function renderTable(j) {
  // Hide bazı geniş kolonlar listeleme görünümünde
  const hideInList = ['gizinleri', 'aciklama', 'eklenme'];
  const visibleCols = j.columns.filter(c => !hideInList.includes(c.Field) || j.columns.length < 6);

  const headEl = document.getElementById('dataHead');
  headEl.innerHTML = visibleCols.map(c => `<th>${escapeHtml(c.Field)}</th>`).join('') + '<th class="actions">İşlem</th>';

  const body = document.getElementById('dataBody');
  if (!j.rows.length) {
    body.innerHTML = `<tr><td colspan="${visibleCols.length + 1}" style="text-align:center; padding:32px; color:var(--ink-2);">Kayıt bulunamadı</td></tr>`;
  } else {
    body.innerHTML = j.rows.map(row => {
      const cells = visibleCols.map(c => {
        let v = row[c.Field];
        if (v === null) v = '';
        v = String(v);
        if (v.length > 80) v = v.slice(0, 78) + '…';
        if (c.Field === 'foto' && v) {
          const path = v.match(/[\\\/]/) ? v : 'uploads/kisiler/' + v;
          return `<td><img src="${escapeHtml(path)}" onerror="this.style.display='none'" style="width:34px;height:34px;border-radius:8px;object-fit:cover;vertical-align:middle;margin-right:8px;"><span class="mono" style="font-size:11px;color:var(--ink-3)">${escapeHtml(v)}</span></td>`;
        }
        if (c.Field === 'kSonEkKart' || c.Field === 'kart_no') {
          return `<td><span class="mono" style="color:var(--accent)">${escapeHtml(v)}</span></td>`;
        }
        return `<td>${escapeHtml(v)}</td>`;
      }).join('');
      return `<tr>
        ${cells}
        <td class="actions">
          <button class="ico-btn" title="Düzenle" onclick="editRow(${row.id})"><i class="fa-solid fa-pen"></i></button>
          <button class="ico-btn danger" title="Sil" onclick="deleteRow(${row.id})"><i class="fa-solid fa-trash"></i></button>
        </td>
      </tr>`;
    }).join('');
  }

  // Pagination
  const pg = document.getElementById('pagination');
  if (j.pages <= 1) { pg.innerHTML = ''; return; }
  let html = `<button class="btn btn--ghost" ${j.page === 1 ? 'disabled' : ''} onclick="gotoPage(${j.page - 1})"><i class="fa-solid fa-chevron-left"></i></button>`;
  html += `<span style="color:var(--ink-2); padding:0 12px;">Sayfa ${j.page} / ${j.pages} (${j.total} kayıt)</span>`;
  html += `<button class="btn btn--ghost" ${j.page === j.pages ? 'disabled' : ''} onclick="gotoPage(${j.page + 1})"><i class="fa-solid fa-chevron-right"></i></button>`;
  pg.innerHTML = html;
}

window.gotoPage = (p) => { CURRENT_PAGE = p; loadTable(); };

// ---- Edit / New ----
document.getElementById('newBtn').addEventListener('click', () => openEdit(null));
window.editRow = async (id) => {
  // Mevcut satırı getirmek için listeyi sorgula
  const url = new URL(API + 'records_list.php', location.href);
  url.searchParams.set('table', CURRENT_TABLE);
  url.searchParams.set('per_page', 1);
  url.searchParams.set('q', '');
  // basit yol: tüm sayfayı tekrar çek değil; row'u dom'dan bulamayız, bu yüzden ayrı endpoint olmadığı için id ile küçük list
  // Onun yerine doğrudan sorgu: q ile id eşleştirme zor, fakat tüm tabloda id arama yapalım — yine de records_list q metin
  // En pratik: tekrar tüm sayfayı çekmiş durumdayız. JS scope'unda yok. O yüzden custom fetch:
  const fr = await fetch(API + 'records_list.php?table=' + encodeURIComponent(CURRENT_TABLE) + '&per_page=200&page=1');
  const fj = await fr.json();
  // id bul
  const row = (fj.rows || []).find(r => Number(r.id) === Number(id));
  if (!row) {
    // farklı sayfada olabilir; basit çare: tüm sayfaları gezmek yerine kullanıcıyı uyaralım
    showToast('Uyarı', 'Kayıt bu sayfada bulunamadı, lütfen arama ile bulun', 'err');
    return;
  }
  openEdit(row);
};

function openEdit(row) {
  document.getElementById('editTitle').textContent = row ? `Kaydı Düzenle (#${row.id})` : 'Yeni Kayıt';
  const form = document.getElementById('editForm');
  form.innerHTML = '';
  CURRENT_COLS.forEach(c => {
    if (c.Field === 'id') return;
    const val = row ? (row[c.Field] ?? '') : '';
    const type = (c.Type || '').toLowerCase();
    let inputHtml;
    if (type.startsWith('enum')) {
      const opts = (c.Type.match(/'([^']+)'/g) || []).map(s => s.replace(/'/g, ''));
      inputHtml = `<select class="select" name="${c.Field}">${opts.map(o => `<option value="${escapeHtml(o)}" ${o === val ? 'selected' : ''}>${escapeHtml(o)}</option>`).join('')}</select>`;
    } else if (type.includes('text') || (type.includes('varchar') && parseInt(type.match(/\d+/)?.[0] || 0) >= 255)) {
      inputHtml = `<textarea class="textarea" name="${c.Field}">${escapeHtml(val)}</textarea>`;
    } else if (type.includes('datetime') || type.includes('timestamp')) {
      const v = val && val !== '0000-00-00 00:00:00' ? String(val).replace(' ', 'T').slice(0, 19) : '';
      inputHtml = `<input type="datetime-local" class="input" name="${c.Field}" value="${escapeHtml(v)}">`;
    } else if (type.includes('int')) {
      inputHtml = `<input type="number" class="input" name="${c.Field}" value="${escapeHtml(val)}">`;
    } else {
      inputHtml = `<input type="text" class="input" name="${c.Field}" value="${escapeHtml(val)}">`;
    }
    form.insertAdjacentHTML('beforeend', `
      <div class="form-field" style="${(type.includes('text') ? 'grid-column: 1/-1;' : '')}">
        <label>${escapeHtml(c.Field)}</label>
        ${inputHtml}
        <span class="hint">${escapeHtml(c.Type)}</span>
      </div>
    `);
  });
  form.dataset.editingId = row ? row.id : '';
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
  form.querySelectorAll('input, textarea, select').forEach(el => {
    let v = el.value;
    if (el.type === 'datetime-local' && v) v = v.replace('T', ' ');
    data[el.name] = v;
  });
  const id = form.dataset.editingId ? Number(form.dataset.editingId) : null;
  try {
    const r = await fetch(API + 'records_save.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ table: CURRENT_TABLE, id, data, admin_password: pwd })
    });
    const j = await r.json();
    if (j.error) { showToast('Hata', j.error, 'err'); return; }
    document.getElementById('editModal').classList.remove('is-open');
    showToast('Başarılı', id ? 'Kayıt güncellendi' : 'Yeni kayıt eklendi', 'ok');
    loadTable();
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
});

window.deleteRow = async (id) => {
  if (!confirm('Bu kaydı silmek istediğinize emin misiniz?')) return;
  const pwd = await askPassword();
  if (!pwd) return;
  try {
    const r = await fetch(API + 'records_delete.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ table: CURRENT_TABLE, id, admin_password: pwd })
    });
    const j = await r.json();
    if (j.error) { showToast('Hata', j.error, 'err'); return; }
    showToast('Silindi', 'Kayıt silindi', 'ok');
    loadTable();
  } catch (e) { showToast('Bağlantı hatası', String(e), 'err'); }
};
