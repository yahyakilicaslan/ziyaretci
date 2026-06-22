<?php
// Kart UID + webcam fotoğrafı (base64) alır,
// db_musteriler içinde kart_no ile arar, sonucu döner,
// db_giris_log'a kayıt atar.
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') json_response(['ok' => true]);

$body = get_json_input();
$card = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($body['card'] ?? '')));
$photoB64 = (string)($body['photo'] ?? '');

if ($card === '') json_response(['error' => 'Kart numarası boş'], 400);

// Önce db_musteriler, sonra db_kisiler tablolarında arar
$stmt = db()->prepare("SELECT id, kAdi, kSoyadi, kSonEkKart, kalan1, kalan2, kalan3, foto, kDurum 
                       FROM db_musteriler 
                       WHERE UPPER(kSonEkKart)=? AND kDurum='a' LIMIT 1");
$stmt->execute([$card]);
$musteri = $stmt->fetch();

if (!$musteri) {
    $stmt2 = db()->prepare("SELECT id, kAdi, kSoyadi, kSonEkKart, kalan1, kalan2, kalan3, foto, kDurum 
                            FROM db_kisiler 
                            WHERE UPPER(kSonEkKart)=? AND kDurum='a' LIMIT 1");
    $stmt2->execute([$card]);
    $musteri = $stmt2->fetch();
}

// Fotoğrafı diske kaydet
$savedPhoto = null;
if ($photoB64 && strpos($photoB64, 'data:image') === 0) {
    $logDir = get_setting('photo_log_path', 'uploads/log/');
    $absDir = realpath(__DIR__ . '/../') . '/' . trim($logDir, '/\\') . '/';
    if (!is_dir($absDir)) @mkdir($absDir, 0777, true);
    if (is_dir($absDir) && is_writable($absDir)) {
        $parts = explode(',', $photoB64, 2);
        $bin = base64_decode($parts[1] ?? '');
        if ($bin !== false && strlen($bin) > 100) {
            $fname = 'L' . date('YmdHis') . '_' . substr(md5($card . microtime(true)), 0, 8) . '.jpg';
            file_put_contents($absDir . $fname, $bin);
            $savedPhoto = trim($logDir, '/\\') . '/' . $fname;
        }
    }
}

if ($musteri) {
    // İzinli giriş
    $ins = db()->prepare("INSERT INTO db_giris_log 
        (kart_no, musteri_id, kAdi, kSoyadi, alan1, alan2, alan3, foto, durum) 
        VALUES (?,?,?,?,?,?,?,?, 'izinli')");
    $ins->execute([
        $card, $musteri['id'], $musteri['kAdi'], $musteri['kSoyadi'],
        $musteri['kalan1'], $musteri['kalan2'], $musteri['kalan3'],
        $savedPhoto
    ]);
    $logId = db()->lastInsertId();

    json_response([
        'authorized' => true,
        'log_id'     => $logId,
        'card'       => $card,
        'musteri'    => [
            'id'      => $musteri['id'],
            'ad'      => $musteri['kAdi'],
            'soyad'   => $musteri['kSoyadi'],
            'alan1'   => $musteri['kalan1'],
            'alan2'   => $musteri['kalan2'],
            'alan3'   => $musteri['kalan3'],
            'foto'    => $musteri['foto'],
        ],
        'log_photo'  => $savedPhoto,
        'giris'      => date('d.m.Y H:i:s'),
    ]);
} else {
    // Kayıt yok
    $ins = db()->prepare("INSERT INTO db_giris_log (kart_no, foto, durum) VALUES (?, ?, 'izinsiz')");
    $ins->execute([$card, $savedPhoto]);
    $logId = db()->lastInsertId();

    json_response([
        'authorized' => false,
        'log_id'     => $logId,
        'card'       => $card,
        'log_photo'  => $savedPhoto,
        'giris'      => date('d.m.Y H:i:s'),
    ]);
}
