<?php
/*
 * fungsi.php
 * Dipanggil di bagian paling atas SETIAP halaman. Isinya:
 *   1. memulai session (agar tahu siapa yang sedang login)
 *   2. menyiapkan data user yang login, status vote minggu ini, dan waktu reset
 *   3. fungsi-fungsi bantu yang dipakai banyak halaman
 */

session_start();                                // wajib sebelum memakai $_SESSION
date_default_timezone_set('Asia/Jakarta');      // zona waktu PHP = WIB

// $root = awalan alamat file. Halaman di folder utama memakai '', halaman di folder admin memakai '../'
if (!isset($root)) {
    $root = '';
}

require_once __DIR__ . '/../config/koneksi.php';

/* ---------- 1. Siapa yang sedang login? ---------- */
// Saat login berhasil, kita menyimpan $_SESSION['user_id']. Di sini kita ambil datanya dari database.
$user = null;                                   // null = belum login (tamu)
if (isset($_SESSION['user_id'])) {
    $user = ambil_satu("SELECT user_id, username, email, role FROM users WHERE user_id = ?", 'i', [$_SESSION['user_id']]);
}

/* ---------- 2. Status vote minggu ini ---------- */
// YEARWEEK(tanggal, 1) = nomor minggu (awal minggu hari Senin). Jika nomor minggu vote
// sama dengan minggu sekarang, berarti user sudah memakai suaranya.
function vote_minggu_ini($user_id)
{
    return ambil_satu(
        "SELECT character_id FROM votes WHERE user_id = ? AND YEARWEEK(vote_timestamp, 1) = YEARWEEK(NOW(), 1)",
        'i',
        [$user_id]
    );
}

$sudah_vote = false;    // apakah user sudah vote minggu ini?
$id_dipilih = 0;        // id karakter yang ia pilih
if ($user !== null) {
    $vote = vote_minggu_ini($user['user_id']);
    if ($vote !== null) {
        $sudah_vote = true;
        $id_dipilih = (int)$vote['character_id'];
    }
}

// Waktu reset kuota = Senin depan pukul 00:00 (dalam detik). Dipakai JavaScript untuk hitung mundur.
$reset_detik = strtotime('next monday');

/* ---------- 3. Fungsi bantu ---------- */

// h(): mengamankan teks sebelum dicetak ke HTML (mencegah serangan XSS)
function h($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// set_pesan(): menyimpan pesan sementara yang ditampilkan di halaman berikutnya
function set_pesan($jenis, $teks)
{
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];   // jenis: 'ok' atau 'err'
}

// wajib_login(): jika belum login, kirim ke halaman login lalu hentikan halaman
function wajib_login()
{
    global $user, $root;
    if ($user === null) {
        set_pesan('err', 'Masuk dulu untuk membuka halaman itu.');
        header('Location: ' . $root . 'login.php');
        exit;
    }
}

// wajib_admin(): hanya admin yang boleh lewat
function wajib_admin()
{
    global $user;
    wajib_login();
    if ($user['role'] != 'admin') {
        die('Halaman ini hanya untuk admin.');
    }
}

// gambar(): mencetak <img>. Jika karakter belum punya gambar, tampilkan kotak berisi huruf pertama
function gambar($path, $nama)
{
    global $root;
    if ($path != '') {
        return '<img src="' . h($root . $path) . '" alt="' . h($nama) . '" loading="lazy">';
    }
    return '<div class="ph"><span>' . h(mb_strtoupper(mb_substr($nama, 0, 1))) . '</span></div>';
}

/*
 * ambil_leaderboard(): peringkat karakter berdasarkan jumlah vote.
 *   $game_id = 0 untuk semua game, atau id game tertentu
 *   $periode = 'semua' (sepanjang masa), 'minggu_ini', atau 'minggu_lalu'
 *   $batas   = jumlah baris maksimal
 * Cara kerja: tabel characters digabung (LEFT JOIN) dengan votes, lalu COUNT() menghitung
 * vote tiap karakter. LEFT JOIN dipakai agar karakter yang belum punya vote tetap muncul (0 vote).
 */
function ambil_leaderboard($game_id, $periode, $batas)
{
    $syarat_vote = '';
    if ($periode == 'minggu_ini') {
        $syarat_vote = "AND YEARWEEK(v.vote_timestamp, 1) = YEARWEEK(NOW(), 1)";
    }
    if ($periode == 'minggu_lalu') {
        $syarat_vote = "AND YEARWEEK(v.vote_timestamp, 1) = YEARWEEK(DATE_SUB(NOW(), INTERVAL 1 WEEK), 1)";
    }

    $syarat_game = '';
    if ($game_id > 0) {
        $syarat_game = "WHERE c.game_id = " . (int)$game_id;
    }

    $sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name, COUNT(v.vote_id) AS total
            FROM characters c
            JOIN games g ON g.game_id = c.game_id
            LEFT JOIN votes v ON v.character_id = c.character_id $syarat_vote
            $syarat_game
            GROUP BY c.character_id, c.character_name, c.image_url, g.game_name
            ORDER BY total DESC, c.character_name ASC
            LIMIT " . (int)$batas;
    return ambil_semua($sql);
}

/*
 * upload_gambar(): memproses file gambar dari form.
 * Mengembalikan array: ['path' => lokasi file, 'error' => pesan error (kosong jika berhasil)]
 */
function upload_gambar($file, $folder)
{
    if ($file['error'] == UPLOAD_ERR_NO_FILE) {
        return ['path' => '', 'error' => 'Pilih file gambar terlebih dulu.'];
    }
    if ($file['error'] != UPLOAD_ERR_OK) {
        return ['path' => '', 'error' => 'Upload gagal. Coba lagi.'];
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        return ['path' => '', 'error' => 'Ukuran gambar maksimal 3 MB.'];
    }

    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $boleh = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ekstensi, $boleh)) {
        return ['path' => '', 'error' => 'Format harus JPG, PNG, WEBP, atau GIF.'];
    }
    if (@getimagesize($file['tmp_name']) === false) {      // pastikan isinya benar-benar gambar
        return ['path' => '', 'error' => 'File itu bukan gambar yang valid.'];
    }

    $nama_baru = uniqid() . '.' . $ekstensi;               // nama acak agar tidak bentrok
    $tujuan = dirname(__DIR__) . '/uploads/' . $folder . '/' . $nama_baru;
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        return ['path' => '', 'error' => 'Gagal menyimpan gambar. Periksa izin folder uploads.'];
    }
    return ['path' => 'uploads/' . $folder . '/' . $nama_baru, 'error' => ''];
}

// hapus_gambar(): menghapus file gambar lama dari folder uploads
function hapus_gambar($path)
{
    $file = dirname(__DIR__) . '/' . $path;
    if ($path != '' && strpos($path, 'uploads/') === 0 && file_exists($file)) {
        unlink($file);
    }
}
