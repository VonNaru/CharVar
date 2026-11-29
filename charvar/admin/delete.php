<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'character') {
            $id = (int)($_POST['character_id'] ?? 0);
            $st = db()->prepare('SELECT character_name, image_url FROM characters WHERE character_id = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            if ($row) {
                db()->prepare('DELETE FROM characters WHERE character_id = ?')->execute([$id]);
                delete_upload($row['image_url']);
                flash_set('ok', 'Karakter ' . $row['character_name'] . ' dihapus.');
            } else {
                flash_set('err', 'Karakter tidak ditemukan.');
            }
        } elseif ($action === 'game') {
            $id = (int)($_POST['game_id'] ?? 0);
            $st = db()->prepare('SELECT game_name, image_url FROM games WHERE game_id = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            $cnt = db()->prepare('SELECT COUNT(*) FROM characters WHERE game_id = ?');
            $cnt->execute([$id]);
            if (!$row) {
                flash_set('err', 'Game tidak ditemukan.');
            } elseif ((int)$cnt->fetchColumn() > 0) {
                flash_set('err', 'Game ' . $row['game_name'] . ' masih punya karakter. Hapus karakternya dulu.');
            } else {
                db()->prepare('DELETE FROM games WHERE game_id = ?')->execute([$id]);
                delete_upload($row['image_url']);
                flash_set('ok', 'Game ' . $row['game_name'] . ' dihapus.');
            }
        }
    } catch (PDOException $ex) {
        flash_set('err', 'Penghapusan gagal. Coba lagi.');
    }
    $back = 'admin/delete.php';
    if (!empty($_POST['game_filter'])) { $back .= '?game=' . (int)$_POST['game_filter']; }
    redirect($back);
}

$games  = get_games();
$gameId = valid_game_id($games, (int)($_GET['game'] ?? 0));

$sql = 'SELECT c.character_id, c.character_name, c.image_url, g.game_name
        FROM characters c JOIN games g ON g.game_id = c.game_id'
     . ($gameId ? ' WHERE c.game_id = ?' : '') . ' ORDER BY c.character_name';
$st = db()->prepare($sql);
$st->execute($gameId ? [$gameId] : []);
$chars = $st->fetchAll();

$counts = [];
foreach (db()->query('SELECT game_id, COUNT(*) AS n FROM characters GROUP BY game_id')->fetchAll() as $r) {
    $counts[(int)$r['game_id']] = (int)$r['n'];
}

$pageTitle = 'Delete';
$active    = 'delete';
require __DIR__ . '/../includes/header.php';

game_tabs($games, $gameId, 'admin/delete.php');
?>
<section class="panel" aria-labelledby="del-title">
    <div class="panel-head">
        <input type="search" class="search" placeholder="Search your character....." data-filter="#del-grid" aria-label="Cari karakter">
        <h2 class="panel-title" id="del-title">Hapus karakter</h2>
    </div>
    <?php if (!$chars): ?>
        <p class="empty">Belum ada karakter. Tambahkan lewat menu Create.</p>
    <?php else: ?>
        <div class="grid" id="del-grid">
            <?php foreach ($chars as $c): render_card($c, ['mode' => 'delete']); endforeach; ?>
        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>

<h2 class="page-title" style="margin-top:28px">Kelola game</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Game</th><th scope="col">Jumlah karakter</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($games as $g): $n = $counts[(int)$g['game_id']] ?? 0; ?>
            <tr>
                <td><?= e($g['game_name']) ?></td>
                <td><?= $n ?></td>
                <td>
                    <?php if ($n > 0): ?>
                        <span class="hint">Hapus karakternya dulu</span>
                    <?php else: ?>
                        <form method="post" data-confirm="Hapus game <?= e($g['game_name']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="game">
                            <input type="hidden" name="game_id" value="<?= (int)$g['game_id'] ?>">
                            <button type="submit" class="btn-pill btn-danger">DELETE</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
