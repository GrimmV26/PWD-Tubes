-- Skema database Yuki no Oto (MySQL / MariaDB)
-- Impor lewat phpMyAdmin, atau jalankan install.php yang membuat tabel yang sama.
-- Tabel CRUD: afeksi, savedata, konfigurasi. users dipakai untuk login.

CREATE DATABASE IF NOT EXISTS `yuki_vn` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `yuki_vn`;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  nama_tampilan VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS afeksi (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  karakter VARCHAR(30) NOT NULL,
  nilai INT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (user_id, karakter),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS savedata (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS konfigurasi (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

