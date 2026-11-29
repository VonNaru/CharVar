<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$st = db()->prepare(
    'SELECT v.vote_timestamp, c.character_name, c.image_url, g.game_name
     FROM votes v
     JOIN characters c ON c.character_id = v.character_id
     JOIN games g ON g.game_id = c.game_id
     WHERE v.user_id = ?
     ORDER BY v.vote_timestamp DESC
     LIMIT 100'
);
$st->execute([$user['user_id']]);
$votes = $st->fetchAll();

$pageTitle = 'Riwayat Vote';
$active    = 'history';
require __DIR__ . '/includes/header.php';
?>
<?php page_head('Riwayat Vote', 'Daftar suara yang pernah kamu berikan.'); render_quota(); ?>
<?php if (!$votes): ?>
    <p class="empty">Kamu belum pernah vote. Buka <a href="<?= e(url('characters.php')) ?>">Ingame Character</a> untuk memberi suara pertamamu.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Tanggal</th><th scope="col">Karakter</th><th scope="col">Game</th></tr></thead>
            <tbody>
            <?php foreach ($votes as $v): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($v['vote_timestamp']))) ?></td>
                    <td><?= e($v['character_name']) ?></td>
                    <td><?= e($v['game_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
