<?php
// Pemindai aset VN otomatis (tachie/sprite, CG, BGM, dan splash chapter)

// Scan isi folder aset pakai regex dan ambil timestamp buat cache-busting
function aset_pindai(string $dir, string $pola): array
{
    $abs = __DIR__ . '/../' . $dir;
    $out = [];
    if (!is_dir($abs)) {
        return $out;
    }

    $files = scandir($abs) ?: [];
    sort($files);

    foreach ($files as $f) {
        if (!preg_match($pola, $f, $m)) {
            continue;
        }
        $out[] = [$m, $dir . '/' . $f, (int)@filemtime($abs . '/' . $f)];
    }

    return $out;
}

// Kumpulin manifest semua aset yang siap dipanggil dari story.json
function aset_manifest(): array
{
    $ext = 'png|webp|gif|jpe?g';
    $sprite = [];
    $cg     = [];
    $bgm    = [];
    $splash = [];

    foreach (aset_pindai('assets/img/splash', "/^([a-z0-9_-]+)\\.($ext)$/i") as [$m, $path, $t]) {
        $k = strtolower($m[1]);
        if (!isset($splash[$k])) {
            $splash[$k] = url($path) . '?v=' . $t;
        }
    }

    foreach (aset_pindai('assets/img/sprite', "/^([a-z0-9-]+)(?:_([a-z0-9-]+))?\\.($ext)$/i") as [$m, $path, $t]) {
        $id = strtolower($m[1]);
        $ex = ($m[2] ?? '') !== '' ? strtolower($m[2]) : '_';
        if (!isset($sprite[$id][$ex])) {
            $sprite[$id][$ex] = url($path) . '?v=' . $t;
        }
    }

    foreach (aset_pindai('assets/img/cg', "/^([a-z0-9_-]+)\\.($ext)$/i") as [$m, $path, $t]) {
        $k = strtolower($m[1]);
        if (!isset($cg[$k])) {
            $cg[$k] = url($path) . '?v=' . $t;
        }
    }

    foreach (aset_pindai('assets/audio/bgm', '/^([a-z0-9_-]+)\.(mp3|ogg|wav|m4a)$/i') as [$m, $path, $t]) {
        $k = strtolower($m[1]);
        if (!isset($bgm[$k])) {
            $bgm[$k] = url($path) . '?v=' . $t;
        }
    }

    return [
        'sprite' => $sprite,
        'cg'     => $cg,
        'bgm'    => $bgm,
        'splash' => $splash,
    ];
}
