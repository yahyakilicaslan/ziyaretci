<?php
// Şifreyi doğrular (modal için)
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
$given = trim((string)($body['admin_password'] ?? ''));
$real = get_setting('admin_password', '1234');

if ($given !== '' && $given === $real) {
    json_response(['ok' => true]);
}
json_response(['ok' => false, 'error' => 'Şifre hatalı'], 401);
