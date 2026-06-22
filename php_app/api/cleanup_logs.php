<?php
// Eski giriş loglarını temizle (30 günden eski) — şifre gerektirir
// POST JSON: {days: 30 (opsiyonel), admin_password}
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
require_admin_password();

$days = (int)($body['days'] ?? 30);
if ($days < 1) $days = 30;
if ($days > 3650) $days = 3650;

// Önce silinecek log foto dosyalarını topla
$selStmt = db()->prepare("SELECT foto FROM db_giris_log WHERE giris_zamani < (NOW() - INTERVAL ? DAY) AND foto IS NOT NULL");
$selStmt->execute([$days]);
$photos = $selStmt->fetchAll(PDO::FETCH_COLUMN);

// DB sil
$delStmt = db()->prepare("DELETE FROM db_giris_log WHERE giris_zamani < (NOW() - INTERVAL ? DAY)");
$delStmt->execute([$days]);
$count = $delStmt->rowCount();

// Diskten foto sil
$base = realpath(__DIR__ . '/../') . '/';
$deletedFiles = 0;
foreach ($photos as $p) {
    if (!$p) continue;
    $abs = $base . ltrim($p, '/\\');
    if (is_file($abs) && @unlink($abs)) $deletedFiles++;
}

json_response(['ok' => true, 'deleted_rows' => $count, 'deleted_files' => $deletedFiles, 'days' => $days]);
