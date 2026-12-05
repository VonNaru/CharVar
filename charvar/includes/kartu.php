<?php
/*
 * kartu.php - potongan HTML untuk SATU kartu karakter (di-include di dalam foreach).
 * Variabel yang disiapkan halaman pemanggil:
 *   $c          = data karakter (satu baris dari database)
 *   $mode       = 'vote' (halaman user), 'edit', atau 'delete' (halaman admin)
 *   $favorit    = true jika karakter ini sudah difavoritkan user
 *   $dipilih    = true jika karakter ini yang di-vote user minggu ini
 *   $halaman    = 'characters' atau 'favorites' (tujuan kembali setelah vote)
 */
if (!isset($mode))    { $mode = 'vote'; }
if (!isset($favorit)) { $favorit = false; }
if (!isset($dipilih)) { $dipilih = false; }
if (!isset($halaman)) { $halaman = 'characters'; }
if (!isset($game_id)) { $game_id = 0; }
?>
<article class="card<?= $dipilih ? ' is-picked' : '' ?>" data-id="<?= (int)$c['character_id'] ?>" data-name="<?= h(strtolower($c['character_name'] . ' ' . $c['game_name'])) ?>">
    <div class="card-media">
        <?= gambar($c['image_url'], $c['character_name']) ?>
        <span class="card-tag"><?= h($c['game_name']) ?></span>

        <?php if ($mode == 'vote'): ?>
            <!-- Tombol bintang: diklik -> JavaScript mengirim ke favorite.php (lihat assets/js/app.js) -->
            <button type="button" class="star<?= $favorit ? ' is-on' : '' ?>" data-fav aria-label="Favorit: <?= h($c['character_name']) ?>">
                <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6-5.9-3.3-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>
            </button>
        <?php endif; ?>

        <?php if ($dipilih): ?><span class="badge">Pilihanmu minggu ini</span><?php endif; ?>
    </div>

    <div class="card-body">
        <h3 class="card-name"><?= h($c['character_name']) ?></h3>
        <?php if (isset($c['total'])): ?>
            <p class="card-votes"><b><?= (int)$c['total'] ?></b> vote</p>
        <?php endif; ?>

        <?php if ($mode == 'vote'): ?>
            <!-- Tombol VOTE adalah form biasa -> dikirim ke vote.php -->
            <form method="post" action="<?= $root ?>vote.php" data-confirm="Vote untuk <?= h($c['character_name']) ?>? Kamu hanya punya 1 suara per minggu.">
                <input type="hidden" name="character_id" value="<?= (int)$c['character_id'] ?>">
                <input type="hidden" name="kembali" value="<?= h($halaman) ?>">
                <input type="hidden" name="game" value="<?= (int)$game_id ?>">
                <button type="submit" class="btn btn-sm btn-wide" <?= $sudah_vote ? 'disabled title="Kuota vote minggu ini sudah habis"' : '' ?>>VOTE</button>
            </form>
        <?php elseif ($mode == 'edit'): ?>
            <a class="btn btn-sm btn-wide" href="<?= $root ?>admin/edit.php?id=<?= (int)$c['character_id'] ?>">EDIT</a>
        <?php elseif ($mode == 'delete'): ?>
            <form method="post" action="<?= $root ?>admin/delete.php" data-confirm="Hapus <?= h($c['character_name']) ?>? Semua vote dan favorit karakter ini ikut terhapus.">
                <input type="hidden" name="aksi" value="karakter">
                <input type="hidden" name="character_id" value="<?= (int)$c['character_id'] ?>">
                <button type="submit" class="btn btn-sm btn-wide btn-danger">DELETE</button>
            </form>
        <?php endif; ?>
    </div>
</article>
