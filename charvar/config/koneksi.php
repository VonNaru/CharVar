<?php
/*
 * koneksi.php
 * Tugas: menyambungkan PHP ke database MySQL, lalu menyediakan 3 fungsi kecil
 * untuk menjalankan query. File lain tinggal memanggil fungsi-fungsi ini.
 */

// Ubah 4 baris ini jika pengaturan MySQL Anda berbeda
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_nama = 'charvar';

// Jika ada error database, PHP menampilkan pesan error (tidak diam saja)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_nama);
} catch (mysqli_sql_exception $e) {
    // Kode error 1049 artinya database belum dibuat -> arahkan ke installer
    if ($e->getCode() == 1049 && file_exists(dirname(__DIR__) . '/install.php')) {
        header('Location: install.php');
        exit;
    }
    die('Koneksi database gagal: ' . $e->getMessage());
}

mysqli_set_charset($koneksi, 'utf8mb4');
mysqli_query($koneksi, "SET time_zone = '+07:00'");   // samakan jam MySQL dengan WIB


/*
 * ambil_semua(): menjalankan SELECT dan mengembalikan SEMUA baris hasilnya (array).
 *   $sql   = perintah SQL, tanda ? dipakai sebagai tempat nilai
 *   $tipe  = jenis tiap nilai: 's' = teks (string), 'i' = angka (integer)
 *   $param = daftar nilai pengisi tanda ?
 * Contoh: ambil_semua("SELECT * FROM users WHERE role = ?", 's', ['admin']);
 * Memakai tanda ? (prepared statement) agar aman dari SQL injection.
 */
function ambil_semua($sql, $tipe = '', $param = [])
{
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe != '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_all($hasil, MYSQLI_ASSOC);
}

// ambil_satu(): sama seperti ambil_semua(), tetapi hanya BARIS PERTAMA (atau null jika kosong)
function ambil_satu($sql, $tipe = '', $param = [])
{
    $semua = ambil_semua($sql, $tipe, $param);
    if (count($semua) > 0) {
        return $semua[0];
    }
    return null;
}

// jalankan(): untuk INSERT, UPDATE, DELETE. Mengembalikan id baris baru (jika INSERT)
function jalankan($sql, $tipe = '', $param = [])
{
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe != '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_insert_id($koneksi);
}
