<?php
/**
 * Koneksi database memakai PDO (aman dari SQL injection kalau selalu pakai prepared statement).
 * Mendukung MySQL (XAMPP) dan SQLite.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        if (DB_DRIVER === 'sqlite') {
            $dir = dirname(DB_SQLITE_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . DB_SQLITE_PATH);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (PDOException $ex) {
        db_error_page($ex->getMessage());
    }
    return $pdo;
}

/** Jalankan query dengan parameter, kembalikan statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Ambil banyak baris. */
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Ambil satu baris (atau null). */
function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row ?: null;
}

/** Ambil satu nilai. */
function val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

function db_error_page(string $detail): void
{
    http_response_code(500);
    $installUrl = url('install.php');
    echo '<!doctype html><meta charset="utf-8"><title>Database belum siap</title>'
       . '<body style="font-family:system-ui;background:#0f1b33;color:#e8f0ff;display:grid;place-items:center;min-height:100vh;margin:0">'
       . '<div style="max-width:560px;padding:32px;background:#16264a;border-radius:16px;border:1px solid #2c4377">'
       . '<h2 style="margin-top:0">Database belum siap</h2>'
       . '<p>Pastikan MySQL di XAMPP sudah dijalankan, lalu buka <a style="color:#9ec5ff" href="' . e($installUrl) . '">install.php</a> untuk membuat database dan tabelnya.</p>'
       . '<p style="font-size:13px;opacity:.7">Detail: ' . e($detail) . '</p></div></body>';
    exit;
}
