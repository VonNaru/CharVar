<?php
// ============ ADMIN: EDIT KARAKTER ============
// Tanpa ?id di alamat -> tampil daftar karakter. Dengan ?id=5 -> tampil form edit karakter nomor 5.

$root = '../';
require __DIR__ . '/../includes/fungsi.php';
wajib_admin();

$error = '';
$error_game = '';
$edit = null;                   // berisi data karakter yang sedang diedit (null = tampil daftar)
$edit_game = null;
$daftar_game = ambil_semua("SELECT game_id, game_name, image_url, description FROM games ORDER BY game_name");

// ---------- PROSES FORM (simpan perubahan) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'] ?? 'karakter';

    if ($aksi == 'game') {
        $id = (int)($_POST['game_id'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $lama = ambil_satu("SELECT image_url FROM games WHERE game_id = ?", 'i', [$id]);

        if ($lama === null) {
            set_pesan('err', 'Game tidak ditemukan.');
            header('Location: edit.php');
            exit;
        }

        $edit_game = [
            'game_id' => $id,
            'game_name' => $nama,
            'image_url' => $lama['image_url'],
            'description' => $deskripsi,
        ];

        if ($nama == '') {
            $error_game = 'Nama game wajib diisi.';
        } elseif (mb_strlen($deskripsi) > 1000) {
            $error_game = 'Deskripsi maksimal 1000 karakter.';
        } elseif (ambil_satu("SELECT game_id FROM games WHERE game_name = ? AND game_id != ?", 'si', [$nama, $id]) !== null) {
            $error_game = 'Nama game itu sudah digunakan.';
        } else {
            $path = $lama['image_url'];
            $ganti_gambar = isset($_FILES['gambar']) && $_FILES['gambar']['error'] != UPLOAD_ERR_NO_FILE;

            if ($ganti_gambar) {
                $hasil = upload_gambar($_FILES['gambar'], 'games');
                if ($hasil['error'] != '') {
                    $error_game = $hasil['error'];
                } else {
                    $path = $hasil['path'];
                }
            }

            if ($error_game == '') {
                jalankan("UPDATE games SET game_name = ?, image_url = ?, description = ? WHERE game_id = ?", 'sssi', [$nama, $path, $deskripsi, $id]);
                if ($ganti_gambar) {
                    hapus_gambar($lama['image_url']);
                }
                set_pesan('ok', 'Perubahan game ' . $nama . ' berhasil disimpan.');
                header('Location: edit.php');
                exit;
            }
        }
        $edit_game['image_url'] = $path ?? $lama['image_url'];
    } else {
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
    }

} elseif (isset($_GET['game_id'])) {
    $edit_game = ambil_satu("SELECT game_id, game_name, image_url, description FROM games WHERE game_id = ?", 'i', [(int)$_GET['game_id']]);
    if ($edit_game === null) {
        set_pesan('err', 'Game tidak ditemukan.');
        header('Location: edit.php');
        exit;
    }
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
if ($edit === null && $edit_game === null) {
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
include __DIR__ . '/../includes/header.php';
?>

<?php if ($edit_game !== null): ?>
    <section class="admin-box">
        <h2>Edit game</h2>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="game">
            <input type="hidden" name="game_id" value="<?= (int)$edit_game['game_id'] ?>">
            <?php if ($error_game != ''): ?>
                <p class="form-error" style="margin-top:14px"><?= h($error_game) ?></p>
            <?php endif; ?>
            <div class="row">
                <label for="nama_game">Nama game</label>
                <div class="field"><input id="nama_game" name="nama" type="text" maxlength="100" required value="<?= h($edit_game['game_name']) ?>"></div>

                <label for="gambar_game">Gambar game</label>
                <div class="field">
                    <input id="gambar_game" name="gambar" type="file" accept="image/*" data-preview="#pratinjau_game">
                    <p class="hint">Kosongkan jika tidak ingin mengganti gambar.</p>
                    <?php if ($edit_game['image_url'] != ''): ?>
                        <img id="pratinjau_game" class="preview" src="<?= h($root . $edit_game['image_url']) ?>" alt="Gambar game saat ini">
                    <?php else: ?>
                        <img id="pratinjau_game" class="preview" alt="Pratinjau gambar" hidden>
                    <?php endif; ?>
                </div>

                <label for="deskripsi_game">Deskripsi</label>
                <div class="field">
                    <textarea id="deskripsi_game" name="deskripsi" rows="5" maxlength="1000"><?= h($edit_game['description']) ?></textarea>
                    <p class="hint">Maksimal 1000 karakter.</p>
                </div>
            </div>
            <div class="actions">
                <a class="btn btn-ghost" href="edit.php">Batal</a>
                <button type="submit" class="btn">Simpan perubahan</button>
            </div>
        </form>
    </section>

<?php elseif ($edit !== null): ?>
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
    <?php $extra_query = ''; include __DIR__ . '/../includes/chip_game.php'; ?>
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
                    <?php $mode = 'edit'; include __DIR__ . '/../includes/kartu.php'; ?>
                <?php endforeach; ?>
            </div>
            <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
        <?php endif; ?>
    </section>

    <section class="panel" style="margin-top:22px">
        <div class="panel-head">
            <h2 class="panel-title">Game untuk diedit</h2>
        </div>
        <?php if (count($daftar_game) == 0): ?>
            <p class="empty">Belum ada game yang terdaftar.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Game</th><th>Gambar</th><th>Deskripsi</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar_game as $g): ?>
                            <tr>
                                <td><?= h($g['game_name']) ?></td>
                                <td><div class="lb-thumb"><?= gambar($g['image_url'], $g['game_name']) ?></div></td>
                                <td><?= h(mb_strimwidth($g['description'], 0, 100, '...')) ?></td>
                                <td><a class="btn btn-sm" href="edit.php?game_id=<?= (int)$g['game_id'] ?>">Edit game</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
