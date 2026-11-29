<?php
require __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$games  = get_games();
$gameId = valid_game_id($games, (int)($_GET['game'] ?? 0));
$period = (($_GET['period'] ?? 'all') === 'week') ? 'week' : 'all';

$rows = leaderboard($gameId ?: null, $period === 'week' ? week_range(0) : null, 50);

$lastWeek = leaderboard($gameId ?: null, week_range(-1), 1);
$winner   = ($lastWeek && (int)$lastWeek[0]['total'] > 0) ? $lastWeek[0] : null;

$stats = db()->query(
    'SELECT (SELECT COUNT(*) FROM characters) AS chars, (SELECT COUNT(*) FROM games) AS games,
            (SELECT COUNT(*) FROM votes) AS votes, (SELECT COUNT(*) FROM users) AS users'
)->fetch();

$hubs = db()->query(
    'SELECT g.game_id, g.game_name, g.image_url, COUNT(c.character_id) AS n
     FROM games g LEFT JOIN characters c ON c.game_id = g.game_id
     GROUP BY g.game_id, g.game_name, g.image_url ORDER BY g.game_name'
)->fetchAll();

// Podium = peringkat teratas yang sudah punya vote; sisanya masuk daftar.
$podium = [];
foreach (array_slice($rows, 0, 3) as $r) {
    if ((int)$r['total'] > 0) { $podium[] = $r; }
}
$rest   = array_slice($rows, count($podium));
$maxVal = $rows ? max(1, (int)$rows[0]['total']) : 1;

$title = $period === 'week' ? 'Most Voted This Week' : 'Most Voted of All Time';
$keep  = $period === 'week' ? ['period' => 'week'] : [];

$pageTitle = 'Beranda';
$active    = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero" aria-labelledby="hero-title">
    <p class="eyebrow">Leaderboard karakter game</p>
    <h1 id="hero-title">Vote karakter favoritmu dan pantau siapa yang memimpin.</h1>
    <p class="lead">Setiap akun punya satu suara per minggu. Peringkat diperbarui langsung dan di-reset tiap Senin pukul 00:00.</p>
    <div class="hero-cta">
        <a class="btn" href="<?= e(url('characters.php')) ?>">Mulai vote</a>
        <?php if (!$user): ?><a class="btn btn-ghost" href="<?= e(url('register.php')) ?>">Buat akun gratis</a><?php endif; ?>
    </div>
    <div class="stats">
        <div class="stat"><b><?= fmt_num((int)$stats['chars']) ?></b><span>Karakter</span></div>
        <div class="stat"><b><?= fmt_num((int)$stats['games']) ?></b><span>Game</span></div>
        <div class="stat"><b><?= fmt_num((int)$stats['votes']) ?></b><span>Total vote</span></div>
        <div class="stat"><b><?= fmt_num((int)$stats['users']) ?></b><span>Pemain</span></div>
        <div class="stat" data-reset="<?= next_reset_ms() ?>" data-now="<?= (int)(microtime(true) * 1000) ?>">
            <b data-countdown>--:--:--</b><span>Kuota mingguan reset</span>
        </div>
    </div>
</section>

<?php if ($hubs): ?>
    <div class="sec-head"><div><h2>Pilih game</h2><p>Lihat semua karakter dari game favoritmu.</p></div></div>
    <div class="hubs">
        <?php foreach ($hubs as $h): ?>
            <a class="hub" href="<?= e(url('characters.php?game=' . (int)$h['game_id'])) ?>">
                <span class="hub-art"><?= portrait($h['image_url'], $h['game_name'], true) ?></span>
                <span class="hub-info"><strong><?= e($h['game_name']) ?></strong><small><?= (int)$h['n'] ?> karakter</small></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="sec-head"><div><h2>Leaderboard</h2><p>Peringkat berdasarkan jumlah vote.</p></div></div>

<?php if ($winner): ?>
    <section class="winner" aria-labelledby="winner-title">
        <div class="winner-art"><?= portrait($winner['image_url'], $winner['character_name'], true) ?></div>
        <div>
            <p class="winner-tag" id="winner-title">Pemenang Minggu Lalu</p>
            <p class="winner-name"><?= e($winner['character_name']) ?></p>
            <p class="winner-meta"><?= e($winner['game_name']) ?>, <?= (int)$winner['total'] ?> vote</p>
        </div>
    </section>
<?php else: ?>
    <p class="winner-empty">Belum ada pemenang minggu lalu karena belum ada vote yang masuk.</p>
<?php endif; ?>

<?php game_tabs($games, $gameId, 'index.php', $keep); ?>

<section class="panel" aria-labelledby="lb-title">
    <div class="panel-head">
        <h2 class="panel-title" id="lb-title"><?= e($title) ?></h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#lb-list" aria-label="Cari karakter">
            <div class="seg" role="group" aria-label="Periode peringkat">
                <a href="<?= e(url('index.php' . ($gameId ? '?game=' . $gameId : ''))) ?>" class="<?= $period === 'all' ? 'is-active' : '' ?>">All-Time</a>
                <a href="<?= e(url('index.php?period=week' . ($gameId ? '&game=' . $gameId : ''))) ?>" class="<?= $period === 'week' ? 'is-active' : '' ?>">Minggu Ini</a>
            </div>
        </div>
    </div>

    <?php if (!$rows): ?>
        <p class="empty">Belum ada karakter di game ini. Admin bisa menambahkannya lewat menu Create.</p>
    <?php else: ?>
        <div id="lb-list">
            <?php if ($podium): ?>
                <div class="podium">
                    <?php foreach ($podium as $i => $r): ?>
                        <article class="pod pod-<?= $i + 1 ?>" data-name="<?= e(mb_strtolower($r['character_name'] . ' ' . $r['game_name'])) ?>">
                            <span class="pod-rank" aria-label="Peringkat <?= $i + 1 ?>"><?= $i + 1 ?></span>
                            <div class="pod-art"><?= portrait($r['image_url'], $r['character_name'], true) ?></div>
                            <div class="pod-info">
                                <h3><?= e($r['character_name']) ?></h3>
                                <p><?= e($r['game_name']) ?></p>
                                <p class="pod-votes"><b><?= fmt_num((int)$r['total']) ?></b> vote</p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($rest): ?>
                <ol class="lb">
                    <?php foreach ($rest as $i => $r): $rank = count($podium) + $i + 1; $pct = (int)round(((int)$r['total'] / $maxVal) * 100); ?>
                        <li class="lb-row" data-name="<?= e(mb_strtolower($r['character_name'] . ' ' . $r['game_name'])) ?>">
                            <span class="lb-rank" aria-label="Peringkat <?= $rank ?>"><?= $rank ?></span>
                            <div class="lb-thumb"><?= portrait($r['image_url'], $r['character_name'], true) ?></div>
                            <div class="lb-main">
                                <span class="lb-name"><?= e($r['character_name']) ?></span>
                                <span class="lb-game"><?= e($r['game_name']) ?></span>
                                <span class="bar" aria-hidden="true"><span style="width:<?= $pct ?>%"></span></span>
                            </div>
                            <span class="lb-votes"><b><?= fmt_num((int)$r['total']) ?></b> vote</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
