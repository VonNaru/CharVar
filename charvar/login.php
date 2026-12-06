<?php
// ============ HALAMAN LOGIN ============

require __DIR__ . '/includes/fungsi.php';

if ($user !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$isi_login = '';

// ---------- PROSES FORM ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $isi_login = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cari user berdasarkan username ATAU email
    $akun = ambil_satu(
        "SELECT user_id, password, role FROM users WHERE username = ? OR email = ?",
        'ss',
        [$isi_login, strtolower($isi_login)]
    );

    // password_verify() membandingkan password yang diketik dengan hash di database
    if ($akun !== null && password_verify($password, $akun['password'])) {
        session_regenerate_id(true);                // ganti id session demi keamanan
        $_SESSION['user_id'] = $akun['user_id'];    // INILAH tanda user sudah login

        if ($akun['role'] == 'admin') {
            header('Location: admin/create.php');   // admin ke halaman Create
        } else {
            header('Location: index.php');          // user biasa ke beranda
        }
        exit;
    }
    $error = 'Username/email atau password salah.';
}

// ---------- TAMPILKAN HTML ----------
$judul_halaman = 'Login';
$bare = true;
include __DIR__ . '/includes/header.php';
?>

<section class="form-card">
    <h1 class="form-title">Welcome back to CharVar</h1>

    <?php if ($error != ''): ?>
        <p class="form-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <label for="identity">Username atau email</label>
        <input id="identity" name="identity" type="text" value="<?= h($isi_login) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>

        <button type="submit" class="btn btn-block">Login</button>
    </form>
    <p class="form-alt"><a href="register.php">Belum punya akun? Sign up</a></p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
