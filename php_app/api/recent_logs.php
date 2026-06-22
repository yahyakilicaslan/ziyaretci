<?php
// En son giriş loglarını döner (frontend log paneli için)
require_once __DIR__ . '/../includes/helpers.php';

$limit = (int)($_GET['limit'] ?? 30);
if ($limit < 1 || $limit > 200) $limit = 30;

$stmt = db()->prepare("SELECT id, kart_no, musteri_id, kAdi, kSoyadi, foto, durum, giris_zamani 
                       FROM db_giris_log 
                       ORDER BY id DESC LIMIT " . $limit);
$stmt->execute();
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['giris_text'] = date('d.m.Y H:i:s', strtotime($r['giris_zamani']));
}

json_response(['logs' => $rows]);
