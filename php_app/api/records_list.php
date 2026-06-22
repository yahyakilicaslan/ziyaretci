<?php
// Tablo verilerini listeler (sayfalı, arama destekli)
// GET ?table=db_musteriler&page=1&per_page=30&q=...
require_once __DIR__ . '/../includes/helpers.php';

$table = $_GET['table'] ?? '';
validate_table($table);

$page = max(1, (int)($_GET['page'] ?? 1));
$per = (int)($_GET['per_page'] ?? 30);
if ($per < 5 || $per > 200) $per = 30;
$offset = ($page - 1) * $per;
$q = trim((string)($_GET['q'] ?? ''));

$cols = get_table_columns($table);
$colNames = array_column($cols, 'Field');

$where = '';
$params = [];
if ($q !== '') {
    // Tüm metin sütunlarında LIKE araması
    $likeParts = [];
    foreach ($cols as $c) {
        $type = strtolower($c['Type']);
        if (strpos($type, 'char') !== false || strpos($type, 'text') !== false || strpos($type, 'enum') !== false) {
            $likeParts[] = "`" . $c['Field'] . "` LIKE ?";
            $params[] = '%' . $q . '%';
        }
    }
    if (!empty($likeParts)) {
        $where = ' WHERE (' . implode(' OR ', $likeParts) . ')';
    }
}

// Toplam sayım
$cntStmt = db()->prepare("SELECT COUNT(*) AS c FROM `" . $table . "`" . $where);
$cntStmt->execute($params);
$total = (int)$cntStmt->fetch()['c'];

// Sıralama: id varsa DESC
$orderBy = in_array('id', $colNames, true) ? ' ORDER BY id DESC' : '';

$sql = "SELECT * FROM `" . $table . "`" . $where . $orderBy . " LIMIT " . $per . " OFFSET " . $offset;
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

json_response([
    'table' => $table,
    'columns' => $cols,
    'rows' => $rows,
    'total' => $total,
    'page' => $page,
    'per_page' => $per,
    'pages' => max(1, (int)ceil($total / $per))
]);
