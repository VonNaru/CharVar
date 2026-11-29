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
    json_out(['ok' => false, 'message' => 'Masuk dulu untuk memberi vote.', 'login' => true], 401);
}

$cid = (int)($_POST['character_id'] ?? 0);
$pdo = db();

try {
    $pdo->beginTransaction();

    // Kunci baris user supaya dua klik bersamaan tidak lolos dua kali.
    $lock = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE');
    $lock->execute([$user['user_id']]);
    $lock->fetchColumn();

    $chk = $pdo->prepare('SELECT 1 FROM characters WHERE character_id = ?');
    $chk->execute([$cid]);
    if (!$chk->fetchColumn()) {
        $pdo->rollBack();
        json_out(['ok' => false, 'message' => 'Karakter tidak ditemukan.'], 404);
    }

    // Validasi kuota berbasis waktu server (bukan jam perangkat).
    [$from, $to] = week_range(0);
    $q = $pdo->prepare('SELECT 1 FROM votes WHERE user_id = ? AND vote_timestamp >= ? AND vote_timestamp < ? LIMIT 1');
    $q->execute([$user['user_id'], $from, $to]);
    if ($q->fetchColumn()) {
        $pdo->rollBack();
        json_out([
            'ok' => false, 'quotaUsed' => true, 'reset' => next_reset_ms(),
            'message' => 'Kuota vote minggu ini sudah habis. Coba lagi setelah reset hari Senin.',
        ], 429);
    }

    $pdo->prepare('INSERT INTO votes (user_id, character_id) VALUES (?, ?)')->execute([$user['user_id'], $cid]);
    $pdo->commit();
    json_out(['ok' => true, 'reset' => next_reset_ms()]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_out(['ok' => false, 'message' => 'Vote gagal disimpan. Coba lagi.'], 500);
}
