<?php
// ============ HALAMAN BERANDA ============
// Alur halaman ini: (1) persiapan -> (2) baca parameter URL -> (3) ambil data -> (4) tampilkan HTML

// ---------- 1. PERSIAPAN ----------
require __DIR__ . '/includes/fungsi.php';

// ---------- 2. BACA PARAMETER DARI URL (contoh: index.php?game=2&period=week) ----------
$game_id = 0;                                   // 0 = semua game
if (isset($_GET['game'])) {
    $game_id = (int)$_GET['game'];              // (int) memastikan nilainya angka
}
$periode = 'semua';                             // 'semua' = sepanjang masa
if (isset($_GET['period']) && $_GET['period'] == 'week') {
    $periode = 'minggu_ini';
}

// ---------- 3. AMBIL DATA DARI DATABASE ----------
$daftar_game = ambil_semua("SELECT game_id, game_name, image_url FROM games ORDER BY game_name");
$leaderboard = ambil_leaderboard($game_id, $periode, 50);

// Pemenang minggu lalu = peringkat 1 pada minggu lalu (jika ada vote)
$juara_lalu = ambil_leaderboard($game_id, 'minggu_lalu', 1);
$pemenang = null;
if (count($juara_lalu) > 0 && $juara_lalu[0]['total'] > 0) {
    $pemenang = $juara_lalu[0];
}

// Angka statistik untuk hero
$stat = ambil_satu("SELECT (SELECT COUNT(*) FROM characters) AS karakter,
                           (SELECT COUNT(*) FROM games) AS game,
                           (SELECT COUNT(*) FROM votes) AS vote,
                           (SELECT COUNT(*) FROM users) AS pemain");

// Kartu pilihan game + jumlah karakternya
$daftar_hub = ambil_semua("SELECT g.game_id, g.game_name, g.image_url, COUNT(c.character_id) AS jumlah
                           FROM games g LEFT JOIN characters c ON c.game_id = g.game_id
                           GROUP BY g.game_id, g.game_name, g.image_url ORDER BY g.game_name");

// Pisahkan 3 teratas (podium) dari sisanya. Podium hanya untuk yang sudah punya vote.
$podium = [];
$sisa = [];
foreach ($leaderboard as $urutan => $baris) {
    if ($urutan < 3 && $baris['total'] > 0) {
        $podium[] = $baris;
    } else {
        $sisa[] = $baris;
    }
}

// Untuk lebar bar: vote tertinggi = 100%
$vote_tertinggi = 1;
if (count($leaderboard) > 0 && $leaderboard[0]['total'] > 0) {
    $vote_tertinggi = (int)$leaderboard[0]['total'];
}

$judul_tabel = ($periode == 'minggu_ini') ? 'Most Voted This Week' : 'Most Voted of All Time';
$extra_query = ($periode == 'minggu_ini') ? 'period=week' : '';
$halaman_ini = 'index.php';

// ---------- 4. TAMPILKAN HTML ----------
$judul_halaman = 'Beranda';
$menu_aktif = 'home';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <p class="eyebrow">Leaderboard karakter game</p>
    <h1>Vote karakter favoritmu dan pantau siapa yang memimpin.</h1>
    <p class="lead">Setiap akun punya satu suara per minggu. Peringkat diperbarui langsung dan di-reset tiap Senin pukul 00:00.</p>
    <div class="hero-cta">
        <a class="btn" href="characters.php">Mulai vote</a>
        <?php if ($user === null): ?>
            <a class="btn btn-ghost" href="register.php">Buat akun gratis</a>
        <?php endif; ?>
    </div>
    <div class="stats">
        <div class="stat"><b><?= $stat['karakter'] ?></b><span>Karakter</span></div>
        <div class="stat"><b><?= $stat['game'] ?></b><span>Game</span></div>
        <div class="stat"><b><?= $stat['vote'] ?></b><span>Total vote</span></div>
        <div class="stat"><b><?= $stat['pemain'] ?></b><span>Pemain</span></div>
        <div class="stat" data-reset="<?= $reset_detik ?>"><b data-countdown>--:--:--</b><span>Kuota mingguan reset</span></div>
    </div>
</section>

<?php if (count($daftar_hub) > 0): ?>
    <div class="sec-head"><div><h2>Pilih game</h2><p>Lihat semua karakter dari game favoritmu.</p></div></div>
    <div class="hubs">
        <?php foreach ($daftar_hub as $hub): ?>
            <a class="hub" href="characters.php?game=<?= (int)$hub['game_id'] ?>">
                <span class="hub-art"><?= gambar($hub['image_url'], $hub['game_name']) ?></span>
                <span class="hub-info"><strong><?= h($hub['game_name']) ?></strong><small><?= (int)$hub['jumlah'] ?> karakter</small></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="sec-head"><div><h2>Leaderboard</h2><p>Peringkat berdasarkan jumlah vote.</p></div></div>

<?php if ($pemenang !== null): ?>
    <section class="winner">
        <div class="winner-art"><?= gambar($pemenang['image_url'], $pemenang['character_name']) ?></div>
        <div>
            <p class="winner-tag">Pemenang Minggu Lalu</p>
            <p class="winner-name"><?= h($pemenang['character_name']) ?></p>
            <p class="winner-meta"><?= h($pemenang['game_name']) ?>, <?= (int)$pemenang['total'] ?> vote</p>
        </div>
    </section>
<?php else: ?>
    <p class="winner-empty">Belum ada pemenang minggu lalu karena belum ada vote yang masuk.</p>
<?php endif; ?>

<?php include __DIR__ . '/includes/chip_game.php'; ?>

<section class="panel">
    <div class="panel-head">
        <h2 class="panel-title"><?= $judul_tabel ?></h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#daftar-peringkat" aria-label="Cari karakter">
            <div class="seg">
                <a href="index.php<?= $game_id > 0 ? '?game=' . $game_id : '' ?>" class="<?= $periode == 'semua' ? 'is-active' : '' ?>">All-Time</a>
                <a href="index.php?period=week<?= $game_id > 0 ? '&game=' . $game_id : '' ?>" class="<?= $periode == 'minggu_ini' ? 'is-active' : '' ?>">Minggu Ini</a>
            </div>
        </div>
    </div>

    <?php if (count($leaderboard) == 0): ?>
        <p class="empty">Belum ada karakter di game ini. Admin bisa menambahkannya lewat menu Create.</p>
    <?php else: ?>
        <div id="daftar-peringkat">

            <?php if (count($podium) > 0): ?>
                <div class="podium">
                    <?php foreach ($podium as $i => $r): ?>
                        <article class="pod pod-<?= $i + 1 ?>" data-name="<?= h(strtolower($r['character_name'] . ' ' . $r['game_name'])) ?>">
                            <span class="pod-rank"><?= $i + 1 ?></span>
                            <div class="pod-art"><?= gambar($r['image_url'], $r['character_name']) ?></div>
                            <div class="pod-info">
                                <h3><?= h($r['character_name']) ?></h3>
                                <p><?= h($r['game_name']) ?></p>
                                <p class="pod-votes"><b><?= (int)$r['total'] ?></b> vote</p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (count($sisa) > 0): ?>
                <ol class="lb">
                    <?php foreach ($sisa as $i => $r): ?>
                        <?php
                        $peringkat = count($podium) + $i + 1;
                        $lebar_bar = round(($r['total'] / $vote_tertinggi) * 100);
                        ?>
                        <li class="lb-row" data-name="<?= h(strtolower($r['character_name'] . ' ' . $r['game_name'])) ?>">
                            <span class="lb-rank"><?= $peringkat ?></span>
                            <div class="lb-thumb"><?= gambar($r['image_url'], $r['character_name']) ?></div>
                            <div class="lb-main">
                                <span class="lb-name"><?= h($r['character_name']) ?></span>
                                <span class="lb-game"><?= h($r['game_name']) ?></span>
                                <span class="bar"><span style="width:<?= $lebar_bar ?>%"></span></span>
                            </div>
                            <span class="lb-votes"><b><?= (int)$r['total'] ?></b> vote</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
