<?php

define('APP_NAME', 'Yuki no Oto');
define('APP_TAGLINE', 'Visual novel musim dingin');

define('DB_DRIVER', 'mysql');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'yuki_vn');
define('DB_USER', 'root');
define('DB_PASS', '');

define('DB_SQLITE_PATH', __DIR__ . '/../data/yuki.sqlite');

date_default_timezone_set('Asia/Jakarta');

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
