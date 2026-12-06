<?php
// ============ GANTI NICKNAME ============
// Nickname = kolom username di tabel users.

require __DIR__ . '/includes/fungsi.php';
wajib_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_baru = trim($_POST['username'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $nama_baru)) {
        $error = 'Nickname 3-30 karakter: huruf, angka, titik, garis bawah, atau strip.';
    } else {
        // Pastikan belum dipakai orang lain (user_id <> milik sendiri)
        $dipakai = ambil_satu("SELECT user_id FROM users WHERE username = ? AND user_id <> ?", 'si', [$nama_baru, $user['user_id']]);
        if ($dipakai !== null) {
            $error = 'Nickname itu sudah dipakai pengguna lain.';
        } else {
            jalankan("UPDATE users SET username = ? WHERE user_id = ?", 'si', [$nama_baru, $user['user_id']]);
            set_pesan('ok', 'Nickname diganti menjadi ' . $nama_baru . '.');
            header('Location: index.php');
            exit;
        }
    }
}

$judul_halaman = 'Ganti nickname';
include __DIR__ . '/includes/header.php';
?>

<section class="form-card">
    <h1 class="form-title">Ganti nickname</h1>

    <?php if ($error != ''): ?>
        <p class="form-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <label for="username">Nickname baru</label>
        <input id="username" name="username" type="text" value="<?= h($user['username']) ?>" required minlength="3" maxlength="30">
        <p class="hint">3-30 karakter: huruf, angka, titik, garis bawah, atau strip.</p>
        <button type="submit" class="btn btn-block">Simpan nickname</button>
    </form>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
