<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$games  = get_games();
$errors = ['character' => '', 'game' => ''];
$old    = ['char_name' => '', 'char_game' => 0, 'game_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'character') {
        $name   = trim((string)($_POST['character_name'] ?? ''));
        $gameId = valid_game_id($games, (int)($_POST['game_id'] ?? 0));
        $old['char_name'] = $name;
        $old['char_game'] = $gameId;
        $path = null;

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['character'] = 'Nama karakter wajib diisi (maksimal 100 karakter).';
        } elseif ($gameId === 0) {
            $errors['character'] = 'Pilih judul game terlebih dulu. Tambahkan game baru jika belum ada.';
        } else {
            try {
                $path = save_upload($_FILES['image'] ?? [], 'characters');
                $ins = db()->prepare('INSERT INTO characters (character_name, game_id, image_url) VALUES (?, ?, ?)');
                $ins->execute([$name, $gameId, $path]);
                flash_set('ok', 'Karakter ' . $name . ' ditambahkan dan langsung muncul di halaman Ingame Character.');
                redirect('admin/create.php');
            } catch (RuntimeException $ex) {
                $errors['character'] = $ex->getMessage();
            } catch (PDOException $ex) {
                delete_upload($path);
                $errors['character'] = 'Karakter gagal disimpan. Coba lagi.';
            }
        }
    } elseif ($action === 'game') {
        $name = trim((string)($_POST['game_name'] ?? ''));
        $old['game_name'] = $name;
        $path = null;

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['game'] = 'Nama game wajib diisi (maksimal 100 karakter).';
        } else {
            try {
                $path = save_upload($_FILES['image'] ?? [], 'games');
                $ins = db()->prepare('INSERT INTO games (game_name, image_url) VALUES (?, ?)');
                $ins->execute([$name, $path]);
                flash_set('ok', 'Game ' . $name . ' ditambahkan.');
                redirect('admin/create.php');
            } catch (RuntimeException $ex) {
                $errors['game'] = $ex->getMessage();
            } catch (PDOException $ex) {
                delete_upload($path);
                $errors['game'] = ($ex->getCode() === '23000') ? 'Nama game itu sudah ada.' : 'Game gagal disimpan. Coba lagi.';
            }
        }
    }
}

$pageTitle = 'Create';
$active    = 'create';
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-box" aria-labelledby="t-char">
    <h2 id="t-char">Tambah character baru</h2>
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="character">
        <?php if ($errors['character']): ?><p class="form-error" role="alert" style="margin-top:14px"><?= e($errors['character']) ?></p><?php endif; ?>
        <div class="row">
            <label for="character_name">Nama character</label>
            <div class="field"><input id="character_name" name="character_name" type="text" maxlength="100" required value="<?= e($old['char_name']) ?>" placeholder="Masukkan nama"></div>
            <label for="char_image">Images</label>
            <div class="field">
                <input id="char_image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required data-preview="#char_preview">
                <img id="char_preview" class="preview" alt="Pratinjau gambar karakter" hidden>
            </div>
            <label for="game_id">Games</label>
            <div class="field">
                <select id="game_id" name="game_id" required>
                    <option value="">Pilih judul games</option>
                    <?php foreach ($games as $g): ?>
                        <option value="<?= (int)$g['game_id'] ?>" <?= $old['char_game'] === (int)$g['game_id'] ? 'selected' : '' ?>><?= e($g['game_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn">Create</button></div>
    </form>
</section>

<section class="admin-box" aria-labelledby="t-game">
    <h2 id="t-game">Tambah game baru</h2>
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="game">
        <?php if ($errors['game']): ?><p class="form-error" role="alert" style="margin-top:14px"><?= e($errors['game']) ?></p><?php endif; ?>
        <div class="row">
            <label for="game_name">Nama game</label>
            <div class="field"><input id="game_name" name="game_name" type="text" maxlength="100" required value="<?= e($old['game_name']) ?>" placeholder="Masukkan nama"></div>
            <label for="game_image">Images</label>
            <div class="field">
                <input id="game_image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required data-preview="#game_preview">
                <img id="game_preview" class="preview" alt="Pratinjau gambar game" hidden>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn">Create</button></div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
