<?php
// Kayıt silme — şifre gerektirir
// POST JSON: {table, id, admin_password}
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
require_admin_password();

$table = $body['table'] ?? '';
validate_table($table);

$id = (int)($body['id'] ?? 0);
if ($id <= 0) json_response(['error' => 'Geçersiz id'], 400);

$stmt = db()->prepare("DELETE FROM `$table` WHERE id = ?");
$stmt->execute([$id]);
json_response(['ok' => true, 'deleted' => $stmt->rowCount()]);
