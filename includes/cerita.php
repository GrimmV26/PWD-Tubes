<?php
// Parser & validator naskah story.json (biar writer nggak pusing kalau ada typo script)

const CERITA_JSON = __DIR__ . '/../data/story.json';

// Bersihin komentar gaya JS & trailing comma di story.json sebelum di-parse PHP
function cerita_bersihkan(string $raw): string
{
    $raw = (string)preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $n = strlen($raw);
    $out = $raw;

    $str = false;
    for ($i = 0; $i < $n; $i++) {
        $c = $raw[$i];
        if ($str) {
            if ($c === '\\') {
                $i++;
                continue;
            }
            if ($c === '"') {
                $str = false;
            }
            continue;
        }
        if ($c === '"') {
            $str = true;
            continue;
        }
        if ($c === '/' && ($raw[$i + 1] ?? '') === '/') {
            while ($i < $n && $raw[$i] !== "\n" && $raw[$i] !== "\r") {
                $out[$i] = ' ';
                $i++;
            }
            $i--;
        } elseif ($c === '/' && ($raw[$i + 1] ?? '') === '*') {
            $end = strpos($raw, '*/', $i + 2);
            $end = ($end === false) ? $n : $end + 2;
            for ($j = $i; $j < $end; $j++) {
                if ($raw[$j] !== "\n" && $raw[$j] !== "\r") {
                    $out[$j] = ' ';
                }
            }
            $i = $end - 1;
        }
    }

    $raw = $out;
    $str = false;
    for ($i = 0; $i < $n; $i++) {
        $c = $raw[$i];
        if ($str) {
            if ($c === '\\') {
                $i++;
                continue;
            }
            if ($c === '"') {
                $str = false;
            }
            continue;
        }
        if ($c === '"') {
            $str = true;
            continue;
        }
        if ($c === ',') {
            $j = $i + 1;
            while ($j < $n && ctype_space($raw[$j])) {
                $j++;
            }
            if ($j < $n && ($raw[$j] === ']' || $raw[$j] === '}')) {
                $out[$i] = ' ';
            }
        }
    }
    return $out;
}

// Halaman debugger interaktif kalau JSON-nya rusak (nunjukin baris yang error)
function cerita_halaman_galat(string $pesan, ?string $teks): void
{
    $api = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false;
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: ' . ($api ? 'application/json' : 'text/html') . '; charset=utf-8');
    }
    if ($api) {
        echo json_encode(
            ['ok' => false, 'error' => 'Cerita (data/story.json) bermasalah: ' . $pesan],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    $p = htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8');
    $t = json_encode($teks ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

    echo <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cerita bermasalah</title>
    <style>
        body {
            margin: 0;
            background: #0b1024;
            color: #e8eeff;
            font: 16px/1.6 system-ui, sans-serif;
            padding: 28px;
        }
        main {
            max-width: 820px;
            margin: auto;
        }
        h1 {
            font-size: 24px;
            margin: 0 0 8px;
        }
        .box {
            background: #151d3b;
            border: 1px solid #2c3a6b;
            border-radius: 12px;
            padding: 16px 18px;
            margin: 14px 0;
        }
        pre {
            margin: 0;
            overflow: auto;
            font: 14px/1.55 Consolas, monospace;
        }
        .ln {
            color: #6f7fb5;
            user-select: none;
        }
        .bad {
            background: #5a2030;
            display: block;
        }
        small {
            color: #9aa8d6;
        }
    </style>
</head>
<body>
<main>
    <h1>Cerita belum bisa dibaca</h1>
    <p>File <b>data/story.json</b> punya kesalahan penulisan: <b>{$p}</b></p>
    <div class="box" id="lokasi"><small>Mencari baris yang salah...</small></div>
    <p><small>Penyebab yang paling sering: lupa koma di antara dua baris, tanda kutip ganda di dalam teks yang tidak ditulis <code>\"</code>, atau kurung <code>{ } [ ]</code> yang tidak berpasangan. Perbaiki lalu muat ulang halaman ini.</small></p>
</main>
<script>
const T = {$t};
const box = document.getElementById('lokasi');

try {
    JSON.parse(T);
    box.textContent = 'Peramban menganggap isi file ini valid; kesalahannya ada pada isi (bukan sintaks).';
} catch (e) {
    let line = 0;
    let col = 0;
    let m;

    if ((m = /line (\\d+) column (\\d+)/.exec(e.message))) {
        line = +m[1];
        col = +m[2];
    } else if ((m = /position (\\d+)/.exec(e.message))) {
        const pre = T.slice(0, +m[1]).split('\\n');
        line = pre.length;
        col = pre[pre.length - 1].length + 1;
    }

    const lines = T.split('\\n');
    const esc = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));

    if (!line) {
        box.innerHTML = '<b>' + esc(e.message) + '</b>';
    } else {
        let h = '<div style="margin-bottom:8px"><b>Baris ' + line + ', kolom ' + col + '</b> (kira-kira)</div><pre>';
        for (let i = Math.max(1, line - 3); i <= Math.min(lines.length, line + 2); i++) {
            h += '<span class="' + (i === line ? 'bad' : '') + '"><span class="ln">' + String(i).padStart(4) + '  </span>' + esc(lines[i - 1]) + '</span>';
        }
        box.innerHTML = h + '</pre><div style="margin-top:8px"><small>Kadang yang salah ada di baris sebelumnya (mis. koma yang kurang di akhir baris itu).</small></div>';
    }
}
</script>
</body>
</html>
HTML;
    exit;
}

// Muat data/story.json dari disk lalu langsung normalisasi strukturnya
function cerita_muat(): array
{
    if (is_file(CERITA_JSON)) {
        $bersih = cerita_bersihkan((string)file_get_contents(CERITA_JSON));
        $data = json_decode($bersih, true, 64);
        if (!is_array($data)) {
            $pesan = (json_last_error() !== JSON_ERROR_NONE)
                ? json_last_error_msg()
                : 'isi file bukan objek JSON';
            cerita_halaman_galat($pesan, $bersih);
        }
        return cerita_normalisasi($data);
    }

    cerita_halaman_galat('file data/story.json tidak ditemukan', null);
    return [];
}

// Buang key berawalan "_" yang cuma dipakai buat catatan writer / draf
function cerita_tanpa_catatan(array $a): array
{
    foreach ($a as $k => $_) {
        if (is_string($k) && $k !== '' && $k[0] === '_') {
            unset($a[$k]);
        }
    }
    return $a;
}

// Validasi hex warna namebox karakter biar CSS nggak berantakan
function cerita_warna($v, string $bawaan): string
{
    if (is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v)) {
        return $v;
    }
    return $bawaan;
}

// Ubah format shorthand script "a(senang): Teks" atau "aku: Teks" jadi objek baris VN
function cerita_baris_teks(string $s, array $karakter): array
{
    if (preg_match('/^\s*([A-Za-z0-9_-]+)(?:\(([A-Za-z0-9_-]+)\))?\s*:\s*(.+)$/su', $s, $m)) {
        foreach ($karakter as $id => $_) {
            if (strcasecmp((string)$id, $m[1]) === 0) {
                $b = [
                    'siapa' => (string)$id,
                    'teks'  => $m[3],
                ];
                if ($m[2] !== '') {
                    $b['ekspresi'] = strtolower($m[2]);
                }
                return $b;
            }
        }
    }
    return ['teks' => $s];
}

// Normalisasi seluruh array baris dalam satu scene (teks biasa, dialog, pilihan)
function cerita_baris($baris, array $karakter): array
{
    $out = [];
    foreach (is_array($baris) ? $baris : [] as $b) {
        if (is_string($b)) {
            $out[] = cerita_baris_teks($b, $karakter);
            continue;
        }
        if (!is_array($b)) {
            continue;
        }

        $b = cerita_tanpa_catatan($b);
        if (isset($b['pilihan']) && is_array($b['pilihan'])) {
            $p = [];
            foreach ($b['pilihan'] as $o) {
                if (is_array($o)) {
                    $p[] = cerita_tanpa_catatan($o);
                }
            }
            $b['pilihan'] = $p;
        }
        $out[] = $b;
    }
    return $out;
}

// Rapihin struktur karakter, daftar chapter, dan seluruh scene biar siap dimakan engine
function cerita_normalisasi(array $d): array
{
    $karakter = [];
    $rawKarakter = is_array($d['karakter'] ?? null) ? $d['karakter'] : [];

    foreach ($rawKarakter as $id => $c) {
        $id = (string)$id;
        if ($id === '' || $id[0] === '_') {
            continue;
        }

        $c = is_array($c) ? $c : [];
        $nama = trim((string)($c['nama'] ?? ''));
        $nama = ($nama !== '') ? $nama : $id;
        $pos  = (string)($c['posisi'] ?? '');

        $inisialRaw = trim((string)($c['inisial'] ?? ''));
        $inisial = mb_strtoupper(mb_substr($inisialRaw !== '' ? $inisialRaw : $nama, 0, 1));

        $karakter[$id] = [
            'nama'      => $nama,
            'inisial'   => $inisial,
            'warna'     => cerita_warna($c['warna'] ?? null, '#9ec5ff'),
            'posisi'    => in_array($pos, ['kiri', 'tengah', 'kanan'], true) ? $pos : 'tengah',
            'deskripsi' => (string)($c['deskripsi'] ?? ''),
        ];
    }

    $adegan = [];
    $rawAdegan = is_array($d['adegan'] ?? null) ? $d['adegan'] : [];

    foreach ($rawAdegan as $sid => $sc) {
        $sid = (string)$sid;
        if ($sid === '' || $sid[0] === '_' || !is_array($sc)) {
            continue;
        }

        $o = [];
        $bab = $sc['bab'] ?? null;

        if (is_array($bab)) {
            $judul = trim((string)($bab['judul'] ?? ''));
            $o['bab'] = ($judul !== '') ? $judul : $sid;
            $info = [];

            foreach (['label', 'splash', 'bgm'] as $k) {
                if (isset($bab[$k]) && is_string($bab[$k])) {
                    $info[$k] = $bab[$k];
                }
            }

            if (isset($bab['durasi'])) {
                $info['durasi'] = max(800, min(10000, (int)$bab['durasi']));
            }

            if (array_key_exists('teks', $bab) && $bab['teks'] === false) {
                $info['teks'] = false;
            }

            if ($info) {
                $o['bab_info'] = $info;
            }
        } elseif (is_string($bab) && trim($bab) !== '') {
            $o['bab'] = trim($bab);
        }

        if (isset($sc['lanjut']) && is_string($sc['lanjut']) && $sc['lanjut'] !== '') {
            $o['lanjut'] = $sc['lanjut'];
        }

        $o['baris'] = cerita_baris($sc['baris'] ?? [], $karakter);
        $adegan[$sid] = $o;
    }

    $mulai = (isset($d['mulai']) && is_string($d['mulai']) && $d['mulai'] !== '')
        ? $d['mulai']
        : (string)(array_key_first($adegan) ?? '');

    $daftar = [];
    if (is_array($d['daftar_bab'] ?? null)) {
        foreach ($d['daftar_bab'] as $nama => $id) {
            if (is_string($id) && isset($adegan[$id])) {
                $daftar[(string)$nama] = $id;
            }
        }
    }

    if (!$daftar) {
        foreach ($adegan as $sid => $sc) {
            if (isset($sc['bab'])) {
                $daftar[$sc['bab']] = (string)$sid;
            }
        }
    }

    if (!$daftar && $mulai !== '') {
        $daftar[$mulai] = $mulai;
    }

    $judulDefault = defined('APP_NAME') ? APP_NAME : 'Visual Novel';
    $judulCerita = (isset($d['judul']) && is_string($d['judul']) && $d['judul'] !== '')
        ? $d['judul']
        : $judulDefault;

    return [
        'judul'      => $judulCerita,
        'mulai'      => $mulai,
        'karakter'   => $karakter,
        'daftar_bab' => $daftar,
        'adegan'     => $adegan,
    ];
}

// Kumpulin semua node tujuan loncat dari sebuah baris (ke, choice branch, cek_afeksi)
function cerita_tujuan_baris(array $b): array
{
    $t = [];
    if (!empty($b['ke']) && is_string($b['ke'])) {
        $t[] = $b['ke'];
    }

    $pilihan = is_array($b['pilihan'] ?? null) ? $b['pilihan'] : [];
    foreach ($pilihan as $o) {
        if (!empty($o['ke']) && is_string($o['ke'])) {
            $t[] = $o['ke'];
        }
    }

    $cekAfeksi = is_array($b['cek_afeksi'] ?? null) ? $b['cek_afeksi'] : [];
    foreach ($cekAfeksi as $v) {
        if (is_string($v) && $v !== '') {
            $t[] = $v;
        }
    }

    return $t;
}

// Linter naskah buat cek broken link, sprite/CG/BGM hilang, dan dead-end route
function cerita_periksa(array $s, array $aset): array
{
    $galat = [];
    $peringatan = [];
    $ending = [];

    $ch = $s['karakter'];
    $sc = $s['adegan'];

    $cgAda = $aset['cg'] ?? [];
    $bgmAda = $aset['bgm'] ?? [];
    $splashAda = $aset['splash'] ?? [];
    $spriteAda = $aset['sprite'] ?? [];

    $jumlahBaris = 0;
    $pakaiBgm = [];
    $pakaiCg = [];
    $pakaiSprite = [];

    if (!$sc) {
        $galat[] = 'Belum ada adegan sama sekali di "adegan".';
    }

    if ($s['mulai'] === '' || !isset($sc[$s['mulai']])) {
        $galat[] = 'Adegan awal "mulai" (' . $s['mulai'] . ') tidak ada di "adegan".';
    }

    if (!$ch) {
        $peringatan[] = 'Belum ada karakter di "karakter" (halaman Afeksi akan kosong).';
    }

    $cekCg = function (string $kunci, string $lokasi, string $jenis) use (&$peringatan, &$pakaiCg, $cgAda) {
        $k = strtolower($kunci);
        $pakaiCg[$k] = true;
        if (!isset($cgAda[$k])) {
            $peringatan[] = "{$lokasi}: {$jenis} \"{$kunci}\" tidak ada file-nya di assets/img/cg/ (layar kosong).";
        }
    };

    foreach ($sc as $sid => $a) {
        if (isset($a['lanjut']) && !isset($sc[$a['lanjut']])) {
            $galat[] = "Adegan \"{$sid}\": \"lanjut\" menuju \"{$a['lanjut']}\" yang tidak ada.";
        }

        $baris = $a['baris'];
        if (!$baris && empty($a['lanjut'])) {
            $peringatan[] = "Adegan \"{$sid}\" kosong dan tidak punya \"lanjut\".";
        }

        if (
            isset($a['bab_info']['splash']) &&
            !isset($splashAda[strtolower($a['bab_info']['splash'])])
        ) {
            $peringatan[] = "Adegan \"{$sid}\": splash \"{$a['bab_info']['splash']}\" tidak ada file-nya di assets/img/splash/ (kartu bab biasa dipakai).";
        }

        if (
            isset($a['bab_info']['bgm']) &&
            !in_array($a['bab_info']['bgm'], ['', 'stop'], true)
        ) {
            $k = strtolower($a['bab_info']['bgm']);
            $pakaiBgm[$k] = true;
            if (!isset($bgmAda[$k])) {
                $peringatan[] = "Adegan \"{$sid}\": bgm \"{$a['bab_info']['bgm']}\" tidak ada file-nya di assets/audio/bgm/.";
            }
        }

        foreach ($baris as $i => $b) {
            $jumlahBaris++;
            $lok = "Adegan \"{$sid}\" baris " . ($i + 1);

            foreach (cerita_tujuan_baris($b) as $t) {
                if (!isset($sc[$t])) {
                    $galat[] = "{$lok}: menuju adegan \"{$t}\" yang tidak ada.";
                }
            }

            if (!empty($b['siapa']) && !isset($ch[$b['siapa']])) {
                $galat[] = "{$lok}: karakter \"{$b['siapa']}\" belum didaftarkan di \"karakter\".";
            }

            $tampil = is_array($b['tampil'] ?? null) ? $b['tampil'] : [];
            foreach ($tampil as $id => $ex) {
                if (!isset($ch[$id])) {
                    $galat[] = "{$lok}: \"tampil\" memakai karakter \"{$id}\" yang belum didaftarkan.";
                    continue;
                }
                if ($ex) {
                    $pakaiSprite[$id][strtolower((string)$ex)] = true;
                }
            }

            if (
                !empty($b['siapa']) &&
                !empty($b['ekspresi']) &&
                isset($ch[$b['siapa']])
            ) {
                $pakaiSprite[$b['siapa']][strtolower((string)$b['ekspresi'])] = true;
            }

            if (array_key_exists('posisi', $b)) {
                if (is_string($b['posisi'])) {
                    if (empty($b['siapa'])) {
                        $peringatan[] = "{$lok}: \"posisi\" teks butuh \"siapa\" (atau pakai objek {\"a\": \"kanan\"}).";
                    }
                    if (!in_array(strtolower($b['posisi']), ['kiri', 'tengah', 'kanan'], true)) {
                        $peringatan[] = "{$lok}: posisi \"{$b['posisi']}\" tidak valid (pakai kiri, tengah, atau kanan).";
                    }
                } elseif (is_array($b['posisi'])) {
                    foreach ($b['posisi'] as $id => $p) {
                        if (!isset($ch[$id])) {
                            $galat[] = "{$lok}: \"posisi\" memakai karakter \"{$id}\" yang belum didaftarkan.";
                            continue;
                        }
                        if ($p !== null && (!is_string($p) || !in_array(strtolower($p), ['kiri', 'tengah', 'kanan'], true))) {
                            $peringatan[] = "{$lok}: posisi karakter \"{$id}\" tidak valid (pakai kiri, tengah, kanan, atau null).";
                        }
                    }
                } elseif ($b['posisi'] !== null) {
                    $peringatan[] = "{$lok}: format \"posisi\" harus teks atau objek {\"id\": \"posisi\"}.";
                }
            }

            $afeksi = is_array($b['afeksi'] ?? null) ? $b['afeksi'] : [];
            foreach ($afeksi as $id => $_) {
                if (!isset($ch[$id])) {
                    $galat[] = "{$lok}: \"afeksi\" memakai karakter \"{$id}\" yang belum didaftarkan.";
                }
            }

            if (isset($b['pilihan'])) {
                if (!$b['pilihan']) {
                    $galat[] = "{$lok}: \"pilihan\" kosong.";
                }
                foreach ($b['pilihan'] as $j => $o) {
                    $lp = "{$lok} pilihan " . ($j + 1);
                    if (!isset($o['teks']) || trim((string)$o['teks']) === '') {
                        $galat[] = "{$lp}: tidak punya \"teks\".";
                    }
                    if (empty($o['ke'])) {
                        $peringatan[] = "{$lp}: tidak punya \"ke\" (cerita lanjut ke baris berikutnya).";
                    }
                    $pilihanAfeksi = is_array($o['afeksi'] ?? null) ? $o['afeksi'] : [];
                    foreach ($pilihanAfeksi as $id => $_) {
                        if (!isset($ch[$id])) {
                            $galat[] = "{$lp}: \"afeksi\" memakai karakter \"{$id}\" yang belum didaftarkan.";
                        }
                    }
                }
            }

            if (isset($b['cek_afeksi']) && is_array($b['cek_afeksi'])) {
                foreach ($b['cek_afeksi'] as $id => $_) {
                    if ($id !== 'default' && !isset($ch[$id])) {
                        $galat[] = "{$lok}: \"cek_afeksi\" memakai karakter \"{$id}\" yang belum didaftarkan.";
                    }
                }
                if (empty($b['cek_afeksi']['default'])) {
                    $peringatan[] = "{$lok}: \"cek_afeksi\" tanpa \"default\" (dipakai kalau semua afeksi masih 0).";
                }
            }

            if (isset($b['akhir'])) {
                $ending[] = (string)$b['akhir'] . " (adegan \"{$sid}\")";
            }

            if (isset($b['bg']) && is_string($b['bg']) && $b['bg'] !== '') {
                $cekCg($b['bg'], $lok, 'latar "bg"');
            }

            if (isset($b['cg']) && is_string($b['cg']) && $b['cg'] !== '') {
                $cekCg($b['cg'], $lok, 'CG "cg"');
            }

            if (
                isset($b['bgm']) &&
                is_string($b['bgm']) &&
                !in_array($b['bgm'], ['', 'stop'], true)
            ) {
                $k = strtolower($b['bgm']);
                $pakaiBgm[$k] = true;
                if (!isset($bgmAda[$k])) {
                    $peringatan[] = "{$lok}: bgm \"{$b['bgm']}\" tidak ada file-nya di assets/audio/bgm/ (musik berhenti).";
                }
            }
        }

        $akhir = $baris ? end($baris) : [];
        $terminal = isset($akhir['akhir'])
            || isset($akhir['ke'])
            || isset($akhir['cek_afeksi'])
            || isset($akhir['pilihan']);

        if ($baris && !$terminal && empty($a['lanjut'])) {
            $peringatan[] = "Adegan \"{$sid}\" berakhir tanpa \"lanjut\" atau \"akhir\": game akan menampilkan layar \"Tamat\" di sini.";
        }
    }

    if (isset($sc[$s['mulai']])) {
        $lihat = [$s['mulai'] => true];
        $antre = [$s['mulai']];

        while ($antre) {
            $id = array_shift($antre);
            $nx = [];

            if (!empty($sc[$id]['lanjut'])) {
                $nx[] = $sc[$id]['lanjut'];
            }

            foreach ($sc[$id]['baris'] as $b) {
                $nx = array_merge($nx, cerita_tujuan_baris($b));
            }

            foreach ($nx as $t) {
                if (isset($sc[$t]) && !isset($lihat[$t])) {
                    $lihat[$t] = true;
                    $antre[] = $t;
                }
            }
        }

        foreach ($sc as $sid => $_) {
            if (!isset($lihat[$sid]) && !in_array((string)$sid, $s['daftar_bab'], true)) {
                $peringatan[] = "Adegan \"{$sid}\" tidak pernah dicapai dari adegan awal (tidak ada \"ke\", \"lanjut\", atau pilihan yang menujunya).";
            }
        }
    }

    if (!$ending) {
        $peringatan[] = 'Belum ada baris "akhir" (ending) sama sekali.';
    }

    $spriteInfo = [];
    foreach ($pakaiSprite as $id => $exs) {
        $peta = $spriteAda[strtolower((string)$id)] ?? [];
        $hilang = [];

        foreach (array_keys($exs) as $ex) {
            if (!isset($peta[$ex]) && !isset($peta['_'])) {
                $hilang[] = $ex;
            }
        }

        $listPakai = implode(', ', array_keys($exs));
        $keterangan = $hilang
            ? '; belum ada file untuk ' . implode(', ', $hilang) . ' (karakter tidak tampil).'
            : '; semua punya file atau a.png.';

        $spriteInfo[] = "Karakter \"{$id}\": dipakai ekspresi {$listPakai}{$keterangan}";
    }

    return [
        'galat'      => $galat,
        'peringatan' => $peringatan,
        'ending'     => $ending,
        'sprite'     => $spriteInfo,
        'ringkas'    => [
            'Adegan'           => count($sc),
            'Baris'            => $jumlahBaris,
            'Karakter'         => count($ch),
            'Ending'           => count($ending),
            'Latar/CG dipakai' => count($pakaiCg),
            'BGM dipakai'      => count($pakaiBgm),
        ],
    ];
}
