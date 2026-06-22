<?php
// Tek kayit getir: GET ?table=db_musteriler&id=123
require_once __DIR__ . '/../includes/helpers.php';

$table = $_GET['table'] ?? '';
validate_table($table);
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) json_response(['error' => 'Gecersiz id'], 400);

$stmt = db()->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) json_response(['error' => 'Kayit bulunamadi'], 404);

$cols = get_table_columns($table);
json_response(['row' => $row, 'columns' => $cols]);
