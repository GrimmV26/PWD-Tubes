<?php
// Kumpulan helper umum: XSS escaping, CSRF guard, flash toast, & tier afeksi

// Escape output HTML biar aman dari XSS
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Bikin URL lengkap berbasis BASE_URL
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Lempar player ke halaman lain
function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

// Cek request POST + ambil input form rapi
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// Ambil waktu sekarang & bikin tombol submit tersembunyi buat Enter
function now(): string
{
    return date('Y-m-d H:i:s');
}

function submit_ghost(): string
{
    return '<button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Kirim</button>';
}

// Sistem flash message buat notif toast antar halaman
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// Proteksi CSRF token di tiap form & request API VN
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa atau token tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// Format tanggal ke gaya santai (mis. "5 menit lalu") buat daftar save slot
function waktu_relatif(?string $dt): string
{
    if (!$dt) return '-';
    $t = strtotime($dt);
    if (!$t) return '-';
    $d = time() - $t;
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 86400 * 7) return floor($d / 86400) . ' hari lalu';
    return date('d M Y', $t);
}

// Konversi skor afeksi jadi tier relasi karakter (Asing -> Spesial)
function tingkat_afeksi(int $n): string
{
    if ($n < 10) return 'Asing';
    if ($n < 30) return 'Kenalan';
    if ($n < 55) return 'Teman';
    if ($n < 80) return 'Dekat';
    return 'Spesial';
}

// Pager angka biar nilai slider atau afeksi nggak bablas keluar batas
function clamp_int($v, int $min, int $max): int
{
    return max($min, min($max, (int)$v));
}
