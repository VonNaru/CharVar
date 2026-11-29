<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim((string)($_POST['username'] ?? ''));

    if (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $name)) {
        flash_set('err', 'Nickname 3-30 karakter, hanya huruf, angka, titik, garis bawah, atau strip.');
    } else {
        try {
            $chk = db()->prepare('SELECT 1 FROM users WHERE username = ? AND user_id <> ?');
            $chk->execute([$name, $user['user_id']]);
            if ($chk->fetchColumn()) {
                flash_set('err', 'Nickname itu sudah dipakai pengguna lain.');
            } else {
                $up = db()->prepare('UPDATE users SET username = ? WHERE user_id = ?');
                $up->execute([$name, $user['user_id']]);
                flash_set('ok', 'Nickname diganti menjadi ' . $name . '.');
            }
        } catch (PDOException $ex) {
            flash_set('err', 'Nickname gagal diganti. Coba lagi.');
        }
    }
}
redirect('index.php');
