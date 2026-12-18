<?php
// Sistem autentikasi player: login, register, proteksi rute, dan rate-limit

// Ambil data player yang lagi login (di-cache per request biar nggak query terus)
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['uid'])) {
        return $cache = null;
    }
    $u = one('SELECT id, username, nama_tampilan, created_at FROM users WHERE id = ?', [(int)$_SESSION['uid']]);
    if (!$u) {
        unset($_SESSION['uid']);
    }
    return $cache = $u;
}

// Paksa user login dulu sebelum buka stage, savedata, atau afeksi
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('auth/login.php');
    }
    return $u;
}

// Simpan sesi login & regenerate session ID biar aman dari session fixation
function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    unset($_SESSION['gagal'], $_SESSION['gagal_sampai']);
}

// Bersihin session dan cookie waktu player logout
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Verifikasi login + cooldown 30 detik kalau salah password 5 kali berturut-turut
function login_attempt(string $username, string $password): array
{
    if (($_SESSION['gagal'] ?? 0) >= 5 && time() < ($_SESSION['gagal_sampai'] ?? 0)) {
        $sisa = $_SESSION['gagal_sampai'] - time();
        return [null, "Terlalu banyak percobaan. Coba lagi dalam {$sisa} detik."];
    }
    $u = one('SELECT id, password_hash FROM users WHERE username = ?', [$username]);
    if ($u && password_verify($password, $u['password_hash'])) {
        return [(int)$u['id'], ''];
    }
    $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
    if ($_SESSION['gagal'] >= 5) {
        $_SESSION['gagal_sampai'] = time() + 30;
        $_SESSION['gagal'] = 5;
    }
    return [null, 'Username atau password salah.'];
}

// Validasi daftar akun baru + seed afeksi & config bawaan buat player baru
function register_user(string $username, string $nama, string $password, string $password2): array
{
    $err = [];
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $err[] = 'Username 3-30 karakter: huruf, angka, atau garis bawah.';
    }
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        $err[] = 'Nama tampilan 2-50 karakter.';
    }
    if (strlen($password) < 6) {
        $err[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $password2) {
        $err[] = 'Konfirmasi password tidak sama.';
    }
    if (!$err && val('SELECT COUNT(*) FROM users WHERE username = ?', [$username]) > 0) {
        $err[] = 'Username sudah dipakai.';
    }
    if ($err) {
        return [null, $err];
    }
    q('INSERT INTO users (username, nama_tampilan, password_hash, created_at) VALUES (?, ?, ?, ?)',
      [$username, $nama, password_hash($password, PASSWORD_DEFAULT), now()]);
    $id = (int)db()->lastInsertId();
    seed_user_defaults($id);
    return [$id, []];
}
