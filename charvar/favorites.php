<?php
require __DIR__ . '/includes/bootstrap.php';

$user   = require_login();
$games  = get_games();
$gameId = valid_game_id($games, (int)($_GET['game'] ?? 0));

$sql = 'SELECT c.character_id, c.character_name, c.image_url, g.game_name,
               (SELECT COUNT(*) FROM votes v WHERE v.character_id = c.character_id) AS total
        FROM favorites f
        JOIN characters c ON c.character_id = f.character_id
        JOIN games g ON g.game_id = c.game_id
        WHERE f.user_id = ?' . ($gameId ? ' AND c.game_id = ?' : '') . '
        ORDER BY f.created_at DESC';
$st = db()->prepare($sql);
$st->execute($gameId ? [$user['user_id'], $gameId] : [$user['user_id']]);
$chars = $st->fetchAll();

$vote     = user_vote_this_week((int)$user['user_id']);
$used     = $vote !== null;
$pickedId = $vote ? (int)$vote['character_id'] : null;

$heading = 'All Games';
foreach ($games as $g) {
    if ((int)$g['game_id'] === $gameId) { $heading = $g['game_name']; }
}

$pageTitle = 'Favorites';
$active    = 'favorites';
require __DIR__ . '/includes/header.php';

page_head('Favorites', 'Karakter yang kamu tandai dengan bintang.');
game_tabs($games, $gameId, 'favorites.php');
render_quota();
?>
<section class="panel panel-gray" aria-labelledby="fav-title">
    <div class="panel-head">
        <h2 class="panel-title" id="fav-title"><?= e($heading) ?></h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#fav-grid" aria-label="Cari karakter favorit">
        </div>
    </div>
    <div class="grid" id="fav-grid" data-remove-on-unfav>
        <?php foreach ($chars as $c): ?>
            <?php render_card($c, ['mode' => 'vote', 'fav' => true, 'used' => $used, 'picked' => $pickedId === (int)$c['character_id']]); ?>
        <?php endforeach; ?>
    </div>
    <p class="empty" data-empty-fav <?= $chars ? 'hidden' : '' ?>>
        Belum ada favorit. Buka <a href="<?= e(url('characters.php')) ?>">Ingame Character</a> lalu klik bintang pada karakter yang kamu suka.
    </p>
    <p class="empty" data-empty-search hidden>Tidak ada favorit yang cocok dengan pencarianmu.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
