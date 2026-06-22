<?php
// Test/manuel kart simülasyonu — şifre gerektirmez (sadece dev ve gösterim için)
// POST JSON: {card: "XXX"}  veya  GET ?card=XXX
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
$card = strtoupper(preg_replace('/[^A-Za-z0-9]/', '',
    (string)($body['card'] ?? $_GET['card'] ?? '')));
if ($card === '') json_response(['error' => 'card gerekli'], 400);

$stmt = db()->prepare("INSERT INTO db_pending_cards (kart_no) VALUES (?)");
$stmt->execute([$card]);
json_response(['ok' => true, 'card' => $card]);
