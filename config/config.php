<?php
// Konfigurasi utama title VN & koneksi database (ubah kalau pindah server/hosting)

define('APP_NAME', 'SnowFall');
define('APP_TAGLINE', 'Visual novel');

// Driver DB: 'mysql' buat XAMPP atau 'sqlite' kalau mau portable tanpa server MySQL
define('DB_DRIVER', 'mysql');

define('DB_HOST', 'db.fr-roub1.bengt.wasmernet.com');
define('DB_PORT', '20184');
define('DB_NAME', 'yuki_vn');
define('DB_USER', 'user_c1ea9cdf');
define('DB_PASS', 'pw_7DoyL12qug1FN7hxRPNmf5fbHVmG8nCt');

define('DB_SQLITE_PATH', __DIR__ . '/../data/yuki.sqlite');

date_default_timezone_set('Asia/Jakarta');

// Auto-deteksi base URL biar link aset & redirect aman di subfolder mana pun
if (!defined('BASE_URL')) {
    $__doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $__root = realpath(__DIR__ . '/..');
    $__base = '';
    if ($__doc && $__root) {
        $__d = str_replace('\\', '/', $__doc);
        $__r = str_replace('\\', '/', $__root);
        if (strpos($__r, $__d) === 0) {
            $__base = substr($__r, strlen($__d));
        }
    }
    define('BASE_URL', rtrim($__base, '/'));
}
