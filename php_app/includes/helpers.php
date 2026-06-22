<?php
// Ortak yardımcı fonksiyonlar
require_once __DIR__ . '/../config/db.php';

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_json_input() {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_admin_password() {
    $body = get_json_input();
    $given = $body['admin_password'] ?? ($_POST['admin_password'] ?? ($_GET['admin_password'] ?? ''));
    $real = get_setting('admin_password', '1234');
    if (trim((string)$given) !== trim((string)$real)) {
        json_response(['error' => 'Yetkisiz işlem. Şifre hatalı.'], 401);
    }
}

// Veritabanındaki tüm tablo isimleri (yönetilebilir)
function manageable_tables() {
    return [
        'db_musteriler' => ['title' => 'Müşteriler / Sakinler', 'pk' => 'id'],
        'db_kisiler'    => ['title' => 'Kişiler', 'pk' => 'id'],
        'db_alan_1'     => ['title' => 'Alan 1 (Site)', 'pk' => 'id'],
        'db_alan_2'     => ['title' => 'Alan 2 (Blok)', 'pk' => 'id'],
        'db_alan_3'     => ['title' => 'Alan 3 (Daire)', 'pk' => 'id'],
        'db_gruplar'    => ['title' => 'Gruplar / Yetkiler', 'pk' => 'id'],
        'db_ayarlar'    => ['title' => 'Sistem Ayarları', 'pk' => 'id'],
        'db_super_users'=> ['title' => 'Yöneticiler', 'pk' => 'id'],
        'db_giris_log'  => ['title' => 'Giriş Logları', 'pk' => 'id'],
        'db_yonetimlog' => ['title' => 'Yönetim Logları', 'pk' => 'id'],
    ];
}

function get_table_columns($table) {
    $allowed = array_keys(manageable_tables());
    if (!in_array($table, $allowed, true)) {
        json_response(['error' => 'Geçersiz tablo adı'], 400);
    }
    $stmt = db()->query("SHOW COLUMNS FROM `" . $table . "`");
    return $stmt->fetchAll();
}

function validate_table($table) {
    $allowed = array_keys(manageable_tables());
    if (!in_array($table, $allowed, true)) {
        json_response(['error' => 'Geçersiz tablo adı'], 400);
    }
}
