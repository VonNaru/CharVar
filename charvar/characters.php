<?php
// ============ HALAMAN CHARACTERS (daftar karakter, favorit, vote) ============

// ---------- 1. PERSIAPAN ----------
require __DIR__ . '/includes/fungsi.php';

// ---------- 2. PARAMETER URL ----------
$game_id = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$urut = 'name';                                     // urutan: 'name' (A-Z) atau 'votes' (terpopuler)
if (isset($_GET['sort']) && $_GET['sort'] == 'votes') {
    $urut = 'votes';
}

// ---------- 3. AMBIL DATA ----------
$daftar_game = ambil_semua("SELECT game_id, game_name, image_url, description FROM games ORDER BY game_name");

// Subquery (SELECT COUNT(*) ...) menghitung vote tiap karakter
$sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name,
               (SELECT COUNT(*) FROM votes v WHERE v.character_id = c.character_id) AS total
        FROM characters c
        JOIN games g ON g.game_id = c.game_id";
if ($game_id > 0) {
    $sql .= " WHERE c.game_id = " . $game_id;
}
if ($urut == 'votes') {
    $sql .= " ORDER BY total DESC, c.character_name";
} else {
    $sql .= " ORDER BY c.character_name";
}
$karakter = ambil_semua($sql);

// Daftar id karakter yang sudah difavoritkan user (supaya bintangnya menyala)
$id_favorit = [];
if ($user !== null) {
    $favorit_user = ambil_semua("SELECT character_id FROM favorites WHERE user_id = ?", 'i', [$user['user_id']]);
    foreach ($favorit_user as $baris) {
        $id_favorit[] = (int)$baris['character_id'];
    }
}

$judul_game = 'All Games';
$game_dipilih = null;
foreach ($daftar_game as $g) {
    if ($g['game_id'] == $game_id) {
        $judul_game = $g['game_name'];
        $game_dipilih = $g;
    }
}

$halaman_ini = 'characters.php';
$extra_query = ($urut == 'votes') ? 'sort=votes' : '';

// ---------- 4. TAMPILKAN HTML ----------
$judul_halaman = 'Characters';
$menu_aktif = 'characters';
include __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Characters</h1>
    <p>Pilih karakter favoritmu, simpan dengan bintang, lalu gunakan suara mingguanmu.</p>
</div>

<?php if ($game_dipilih !== null && $game_dipilih['description'] != ''): ?>
    <section class="game-description panel">
        <h2>Tentang <?= h($game_dipilih['game_name']) ?></h2>
        <p><?= h($game_dipilih['description']) ?></p>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/chip_game.php'; ?>
<?php include __DIR__ . '/includes/kuota.php'; ?>

<section class="panel">
    <div class="panel-head">
        <h2 class="panel-title"><?= h($judul_game) ?> <small class="count"><?= count($karakter) ?> karakter</small></h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#daftar-kartu" aria-label="Cari karakter">
            <div class="seg">
                <a href="characters.php<?= $game_id > 0 ? '?game=' . $game_id : '' ?>" class="<?= $urut == 'name' ? 'is-active' : '' ?>">A-Z</a>
                <a href="characters.php?sort=votes<?= $game_id > 0 ? '&game=' . $game_id : '' ?>" class="<?= $urut == 'votes' ? 'is-active' : '' ?>">Terpopuler</a>
            </div>
        </div>
    </div>

    <?php if (count($karakter) == 0): ?>
        <p class="empty">Belum ada karakter di sini.</p>
    <?php else: ?>
        <div class="grid" id="daftar-kartu">
            <?php foreach ($karakter as $c): ?>
                <?php
                // Siapkan variabel untuk kartu.php
                $mode = 'vote';
                $favorit = in_array((int)$c['character_id'], $id_favorit);
                $dipilih = ((int)$c['character_id'] == $id_dipilih);
                $halaman = 'characters';
                include __DIR__ . '/includes/kartu.php';
                ?>
            <?php endforeach; ?>
        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
