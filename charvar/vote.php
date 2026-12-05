<?php
// ============ PROSES VOTE ============
// File ini tidak menampilkan halaman. Ia menerima form dari tombol VOTE, memproses, lalu
// mengembalikan user ke halaman asalnya.
//
// Alur:  klik VOTE -> form POST ke vote.php -> cek aturan -> simpan vote -> kembali ke halaman

require __DIR__ . '/includes/fungsi.php';
wajib_login();

// Hanya terima kiriman form (bukan dibuka lewat alamat biasa)
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: characters.php');
    exit;
}

$character_id = (int)($_POST['character_id'] ?? 0);
$game = (int)($_POST['game'] ?? 0);

// Tentukan halaman tujuan setelah vote
$kembali = 'characters.php';
if (($_POST['kembali'] ?? '') == 'favorites') {
    $kembali = 'favorites.php';
} elseif ($game > 0) {
    $kembali = 'characters.php?game=' . $game;
}

// Aturan 1: karakternya harus ada
$karakter = ambil_satu("SELECT character_name FROM characters WHERE character_id = ?", 'i', [$character_id]);

if ($karakter === null) {
    set_pesan('err', 'Karakter tidak ditemukan.');
} elseif ($sudah_vote) {
    // Aturan 2: satu vote per minggu ($sudah_vote dihitung di fungsi.php)
    set_pesan('err', 'Kuota vote minggu ini sudah habis. Coba lagi setelah reset hari Senin.');
} else {
    // Lolos semua aturan -> simpan. vote_timestamp terisi otomatis oleh database (waktu sekarang).
    jalankan("INSERT INTO votes (user_id, character_id) VALUES (?, ?)", 'ii', [$user['user_id'], $character_id]);
    set_pesan('ok', 'Vote untuk ' . $karakter['character_name'] . ' tersimpan.');
}

header('Location: ' . $kembali);
exit;
