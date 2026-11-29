<?php
declare(strict_types=1);

$localConfig = [];
$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
}

// Pengaturan database dapat disesuaikan tanpa mengubah file yang dilacak Git.
define('DB_HOST', $localConfig['db_host'] ?? getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', $localConfig['db_name'] ?? getenv('DB_NAME') ?: 'charvar');
define('DB_USER', $localConfig['db_user'] ?? getenv('DB_USER') ?: 'root');
define('DB_PASS', $localConfig['db_pass'] ?? getenv('DB_PASS') ?: '');

// ====== Pengaturan umum ======
date_default_timezone_set('Asia/Jakarta');   // minggu voting dihitung Senin 00:00 waktu ini
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // batas ukuran gambar: 3 MB

// Folder aplikasi relatif terhadap document root (otomatis).
// Contoh: http://localhost/charvar/  ->  BASE_URL = "/charvar"
$configuredBaseUrl = $localConfig['base_url'] ?? getenv('BASE_URL') ?: null;
if (is_string($configuredBaseUrl) && $configuredBaseUrl !== '') {
    define('BASE_URL', rtrim($configuredBaseUrl, '/'));
} else {
    $docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $appRoot = rtrim(str_replace('\\', '/', (string)realpath(__DIR__)), '/');
    define('BASE_URL', ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
        ? substr($appRoot, strlen($docRoot))
        : '/charvar');
}
