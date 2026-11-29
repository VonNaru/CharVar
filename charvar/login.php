<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) { redirect('index.php'); }

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $st = db()->prepare('SELECT user_id, password, role FROM users WHERE username = ? OR email = ? LIMIT 1');
    $st->execute([$identity, mb_strtolower($identity)]);
    $u = $st->fetch();

    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['user_id'];
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
            $up = db()->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $up->execute([password_hash($password, PASSWORD_DEFAULT), $u['user_id']]);
        }
        redirect($u['role'] === 'admin' ? 'admin/create.php' : 'index.php');
    }
    $error = 'Username/email atau password salah.';
}

$pageTitle = 'Login';
$bare = true;
require __DIR__ . '/includes/header.php';
?>
<section class="form-card">
    <h1 class="form-title">Welcome back to CharVar</h1>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label for="identity">Username atau email</label>
        <input id="identity" name="identity" type="text" value="<?= e($identity) ?>" required autocomplete="username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button type="submit" class="btn btn-block">Login</button>
    </form>
    <p class="form-alt"><a href="<?= e(url('register.php')) ?>">Belum punya akun? Sign up</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
