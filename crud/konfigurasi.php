<?php
// Modul CRUD Config Preset (atur text speed, auto-read delay, font, volume BGM, tema, & efek salju)
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

const MAKS_PRESET = 12;

$errors = [];
$form   = config_defaults() + ['id' => 0];
$form['nama']  = '';
$form['aktif'] = 0;

// Ambil input form preset sambil clamp angka slider biar tetep di batas aman
function baca_form(): array
{
    return [
        'id'             => (int)post('id'),
        'nama'           => post('nama'),
        'kecepatan_teks' => clamp_int(post('kecepatan_teks', '30'), 0, 100),
        'auto_delay'     => clamp_int(post('auto_delay', '2500'), 500, 8000),
        'ukuran_font'    => clamp_int(post('ukuran_font', '20'), 14, 30),
        'volume'         => clamp_int(post('volume', '50'), 0, 100),
        'tema'           => post('tema', 'fajar'),
        'salju'          => isset($_POST['salju']) ? 1 : 0,
    ];
}

// Validasi nama preset & pilihan tema warna
function validasi_config(array $f): array
{
    $err = [];
    if ($f['nama'] === '' || mb_strlen($f['nama']) > 40) {
        $err[] = 'Nama preset wajib diisi (maksimal 40 karakter).';
    }
    if (!isset(TEMA_LIST[$f['tema']])) {
        $err[] = 'Tema tidak valid.';
    }
    return $err;
}

// Proses tambah, edit, aktifkan preset, atau hapus (minimal wajib nyisain 1 preset aktif)
if (is_post()) {
    csrf_verify();
    $aksi = post('aksi');

    if ($aksi === 'tambah') {
        $form   = baca_form();
        $errors = validasi_config($form);
        if ((int)val('SELECT COUNT(*) FROM konfigurasi WHERE user_id = ?', [$uid]) >= MAKS_PRESET) {
            $errors[] = 'Jumlah preset sudah mencapai batas ' . MAKS_PRESET . '.';
        }
        if (!$errors) {
            $adaAktif = (int)val('SELECT COUNT(*) FROM konfigurasi WHERE user_id = ? AND aktif = 1', [$uid]) > 0;
            q(
                'INSERT INTO konfigurasi (user_id, nama, kecepatan_teks, auto_delay, ukuran_font, volume, tema, salju, aktif, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $uid,
                    $form['nama'],
                    $form['kecepatan_teks'],
                    $form['auto_delay'],
                    $form['ukuran_font'],
                    $form['volume'],
                    $form['tema'],
                    $form['salju'],
                    $adaAktif ? 0 : 1,
                    now(),
                ]
            );
            flash('success', 'Preset dibuat!');
            redirect('crud/konfigurasi.php');
        }
    } elseif ($aksi === 'ubah') {
        $form = baca_form();
        $row  = one('SELECT * FROM konfigurasi WHERE id = ? AND user_id = ?', [$form['id'], $uid]);
        if (!$row) {
            flash('error', 'Preset tidak ditemukan.');
            redirect('crud/konfigurasi.php');
        }
        $errors = validasi_config($form);
        if (!$errors) {
            q(
                'UPDATE konfigurasi SET nama = ?, kecepatan_teks = ?, auto_delay = ?, ukuran_font = ?, volume = ?, tema = ?, salju = ?, updated_at = ?
                 WHERE id = ? AND user_id = ?',
                [
                    $form['nama'],
                    $form['kecepatan_teks'],
                    $form['auto_delay'],
                    $form['ukuran_font'],
                    $form['volume'],
                    $form['tema'],
                    $form['salju'],
                    now(),
                    $row['id'],
                    $uid,
                ]
            );
            flash('success', 'Preset diperbarui!');
            redirect('crud/konfigurasi.php');
        }
    } elseif ($aksi === 'aktifkan') {
        $row = one('SELECT id, nama FROM konfigurasi WHERE id = ? AND user_id = ?', [(int)post('id'), $uid]);
        if ($row) {
            q('UPDATE konfigurasi SET aktif = 0 WHERE user_id = ?', [$uid]);
            q('UPDATE konfigurasi SET aktif = 1 WHERE id = ? AND user_id = ?', [$row['id'], $uid]);
            flash('success', 'Preset "' . $row['nama'] . '" diaktifkan.');
        } else {
            flash('error', 'Preset tidak ditemukan.');
        }
        redirect('crud/konfigurasi.php');
    } elseif ($aksi === 'hapus') {
        $id  = (int)post('id');
        $row = one('SELECT * FROM konfigurasi WHERE id = ? AND user_id = ?', [$id, $uid]);
        if (!$row) {
            flash('error', 'Preset tidak ditemukan.');
        } elseif ((int)val('SELECT COUNT(*) FROM konfigurasi WHERE user_id = ?', [$uid]) <= 1) {
            flash('error', 'Minimal harus ada satu preset.');
        } else {
            q('DELETE FROM konfigurasi WHERE id = ? AND user_id = ?', [$id, $uid]);
            if ((int)$row['aktif'] === 1) {
                $lain = val('SELECT id FROM konfigurasi WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
                q('UPDATE konfigurasi SET aktif = 1 WHERE id = ?', [$lain]);
            }
            flash('success', 'Preset dihapus.');
        }
        redirect('crud/konfigurasi.php');
    }
} elseif (isset($_GET['ubah'])) {
    $row = one('SELECT * FROM konfigurasi WHERE id = ? AND user_id = ?', [(int)$_GET['ubah'], $uid]);
    if ($row) {
        $form = $row;
    }
}

$mode    = $form['id'] ? 'ubah' : 'tambah';
$presets = all('SELECT * FROM konfigurasi WHERE user_id = ? ORDER BY aktif DESC, id', [$uid]);

$judul   = 'Konfigurasi';
$halaman = 'konfigurasi';
$head_js = ['assets/js/sakuga/slider.js', 'assets/js/konfigurasi.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="h1">Konfigurasi</h1>
        <p class="muted">Simpan beberapa preset (kecepatan teks, ukuran huruf, volume, tema) lalu aktifkan yang kamu suka.</p>
    </div>
</div>

<div class="split">
    <section class="glass card form-card">
        <h2 class="card-title"><?= $mode === 'ubah' ? 'Ubah preset' : 'Buat preset' ?></h2>
        <?php foreach ($errors as $er): ?>
            <div class="alert alert-error" role="alert"><?= e($er) ?></div>
        <?php endforeach; ?>

        <form method="post" class="form fx-form" id="form-config" action="<?= e(url('crud/konfigurasi.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $mode ?>">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <label class="field">
                <span>Nama preset</span>
                <input type="text" name="nama" value="<?= e($form['nama']) ?>" maxlength="40" required placeholder="mis. Santai malam hari">
            </label>

            <div class="field">
                <span>Jeda per huruf <em>(0 = langsung muncul)</em></span>
                <div class="slider-row"><sakuga-slider name="kecepatan_teks" min="0" max="100" step="5" unit=" ms" label="Jeda per huruf" value="<?= (int)$form['kecepatan_teks'] ?>"></sakuga-slider></div>
            </div>
            <div class="field">
                <span>Jeda mode Auto</span>
                <div class="slider-row"><sakuga-slider name="auto_delay" min="500" max="8000" step="100" unit=" ms" label="Jeda mode Auto" value="<?= (int)$form['auto_delay'] ?>"></sakuga-slider></div>
            </div>
            <div class="field">
                <span>Ukuran huruf teks cerita</span>
                <div class="slider-row"><sakuga-slider name="ukuran_font" min="14" max="30" step="1" unit=" px" label="Ukuran huruf" value="<?= (int)$form['ukuran_font'] ?>"></sakuga-slider></div>
            </div>
            <div class="field">
                <span>Volume efek suara</span>
                <div class="slider-row"><sakuga-slider name="volume" min="0" max="100" step="5" unit="%" label="Volume" value="<?= (int)$form['volume'] ?>"></sakuga-slider></div>
            </div>

            <fieldset class="field">
                <legend>Tema warna</legend>
                <div class="theme-pick">
                    <?php foreach (TEMA_LIST as $key => $nama): ?>
                        <label class="theme-opt" data-pilih="<?= e($key) ?>">
                            <input type="radio" name="tema" value="<?= e($key) ?>" <?= $form['tema'] === $key ? 'checked' : '' ?>>
                            <span class="swatch"></span><span><?= e($nama) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="switch">
                <input type="checkbox" name="salju" value="1" <?= (int)$form['salju'] ? 'checked' : '' ?>>
                <span class="track"></span>
                <span>Efek salju turun</span>
            </label>

            <div class="preview" id="preview" data-tema="<?= e($form['tema']) ?>" aria-live="off">
                <span class="preview-name">Pratinjau</span>
                <p id="preview-text" data-full="Salju turun pelan di luar jendela, dan lagu itu belum selesai."></p>
            </div>

            <?= submit_ghost() ?>
            <div class="form-actions">
                <sakuga-button type="submit"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Buat preset' ?></sakuga-button>
                <?php if ($mode === 'ubah'): ?>
                    <sakuga-button variant="secondary" data-href="<?= e(url('crud/konfigurasi.php')) ?>">Batal</sakuga-button>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="list-col">
        <?php foreach ($presets as $p): $aktif = (int)$p['aktif'] === 1; ?>
            <article class="glass card item<?= $aktif ? ' active' : '' ?><?= $form['id'] === (int)$p['id'] ? ' editing' : '' ?>">
                <div class="item-head">
                    <h3 class="item-title"><?= e($p['nama']) ?></h3>
                    <?php if ($aktif): ?><span class="badge badge-on">Aktif</span><?php endif; ?>
                </div>
                <div class="chips">
                    <span class="chip plain">Teks <b><?= (int)$p['kecepatan_teks'] ?></b> ms</span>
                    <span class="chip plain">Auto <b><?= (int)$p['auto_delay'] ?></b> ms</span>
                    <span class="chip plain">Huruf <b><?= (int)$p['ukuran_font'] ?></b> px</span>
                    <span class="chip plain">Volume <b><?= (int)$p['volume'] ?></b>%</span>
                    <span class="chip plain"><?= e(TEMA_LIST[$p['tema']] ?? $p['tema']) ?></span>
                    <span class="chip plain">Salju <b><?= (int)$p['salju'] ? 'ya' : 'tidak' ?></b></span>
                </div>
                <div class="item-actions">
                    <?php if (!$aktif): ?>
                        <form method="post" class="inline fx-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="aktifkan">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <sakuga-button class="sm" type="submit">Aktifkan</sakuga-button>
                        </form>
                    <?php endif; ?>
                    <sakuga-button class="sm" variant="secondary" data-href="<?= e(url('crud/konfigurasi.php?ubah=' . (int)$p['id'])) ?>">Ubah</sakuga-button>
                    <?php if (count($presets) > 1): ?>
                        <form method="post" class="inline fx-form" data-confirm="Hapus preset &quot;<?= e($p['nama']) ?>&quot;?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <sakuga-button class="sm" variant="secondary" type="submit">Hapus</sakuga-button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
