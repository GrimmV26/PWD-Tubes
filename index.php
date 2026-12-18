<?php
// Title screen / Beranda utama VN (Continue, New Game, Config, plus key visual heroine)
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

// Handler cepat buat ganti nama MC (Main Character) dari topbar
if (is_post() && post('aksi') === 'ganti_nama') {
    csrf_verify();
    $nama = post('nama');
    $back = post('back', 'index.php');
    $allowedBack = ['index.php', 'crud/savedata.php', 'crud/afeksi.php', 'crud/konfigurasi.php', 'vn/cek-cerita.php'];
    $target = in_array($back, $allowedBack, true) ? $back : 'index.php';

    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        flash('error', 'Nama protagonis harus 2-50 karakter.');
    } else {
        q('UPDATE users SET nama_tampilan = ? WHERE id = ?', [$nama, $uid]);
        flash('success', 'Nama protagonis diubah menjadi "' . $nama . '"!');
    }
    redirect($target);
}

// Ambil save slot terbaru buat tombol "Lanjutkan" & cek apakah afeksi masih 0
$terakhir   = one('SELECT * FROM savedata WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1', [$uid]);
$afeksi     = afeksi_map($uid);
$chars      = story_karakter();
$adaProgres = array_sum($afeksi) > 0;

$cfgMenu     = config_aktif($uid);
$judul      = 'Beranda';
$halaman    = 'beranda';
$wrap_class = 'wrap-menu';
$head_js    = ['assets/js/cg.js', 'assets/js/sprite.js', 'assets/js/bgm.js', 'assets/js/menu.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="menu-omori">
    <div class="menu-side">
        <h1 class="title"><?= e(APP_NAME) ?></h1>

        <div>
            <div class="menu-stack">
                <sakuga-button data-href="<?= e(url('vn/play.php?lanjut=1')) ?>" <?= $terakhir ? '' : 'disabled' ?>>Lanjutkan</sakuga-button>
                <sakuga-button
                    data-href="<?= e(url('vn/play.php?baru=1')) ?>"
                    <?= $adaProgres ? 'data-confirm="Mulai cerita baru? Nilai afeksimu akan direset ke 0 (savedata tidak dihapus)."' : '' ?>>Mulai Baru</sakuga-button>
                <sakuga-button data-href="<?= e(url('crud/konfigurasi.php')) ?>">Konfigurasi</sakuga-button>
            </div>
            <p class="menu-note muted small">
                <?php if ($terakhir): ?>
                    Savedata terakhir: <?= e($terakhir['label']) ?> · <?= e($terakhir['bab_judul']) ?> · <?= e(waktu_relatif($terakhir['updated_at'])) ?>
                <?php else: ?>
                    Belum ada savedata. Mulai cerita lalu simpan dari dalam permainan.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="menu-art" id="menu-art" aria-hidden="true"
         data-chars="<?= e(json_encode($chars, JSON_UNESCAPED_UNICODE)) ?>"
         data-aset="<?= e(json_encode(aset_manifest(), JSON_UNESCAPED_UNICODE)) ?>"
         data-volume="<?= (int)($cfgMenu['volume'] ?? 50) ?>"></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
