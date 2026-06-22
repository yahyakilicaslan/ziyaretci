<?php
// Frontend bekleyen kartları sorgular; en eski işlenmemişi alır ve "işlendi" işaretler
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$db = db();
$db->beginTransaction();
try {
    // En eski işlenmemiş ve son 30 saniye içinde gelmiş kartı al
    $stmt = $db->prepare("SELECT id, kart_no FROM db_pending_cards 
        WHERE islendi=0 AND eklenme >= (NOW() - INTERVAL 30 SECOND)
        ORDER BY id ASC LIMIT 1 FOR UPDATE");
    $stmt->execute();
    $row = $stmt->fetch();

    if (!$row) {
        // 30sn'den eski işlenmemiş kayıtları temizle (gürültü)
        $db->prepare("UPDATE db_pending_cards SET islendi=1 WHERE islendi=0 AND eklenme < (NOW() - INTERVAL 30 SECOND)")->execute();
        $db->commit();
        json_response(['pending' => false]);
    }

    $db->prepare("UPDATE db_pending_cards SET islendi=1 WHERE id=?")->execute([$row['id']]);
    $db->commit();
    json_response(['pending' => true, 'card' => $row['kart_no'], 'id' => $row['id']]);
} catch (Exception $e) {
    $db->rollBack();
    json_response(['error' => $e->getMessage()], 500);
}
