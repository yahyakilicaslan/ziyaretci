<?php
require_once __DIR__ . '/config/db.php';
$site_title = get_setting('site_title', 'CAN ATABILGE SITESI GEÇIŞ KONTROL');
$footer_text = get_setting('footer_text', 'EDIM Evo Smart Geçiş Kontrol Sistemi');
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= htmlspecialchars($site_title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body class="kiosk">

<!-- Sol gizli menü açma butonu -->
<button class="menu-trigger" id="menuTrigger" data-testid="menu-trigger" aria-label="Menüyü aç">
  <span></span><span></span><span></span>
</button>

<!-- Yan menü -->
<aside class="side-menu" id="sideMenu" data-testid="side-menu">
  <div class="side-menu__header">
    <div class="brand-badge">
      <i class="fa-solid fa-shield-halved"></i>
    </div>
    <div>
      <div class="brand-name">EVO SMART</div>
      <div class="brand-sub">Geçiş Kontrol Konsolu</div>
    </div>
    <button class="side-menu__close" id="sideMenuClose" data-testid="menu-close">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <nav class="side-menu__nav">
    <a class="side-link active" href="index.php" data-testid="nav-home">
      <i class="fa-solid fa-id-card"></i><span>Geçiş Ekranı</span>
    </a>
    <a class="side-link" href="records.php" data-testid="nav-records">
      <i class="fa-solid fa-database"></i><span>Kayıtlar</span>
    </a>
    <a class="side-link" href="search.php" data-testid="nav-search">
      <i class="fa-solid fa-magnifying-glass"></i><span>Hızlı Arama</span>
    </a>
    <a class="side-link" href="settings.php" data-testid="nav-settings">
      <i class="fa-solid fa-sliders"></i><span>Ayarlar</span>
    </a>
  </nav>

  <div class="side-menu__footer">
    <div class="status-dot" id="serviceDot"></div>
    <span id="serviceText">Servis bekleniyor</span>
  </div>
</aside>

<!-- ÜST BAR -->
<header class="top-bar">
  <div class="top-bar__left">
    <div class="logo-mark">
      <i class="fa-solid fa-fingerprint"></i>
    </div>
    <h1 class="top-bar__title" id="siteTitle"><?= htmlspecialchars($site_title) ?></h1>
  </div>
  <div class="top-bar__right">
    <button class="fs-btn" id="fsBtn" data-testid="fullscreen-btn" title="Tam ekran (F11)">
      <i class="fa-solid fa-expand"></i>
    </button>
    <div class="top-bar__time">
      <div class="clock" id="clock">--:--:--</div>
      <div class="date" id="date">--</div>
    </div>
  </div>
</header>
<main class="stage">
  <!-- SOL: Webcam -->
  <section class="cam-panel">
    <div class="cam-panel__head">
      <div class="cam-panel__title">
        <i class="fa-solid fa-video"></i> Canlı Kamera
      </div>
      <div class="cam-panel__status">
        <span class="led led--green" id="camLed"></span>
        <span id="camStatus">Bağlanıyor...</span>
      </div>
    </div>
    <div class="cam-wrap">
      <video id="webcam" autoplay muted playsinline data-testid="webcam"></video>
      <canvas id="snapCanvas" hidden></canvas>
      <div class="cam-overlay">
        <div class="cam-reticle"></div>
        <div class="cam-hud">
          <span class="hud-chip"><i class="fa-solid fa-circle-dot"></i> REC</span>
          <span class="hud-chip mono" id="camResolution">1280×720</span>
        </div>
        <div class="cam-tip" id="camTip">
          <i class="fa-solid fa-id-badge"></i> Kartınızı okuyucuya yaklaştırın
        </div>
      </div>
    </div>
    <div class="cam-panel__foot">
      <button class="btn btn--ghost" id="testCardBtn" data-testid="test-card-btn">
        <i class="fa-solid fa-flask"></i> Test Kartı Gönder
      </button>
      <button class="btn btn--ghost" id="manualCardBtn" data-testid="manual-card-btn">
        <i class="fa-solid fa-keyboard"></i> Manuel Kart Gir
      </button>
    </div>
  </section>

  <!-- SAĞ: Log paneli -->
  <section class="log-panel">
    <div class="log-panel__head">
      <h2><i class="fa-solid fa-list-check"></i> Son Geçişler</h2>
      <span class="count-chip" id="logCount">0</span>
    </div>
    <div class="log-list" id="logList" data-testid="log-list">
      <div class="log-empty">
        <i class="fa-solid fa-hourglass-half"></i>
        <p>Henüz geçiş kaydı yok</p>
      </div>
    </div>
  </section>
</main>

<!-- ALT BAR -->
<footer class="bottom-bar">
  <div class="bottom-bar__left">
    <i class="fa-solid fa-building-shield"></i>
    <span id="footerText"><?= htmlspecialchars($footer_text) ?></span>
  </div>
  <div class="bottom-bar__right">
    <span class="kbd">v1.0</span>
    <span id="pollIndicator" class="poll-dot"></span>
  </div>
</footer>

<!-- HOŞGELDİNİZ MODALI (büyük) -->
<div class="welcome-overlay" id="welcomeOverlay" data-testid="welcome-overlay" aria-hidden="true">
  <div class="welcome-card welcome-card--ok">
    <div class="welcome-card__halo"></div>
    <div class="welcome-card__photo">
      <img id="welcomePhoto" src="" alt="">
      <div class="welcome-check"><i class="fa-solid fa-check"></i></div>
    </div>
    <div class="welcome-card__name" id="welcomeName">—</div>
    <div class="welcome-card__hello">HOŞGELDİNİZ</div>
    <div class="welcome-card__meta">
      <span id="welcomeArea">—</span>
      <span class="dot"></span>
      <span id="welcomeTime">—</span>
    </div>
  </div>
</div>

<!-- UYARI MODALI: KAYIT YOK -->
<div class="alert-overlay" id="alertOverlay" data-testid="alert-overlay" aria-hidden="true">
  <div class="alert-card alert-card--danger">
    <div class="alert-card__icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <div class="alert-card__title">KAYIT BULUNAMADI</div>
    <div class="alert-card__sub">Okunan kart numarası</div>
    <div class="alert-card__code mono" id="alertCard">—</div>
    <div class="alert-card__footnote">Yöneticinizle iletişime geçin</div>
  </div>
</div>

<!-- Manuel kart girişi -->
<div class="modal" id="manualModal" data-testid="manual-modal" aria-hidden="true">
  <div class="modal__card">
    <div class="modal__title">
      <i class="fa-solid fa-keyboard"></i> Manuel Kart Girişi
      <button type="button" class="modal__close" data-close-modal="manualModal" title="Kapat (ESC)"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <input type="text" id="manualCardInput" placeholder="Örn: FACFF7E4" class="input mono" autocomplete="off">
    <div class="modal__actions">
      <button class="btn btn--ghost" data-close-modal="manualModal">İptal</button>
      <button class="btn btn--primary" id="manualSubmitBtn" data-testid="manual-submit">Gönder</button>
    </div>
  </div>
</div>

<script src="assets/js/main.js?v=4"></script>
</body>
</html>
