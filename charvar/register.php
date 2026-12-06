<?php
// ============ HALAMAN SIGN UP (daftar akun) ============

require __DIR__ . '/includes/fungsi.php';

// Jika sudah login, tidak perlu daftar lagi
if ($user !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$isi_username = '';
$isi_email = '';

// ---------- PROSES FORM (hanya berjalan saat tombol Sign up ditekan / method POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // "??" artinya: pakai nilai form jika ada, kalau tidak ada pakai '' (kosong)
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $isi_username = $username;                      // simpan agar form tidak kosong lagi jika ada error
    $isi_email = $email;

    // Validasi satu per satu
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username 3-30 karakter: huruf, angka, titik, garis bawah, atau strip.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email belum benar.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        // Cek apakah username atau email sudah dipakai
        $sudah_ada = ambil_satu("SELECT user_id FROM users WHERE username = ? OR email = ?", 'ss', [$username, $email]);
        if ($sudah_ada !== null) {
            $error = 'Username atau email sudah terdaftar.';
        } else {
            // password_hash() mengacak password. Password asli TIDAK boleh disimpan di database.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            jalankan("INSERT INTO users (username, email, password) VALUES (?, ?, ?)", 'sss', [$username, $email, $hash]);
            set_pesan('ok', 'Akun berhasil dibuat. Silakan masuk.');
            header('Location: login.php');
            exit;
        }
    }
}

// ---------- TAMPILKAN HTML ----------
$judul_halaman = 'Sign up';
$bare = true;
include __DIR__ . '/includes/header.php';
?>

<section class="form-card">
    <h1 class="form-title">Welcome to CharVar</h1>

    <?php if ($error != ''): ?>
        <p class="form-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="<?= h($isi_username) ?>" required minlength="3" maxlength="30">

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= h($isi_email) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required minlength="8">
        <p class="hint">Minimal 8 karakter.</p>

        <button type="submit" class="btn btn-block">Sign up</button>
    </form>
    <p class="form-alt"><a href="login.php">Sudah punya akun? Masuk</a></p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
