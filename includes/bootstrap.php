<?php
// Bootstrap utama: nyalain session player dan muat semua modul inti VN
require_once __DIR__ . '/../config/config.php';

// Setup cookie session aman biar progres login nggak gampang bocor
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('yukivn');
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/cerita.php';
require_once __DIR__ . '/game.php';
require_once __DIR__ . '/aset.php';
require_once __DIR__ . '/auth.php';
