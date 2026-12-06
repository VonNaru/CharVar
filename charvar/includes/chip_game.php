<?php
/*
 * chip_game.php - tombol filter game (All Games + tiap game).
 * Variabel dari halaman: $daftar_game, $game_id (filter aktif), $halaman_ini (nama file), $extra_query (mis. 'sort=votes')
 */
if (!isset($extra_query)) { $extra_query = ''; }

// Alamat untuk "All Games" (tanpa filter game)
$alamat_semua = $halaman_ini;
if ($extra_query != '') { $alamat_semua .= '?' . $extra_query; }

// Awalan alamat untuk tiap game: halaman.php?[extra&]game=ID
$awalan = $halaman_ini . '?' . $extra_query . ($extra_query != '' ? '&' : '');
?>
<nav class="chips">
    <a class="chip<?= $game_id == 0 ? ' is-active' : '' ?>" href="<?= h($alamat_semua) ?>">All Games</a>
    <?php foreach ($daftar_game as $g): ?>
        <a class="chip<?= $game_id == $g['game_id'] ? ' is-active' : '' ?>" href="<?= h($awalan . 'game=' . $g['game_id']) ?>"><?= h($g['game_name']) ?></a>
    <?php endforeach; ?>
</nav>
