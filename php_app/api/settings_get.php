<?php
// Ayarları döner (public — şifre dışında her şey)
require_once __DIR__ . '/../includes/helpers.php';

$rows = db()->query("SELECT skey, svalue FROM db_app_settings")->fetchAll();
$out = [];
foreach ($rows as $r) {
    // admin_password public olarak dönmez
    if ($r['skey'] === 'admin_password') continue;
    $out[$r['skey']] = $r['svalue'];
}
json_response(['settings' => $out]);
