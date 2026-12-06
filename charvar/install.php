<?php
/*
 * install.php - INSTALLER OTOMATIS (dijalankan sekali).
 * Membaca database/database.sql lalu menjalankannya: membuat database, tabel, akun admin, dan data contoh.
 * Setelah berhasil, file ini menghapus dirinya sendiri.
 */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Pengaturan harus sama dengan koneksi.php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_nama = 'charvar';

$error = '';
$selesai = false;
$sudah_terpasang = false;
$terhapus = false;
$k = null;

try {
    // Hubungkan ke MySQL (belum memilih database karena mungkin belum ada)
    $k = mysqli_connect($db_host, $db_user, $db_pass);

    // Cek apakah tabel users sudah ada
    $cek = mysqli_query($k, "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = '$db_nama' AND table_name = 'users'");
    $baris = mysqli_fetch_assoc($cek);
    $sudah_terpasang = ($baris['n'] > 0);
} catch (mysqli_sql_exception $e) {
    $error = 'Tidak bisa terhubung ke MySQL. Pastikan MySQL sudah menyala dan pengaturan di install.php benar.';
}

// Proses form
if ($k !== null && !$sudah_terpasang && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['admin_password'] ?? '';
    if (strlen($password) < 8) {
        $error = 'Password admin minimal 8 karakter.';
    } else {
        try {
            // multi_query menjalankan SEMUA perintah SQL di dalam file sekaligus
            $sql = file_get_contents(__DIR__ . '/database/database.sql');
            mysqli_multi_query($k, $sql);
            do {
                $hasil = mysqli_store_result($k);
                if ($hasil) { mysqli_free_result($hasil); }
            } while (mysqli_more_results($k) && mysqli_next_result($k));

            // Ganti password admin bawaan dengan password pilihan user
            mysqli_select_db($k, $db_nama);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($k, "UPDATE users SET password = '$hash' WHERE username = 'admin'");

            $selesai = true;
            $terhapus = @unlink(__FILE__);          // hapus installer demi keamanan
        } catch (mysqli_sql_exception $e) {
            $error = 'Instalasi gagal: ' . $e->getMessage() . ' Hapus database "' . $db_nama . '" lewat phpMyAdmin lalu coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalasi - CharVar</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="nav"><div class="nav-in"><span class="brand"><span class="brand-mark">C</span>CharVar</span></div></header>
<main class="page page-bare">
    <section class="form-card">
        <h1 class="form-title">Instalasi CharVar</h1>

        <?php if ($selesai): ?>
            <p class="flash flash-ok">Instalasi selesai. Database <strong><?= $db_nama ?></strong> siap dipakai.</p>
            <?php if (!$terhapus): ?>
                <p class="form-error">File install.php belum bisa dihapus otomatis. Hapus manual sebelum dipakai di server publik.</p>
            <?php endif; ?>
            <p class="form-alt"><a class="btn" href="login.php">Masuk sebagai admin</a></p>
            <p class="hint" style="text-align:center">Username admin: <strong>admin</strong>, dengan password yang baru kamu buat.</p>

        <?php elseif ($sudah_terpasang): ?>
            <p class="flash flash-ok">CharVar sudah terpasang. Tidak ada yang diubah.</p>
            <p class="hint">Hapus file install.php dari folder proyek agar aman.</p>
            <p class="form-alt"><a class="btn" href="index.php">Buka CharVar</a></p>

        <?php else: ?>
            <?php if ($error != ''): ?><p class="form-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if ($k !== null): ?>
                <form method="post">
                    <p class="hint">Database <strong><?= $db_nama ?></strong> akan dibuat otomatis.</p>
                    <label for="admin_password">Password untuk akun admin</label>
                    <input id="admin_password" name="admin_password" type="password" required minlength="8">
                    <p class="hint">Minimal 8 karakter. Username admin: <strong>admin</strong>.</p>
                    <button type="submit" class="btn btn-block">Pasang CharVar</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
