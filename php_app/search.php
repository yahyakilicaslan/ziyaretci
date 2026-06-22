<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-page">
  <div class="admin-page__header">
    <h1 class="admin-page__title"><i class="fa-solid fa-magnifying-glass"></i> Hızlı Kayıt Arama</h1>
  </div>

  <div class="card">
    <input type="text" id="qInput" class="input" placeholder="İsim, soyisim veya kart numarası..." style="font-size:18px;padding:18px;" autofocus>
    <p style="color:var(--ink-2); font-size:13px; margin:10px 0 0;">En az 2 karakter girin — anında arar.</p>

    <div class="result-grid" id="results"></div>
    <div id="empty" style="text-align:center; color:var(--ink-3); padding:40px 0; display:none;">
      <i class="fa-solid fa-folder-open" style="font-size:32px; display:block; margin-bottom:10px;"></i>
      Sonuç bulunamadı
    </div>
  </div>
</main>

<!-- Edit modal (search içinden de açılabilir) -->
<div class="modal" id="editModal">
  <div class="modal__card" style="width: min(720px, 95vw); max-height: 88vh; overflow-y: auto;">
    <div class="modal__title">
      <i class="fa-solid fa-pen-to-square"></i> <span id="editTitle">Müşteri Düzenle</span>
      <button type="button" class="modal__close" onclick="document.getElementById('editModal').classList.remove('is-open')" title="Kapat (ESC)"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="form-grid" id="editForm"></div>
    <div class="modal__actions">
      <button class="btn btn--ghost" id="editCancel">İptal</button>
      <button class="btn btn--primary" id="editSave"><i class="fa-solid fa-save"></i> Kaydet</button>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/search.js?v=4"></script>
