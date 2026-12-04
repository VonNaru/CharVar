<?php
// ============ ADMIN: TAMBAH KARAKTER & GAME ============

$root = '../';                  // file ini ada di dalam folder admin, jadi naik satu folder
require '../fungsi.php';
wajib_admin();                  // selain admin akan ditolak

$error_karakter = '';
$error_game = '';
$isi_nama_karakter = '';
$isi_game_dipilih = 0;
$isi_nama_game = '';

$daftar_game = ambil_semua("SELECT game_id, game_name FROM games ORDER BY game_name");

// ---------- PROSES FORM ----------
// Halaman ini punya 2 form. Input tersembunyi "aksi" membedakan form mana yang dikirim.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi == 'karakter') {
        $nama = trim($_POST['nama'] ?? '');
        $game_id = (int)($_POST['game_id'] ?? 0);
        $isi_nama_karakter = $nama;
        $isi_game_dipilih = $game_id;

        if ($nama == '') {
            $error_karakter = 'Nama karakter wajib diisi.';
        } elseif ($game_id == 0) {
            $error_karakter = 'Pilih judul game terlebih dulu. Tambahkan game baru jika belum ada.';
        } else {
            $hasil = upload_gambar($_FILES['gambar'], 'characters');
            if ($hasil['error'] != '') {
                $error_karakter = $hasil['error'];
            } else {
                jalankan("INSERT INTO characters (character_name, game_id, image_url) VALUES (?, ?, ?)", 'sis', [$nama, $game_id, $hasil['path']]);
                set_pesan('ok', 'Karakter ' . $nama . ' ditambahkan dan langsung muncul di halaman Characters.');
                header('Location: create.php');
                exit;
            }
        }
    }

    if ($aksi == 'game') {
        $nama = trim($_POST['nama'] ?? '');
        $isi_nama_game = $nama;

        if ($nama == '') {
            $error_game = 'Nama game wajib diisi.';
        } elseif (ambil_satu("SELECT game_id FROM games WHERE game_name = ?", 's', [$nama]) !== null) {
            $error_game = 'Nama game itu sudah ada.';
        } else {
            $hasil = upload_gambar($_FILES['gambar'], 'games');
            if ($hasil['error'] != '') {
                $error_game = $hasil['error'];
            } else {
                jalankan("INSERT INTO games (game_name, image_url) VALUES (?, ?)", 'ss', [$nama, $hasil['path']]);
                set_pesan('ok', 'Game ' . $nama . ' ditambahkan.');
                header('Location: create.php');
                exit;
            }
        }
    }
}

// ---------- TAMPILKAN HTML ----------
$judul_halaman = 'Create';
$menu_aktif = 'create';
include '../header.php';
?>

<section class="admin-box">
    <h2>Tambah character baru</h2>
    <!-- enctype="multipart/form-data" WAJIB untuk form yang mengirim file -->
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="aksi" value="karakter">
        <?php if ($error_karakter != ''): ?>
            <p class="form-error" style="margin-top:14px"><?= h($error_karakter) ?></p>
        <?php endif; ?>
        <div class="row">
            <label for="nama_karakter">Nama character</label>
            <div class="field"><input id="nama_karakter" name="nama" type="text" maxlength="100" required value="<?= h($isi_nama_karakter) ?>" placeholder="Masukkan nama"></div>

            <label for="gambar_karakter">Images</label>
            <div class="field">
                <input id="gambar_karakter" name="gambar" type="file" accept="image/*" required data-preview="#pratinjau_karakter">
                <p class="form-hint">Gunakan gambar potrait dengan rasio 9:16</p>
                <img id="pratinjau_karakter" class="preview" alt="Pratinjau gambar" hidden>
            </div>

            <label for="game_karakter">Games</label>
            <div class="field">
                <select id="game_karakter" name="game_id" required>
                    <option value="">Pilih judul games</option>
                    <?php foreach ($daftar_game as $g): ?>
                        <option value="<?= (int)$g['game_id'] ?>" <?= $isi_game_dipilih == $g['game_id'] ? 'selected' : '' ?>><?= h($g['game_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn">Create</button></div>
    </form>
</section>

<section class="admin-box">
    <h2>Tambah game baru</h2>
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="aksi" value="game">
        <?php if ($error_game != ''): ?>
            <p class="form-error" style="margin-top:14px"><?= h($error_game) ?></p>
        <?php endif; ?>
        <div class="row">
            <label for="nama_game">Nama game</label>
            <div class="field"><input id="nama_game" name="nama" type="text" maxlength="100" required value="<?= h($isi_nama_game) ?>" placeholder="Masukkan nama"></div>

            <label for="gambar_game">Images</label>
            <div class="field">
                <input id="gambar_game" name="gambar" type="file" accept="image/*" required data-preview="#pratinjau_game">
                <p class="form-hint">Gunakan gambar potrait dengan rasio 9:16</p>
                <img id="pratinjau_game" class="preview" alt="Pratinjau gambar" hidden>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn">Create</button></div>
    </form>
</section>

<?php include '../footer.php'; ?>
