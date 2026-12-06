<?php
// ============ ADMIN: HAPUS KARAKTER & GAME ============

$root = '../';
require __DIR__ . '/../includes/fungsi.php';
wajib_admin();

// ---------- PROSES FORM (hapus) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi == 'karakter') {
        $id = (int)($_POST['character_id'] ?? 0);
        $baris = ambil_satu("SELECT character_name, image_url FROM characters WHERE character_id = ?", 'i', [$id]);
        if ($baris === null) {
            set_pesan('err', 'Karakter tidak ditemukan.');
        } else {
            // Vote dan favorit karakter ini ikut terhapus otomatis (ON DELETE CASCADE di database)
            jalankan("DELETE FROM characters WHERE character_id = ?", 'i', [$id]);
            hapus_gambar($baris['image_url']);
            set_pesan('ok', 'Karakter ' . $baris['character_name'] . ' dihapus.');
        }
    }

    if ($aksi == 'game') {
        $id = (int)($_POST['game_id'] ?? 0);
        $baris = ambil_satu("SELECT game_name, image_url FROM games WHERE game_id = ?", 'i', [$id]);
        $jumlah = ambil_satu("SELECT COUNT(*) AS n FROM characters WHERE game_id = ?", 'i', [$id]);
        if ($baris === null) {
            set_pesan('err', 'Game tidak ditemukan.');
        } elseif ($jumlah['n'] > 0) {
            set_pesan('err', 'Game ' . $baris['game_name'] . ' masih punya karakter. Hapus karakternya dulu.');
        } else {
            jalankan("DELETE FROM games WHERE game_id = ?", 'i', [$id]);
            hapus_gambar($baris['image_url']);
            set_pesan('ok', 'Game ' . $baris['game_name'] . ' dihapus.');
        }
    }

    header('Location: delete.php');
    exit;
}

// ---------- AMBIL DATA ----------
$game_id = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$daftar_game = ambil_semua("SELECT g.game_id, g.game_name, g.image_url, COUNT(c.character_id) AS jumlah
                            FROM games g LEFT JOIN characters c ON c.game_id = g.game_id
                            GROUP BY g.game_id, g.game_name, g.image_url ORDER BY g.game_name");

$sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name
        FROM characters c JOIN games g ON g.game_id = c.game_id";
if ($game_id > 0) {
    $sql .= " WHERE c.game_id = " . $game_id;
}
$sql .= " ORDER BY c.character_name";
$karakter = ambil_semua($sql);

$halaman_ini = 'delete.php';
$extra_query = '';

// ---------- TAMPILKAN HTML ----------
$judul_halaman = 'Delete';
$menu_aktif = 'delete';
include __DIR__ . '/../includes/header.php';
?>

<?php include __DIR__ . '/../includes/chip_game.php'; ?>

<section class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Hapus karakter</h2>
        <div class="toolbar">
            <input type="search" class="search" placeholder="Cari karakter" data-filter="#daftar-kartu" aria-label="Cari karakter">
        </div>
    </div>
    <?php if (count($karakter) == 0): ?>
        <p class="empty">Belum ada karakter. Tambahkan lewat menu Create.</p>
    <?php else: ?>
        <div class="grid" id="daftar-kartu">
            <?php foreach ($karakter as $c): ?>
                <?php $mode = 'delete'; include __DIR__ . '/../includes/kartu.php'; ?>
            <?php endforeach; ?>
        </div>
        <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
    <?php endif; ?>
</section>

<h2 class="page-title">Kelola game</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Game</th><th>Jumlah karakter</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php foreach ($daftar_game as $g): ?>
                <tr>
                    <td><?= h($g['game_name']) ?></td>
                    <td><?= (int)$g['jumlah'] ?></td>
                    <td>
                        <?php if ($g['jumlah'] > 0): ?>
                            <span class="hint">Hapus karakternya dulu</span>
                        <?php else: ?>
                            <form method="post" data-confirm="Hapus game <?= h($g['game_name']) ?>?">
                                <input type="hidden" name="aksi" value="game">
                                <input type="hidden" name="game_id" value="<?= (int)$g['game_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">DELETE</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
