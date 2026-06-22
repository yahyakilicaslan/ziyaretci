<?php
// Ayarları kaydeder (şifre korumalı)
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
require_admin_password();

$allowedKeys = [
    'site_title', 'footer_text', 'photo_log_path', 'photo_kisi_path',
    'serial_port', 'serial_baud', 'welcome_duration_ms', 'warning_duration_ms'
];

$updated = [];
foreach ($allowedKeys as $k) {
    if (isset($body[$k])) {
        set_setting($k, (string)$body[$k]);
        $updated[] = $k;
    }
}

// Şifre değiştirme (yeni şifre opsiyonel)
if (!empty($body['new_admin_password'])) {
    $newp = trim((string)$body['new_admin_password']);
    if (strlen($newp) >= 3 && strlen($newp) <= 64) {
        set_setting('admin_password', $newp);
        $updated[] = 'admin_password';
    }
}

json_response(['ok' => true, 'updated' => $updated]);
