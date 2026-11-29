<?php
declare(strict_types=1);

/**
 * Installer otomatis CharVar: membuat database, tabel, akun admin, dan (opsional) data contoh
 * dari database.sql. Setelah berhasil, file ini mencoba menghapus dirinya sendiri.
 */
require __DIR__ . '/config.php';
session_start();

function h(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(16));
}

// ---- Pemeriksaan lingkungan ----
$checks = [
    ['PHP 8.0 atau lebih baru (terpasang: ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.0.0', '>='), true],
    ['Ekstensi pdo_mysql', extension_loaded('pdo_mysql'), true],
    ['Ekstensi fileinfo (validasi gambar)', extension_loaded('fileinfo'), true],
    ['Folder uploads bisa ditulis', is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads'), false],
];
$blocked = false;
foreach ($checks as [$label, $ok, $required]) {
    if (!$ok && $required) { $blocked = true; }
}

$error = '';
$done = false;
$deleted = false;
$installed = false;
$pdo = null;

if (!$blocked) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
        $error = 'DB_NAME di config.php hanya boleh berisi huruf, angka, dan garis bawah.';
    } else {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
            $st->execute([DB_NAME, 'users']);
            $installed = (int)$st->fetchColumn() > 0;
        } catch (PDOException $ex) {
            $error = 'Tidak bisa terhubung ke MySQL. Pastikan MySQL sudah berjalan dan DB_HOST, DB_USER, DB_PASS di config.php benar.';
        }
    }
}

if ($pdo && !$installed && !$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['token'] ?? '');
    $pass  = (string)($_POST['admin_password'] ?? '');
    $sample = !empty($_POST['sample']);

    if (!hash_equals($_SESSION['install_token'], $token)) {
        $error = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (mb_strlen($pass) < 8) {
        $error = 'Password admin minimal 8 karakter.';
    } else {
        try {
            $sql = (string)file_get_contents(__DIR__ . '/database.sql');
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);                              // buang komentar
            $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);    // nama DB diambil dari config.php
            $stmts = array_filter(array_map('trim', explode(';', $sql)), fn($s) => $s !== '');

            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . DB_NAME . '`');
            foreach ($stmts as $s) {
                if (!$sample && preg_match('/^INSERT INTO\s+(games|characters)\b/i', $s)) { continue; }
                $pdo->exec($s);
            }
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $up->execute([password_hash($pass, PASSWORD_DEFAULT)]);

            $done = true;
            unset($_SESSION['install_token']);
            $deleted = @unlink(__FILE__);   // kunci otomatis: hapus installer
        } catch (Throwable $ex) {
            $error = 'Instalasi gagal: ' . $ex->getMessage()
                   . ' Hapus database "' . DB_NAME . '" lewat phpMyAdmin (jika sudah terbentuk), lalu coba lagi.';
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<header class="nav"><div class="nav-in"><span class="brand"><span class="brand-mark" aria-hidden="true">C</span>CharVar</span></div></header>
<main class="page page-bare">
    <section class="form-card">
        <h1 class="form-title">Instalasi CharVar</h1>

        <?php if ($done): ?>
            <p class="flash flash-ok" role="status">Instalasi selesai. Database <strong><?= h(DB_NAME) ?></strong> siap dipakai.</p>
            <?php if (!$deleted): ?>
                <p class="form-error" role="alert">File <code>install.php</code> belum bisa dihapus otomatis. Hapus manual sebelum aplikasi dipakai di server publik.</p>
            <?php else: ?>
                <p class="hint">File install.php sudah dihapus otomatis.</p>
            <?php endif; ?>
            <p class="form-alt"><a class="btn" href="<?= h(BASE_URL) ?>/login.php">Masuk sebagai admin</a></p>
            <p class="hint" style="text-align:center">Username admin: <strong>admin</strong>, dengan password yang baru kamu buat.</p>

        <?php elseif ($installed): ?>
            <p class="flash flash-ok" role="status">CharVar sudah terpasang. Tidak ada yang diubah.</p>
            <p class="hint">Hapus file <code>install.php</code> dari server agar aman.</p>
            <p class="form-alt"><a class="btn" href="<?= h(BASE_URL) ?>/index.php">Buka CharVar</a></p>

        <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0 0 8px">
                <?php foreach ($checks as [$label, $ok, $required]): ?>
                    <li><?= $ok ? 'OK' : ($required ? 'Gagal' : 'Perhatian') ?>: <?= h($label) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>

            <?php if (!$blocked && $pdo): ?>
                <form method="post">
                    <input type="hidden" name="token" value="<?= h($_SESSION['install_token']) ?>">
                    <p class="hint">Database <strong><?= h(DB_NAME) ?></strong> di <?= h(DB_HOST) ?> akan dibuat otomatis.</p>
                    <label for="admin_password">Password untuk akun admin</label>
                    <input id="admin_password" name="admin_password" type="password" required minlength="8" autocomplete="new-password">
                    <p class="hint">Minimal 8 karakter. Username admin: <strong>admin</strong>.</p>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                        <input type="checkbox" name="sample" value="1" checked> Sertakan data contoh (2 game, 5 karakter)
                    </label>
                    <button type="submit" class="btn btn-block">Pasang CharVar</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
