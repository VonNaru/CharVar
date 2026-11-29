<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$games = get_games();
$error = '';

function load_character(int $id): ?array
{
    $st = db()->prepare('SELECT character_id, character_name, game_id, image_url FROM characters WHERE character_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id   = (int)($_POST['character_id'] ?? 0);
    $char = load_character($id);
    if ($char === null) {
        flash_set('err', 'Karakter tidak ditemukan.');
        redirect('admin/edit.php');
    }

    $name   = trim((string)($_POST['character_name'] ?? ''));
    $gameId = valid_game_id($games, (int)($_POST['game_id'] ?? 0));
    $char['character_name'] = $name;          // pertahankan isian jika ada error
    $char['game_id']        = $gameId;
    $newPath = null;

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Nama karakter wajib diisi (maksimal 100 karakter).';
    } elseif ($gameId === 0) {
        $error = 'Pilih judul game.';
    } else {
        try {
            $old = load_character($id)['image_url'];
            $image = $old;
            $hasFile = isset($_FILES['image']) && (int)$_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
            if ($hasFile) {
                $newPath = save_upload($_FILES['image'], 'characters');
                $image = $newPath;
            }
            $up = db()->prepare('UPDATE characters SET character_name = ?, game_id = ?, image_url = ? WHERE character_id = ?');
            $up->execute([$name, $gameId, $image, $id]);
            if ($hasFile) { delete_upload($old); }
            flash_set('ok', 'Perubahan untuk ' . $name . ' disimpan.');
            redirect('admin/edit.php');
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            delete_upload($newPath);
            $error = 'Perubahan gagal disimpan. Coba lagi.';
        }
    }
    $editing = $char;
} else {
    $editing = isset($_GET['id']) ? load_character((int)$_GET['id']) : null;
    if (isset($_GET['id']) && $editing === null) {
        flash_set('err', 'Karakter tidak ditemukan.');
        redirect('admin/edit.php');
    }
}

$pageTitle = 'Edit';
$active    = 'edit';
require __DIR__ . '/../includes/header.php';

if ($editing !== null):
    $cur = load_character((int)$editing['character_id']);
?>
    <section class="admin-box" aria-labelledby="t-edit">
        <h2 id="t-edit">Edit character</h2>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="character_id" value="<?= (int)$editing['character_id'] ?>">
            <?php if ($error): ?><p class="form-error" role="alert" style="margin-top:14px"><?= e($error) ?></p><?php endif; ?>
            <div class="row">
                <label for="character_name">Nama character</label>
                <div class="field"><input id="character_name" name="character_name" type="text" maxlength="100" required value="<?= e($editing['character_name']) ?>"></div>
                <label for="game_id">Games</label>
                <div class="field">
                    <select id="game_id" name="game_id" required>
                        <?php foreach ($games as $g): ?>
                            <option value="<?= (int)$g['game_id'] ?>" <?= (int)$editing['game_id'] === (int)$g['game_id'] ? 'selected' : '' ?>><?= e($g['game_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label for="image">Images</label>
                <div class="field">
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#edit_preview">
                    <p class="hint">Kosongkan jika tidak ingin mengganti gambar.</p>
                    <img id="edit_preview" class="preview" src="<?= e(image_src($cur['image_url'] ?? '')) ?>" alt="Gambar karakter saat ini">
                </div>
            </div>
            <div class="actions">
                <a class="btn btn-ghost" href="<?= e(url('admin/edit.php')) ?>">Batal</a>
                <button type="submit" class="btn">Simpan perubahan</button>
            </div>
        </form>
    </section>
<?php
else:
    $gameId = valid_game_id($games, (int)($_GET['game'] ?? 0));
    $sql = 'SELECT c.character_id, c.character_name, c.image_url, g.game_name
            FROM characters c JOIN games g ON g.game_id = c.game_id'
         . ($gameId ? ' WHERE c.game_id = ?' : '') . ' ORDER BY c.character_name';
    $st = db()->prepare($sql);
    $st->execute($gameId ? [$gameId] : []);
    $chars = $st->fetchAll();

    game_tabs($games, $gameId, 'admin/edit.php');
?>
    <section class="panel panel-gray" aria-labelledby="edit-title">
        <div class="panel-head">
            <input type="search" class="search" placeholder="Search your character....." data-filter="#edit-grid" aria-label="Cari karakter">
            <h2 class="panel-title" id="edit-title">Pilih karakter untuk diedit</h2>
        </div>
        <?php if (!$chars): ?>
            <p class="empty">Belum ada karakter. Tambahkan lewat menu Create.</p>
        <?php else: ?>
            <div class="grid" id="edit-grid">
                <?php foreach ($chars as $c): render_card($c, ['mode' => 'edit']); endforeach; ?>
            </div>
            <p class="empty" data-empty-search hidden>Tidak ada karakter yang cocok dengan pencarianmu.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
