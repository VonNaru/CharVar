<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) { redirect('index.php'); }

$error = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.\-]{3,30}$/', $username)) {
        $error = 'Username 3-30 karakter, hanya huruf, angka, titik, garis bawah, atau strip.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $error = 'Format email belum benar.';
    } elseif (mb_strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        try {
            $st = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
            $st->execute([$username, $email]);
            $dupe = $st->fetch();
            if ($dupe) {
                $error = (mb_strtolower($dupe['username']) === mb_strtolower($username))
                    ? 'Username sudah dipakai. Coba username lain.'
                    : 'Email sudah terdaftar. Silakan masuk.';
            } else {
                $ins = db()->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
                $ins->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                flash_set('ok', 'Akun berhasil dibuat. Silakan masuk.');
                redirect('login.php');
            }
        } catch (PDOException $ex) {
            $error = ($ex->getCode() === '23000')
                ? 'Username atau email sudah terdaftar.'
                : 'Pendaftaran gagal. Coba lagi sebentar lagi.';
        }
    }
}

$pageTitle = 'Sign up';
$bare = true;
require __DIR__ . '/includes/header.php';
?>
<section class="form-card">
    <h1 class="form-title">Welcome to CharVar</h1>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="<?= e($username) ?>" required minlength="3" maxlength="30" autocomplete="username">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="100" autocomplete="email">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        <p class="hint">Minimal 8 karakter.</p>
        <button type="submit" class="btn btn-block">Sign up</button>
    </form>
    <p class="form-alt"><a href="<?= e(url('login.php')) ?>">Sudah punya akun? Masuk</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
