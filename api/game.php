<?php
// Endpoint JSON in-game buat auto-sync afeksi, save/load slot, dan ganti preset config

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Helper kirim respons JSON standar ke engine JS
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'error' => 'Sesi habis, silakan login lagi.'], 401);
}

if (!is_post()) {
    json_out(['ok' => false, 'error' => 'Metode harus POST.'], 405);
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    json_out(['ok' => false, 'error' => 'Token tidak valid. Muat ulang halaman.'], 419);
}

$uid = (int)$user['id'];
$in  = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_out(['ok' => false, 'error' => 'Data tidak valid.'], 400);
}

$aksi = (string)($in['aksi'] ?? '');

// Sanitasi state snapshot dari browser (afeksi, flags, bg, cg, bgm, sprite, backlog) biar aman sebelum masuk DB
function bersihkan_snapshot($s): array
{
    $s = is_array($s) ? $s : [];
    $chars = story_karakter();

    $afeksi = [];
    foreach ($chars as $id => $_) {
        $afeksi[$id] = clamp_int($s['afeksi'][$id] ?? 0, 0, 100);
    }

    $flags = [];
    if (is_array($s['flags'] ?? null)) {
        foreach (array_slice($s['flags'], 0, 100, true) as $k => $v) {
            if (is_scalar($v)) {
                $flags[mb_substr((string)$k, 0, 60)] = $v;
            }
        }
    }

    $tampil = [];
    if (is_array($s['chars'] ?? null)) {
        foreach ($s['chars'] as $id => $ex) {
            if (isset($chars[$id]) && is_string($ex)) {
                $tampil[$id] = mb_substr($ex, 0, 20);
            }
        }
    }

    $pos = [];
    if (is_array($s['pos'] ?? null)) {
        foreach ($s['pos'] as $id => $p) {
            if (isset($chars[$id]) && is_string($p) && in_array($p, ['kiri', 'tengah', 'kanan'], true)) {
                $pos[$id] = $p;
            }
        }
    }

    $log = [];
    if (is_array($s['log'] ?? null)) {
        foreach (array_slice($s['log'], -40) as $l) {
            if (is_array($l)) {
                $log[] = [
                    's' => mb_substr((string)($l['s'] ?? ''), 0, 60),
                    't' => mb_substr((string)($l['t'] ?? ''), 0, 600),
                ];
            }
        }
    }

    $bgmValid = (
        isset($s['bgm']) &&
        is_string($s['bgm']) &&
        preg_match('/^[A-Za-z0-9_-]{1,40}$/', $s['bgm'])
    ) ? $s['bgm'] : null;

    return [
        'bab'    => isset($s['bab']) && is_string($s['bab']) ? mb_substr(trim($s['bab']), 0, 100) : '',
        'afeksi' => $afeksi,
        'flags'  => (object)$flags,
        'bg'     => isset($s['bg']) && is_string($s['bg']) ? mb_substr($s['bg'], 0, 40) : null,
        'cg'     => isset($s['cg']) && is_string($s['cg']) ? mb_substr($s['cg'], 0, 40) : null,
        'bgm'    => $bgmValid,
        'chars'  => (object)$tampil,
        'pos'    => (object)$pos,
        'log'    => $log,
    ];
}

try {
    if ($aksi === 'afeksi') {
        $map = is_array($in['afeksi'] ?? null) ? $in['afeksi'] : [];
        afeksi_simpan_map($uid, $map);
        json_out(['ok' => true]);
    }

    if ($aksi === 'daftar_save') {
        $rows = all(
            'SELECT id, label, bab_judul, adegan, baris, updated_at FROM savedata WHERE user_id = ? ORDER BY updated_at DESC, id DESC',
            [$uid]
        );
        foreach ($rows as &$r) {
            $r['waktu'] = waktu_relatif($r['updated_at']);
        }
        unset($r);
        json_out(['ok' => true, 'saves' => $rows]);
    }

    if ($aksi === 'simpan') {
        $adegan = (string)($in['adegan'] ?? '');
        if (!isset(story()['adegan'][$adegan])) {
            json_out(['ok' => false, 'error' => 'Adegan tidak dikenal.'], 422);
        }

        $baris  = max(0, (int)($in['baris'] ?? 0));
        $label  = mb_substr(trim((string)($in['label'] ?? '')), 0, 60);
        $bersih = bersihkan_snapshot($in['snapshot'] ?? []);
        $snap   = json_encode($bersih, JSON_UNESCAPED_UNICODE);
        $judul  = ($bersih['bab'] !== '') ? $bersih['bab'] : story_judul_adegan($adegan);
        $id     = (int)($in['id'] ?? 0);

        if ($id) {
            $row = one('SELECT id, label FROM savedata WHERE id = ? AND user_id = ?', [$id, $uid]);
            if (!$row) {
                json_out(['ok' => false, 'error' => 'Slot tidak ditemukan.'], 404);
            }
            $label = ($label !== '') ? $label : $row['label'];
            q(
                'UPDATE savedata SET label = ?, adegan = ?, baris = ?, bab_judul = ?, snapshot = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                [$label, $adegan, $baris, $judul, $snap, now(), $id, $uid]
            );
        } else {
            if ((int)val('SELECT COUNT(*) FROM savedata WHERE user_id = ?', [$uid]) >= 50) {
                json_out(['ok' => false, 'error' => 'Savedata sudah penuh (maks. 50). Hapus sebagian dulu.'], 422);
            }
            $label = ($label !== '') ? $label : 'Save ' . date('d M H:i');
            q(
                'INSERT INTO savedata (user_id, label, adegan, baris, bab_judul, snapshot, catatan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?)',
                [$uid, $label, $adegan, $baris, $judul, $snap, now(), now()]
            );
            $id = (int)db()->lastInsertId();
        }
        json_out(['ok' => true, 'id' => $id, 'label' => $label]);
    }

    if ($aksi === 'preset') {
        $id  = (int)($in['id'] ?? 0);
        $row = one('SELECT * FROM konfigurasi WHERE id = ? AND user_id = ?', [$id, $uid]);
        if (!$row) {
            json_out(['ok' => false, 'error' => 'Preset tidak ditemukan.'], 404);
        }
        q('UPDATE konfigurasi SET aktif = 0 WHERE user_id = ?', [$uid]);
        q('UPDATE konfigurasi SET aktif = 1 WHERE id = ? AND user_id = ?', [$id, $uid]);
        json_out(['ok' => true, 'cfg' => $row]);
    }

    json_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
} catch (Throwable $ex) {
    json_out(['ok' => false, 'error' => 'Kesalahan server.'], 500);
}
