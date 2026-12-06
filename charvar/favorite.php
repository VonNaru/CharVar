<?php
// ============ PROSES FAVORIT (dipanggil JavaScript, tanpa reload halaman) ============
// Menerima character_id, lalu menambah atau menghapus favorit (bergantian / toggle).
// Hasilnya berupa JSON sederhana yang dibaca oleh assets/js/app.js.

require __DIR__ . '/includes/fungsi.php';
header('Content-Type: application/json');

// Tamu belum boleh memakai favorit
if ($user === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'pesan' => 'Masuk dulu untuk menyimpan favorit.']);
    exit;
}

$character_id = (int)($_POST['character_id'] ?? 0);

$ada = ambil_satu("SELECT character_id FROM characters WHERE character_id = ?", 'i', [$character_id]);
if ($ada === null) {
    echo json_encode(['ok' => false, 'pesan' => 'Karakter tidak ditemukan.']);
    exit;
}

// Sudah difavoritkan? Jika ya -> hapus. Jika belum -> tambah.
$fav = ambil_satu("SELECT favorite_id FROM favorites WHERE user_id = ? AND character_id = ?", 'ii', [$user['user_id'], $character_id]);

if ($fav !== null) {
    jalankan("DELETE FROM favorites WHERE favorite_id = ?", 'i', [$fav['favorite_id']]);
    echo json_encode(['ok' => true, 'favorit' => false]);
} else {
    jalankan("INSERT INTO favorites (user_id, character_id) VALUES (?, ?)", 'ii', [$user['user_id'], $character_id]);
    echo json_encode(['ok' => true, 'favorit' => true]);
}
