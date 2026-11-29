<?php
// Variabel opsional dari halaman: $pageTitle, $active, $bare (true = tanpa menu, untuk login/register)
$user    = current_user();
$bare    = !empty($bare);
$active  = $active ?? '';
$isAdmin = $user !== null && $user['role'] === 'admin';

$nav = [
    'home'       => ['index.php', 'Home'],
    'characters' => ['characters.php', 'Characters'],
    'favorites'  => ['favorites.php', 'Favorites'],
];
if ($user) {
    $nav['history'] = ['history.php', 'Riwayat Vote'];
}
$adminNav = [
    'create' => ['admin/create.php', 'Create'],
    'edit'   => ['admin/edit.php', 'Edit'],
    'delete' => ['admin/delete.php', 'Delete'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#0b0d15">
    <title><?= e(($pageTitle ?? 'Beranda') . ' - CharVar') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script>window.CHARVAR = { base: <?= json_encode(BASE_URL) ?>, auth: <?= $user ? 'true' : 'false' ?> };</script>
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Lewati ke konten</a>
<header class="nav">
    <div class="nav-in">
        <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark" aria-hidden="true">C</span>CharVar</a>
        <?php if (!$bare): ?>
            <nav class="menu-main" aria-label="Menu utama">
                <?php foreach ($nav as $key => [$href, $label]): ?>
                    <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="nav-right">
                <?php if ($user): ?>
                    <span class="user-chip"><?= e($isAdmin ? 'Admin' : $user['username']) ?></span>
                    <div class="avatar-wrap">
                        <button type="button" class="avatar" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="Menu akun">
                            <?= e(mb_strtoupper(mb_substr($user['username'], 0, 1))) ?>
                        </button>
                        <div class="menu" data-menu hidden>
                            <button type="button" data-open-dialog="nick-dialog">Ganti nickname</button>
                            <form method="post" action="<?= e(url('logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a class="btn btn-sm btn-ghost" href="<?= e(url('register.php')) ?>">Sign up</a>
                    <a class="btn btn-sm" href="<?= e(url('login.php')) ?>">Sign in</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($isAdmin && !$bare): ?>
        <div class="adminbar">
            <div class="nav-in">
                <span class="adminbar-label">Panel admin</span>
                <?php foreach ($adminNav as $key => [$href, $label]): ?>
                    <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</header>

<main class="page<?= $bare ? ' page-bare' : '' ?>" id="main">
    <?php foreach (flash_get() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="<?= $f['type'] === 'err' ? 'alert' : 'status' ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
