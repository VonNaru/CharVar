<?php
require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Metode tidak valid.'], 405);
}
if (!csrf_check()) {
    json_out(['ok' => false, 'message' => 'Sesi kedaluwarsa. Muat ulang halaman.'], 419);
}
$user = current_user();
if ($user === null) {
    json_out(['ok' => false, 'message' => 'Masuk dulu untuk menyimpan favorit.', 'login' => true], 401);
}

$cid = (int)($_POST['character_id'] ?? 0);
$pdo = db();

$exists = $pdo->prepare('SELECT 1 FROM characters WHERE character_id = ?');
$exists->execute([$cid]);
if (!$exists->fetchColumn()) {
    json_out(['ok' => false, 'message' => 'Karakter tidak ditemukan.'], 404);
}

try {
    $st = $pdo->prepare('SELECT favorite_id FROM favorites WHERE user_id = ? AND character_id = ?');
    $st->execute([$user['user_id'], $cid]);
    $fid = $st->fetchColumn();

    if ($fid) {
        $pdo->prepare('DELETE FROM favorites WHERE favorite_id = ?')->execute([$fid]);
        json_out(['ok' => true, 'favorited' => false]);
    }
    $pdo->prepare('INSERT INTO favorites (user_id, character_id) VALUES (?, ?)')->execute([$user['user_id'], $cid]);
    json_out(['ok' => true, 'favorited' => true]);
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {            // dobel klik: sudah tersimpan
        json_out(['ok' => true, 'favorited' => true]);
    }
    json_out(['ok' => false, 'message' => 'Favorit gagal diperbarui.'], 500);
}
