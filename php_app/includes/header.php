<?php
require_once __DIR__ . '/../config/db.php';
$site_title = get_setting('site_title', 'CAN ATABILGE SITESI GEÇIŞ KONTROL');
$footer_text = get_setting('footer_text', 'EDIM Evo Smart Geçiş Kontrol Sistemi');

// Aktif menü için sayfayı belirle
$page = basename($_SERVER['PHP_SELF'], '.php');
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page) . ' — ' . htmlspecialchars($site_title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body class="kiosk">

<button class="menu-trigger" id="menuTrigger" aria-label="Menü">
  <span></span><span></span><span></span>
</button>

<aside class="side-menu" id="sideMenu">
  <div class="side-menu__header">
    <div class="brand-badge"><i class="fa-solid fa-shield-halved"></i></div>
    <div>
      <div class="brand-name">EVO SMART</div>
      <div class="brand-sub">Geçiş Kontrol Konsolu</div>
    </div>
    <button class="side-menu__close" id="sideMenuClose"><i class="fa-solid fa-xmark"></i></button>
  </div>
  <nav class="side-menu__nav">
    <a class="side-link <?= $page==='index'?'active':'' ?>" href="index.php"><i class="fa-solid fa-id-card"></i><span>Geçiş Ekranı</span></a>
    <a class="side-link <?= $page==='records'?'active':'' ?>" href="records.php"><i class="fa-solid fa-database"></i><span>Kayıtlar</span></a>
    <a class="side-link <?= $page==='search'?'active':'' ?>" href="search.php"><i class="fa-solid fa-magnifying-glass"></i><span>Hızlı Arama</span></a>
    <a class="side-link <?= $page==='settings'?'active':'' ?>" href="settings.php"><i class="fa-solid fa-sliders"></i><span>Ayarlar</span></a>
  </nav>
  <div class="side-menu__footer">
    <div class="status-dot online"></div>
    <span>Yönetim paneli</span>
  </div>
</aside>

<header class="top-bar">
  <div class="top-bar__left">
    <div class="logo-mark"><i class="fa-solid fa-fingerprint"></i></div>
    <h1 class="top-bar__title"><?= htmlspecialchars($site_title) ?></h1>
  </div>
  <div class="top-bar__right">
    <button class="fs-btn" id="fsBtn" title="Tam ekran"><i class="fa-solid fa-expand"></i></button>
    <div class="top-bar__time">
      <div class="clock" id="clock">--:--:--</div>
      <div class="date" id="date">--</div>
    </div>
  </div>
</header>
