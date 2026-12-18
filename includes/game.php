<?php
// Jembatan data cerita, affection meter, dan preset config player ke database

// Daftar palet tema VN yang bisa dipilih player di menu Konfigurasi
const TEMA_LIST = [
    'malam' => 'Malam Salju',
    'senja' => 'Senja Musim Dingin',
    'fajar' => 'Fajar Putih',
];

// Muat dan cache isi story.json selama satu request
function story(): array
{
    static $s = null;
    if ($s === null) {
        $s = cerita_muat();
    }
    return $s;
}

// Ambil daftar heroine / karakter utama dari naskah
function story_karakter(): array
{
    return story()['karakter'];
}

// Ambil judul chapter buat label di daftar savedata
function story_judul_adegan(string $id): string
{
    $a = story()['adegan'][$id] ?? null;
    return $a ? ($a['bab'] ?? $id) : $id;
}

// Ambil peta skor afeksi player saat ini (default 0 untuk karakter yang belum ada)
function afeksi_map(int $uid): array
{
    $map = [];
    foreach (story_karakter() as $id => $_) {
        $map[$id] = 0;
    }
    foreach (all('SELECT karakter, nilai FROM afeksi WHERE user_id = ?', [$uid]) as $r) {
        if (array_key_exists($r['karakter'], $map)) {
            $map[$r['karakter']] = (int)$r['nilai'];
        }
    }
    return $map;
}

// Simpan skor afeksi tiap karakter ke DB (dikunci di rentang 0-100)
function afeksi_simpan_map(int $uid, array $map): void
{
    $chars = story_karakter();
    foreach ($map as $id => $nilai) {
        if (!isset($chars[$id])) continue;
        $nilai = clamp_int($nilai, 0, 100);
        $ada = val('SELECT id FROM afeksi WHERE user_id = ? AND karakter = ?', [$uid, $id]);
        if ($ada) {
            q('UPDATE afeksi SET nilai = ?, updated_at = ? WHERE id = ?', [$nilai, now(), $ada]);
        } else {
            q('INSERT INTO afeksi (user_id, karakter, nilai, catatan, updated_at) VALUES (?, ?, ?, NULL, ?)',
              [$uid, $id, $nilai, now()]);
        }
    }
}

// Reset seluruh skor afeksi ke 0 pas player pilih "Mulai Baru"
function afeksi_reset(int $uid): void
{
    $zero = [];
    foreach (story_karakter() as $id => $_) $zero[$id] = 0;
    afeksi_simpan_map($uid, $zero);
}

// Render chip indikator afeksi mini buat halaman Savedata & Ending
function afeksi_chips(array $map): string
{
    $html = '<div class="chips">';
    foreach (story_karakter() as $id => $c) {
        $n = (int)($map[$id] ?? 0);
        $html .= '<span class="chip" style="--c:' . e($c['warna']) . '"><i></i>' . e($c['nama']) . ' <b>' . $n . '</b></span>';
    }
    return $html . '</div>';
}

// Setelan standar config VN buat player baru (text speed, auto-delay, volume, dll)
function config_defaults(): array
{
    return [
        'nama' => 'Bawaan', 'kecepatan_teks' => 30, 'auto_delay' => 2500,
        'ukuran_font' => 20, 'volume' => 50, 'tema' => 'fajar', 'salju' => 1, 'aktif' => 1,
    ];
}

// Ambil preset konfigurasi yang lagi aktif (bikin otomatis kalau belum punya)
function config_aktif(int $uid): array
{
    $row = one('SELECT * FROM konfigurasi WHERE user_id = ? AND aktif = 1 ORDER BY id LIMIT 1', [$uid]);
    if (!$row) $row = one('SELECT * FROM konfigurasi WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
    if (!$row) {
        $d = config_defaults();
        q('INSERT INTO konfigurasi (user_id, nama, kecepatan_teks, auto_delay, ukuran_font, volume, tema, salju, aktif, updated_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)',
          [$uid, $d['nama'], $d['kecepatan_teks'], $d['auto_delay'], $d['ukuran_font'], $d['volume'], $d['tema'], $d['salju'], now()]);
        $row = one('SELECT * FROM konfigurasi WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
    }
    return $row;
}

// Inisialisasi afeksi 0 & preset awal begitu akun baru berhasil register
function seed_user_defaults(int $uid): void
{
    afeksi_simpan_map($uid, array_fill_keys(array_keys(story_karakter()), 0));
    config_aktif($uid);
}
