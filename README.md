# Yuki no Oto: Visual Novel Berbasis Web (PHP + MySQL)

## Anggota
- M Arga Pratama Raksajiwa (5520125070)
- Muhamad Daffa Ighnan Fauzan (5520125075)
- Muhammad Emir Ibrahim (5520125078)

Aplikasi web untuk tugas "web app dengan CRUD + login + tampilan menarik". Temanya visual novel musim dingin
(salju, ruang musik, suasana melankolis). Seluruh cerita ada di satu file (`data/story.json`) dan bisa diganti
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
| Afeksi | `afeksi.php` | tambah data kedekatan karakter (mulai dari 0) | daftar + bar + tingkatan | ubah catatan (nilai hanya berubah lewat cerita) | hapus data (nilai kembali 0) |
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
├── index.php             menu utama (judul + tombol kiri, ilustrasi kanan)
├── play.php              layar permainan
├── savedata.php afeksi.php konfigurasi.php     tiga CRUD
├── api/game.php          endpoint JSON untuk simpan, afeksi, ganti preset
├── data/story.json       CERITA (tulis ceritamu di sini)
├── cek-cerita.php        pemeriksa cerita (id salah, file aset belum ada, dst)
├── PANDUAN-CERITA.txt    panduan lengkap format cerita
├── CATATAN-KODE.txt      semua komentar kode (dipindahkan dari file kode)
├── includes/             db, auth, helpers, header/footer, skema, cerita.php (pembaca story.json)
└── assets/
    ├── css/style.css     seluruh tampilan + tiga tema
    ├── img/sprite/       sprite karakter (taruh + rename, lihat README.txt di dalamnya)
    ├── img/cg/           CG / latar / ilustrasi menu
    ├── img/splash/       gambar splash screen bab
    ├── audio/bgm/        musik latar
    └── js/
        ├── app.js        salju, toast, dialog konfirmasi, navigasi tombol
        ├── vn.js         mesin visual novel
        ├── cg.js         latar / CG (file di assets/img/cg)
        ├── sprite.js     sprite karakter (file di assets/img/sprite)
        ├── bgm.js        musik latar (file di assets/audio/bgm)
        ├── konfigurasi.js pratinjau di halaman Konfigurasi
        ├── menu.js       ilustrasi sisi kanan menu utama (index.php)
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

Cerita ditulis dalam **format JSON** di `data/story.json` (panduan lengkap: `PANDUAN-CERITA.txt`). Komentar `//` dan koma
di akhir daftar boleh dipakai; kunci berawalan `_` diabaikan (untuk catatan/draf). Ringkasnya:

```json
"bab1": {
  "bab": { "judul": "Bab 1 · Ruang Musik", "label": "Chapter 1", "splash": "bab1", "bgm": "salju-turun" },
  "lanjut": "bab2",
  "baris": [
    { "bg": "ruang-musik", "tampil": { "a": "senang" }, "siapa": "a", "teks": "Halo, {nama}!" },
    "Narasi tanpa pembicara ditulis sebagai teks biasa.",
    "a(malu): Dialog singkat: id karakter, ekspresi, titik dua, teks.",
    { "cg": "cg-pelukan", "teks": "CG kejadian tampil di atas sprite." },
    { "cg": null, "pilihan": [
      { "teks": "Pilihan 1", "afeksi": { "a": 5 }, "ke": "bab1_x" },
      { "teks": "Pilihan 2", "afeksi": { "b": 5 }, "ke": "bab1_y" }
    ] }
  ]
}
```

- Nama dan warna karakter: bagian `"karakter"`. Judul aplikasi: `APP_NAME` di `config.php`.
- Sprite, CG, BGM, dan splash bab: lihat bagian **Mengganti sprite, CG, BGM, dan splash** di bawah (taruh file, beri nama).
- Daftar bab untuk halaman Savedata dibuat otomatis dari adegan yang punya `"bab"` (atau tulis sendiri di `"daftar_bab"`).
- **`cek-cerita.php`** (buka lewat alamat langsung, perlu login) memeriksa id adegan yang salah, karakter yang belum
  didaftarkan, file gambar/musik yang belum ditaruh, dan adegan yang tidak pernah tercapai. Kalau penulisan JSON-nya salah,
  game menampilkan nomor baris yang bermasalah.

Latar bawaan: `sekolah-salju`, `ruang-musik`, `jalan-malam`, `atap-salju`, `hitam`. Ekspresi: `biasa`, `senang`, `sedih`, `kaget`, `malu`.

## Mengganti sprite, CG, BGM, dan splash

Tidak perlu mengubah kode: taruh file di folder yang sesuai dan beri nama sesuai aturan. File yang ada dipindai otomatis
(`includes/aset.php`). Refresh halaman setelah menaruh file. Sprite atau gambar yang namanya tidak ditemukan tidak
ditampilkan (peringatannya muncul di console browser dan di `cek-cerita.php`).

| Jenis | Folder | Nama file | Dipakai lewat |
|---|---|---|---|
| Sprite karakter | `assets/img/sprite/` | `<id>_<ekspresi>.png`, mis. `a_senang.png`; `a.png` = semua ekspresi | `"tampil"`, `"siapa"` + `"ekspresi"`, atau `"a(senang): teks"` |
| Latar | `assets/img/cg/` | `<nama>.jpg`, mis. `ruang-musik.jpg` | `"bg": "nama"` (di belakang sprite) |
| CG kejadian | `assets/img/cg/` | `<nama>.jpg`, mis. `cg-pelukan.jpg` | `"cg": "nama"` (di atas sprite), `"cg": null` menutup |
| Ilustrasi menu | `assets/img/cg/` | `menu.jpg` | otomatis di `index.php` |
| BGM | `assets/audio/bgm/` | `<nama>.mp3` (juga ogg, wav, m4a) | `"bgm": "nama"` memutar, `"bgm": "stop"` menghentikan |
| Splash bab | `assets/img/splash/` | `<nama>.jpg`, mis. `bab1.jpg` | `"bab": { "judul": "...", "splash": "bab1" }` |

`<id>` = kunci karakter di `data/story.json` (`a`, `b`, `c`); ekspresi: `biasa`, `senang`, `sedih`, `kaget`, `malu`.
BGM berulang terus, pindah lagu dengan crossfade, volumenya mengikuti preset Konfigurasi, dan ikut tersimpan di savedata.
Browser baru mengizinkan suara setelah pemain klik atau menekan tombol, jadi lagu pertama mulai pada interaksi pertama.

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
