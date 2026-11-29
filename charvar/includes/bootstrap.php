<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ======================= Dasar ======================= */

function e(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ======================= Database ======================= */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            // Samakan zona waktu sesi MySQL dengan PHP agar batas minggu konsisten.
            $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
        } catch (PDOException $ex) {
            // Database belum dibuat: arahkan ke installer otomatis (jika file-nya masih ada).
            if (($ex->errorInfo[1] ?? $ex->getCode()) == 1049 && is_file(__DIR__ . '/../install.php')) {
                header('Location: ' . url('install.php'));
                exit;
            }
            http_response_code(500);
            exit('Koneksi database gagal. Periksa pengaturan di config.php dan pastikan database.sql sudah diimpor.');
        }
    }
    return $pdo;
}

/* ======================= CSRF ======================= */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && $t !== '' && hash_equals(csrf_token(), $t);
}

function require_csrf(): void
{
    if (!csrf_check()) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* ======================= Autentikasi ======================= */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT user_id, username, email, role FROM users WHERE user_id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        flash_set('err', 'Masuk dulu untuk membuka halaman itu.');
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Halaman ini hanya untuk admin.');
    }
    return $u;
}

/* ======================= Minggu voting ======================= */
// Minggu berjalan dari Senin 00:00 sampai Senin berikutnya 00:00 (zona waktu di config.php).

function week_start(): DateTimeImmutable
{
    return (new DateTimeImmutable('today'))->modify('monday this week')->setTime(0, 0);
}

/** @return array{0:string,1:string} batas [awal, akhir) minggu; $offset -1 = minggu lalu */
function week_range(int $offset = 0): array
{
    $s = week_start()->modify(($offset * 7) . ' days');
    return [$s->format('Y-m-d H:i:s'), $s->modify('+7 days')->format('Y-m-d H:i:s')];
}

function next_reset_ms(): int
{
    return week_start()->modify('+7 days')->getTimestamp() * 1000;
}

/** Vote user pada minggu ini, atau null bila kuota masih ada. */
function user_vote_this_week(int $userId): ?array
{
    [$from, $to] = week_range(0);
    $st = db()->prepare(
        'SELECT vote_id, character_id, vote_timestamp FROM votes
         WHERE user_id = ? AND vote_timestamp >= ? AND vote_timestamp < ? LIMIT 1'
    );
    $st->execute([$userId, $from, $to]);
    return $st->fetch() ?: null;
}

/* ======================= Data ======================= */

function get_games(): array
{
    return db()->query('SELECT game_id, game_name, image_url FROM games ORDER BY game_name')->fetchAll();
}

/** Pastikan id game ada di daftar; kalau tidak, kembalikan 0 (= semua game). */
function valid_game_id(array $games, int $id): int
{
    foreach ($games as $g) {
        if ((int)$g['game_id'] === $id) {
            return $id;
        }
    }
    return 0;
}

/**
 * Peringkat karakter berdasarkan jumlah vote.
 * @param array{0:string,1:string}|null $range batas waktu [awal, akhir); null = sepanjang masa
 */
function leaderboard(?int $gameId, ?array $range, int $limit = 50): array
{
    $join   = 'LEFT JOIN votes v ON v.character_id = c.character_id';
    $params = [];
    if ($range !== null) {
        $join .= ' AND v.vote_timestamp >= :from AND v.vote_timestamp < :to';
        $params[':from'] = $range[0];
        $params[':to']   = $range[1];
    }
    $where = '';
    if ($gameId) {
        $where = 'WHERE c.game_id = :g';
        $params[':g'] = $gameId;
    }
    $limit = max(1, $limit);
    $sql = "SELECT c.character_id, c.character_name, c.image_url, g.game_name, COUNT(v.vote_id) AS total
            FROM characters c
            JOIN games g ON g.game_id = c.game_id
            $join
            $where
            GROUP BY c.character_id, c.character_name, c.image_url, g.game_name
            ORDER BY total DESC, c.character_name ASC
            LIMIT $limit";
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/* ======================= Upload gambar ======================= */

function upload_error_text(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_NO_FILE => 'Pilih file gambar terlebih dulu.',
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar terlalu besar (maksimal 3 MB).',
        default => 'Unggah gambar gagal. Coba lagi.',
    };
}

/** Simpan gambar hasil upload; kembalikan path relatif (mis. uploads/characters/abc.jpg). */
function save_upload(array $file, string $subdir): string
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_text($err));
    }
    if ((int)$file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Ukuran gambar terlalu besar (maksimal 3 MB).');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format gambar harus JPG, PNG, WEBP, atau GIF.');
    }
    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder uploads tidak bisa dibuat. Periksa izin folder.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Gagal menyimpan gambar. Periksa izin folder uploads.');
    }
    return 'uploads/' . $subdir . '/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/') && !str_contains($path, '..')) {
        $file = __DIR__ . '/../' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function image_src(?string $path): string
{
    return url($path ? $path : 'assets/img/placeholder.svg');
}

/* ======================= Komponen tampilan ======================= */

function fmt_num(int $n): string
{
    return number_format($n, 0, ',', '.');
}

/** Gambar potret; bila belum ada gambar, tampilkan blok berwarna dengan inisial nama. */
function portrait(?string $path, string $name, bool $decor = false): string
{
    if ($path) {
        return '<img src="' . e(image_src($path)) . '" alt="' . ($decor ? '' : e($name)) . '" loading="lazy">';
    }
    $hue = abs(crc32($name)) % 360;
    $ini = mb_strtoupper(mb_substr($name, 0, 1));
    $aria = $decor ? ' aria-hidden="true"' : ' role="img" aria-label="' . e($name) . '"';
    return '<div class="ph" style="--h:' . $hue . '"' . $aria . '><span>' . e($ini) . '</span></div>';
}

function page_head(string $title, string $sub = ''): void
{
    echo '<div class="page-head"><h1>' . e($title) . '</h1>';
    if ($sub !== '') {
        echo '<p>' . e($sub) . '</p>';
    }
    echo '</div>';
}

/** Banner kuota vote mingguan + hitung mundur reset. */
function render_quota(): void
{
    $u = current_user();
    if ($u === null) {
        echo '<div class="quota quota-guest" role="note"><p><a href="' . e(url('login.php')) . '">Masuk</a> untuk memberi vote dan menyimpan favorit. Setiap akun punya 1 suara per minggu.</p></div>';
        return;
    }
    $used = user_vote_this_week((int)$u['user_id']) !== null;
    ?>
    <div class="quota" id="quota" role="status" data-used="<?= $used ? '1' : '0' ?>"
         data-reset="<?= next_reset_ms() ?>" data-now="<?= (int)(microtime(true) * 1000) ?>">
        <p class="q-open"><strong>1 suara tersedia minggu ini.</strong> Kuota di-reset dalam <b data-countdown>--:--:--</b></p>
        <p class="q-used"><strong>Kuota vote minggu ini sudah terpakai.</strong> Vote lagi dalam <b data-countdown>--:--:--</b></p>
    </div>
    <?php
}

/** Chip filter game (All Games + tiap game). */
function game_tabs(array $games, int $current, string $page, array $keep = []): void
{
    $link = function (int $gid) use ($page, $keep): string {
        $q = $keep;
        if ($gid) {
            $q['game'] = $gid;
        }
        $qs = http_build_query($q);
        return url($page) . ($qs !== '' ? '?' . $qs : '');
    };
    echo '<nav class="chips" aria-label="Filter game">';
    printf('<a class="chip%s" href="%s">All Games</a>', $current === 0 ? ' is-active' : '', e($link(0)));
    foreach ($games as $g) {
        $gid = (int)$g['game_id'];
        printf(
            '<a class="chip%s" href="%s">%s</a>',
            $current === $gid ? ' is-active' : '',
            e($link($gid)),
            e($g['game_name'])
        );
    }
    echo '</nav>';
}

/**
 * Kartu karakter.
 * Opsi $o: mode (vote|edit|delete), fav, used (kuota habis), picked (pilihan minggu ini).
 * Jika $c['total'] ada, jumlah vote ditampilkan.
 */
function render_card(array $c, array $o = []): void
{
    $mode   = $o['mode'] ?? 'vote';
    $fav    = !empty($o['fav']);
    $used   = !empty($o['used']);
    $picked = !empty($o['picked']);
    $name   = (string)$c['character_name'];
    $search = mb_strtolower($name . ' ' . $c['game_name']);
    ?>
    <article class="card<?= $picked ? ' is-picked' : '' ?>" data-id="<?= (int)$c['character_id'] ?>" data-name="<?= e($search) ?>">
        <div class="card-media">
            <?= portrait($c['image_url'], $name) ?>
            <span class="card-tag"><?= e($c['game_name']) ?></span>
            <?php if ($mode === 'vote'): ?>
                <button type="button" class="star<?= $fav ? ' is-on' : '' ?>" data-fav
                        aria-pressed="<?= $fav ? 'true' : 'false' ?>" aria-label="Favorit: <?= e($name) ?>">
                    <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6-5.9-3.3-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>
                </button>
            <?php endif; ?>
            <?php if ($picked): ?><span class="badge">Pilihanmu minggu ini</span><?php endif; ?>
        </div>
        <div class="card-body">
            <h3 class="card-name"><?= e($name) ?></h3>
            <?php if (isset($c['total'])): ?>
                <p class="card-votes"><b data-votes="<?= (int)$c['total'] ?>"><?= (int)$c['total'] ?></b> vote</p>
            <?php endif; ?>
            <?php if ($mode === 'vote'): ?>
                <button type="button" class="btn btn-sm btn-wide" data-vote <?= $used ? 'disabled title="Kuota vote minggu ini sudah habis"' : '' ?>>VOTE</button>
            <?php elseif ($mode === 'edit'): ?>
                <a class="btn btn-sm btn-wide" href="<?= e(url('admin/edit.php?id=' . (int)$c['character_id'])) ?>">EDIT</a>
            <?php elseif ($mode === 'delete'): ?>
                <form method="post" action="<?= e(url('admin/delete.php')) ?>" data-confirm="Hapus <?= e($name) ?>? Semua vote dan favorit karakter ini ikut terhapus.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="character">
                    <input type="hidden" name="character_id" value="<?= (int)$c['character_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-wide btn-danger">DELETE</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
    <?php
}
