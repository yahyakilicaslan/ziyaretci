<?php
// Kayıt ekle/güncelle — şifre gerektirir
// POST JSON: {table, id (opsiyonel), data: {col:val,...}, admin_password}
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
require_admin_password();

$table = $body['table'] ?? '';
validate_table($table);

$data = $body['data'] ?? [];
if (!is_array($data) || empty($data)) json_response(['error' => 'Veri boş'], 400);

$cols = get_table_columns($table);
$validCols = array_column($cols, 'Field');

// Verilen alanları filtrele
$clean = [];
foreach ($data as $k => $v) {
    if (in_array($k, $validCols, true) && $k !== 'id') {
        $clean[$k] = $v;
    }
}
if (empty($clean)) json_response(['error' => 'Geçerli alan yok'], 400);

$id = isset($body['id']) ? (int)$body['id'] : 0;

if ($id > 0) {
    // UPDATE
    $sets = [];
    $params = [];
    foreach ($clean as $k => $v) {
        $sets[] = "`$k` = ?";
        $params[] = $v;
    }
    $params[] = $id;
    $sql = "UPDATE `$table` SET " . implode(', ', $sets) . " WHERE id = ?";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    json_response(['ok' => true, 'action' => 'update', 'id' => $id, 'affected' => $stmt->rowCount()]);
} else {
    // INSERT
    $colsSql = '`' . implode('`,`', array_keys($clean)) . '`';
    $ph = rtrim(str_repeat('?,', count($clean)), ',');
    $sql = "INSERT INTO `$table` ($colsSql) VALUES ($ph)";
    $stmt = db()->prepare($sql);
    $stmt->execute(array_values($clean));
    $newId = db()->lastInsertId();
    json_response(['ok' => true, 'action' => 'insert', 'id' => $newId]);
}
