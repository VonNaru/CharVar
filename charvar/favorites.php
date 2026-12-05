<?php
// ============ HALAMAN FAVORITES (hanya untuk user yang login) ============

// ---------- 1. PERSIAPAN ----------
require __DIR__ . '/includes/fungsi.php';
wajib_login();                                      // tamu otomatis dikirim ke halaman login

// ---------- 2. PARAMETER URL ----------
$game_id = isset($_GET['game']) ? (int)$_GET['game'] : 0;

// ---------- 3. AMBIL DATA ----------
$daftar_game = ambil_semua("SELECT game_id, game_name, image_url FROM games ORDER BY game_name");

// Tabel favorites digabung dengan characters dan games
$sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name,
               (SELECT COUNT(*) FROM votes v WHERE v.character_id = c.character_id) AS total
        FROM favorites f
        JOIN characters c ON c.character_id = f.character_id
        JOIN games g ON g.game_id = c.game_id
        WHERE f.user_id = " . (int)$user['user_id'];
if ($game_id > 0) {
    $sql .= " AND c.game_id = " . $game_id;
}
$sql .= " ORDER BY f.created_at DESC";
$karakter = ambil_semua($sql);

$halaman_ini = 'favorites.php';
$extra_query = '';

// ---------- 4. TAMPILKAN HTML ----------
$judul_halaman = 'Favorites';
$menu_aktif = 'favorites';
include __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Favorites</h1>
    <p>Karakter yang kamu tandai dengan bintang.</p>
</div>

<?php include __DIR__ . '/includes/chip_game.php'; ?>
<?php include __DIR__ . '/includes/kuota.php'; ?>

<section class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Favoritmu</h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#daftar-kartu" aria-label="Cari karakter favorit">
        </div>
    </div>

    <div class="grid" id="daftar-kartu" data-hapus-saat-unfav>
        <?php foreach ($karakter as $c): ?>
            <?php
            $mode = 'vote';
            $favorit = true;                        // semua yang tampil di sini pasti favorit
            $dipilih = ((int)$c['character_id'] == $id_dipilih);
            $halaman = 'favorites';
            include __DIR__ . '/includes/kartu.php';
            ?>
        <?php endforeach; ?>
    </div>

    <p class="empty" data-empty-fav <?= count($karakter) > 0 ? 'hidden' : '' ?>>
        Belum ada favorit. Buka <a href="characters.php">Characters</a> lalu klik bintang pada karakter yang kamu suka.
    </p>
    <p class="empty" data-empty-search hidden>Tidak ada favorit yang cocok dengan pencarianmu.</p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
