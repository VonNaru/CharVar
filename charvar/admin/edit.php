<?php
// ============ ADMIN: EDIT KARAKTER ============
// Tanpa ?id di alamat -> tampil daftar karakter. Dengan ?id=5 -> tampil form edit karakter nomor 5.

$root = '../';
require '../fungsi.php';
wajib_admin();

$error = '';
$edit = null;                   // berisi data karakter yang sedang diedit (null = tampil daftar)
$daftar_game = ambil_semua("SELECT game_id, game_name, image_url FROM games ORDER BY game_name");

// ---------- PROSES FORM (simpan perubahan) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)($_POST['character_id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $game_id = (int)($_POST['game_id'] ?? 0);

    $lama = ambil_satu("SELECT image_url FROM characters WHERE character_id = ?", 'i', [$id]);
    if ($lama === null) {
        set_pesan('err', 'Karakter tidak ditemukan.');
        header('Location: edit.php');
        exit;
    }

    if ($nama == '') {
        $error = 'Nama karakter wajib diisi.';
    } elseif ($game_id == 0) {
        $error = 'Pilih judul game.';
    } else {
        $path = $lama['image_url'];                                  // default: pakai gambar lama
        $ganti_gambar = ($_FILES['gambar']['error'] != UPLOAD_ERR_NO_FILE);   // apakah admin memilih file baru?

        if ($ganti_gambar) {
            $hasil = upload_gambar($_FILES['gambar'], 'characters');
            if ($hasil['error'] != '') {
                $error = $hasil['error'];
            } else {
                $path = $hasil['path'];
            }
        }

        if ($error == '') {
            jalankan("UPDATE characters SET character_name = ?, game_id = ?, image_url = ? WHERE character_id = ?", 'sisi', [$nama, $game_id, $path, $id]);
            if ($ganti_gambar) {
                hapus_gambar($lama['image_url']);                    // buang file gambar lama
            }
            set_pesan('ok', 'Perubahan untuk ' . $nama . ' disimpan.');
            header('Location: edit.php');
            exit;
        }
    }
    // Ada error: tampilkan lagi form dengan isian terakhir
    $edit = ['character_id' => $id, 'character_name' => $nama, 'game_id' => $game_id, 'image_url' => $lama['image_url']];

} elseif (isset($_GET['id'])) {
    $edit = ambil_satu("SELECT character_id, character_name, game_id, image_url FROM characters WHERE character_id = ?", 'i', [(int)$_GET['id']]);
    if ($edit === null) {
        set_pesan('err', 'Karakter tidak ditemukan.');
        header('Location: edit.php');
        exit;
    }
}

// ---------- AMBIL DATA UNTUK MODE DAFTAR ----------
$karakter = [];
$game_id = 0;
if ($edit === null) {
    $game_id = isset($_GET['game']) ? (int)$_GET['game'] : 0;
    $sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name
            FROM characters c JOIN games g ON g.game_id = c.game_id";
    if ($game_id > 0) {
        $sql .= " WHERE c.game_id = " . $game_id;
    }
    $sql .= " ORDER BY c.character_name";
    $karakter = ambil_semua($sql);
}
$halaman_ini = 'edit.php';

// ---------- TAMPILKAN HTML ----------
$judul_halaman = 'Edit';
$menu_aktif = 'edit';
include '../header.php';
?>

<?php if ($edit !== null): ?>
    <section class="admin-box">
        <h2>Edit character</h2>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="character_id" value="<?= (int)$edit['character_id'] ?>">
            <?php if ($error != ''): ?>
                <p class="form-error" style="margin-top:14px"><?= h($error) ?></p>
            <?php endif; ?>
            <div class="row">
                <label for="nama">Nama character</label>
                <div class="field"><input id="nama" name="nama" type="text" maxlength="100" required value="<?= h($edit['character_name']) ?>"></div>

                <label for="game_id">Games</label>
                <div class="field">
                    <select id="game_id" name="game_id" required>
                        <?php foreach ($daftar_game as $g): ?>
                            <option value="<?= (int)$g['game_id'] ?>" <?= $edit['game_id'] == $g['game_id'] ? 'selected' : '' ?>><?= h($g['game_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label for="gambar">Images</label>
                <div class="field">
                    <input id="gambar" name="gambar" type="file" accept="image/*" data-preview="#pratinjau">
                    <p class="hint">Kosongkan jika tidak ingin mengganti gambar.</p>
                    <?php if ($edit['image_url'] != ''): ?>
                        <img id="pratinjau" class="preview" src="<?= h($root . $edit['image_url']) ?>" alt="Gambar saat ini">
                    <?php else: ?>
                        <img id="pratinjau" class="preview" alt="Pratinjau gambar" hidden>
                    <?php endif; ?>
                </div>
            </div>
            <div class="actions">
                <a class="btn btn-ghost" href="edit.php">Batal</a>
                <button type="submit" class="btn">Simpan perubahan</button>
            </div>
        </form>
    </section>

<?php else: ?>
    <?php $extra_query = ''; include '../chip_game.php'; ?>
    <section class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Pilih karakter untuk diedit</h2>
            <div class="toolbar">
                <input type="search" class="search" placeholder="Cari karakter" data-filter="#daftar-kartu" aria-label="Cari karakter">
            </div>
        </div>
        <?php if (count($karakter) == 0): ?>
            <p class="empty">Belum ada karakter. Tambahkan lewat menu Create.</p>
        <?php else: ?>
            <div class="grid" id="daftar-kartu">
                <?php foreach ($karakter as $c): ?>
                    <?php $mode = 'edit'; include '../kartu.php'; ?>
                <?php endforeach; ?>
            </div>
            <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php include '../footer.php'; ?>
