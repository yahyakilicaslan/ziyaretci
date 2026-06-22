<footer class="bottom-bar">
  <div class="bottom-bar__left">
    <i class="fa-solid fa-building-shield"></i>
    <span><?= htmlspecialchars(get_setting('footer_text', 'EDIM Evo Smart Geçiş Kontrol Sistemi')) ?></span>
  </div>
  <div class="bottom-bar__right"><span class="kbd">v1.0</span></div>
</footer>

<!-- Şifre Modalı -->
<div class="modal" id="pwdModal" aria-hidden="true">
  <div class="modal__card">
    <div class="modal__title">
      <i class="fa-solid fa-lock"></i> Yönetici Şifresi
      <button type="button" class="modal__close" onclick="window.__closePwd && window.__closePwd(null)" title="Kapat (ESC)"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <p style="margin: 0 0 14px; color: var(--ink-2); font-size: 14px;">Bu işlem için yönetici şifresi gerekli. <b style="color:var(--accent)">Varsayılan: 1234</b></p>
    <input type="password" id="pwdInput" placeholder="••••••••" class="input" autocomplete="off">
    <div id="pwdError" style="color: var(--danger); font-size: 13px; margin-top: 8px; display: none;"></div>
    <div class="modal__actions">
      <button class="btn btn--ghost" id="pwdCancel">İptal</button>
      <button class="btn btn--primary" id="pwdOk" data-testid="pwd-ok">Onayla</button>
    </div>
  </div>
</div>

<div class="toast-wrap"></div>

<script src="assets/js/admin.js?v=4"></script>
</body>
</html>
