<?php
/**
 * Skema database. Dipakai oleh install.php (dan database.sql dibuat dari sini).
 * Empat tabel: users (login) + tiga tabel CRUD: afeksi, savedata, konfigurasi.
 */
function schema_statements(string $driver): array
{
    $sqlite = ($driver === 'sqlite');
    $pk     = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $tail   = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    return [
        // Akun pemain (untuk login)
        "CREATE TABLE IF NOT EXISTS users (
  id $pk,
  username VARCHAR(30) NOT NULL UNIQUE,
  nama_tampilan VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
)$tail",

        // CRUD 1: tingkat kedekatan pemain dengan tiap karakter
        "CREATE TABLE IF NOT EXISTS afeksi (
  id $pk,
  user_id INT UNSIGNED NOT NULL,
  karakter VARCHAR(30) NOT NULL,
  nilai INT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (user_id, karakter),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",

        // CRUD 2: slot simpanan permainan
        "CREATE TABLE IF NOT EXISTS savedata (
  id $pk,
  user_id INT UNSIGNED NOT NULL,
  label VARCHAR(60) NOT NULL,
  adegan VARCHAR(60) NOT NULL,
  baris INT NOT NULL DEFAULT 0,
  bab_judul VARCHAR(100) NOT NULL DEFAULT '',
  snapshot TEXT NULL,
  catatan VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",

        // CRUD 3: preset konfigurasi tampilan dan suara
        "CREATE TABLE IF NOT EXISTS konfigurasi (
  id $pk,
  user_id INT UNSIGNED NOT NULL,
  nama VARCHAR(40) NOT NULL,
  kecepatan_teks INT NOT NULL DEFAULT 30,
  auto_delay INT NOT NULL DEFAULT 2500,
  ukuran_font INT NOT NULL DEFAULT 20,
  volume INT NOT NULL DEFAULT 50,
  tema VARCHAR(20) NOT NULL DEFAULT 'malam',
  salju TINYINT NOT NULL DEFAULT 1,
  aktif TINYINT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",
    ];
}
