<?php
// Tool writer/dev buat ngecek kesehatan naskah story.json (cek dead-end, typo scene ID, & aset hilang)

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$story = story();
$aset  = aset_manifest();
$hasil = cerita_periksa($story, $aset);

$judul   = 'Cek Cerita';
$layout  = 'app';
$halaman = '';
require __DIR__ . '/../includes/header.php';

$nGalat = count($hasil['galat']);
$nPeringatan = count($hasil['peringatan']);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Alat penulis</p>
        <h1 class="title small">Cek Cerita</h1>
        <p class="muted">Membaca <b>data/story.json</b> dan mencari yang akan bermasalah saat dimainkan. Perbaiki lalu muat ulang halaman ini.</p>
    </div>
</div>

<?php if ($nGalat === 0): ?>
    <div class="alert alert-info" role="status">
        Tidak ada kesalahan yang menghentikan permainan<?= $nPeringatan ? ", tapi ada $nPeringatan peringatan di bawah" : '. Cerita siap dimainkan' ?>.
    </div>
<?php else: ?>
    <div class="alert alert-error" role="alert">
        <?= $nGalat ?> kesalahan harus diperbaiki dulu.
    </div>
<?php endif; ?>

<section class="glass card" style="margin-bottom: 18px">
    <h2 class="card-title">Ringkasan</h2>
    <div class="chips">
        <?php foreach ($hasil['ringkas'] as $k => $v): ?>
            <span class="chip plain"><?= e($k) ?> <b><?= (int)$v ?></b></span>
        <?php endforeach; ?>
        <span class="chip plain">File sprite <b><?= array_sum(array_map('count', $aset['sprite'])) ?></b></span>
        <span class="chip plain">File CG/latar <b><?= count($aset['cg']) ?></b></span>
        <span class="chip plain">File BGM <b><?= count($aset['bgm']) ?></b></span>
        <span class="chip plain">File splash <b><?= count($aset['splash']) ?></b></span>
    </div>
</section>

<?php if ($hasil['galat']): ?>
    <section class="glass card" style="margin-bottom: 18px">
        <h2 class="card-title">Kesalahan</h2>
        <ul>
            <?php foreach ($hasil['galat'] as $g): ?>
                <li><?= e($g) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($hasil['peringatan']): ?>
    <section class="glass card" style="margin-bottom: 18px">
        <h2 class="card-title">Peringatan</h2>
        <p class="muted small">Tidak menghentikan permainan, tapi mungkin bukan yang kamu maksud (mis. file gambar/musik belum ditaruh).</p>
        <ul>
            <?php foreach ($hasil['peringatan'] as $p): ?>
                <li><?= e($p) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="glass card" style="margin-bottom: 18px">
    <h2 class="card-title">Ending</h2>
    <?php if ($hasil['ending']): ?>
        <ul>
            <?php foreach ($hasil['ending'] as $en): ?>
                <li><?= e($en) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="muted">Belum ada.</p>
    <?php endif; ?>
</section>

<?php if ($hasil['sprite']): ?>
    <section class="glass card" style="margin-bottom: 18px">
        <h2 class="card-title">Sprite yang dipakai</h2>
        <ul>
            <?php foreach ($hasil['sprite'] as $sp): ?>
                <li><?= e($sp) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="glass card" style="margin-bottom: 18px">
    <h2 class="card-title">Daftar adegan</h2>
    <div style="overflow: auto">
        <table style="width: 100%; border-collapse: collapse; font-size: 14.5px">
            <thead>
                <tr style="text-align: left; color: var(--muted)">
                    <th style="padding: 6px 10px 6px 0">Id adegan</th>
                    <th style="padding: 6px 10px">Judul bab</th>
                    <th style="padding: 6px 10px">Baris</th>
                    <th style="padding: 6px 10px">Lanjut ke</th>
                    <th style="padding: 6px 0 6px 10px">Splash / musik bab</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($story['adegan'] as $sid => $a):
                $bi = $a['bab_info'] ?? [];
                $extra = [];
                if (isset($bi['splash'])) {
                    $extra[] = 'splash: ' . $bi['splash'];
                }
                if (isset($bi['bgm'])) {
                    $extra[] = 'bgm: ' . $bi['bgm'];
                }
            ?>
                <tr style="border-top: 1px solid var(--line)">
                    <td style="padding: 6px 10px 6px 0">
                        <code><?= e((string)$sid) ?></code><?= (string)$sid === $story['mulai'] ? ' <span class="badge badge-on">awal</span>' : '' ?>
                    </td>
                    <td style="padding: 6px 10px">
                        <?= e($a['bab'] ?? '') ?>
                    </td>
                    <td style="padding: 6px 10px">
                        <?= count($a['baris']) ?>
                    </td>
                    <td style="padding: 6px 10px">
                        <?= isset($a['lanjut']) ? '<code>' . e($a['lanjut']) . '</code>' : '' ?>
                    </td>
                    <td style="padding: 6px 0 6px 10px">
                        <?= e(implode(', ', $extra)) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
