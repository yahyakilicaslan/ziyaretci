<?php
// Python servisi okuduğu kart UID'sini buraya POST eder
// POST JSON: {"card": "FACFF7E4"}
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
$card = trim((string)($body['card'] ?? $_POST['card'] ?? $_GET['card'] ?? ''));
if ($card === '') json_response(['error' => 'Kart numarası boş'], 400);

// Sadece alphanumeric, max 64
$card = preg_replace('/[^A-Za-z0-9]/', '', $card);
if (strlen($card) === 0 || strlen($card) > 64) {
    json_response(['error' => 'Geçersiz kart numarası'], 400);
}

$stmt = db()->prepare("INSERT INTO db_pending_cards (kart_no) VALUES (?)");
$stmt->execute([strtoupper($card)]);

json_response(['ok' => true, 'card' => strtoupper($card), 'id' => db()->lastInsertId()]);
