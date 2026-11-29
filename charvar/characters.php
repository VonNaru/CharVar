
<?php
require __DIR__ . '/includes/bootstrap.php';

$user   = current_user();
$games  = get_games();
$gameId = valid_game_id($games, (int)($_GET['game'] ?? 0));

$sort = (($_GET['sort'] ?? 'name') === 'votes') ? 'votes' : 'name';
$sql = 'SELECT c.character_id, c.character_name, c.image_url, g.game_name,
               (SELECT COUNT(*) FROM votes v WHERE v.character_id = c.character_id) AS total
        FROM characters c JOIN games g ON g.game_id = c.game_id'
     . ($gameId ? ' WHERE c.game_id = ?' : '')
     . ($sort === 'votes' ? ' ORDER BY total DESC, c.character_name' : ' ORDER BY c.character_name');
$st = db()->prepare($sql);
$st->execute($gameId ? [$gameId] : []);
$chars = $st->fetchAll();

$favIds = [];
$used = false;
$pickedId = null;
if ($user) {
    $f = db()->prepare('SELECT character_id FROM favorites WHERE user_id = ?');
    $f->execute([$user['user_id']]);
    $favIds = array_map('intval', array_column($f->fetchAll(), 'character_id'));
    $vote = user_vote_this_week((int)$user['user_id']);
    $used = $vote !== null;
    $pickedId = $vote ? (int)$vote['character_id'] : null;
}

$heading = 'All Games';
foreach ($games as $g) {
    if ((int)$g['game_id'] === $gameId) { $heading = $g['game_name']; }
}

$pageTitle = 'Ingame Character';
$active    = 'characters';
require __DIR__ . '/includes/header.php';

page_head('Characters', 'Pilih karakter favoritmu, simpan dengan bintang, lalu gunakan suara mingguanmu.');
game_tabs($games, $gameId, 'characters.php', $sort === 'votes' ? ['sort' => 'votes'] : []);
render_quota();
$sortLink = fn(string $k): string => url('characters.php?' . http_build_query(array_filter(['game' => $gameId ?: null, 'sort' => $k === 'votes' ? 'votes' : null])));
?>
<section class="panel panel-gray" aria-labelledby="chars-title">
    <div class="panel-head">
        <h2 class="panel-title" id="chars-title"><?= e($heading) ?> <small class="count"><?= count($chars) ?> karakter</small></h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#char-grid" aria-label="Cari karakter">
            <div class="seg" role="group" aria-label="Urutkan">
                <a href="<?= e($sortLink('name')) ?>" class="<?= $sort === 'name' ? 'is-active' : '' ?>">A-Z</a>
                <a href="<?= e($sortLink('votes')) ?>" class="<?= $sort === 'votes' ? 'is-active' : '' ?>">Terpopuler</a>
            </div>
        </div>
    </div>
    <?php if (!$chars): ?>
        <p class="empty">Belum ada karakter di sini.</p>
    <?php else: ?>
        <div class="grid" id="char-grid">
            <?php foreach ($chars as $c): ?>
                <?php render_card($c, [
                    'mode'   => 'vote',
                    'fav'    => in_array((int)$c['character_id'], $favIds, true),
                    'used'   => $used,
                    'picked' => $pickedId === (int)$c['character_id'],
                ]); ?>
            <?php endforeach; ?>
        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
