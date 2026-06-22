<?php require __DIR__ . '/includes/header.php'; require __DIR__ . '/includes/helpers.php'; ?>

<main class="admin-page">
  <div class="admin-page__header">
    <h1 class="admin-page__title"><i class="fa-solid fa-database"></i> Kayıt Yönetimi</h1>
    <div class="admin-page__tools">
      <input type="text" class="input" id="searchInput" placeholder="Bu tabloda ara..." style="max-width: 280px;">
      <button class="btn btn--primary" id="newBtn"><i class="fa-solid fa-plus"></i> Yeni Kayıt</button>
    </div>
  </div>

  <div class="card">
    <div class="tabs" id="tabs">
      <?php foreach (manageable_tables() as $t => $info): ?>
        <button class="tab" data-table="<?= $t ?>"><?= htmlspecialchars($info['title']) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="table-wrap">
      <table class="data" id="dataTable">
        <thead><tr id="dataHead"></tr></thead>
        <tbody id="dataBody">
          <tr><td colspan="20" style="text-align:center; padding:32px; color:var(--ink-2);">Tablo seçin</td></tr>
        </tbody>
      </table>
    </div>

    <div class="pagination" id="pagination"></div>
  </div>
</main>

<!-- Edit modal -->
<div class="modal" id="editModal">
  <div class="modal__card" style="width: min(720px, 95vw); max-height: 88vh; overflow-y: auto;">
    <div class="modal__title">
      <i class="fa-solid fa-pen-to-square"></i> <span id="editTitle">Kayıt</span>
      <button type="button" class="modal__close" onclick="document.getElementById('editModal').classList.remove('is-open')" title="Kapat (ESC)"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="form-grid" id="editForm"></div>
    <div class="modal__actions">
      <button class="btn btn--ghost" id="editCancel">İptal</button>
      <button class="btn btn--primary" id="editSave" data-testid="edit-save"><i class="fa-solid fa-save"></i> Kaydet</button>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="assets/js/records.js?v=4"></script>
