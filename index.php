<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

$jumlahSave = (int)val('SELECT COUNT(*) FROM savedata WHERE user_id = ?', [$uid]);
$terakhir   = one('SELECT * FROM savedata WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1', [$uid]);
$afeksi     = afeksi_map($uid);
$chars      = story_karakter();
$cfg        = config_aktif($uid);
$adaProgres = array_sum($afeksi) > 0;

$judul   = 'Beranda';
$halaman = 'beranda';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-main">
        <p class="eyebrow"><?= e(APP_TAGLINE) ?></p>
        <h1 class="title"><?= e(APP_NAME) ?></h1>
        <p class="lead">Selamat datang, <strong><?= e($user['nama_tampilan']) ?></strong>.<br>Salju sudah mulai turun. Siap melanjutkan ceritanya?</p>

        <div class="menu-stack">
            <sakuga-button
                data-href="<?= e(url('play.php?baru=1')) ?>"
                <?= $adaProgres ? 'data-confirm="Mulai cerita baru? Nilai afeksimu akan direset ke 0 (savedata tidak dihapus)."' : '' ?>>Mulai Baru</sakuga-button>
            <sakuga-button data-href="<?= e(url('play.php?lanjut=1')) ?>" <?= $terakhir ? '' : 'disabled' ?>>Lanjutkan</sakuga-button>
            <div class="menu-row">
                <sakuga-button variant="secondary" data-href="<?= e(url('savedata.php')) ?>">Savedata</sakuga-button>
                <sakuga-button variant="secondary" data-href="<?= e(url('afeksi.php')) ?>">Afeksi</sakuga-button>
                <sakuga-button variant="secondary" data-href="<?= e(url('konfigurasi.php')) ?>">Konfigurasi</sakuga-button>
            </div>
        </div>
    </div>

    <aside class="hero-side">
        <div class="glass panel">
            <h2 class="panel-title">Savedata terakhir</h2>
            <?php if ($terakhir): ?>
                <p class="big"><?= e($terakhir['label']) ?></p>
                <p class="muted"><?= e($terakhir['bab_judul']) ?> · <?= e(waktu_relatif($terakhir['updated_at'])) ?></p>
            <?php else: ?>
                <p class="muted">Belum ada savedata. Mulai cerita lalu simpan dari dalam permainan.</p>
            <?php endif; ?>
            <p class="muted small"><?= $jumlahSave ?> slot tersimpan</p>
        </div>

        <div class="glass panel">
            <h2 class="panel-title">Kedekatan</h2>
            <?php foreach ($chars as $id => $c): $n = $afeksi[$id]; ?>
                <div class="mini-bar" style="--c:<?= e($c['warna']) ?>">
                    <div class="mini-bar-top"><span><?= e($c['nama']) ?></span><span class="muted"><?= e(tingkat_afeksi($n)) ?> · <?= $n ?></span></div>
                    <div class="bar"><i style="width:<?= $n ?>%"></i></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="glass panel">
            <h2 class="panel-title">Konfigurasi aktif</h2>
            <p class="big"><?= e($cfg['nama']) ?></p>
            <p class="muted"><?= e(TEMA_LIST[$cfg['tema']] ?? 'Malam Salju') ?> · teks <?= (int)$cfg['kecepatan_teks'] ?> ms/huruf · volume <?= (int)$cfg['volume'] ?>%</p>
        </div>
    </aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
