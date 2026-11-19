# Yuki no Oto: Visual Novel Berbasis Web (PHP + MySQL)

Aplikasi web untuk tugas "web app dengan CRUD + login + tampilan menarik". Temanya visual novel musim dingin
(salju, ruang musik, suasana melankolis). **Seluruh teks cerita masih placeholder** dan bisa diganti di satu file
tanpa menyentuh kode lain.

## Kesesuaian dengan ketentuan tugas

| Ketentuan | Di aplikasi ini |
|---|---|
| Web app dengan CRUD | Tiga modul CRUD penuh (Create, Read, Update, Delete) |
| Ada login sebelum masuk aplikasi | `login.php` + `register.php`; semua halaman lain dan API memanggil `require_login()` |
| Tampilan menarik (CSS + JS) | Tema musim dingin, salju (canvas), latar dan karakter SVG, mesin visual novel, tombol animasi sakuga-vfx |
| Aplikasi berbeda tiap kelompok | Visual novel dengan sistem afeksi, savedata, dan preset konfigurasi |
| **3 CRUD di PHP** | **Afeksi**, **Savedata**, **Konfigurasi** (lihat di bawah) |

### Tiga CRUD

| Modul | File | Create | Read | Update | Delete |
|---|---|---|---|---|---|
| Savedata | `savedata.php` (+ tombol Simpan di game lewat `api/game.php`) | buat slot baru | daftar kartu slot | ubah label/catatan/bab, timpa dari game | hapus slot |
| Afeksi | `afeksi.php` | tambah data kedekatan karakter | daftar + bar + tingkatan | ubah nilai 0-100 dan catatan | hapus data |
| Konfigurasi | `konfigurasi.php` | buat preset | daftar preset | ubah preset, aktifkan | hapus preset |

Ketiganya saling terhubung dengan permainan: pilihan di cerita mengubah tabel **afeksi**, tombol Simpan membuat/menimpa
**savedata**, dan preset **konfigurasi** aktif menentukan tema warna, salju, kecepatan teks, ukuran huruf, dan volume.

## Cara menjalankan (XAMPP)

1. Salin folder `yuki-vn` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/yuki-vn/install.php` lalu tekan **Pasang Database**.
   Database `yuki_vn`, empat tabel, dan akun demo dibuat otomatis.
4. Buka `http://localhost/yuki-vn/` dan masuk dengan **demo / demo1234** (atau daftar akun baru).

Cara lain: impor `database.sql` lewat phpMyAdmin (membuat database dan tabel saja, tanpa akun demo).

Pengaturan database ada di `config.php` (host, nama database, user, password). Tanpa MySQL, ganti
`DB_DRIVER` menjadi `'sqlite'`; file database dibuat otomatis di `data/`.

Kebutuhan: PHP 7.4 atau lebih baru dengan ekstensi `pdo_mysql` (atau `pdo_sqlite`). Diuji di PHP 8.3.

## Struktur folder

```
yuki-vn/
├── config.php            pengaturan judul + database
├── install.php           pembuat database dan akun demo
├── database.sql          skema MySQL
├── login.php register.php logout.php
├── index.php             beranda / menu
├── play.php              layar permainan
├── savedata.php afeksi.php konfigurasi.php     tiga CRUD
├── api/game.php          endpoint JSON untuk simpan, afeksi, ganti preset
├── data/story.php        CERITA (placeholder, ganti di sini)
├── includes/             db, auth, helpers, header/footer, skema
└── assets/
    ├── css/style.css     seluruh tampilan + tiga tema
    └── js/
        ├── app.js        salju, toast, dialog konfirmasi, navigasi tombol
        ├── vn.js         mesin visual novel
        ├── art.js        latar dan karakter SVG bawaan
        ├── konfigurasi.js pratinjau di halaman Konfigurasi
        └── sakuga/       komponen UI (lihat Lisensi)
```

## Struktur database

```
users        (id, username, nama_tampilan, password_hash, created_at)
afeksi       (id, user_id → users, karakter, nilai, catatan, updated_at)      UNIQUE(user_id, karakter)
savedata     (id, user_id → users, label, adegan, baris, bab_judul, snapshot, catatan, created_at, updated_at)
konfigurasi  (id, user_id → users, nama, kecepatan_teks, auto_delay, ukuran_font, volume, tema, salju, aktif, updated_at)
```

Setiap tabel CRUD punya `user_id` dengan `ON DELETE CASCADE`; semua query memfilter berdasarkan akun yang login,
sehingga data antar pemain terpisah.

## Mengganti cerita

Buka `data/story.php`. Di dalamnya ada petunjuk lengkap format baris (latar, karakter tampil, dialog, pilihan,
perubahan afeksi, percabangan, ending). Ringkasnya:

```php
'bab1' => [
    'bab'    => 'Bab 1 · Judul Bab',      // muncul sebagai kartu judul
    'lanjut' => 'bab2',                   // adegan sesudah baris terakhir
    'baris'  => [
        ['bg' => 'ruang-musik', 'tampil' => ['a' => 'senang'], 'siapa' => 'a', 'teks' => 'Halo, {nama}!'],
        ['pilihan' => [
            ['teks' => 'Pilihan 1', 'afeksi' => ['a' => 5], 'ke' => 'bab1_x'],
            ['teks' => 'Pilihan 2', 'afeksi' => ['b' => 5], 'ke' => 'bab1_y'],
        ]],
    ],
],
```

- Nama dan warna karakter: bagian `'karakter'`. Judul aplikasi: `APP_NAME` di `config.php`.
- Gambar karakter sendiri: isi `'img' => 'assets/img/nama.png'` (kalau `null`, dipakai ilustrasi SVG bawaan).
- Daftar bab untuk halaman Savedata: bagian `'daftar_bab'`.
- Kalau ada id adegan yang salah ketik, game menampilkan pesan kesalahan di kotak teks.

Latar bawaan: `sekolah-salju`, `ruang-musik`, `jalan-malam`, `atap-salju`, `hitam`. Ekspresi: `biasa`, `senang`, `sedih`, `kaget`, `malu`.

## Keamanan yang diterapkan

- Password disimpan dengan `password_hash()` (bcrypt) dan dicek dengan `password_verify()`.
- Semua query memakai PDO prepared statement (tahan SQL injection).
- Semua output di-escape dengan `htmlspecialchars` (tahan XSS).
- Token CSRF di setiap form dan di API; logout lewat POST.
- Session di-regenerasi saat login; percobaan login gagal dibatasi (5 kali, lalu jeda 30 detik).
- Snapshot savedata dari browser dibersihkan di server sebelum disimpan.

Sebelum dipublikasikan ke hosting: hapus `install.php` dan ganti password database di `config.php`.

## Kontrol permainan

Klik / Spasi / Enter untuk lanjut, **Auto** (tombol A) untuk membaca otomatis, **Skip** untuk melewati teks,
**Log** untuk riwayat dialog, **Esc** untuk menu, **Simpan** kapan saja.

## Lisensi dan atribusi

Tombol, toast, dan slider memakai komponen **sakuga-vfx** karya Justin Finkelman
(https://github.com/finktheartist/sakuga-vfx), lisensi MIT. File dipakai apa adanya di `assets/js/sakuga/`
beserta berkas `LICENSE`-nya. Ilustrasi latar dan karakter bawaan dibuat dengan kode (SVG) untuk proyek ini.
