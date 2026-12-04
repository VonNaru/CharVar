<?php
/*
 * header.php - bagian ATAS semua halaman (navbar). Di-include oleh tiap halaman.
 * Variabel dari halaman: $judul_halaman, $menu_aktif, $bare (true = tanpa menu, untuk login/register)
 */
if (!isset($judul_halaman)) { $judul_halaman = 'CharVar'; }
if (!isset($menu_aktif))    { $menu_aktif = ''; }
if (!isset($bare))          { $bare = false; }

// Ambil pesan sementara (hasil set_pesan) lalu hapus agar hanya tampil sekali
$pesan = null;
if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
}

$adalah_admin = ($user !== null && $user['role'] == 'admin');

// Daftar menu: [kode, file tujuan, tulisan]
$menu = [
    ['home', 'index.php', 'Home'],
    ['games', 'games.php', 'Games'],
    ['characters', 'characters.php', 'Characters'],
    ['favorites', 'favorites.php', 'Favorites'],
];
if ($user !== null) {
    $menu[] = ['history', 'history.php', 'Riwayat Vote'];
}
$menu_admin = [
    ['create', 'admin/create.php', 'Create'],
    ['edit', 'admin/edit.php', 'Edit'],
    ['delete', 'admin/delete.php', 'Delete'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($judul_halaman) ?> - CharVar</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
    <script src="<?= $root ?>assets/js/app.js" defer></script>
</head>
<body>
<header class="nav">
    <div class="nav-in">
        <a class="brand" href="<?= $root ?>index.php"><span class="brand-mark">C</span>CharVar</a>

        <?php if (!$bare): ?>
            <nav class="menu-main">
                <?php foreach ($menu as $m): ?>
                    <a href="<?= $root . $m[1] ?>" class="<?= $menu_aktif == $m[0] ? 'is-active' : '' ?>"><?= $m[2] ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="nav-right">
                <?php if ($user !== null): ?>
                    <span class="user-chip"><?= $adalah_admin ? 'Admin' : h($user['username']) ?></span>
                    <!-- <details> = menu buka/tutup bawaan HTML, tanpa JavaScript -->
                    <details class="avatar-wrap">
                        <summary class="avatar"><?= h(mb_strtoupper(mb_substr($user['username'], 0, 1))) ?></summary>
                        <div class="menu">
                            <a href="<?= $root ?>profile.php">Ganti nickname</a>
                            <a href="<?= $root ?>logout.php">Sign out</a>
                        </div>
                    </details>
                <?php else: ?>
                    <a class="btn btn-sm btn-ghost" href="<?= $root ?>register.php">Sign up</a>
                    <a class="btn btn-sm" href="<?= $root ?>login.php">Sign in</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($adalah_admin && !$bare): ?>
        <div class="adminbar">
            <div class="nav-in">
                <span class="adminbar-label">Panel admin</span>
                <?php foreach ($menu_admin as $m): ?>
                    <a href="<?= $root . $m[1] ?>" class="<?= $menu_aktif == $m[0] ? 'is-active' : '' ?>"><?= $m[2] ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</header>

<main class="page<?= $bare ? ' page-bare' : '' ?>">
    <?php if ($pesan !== null): ?>
        <div class="flash flash-<?= $pesan['jenis'] ?>"><?= h($pesan['teks']) ?></div>
    <?php endif; ?>
