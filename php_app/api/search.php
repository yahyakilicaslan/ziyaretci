<?php
// Hızlı arama: isim/soyisim/kart_no üzerinden db_musteriler taraması
// GET ?q=...
require_once __DIR__ . '/../includes/helpers.php';

$q = trim((string)($_GET['q'] ?? ''));
if ($q === '') json_response(['results' => []]);

$like = '%' . $q . '%';
$stmt = db()->prepare("SELECT id, kAdi, kSoyadi, kSonEkKart, kalan1, kalan2, kalan3, foto, kDurum 
                       FROM db_musteriler 
                       WHERE kAdi LIKE ? OR kSoyadi LIKE ? OR kSonEkKart LIKE ?
                       ORDER BY kAdi, kSoyadi LIMIT 50");
$stmt->execute([$like, $like, $like]);
json_response(['results' => $stmt->fetchAll()]);
