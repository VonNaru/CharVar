<?php
// ============ HALAMAN RIWAYAT VOTE ============

require __DIR__ . '/includes/fungsi.php';
wajib_login();

// Ambil semua vote milik user ini, terbaru di atas
$riwayat = ambil_semua(
    "SELECT v.vote_timestamp, c.character_name, g.game_name
     FROM votes v
     JOIN characters c ON c.character_id = v.character_id
     JOIN games g ON g.game_id = c.game_id
     WHERE v.user_id = ?
     ORDER BY v.vote_timestamp DESC
     LIMIT 100",
    'i',
    [$user['user_id']]
);

$judul_halaman = 'Riwayat Vote';
$menu_aktif = 'history';
include __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Riwayat Vote</h1>
    <p>Daftar suara yang pernah kamu berikan.</p>
</div>

<?php include __DIR__ . '/includes/kuota.php'; ?>

<?php if (count($riwayat) == 0): ?>
    <p class="empty">Kamu belum pernah vote. Buka <a href="characters.php">Characters</a> untuk memberi suara pertamamu.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Karakter</th><th>Game</th></tr></thead>
            <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($r['vote_timestamp'])) ?></td>
                        <td><?= h($r['character_name']) ?></td>
                        <td><?= h($r['game_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
