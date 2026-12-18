<?php
// Kerangka header global (topbar menu, tema visual, efek salju, dan flash toast)
$layout  = $layout ?? 'app';
$halaman = $halaman ?? '';
$head_js = $head_js ?? [];
$wrap_class = $wrap_class ?? '';
$user    = $user ?? current_user();
$cfg     = $user ? config_aktif((int)$user['id']) : null;
$tema    = ($cfg && isset(TEMA_LIST[$cfg['tema']])) ? $cfg['tema'] : 'fajar';
$salju   = $cfg ? (int)$cfg['salju'] : 1;
$judulTab = !empty($judul) ? $judul . ' · ' . APP_NAME : APP_NAME;

$__alerts = [];
$__toasts = [];
foreach (flash_pull() as $f) {
    if ($f['type'] === 'success') $__toasts[] = $f['msg'];
    else $__alerts[] = $f;
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulTab) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Ctext y='26' font-size='26'%3E%E2%9D%84%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<script defer src="<?= e(url('assets/js/sakuga/button.js')) ?>"></script>
<script defer src="<?= e(url('assets/js/sakuga/toast.js')) ?>"></script>
<script defer src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach ($head_js as $js): ?>
<script defer src="<?= e(url($js)) ?>"></script>
<?php endforeach; ?>
</head>
<body class="layout-<?= e($layout) ?>" data-tema="<?= e($tema) ?>" data-salju="<?= $salju ?>" data-base="<?= e(BASE_URL) ?>">
<?php if ($layout !== 'game'): ?>
<div class="sky" aria-hidden="true"><i class="moon"></i></div>
<canvas id="snow" aria-hidden="true"></canvas>
<?php endif; ?>

<?php
// Topbar navigasi utama (cuma tampil di mode aplikasi/menu, disembunyiin pas lagi in-game)
if ($layout === 'app' && $user): ?>
<header class="topbar">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><g stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"><path d="M12 2v20M3.3 7l17.4 10M3.3 17L20.7 7"/><path d="M9.5 3.8L12 6.3l2.5-2.5M9.5 20.2L12 17.7l2.5 2.5"/></g></svg>
        <span><?= e(APP_NAME) ?></span>
    </a>
    <nav class="nav" aria-label="Menu utama">
        <?php
        $items = [
            'beranda'     => ['index.php', 'Beranda'],
            'savedata'    => ['crud/savedata.php', 'Savedata'],
            'afeksi'      => ['crud/afeksi.php', 'Afeksi'],
            'konfigurasi' => ['crud/konfigurasi.php', 'Konfigurasi'],
        ];
        foreach ($items as $key => $it): ?>
            <a href="<?= e(url($it[0])) ?>"<?= $halaman === $key ? ' class="on" aria-current="page"' : '' ?>><?= e($it[1]) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="who">
        <button type="button" class="who-edit" id="btn-nama" title="Ganti nama protagonis">Ganti nama</button>
        <span><?= e($user['nama_tampilan']) ?></span>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="linklike">Keluar</button>
        </form>
    </div>
</header>
<?php endif; ?>

<?php if ($layout !== 'game'): ?>
<main class="wrap<?= $layout === 'auth' ? ' wrap-auth' : '' ?><?= $wrap_class !== '' ? ' ' . e($wrap_class) : '' ?>">
<?php foreach ($__alerts as $a): ?>
    <div class="alert alert-<?= e($a['type']) ?>" role="alert"><?= e($a['msg']) ?></div>
<?php endforeach; ?>
<?php endif; ?>
