<?php
// ============ HALAMAN GAMES (katalog semua game) ============

// ---------- 1. PERSIAPAN ----------
require __DIR__ . '/includes/fungsi.php';

// ---------- 2. AMBIL DATA ----------
// LEFT JOIN agar game yang belum memiliki karakter tetap tampil (0 karakter)
$sql = "SELECT g.game_id, g.game_name, g.image_url, COUNT(c.character_id) AS total_karakter
        FROM games g
        LEFT JOIN characters c ON c.game_id = g.game_id
        GROUP BY g.game_id, g.game_name, g.image_url
        ORDER BY g.game_name";
$daftar_game = ambil_semua($sql);

// ---------- 3. TAMPILKAN HTML ----------
$judul_halaman = 'Games';
$menu_aktif = 'games';
include __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Katalog Game</h1>
    <p>Pilih game untuk melihat daftar karakter, menyimpan favorit, dan memberikan suara mingguanmu.</p>
</div>

<section class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Semua Game <small class="count"><?= count($daftar_game) ?> game</small></h2>
    </div>

    <?php if (count($daftar_game) == 0): ?>
        <p class="empty">Belum ada game yang terdaftar.</p>
    <?php else: ?>
        <div class="game-grid">
            <?php foreach ($daftar_game as $g): ?>
                <a href="characters.php?game=<?= (int)$g['game_id'] ?>" class="game-card">
                    <div class="game-cover">
                        <?= gambar($g['image_url'], $g['game_name']) ?>
                        <div class="game-overlay">
                            <span class="btn btn-sm">Lihat Karakter</span>
                        </div>
                    </div>
                    <div class="game-info">
                        <h3 class="game-title"><?= h($g['game_name']) ?></h3>
                        <p class="game-meta"><?= (int)$g['total_karakter'] ?> Karakter</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
