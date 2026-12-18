<?php
// Modul CRUD Save/Load Slot (kelola slot simpanan, loncat awal chapter, label, & catatan rute)
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

const MAKS_SLOT = 50;

$daftarBab = story()['daftar_bab'];
$errors    = [];
$form      = ['id' => 0, 'label' => '', 'adegan' => reset($daftarBab), 'catatan' => ''];

// Validasi form slot save (cek panjang label, keabsahan chapter, & catatan)
function validasi_save(array $f, array $daftarBab): array
{
    $err = [];
    if ($f['label'] === '' || mb_strlen($f['label']) > 60) {
        $err[] = 'Label wajib diisi (maksimal 60 karakter).';
    }
    if (!in_array($f['adegan'], array_values($daftarBab), true)) {
        $err[] = 'Bab yang dipilih tidak valid.';
    }
    if (mb_strlen($f['catatan']) > 255) {
        $err[] = 'Catatan maksimal 255 karakter.';
    }
    return $err;
}

// Proses create, update posisi/label, atau delete slot savedata
if (is_post()) {
    csrf_verify();
    $aksi = post('aksi');
    $form = [
        'id'      => (int)post('id'),
        'label'   => post('label'),
        'adegan'  => post('adegan'),
        'catatan' => post('catatan'),
    ];

    if ($aksi === 'tambah') {
        $errors = validasi_save($form, $daftarBab);
        if ((int)val('SELECT COUNT(*) FROM savedata WHERE user_id = ?', [$uid]) >= MAKS_SLOT) {
            $errors[] = 'Jumlah savedata sudah mencapai batas ' . MAKS_SLOT . '. Hapus sebagian dulu.';
        }
        if (!$errors) {
            $snap = json_encode([
                'afeksi' => afeksi_map($uid),
                'flags'  => new stdClass,
                'bg'     => null,
                'chars'  => new stdClass,
                'log'    => [],
            ]);
            q(
                'INSERT INTO savedata (user_id, label, adegan, baris, bab_judul, snapshot, catatan, created_at, updated_at)
                 VALUES (?, ?, ?, 0, ?, ?, ?, ?, ?)',
                [$uid, $form['label'], $form['adegan'], story_judul_adegan($form['adegan']), $snap, $form['catatan'] ?: null, now(), now()]
            );
            flash('success', 'Savedata dibuat!');
            redirect('crud/savedata.php');
        }
    } elseif ($aksi === 'ubah') {
        $row = one('SELECT * FROM savedata WHERE id = ? AND user_id = ?', [$form['id'], $uid]);
        if (!$row) {
            flash('error', 'Savedata tidak ditemukan.');
            redirect('crud/savedata.php');
        }
        $errors = validasi_save($form, $daftarBab);
        if (!$errors) {
            if ($form['adegan'] !== $row['adegan']) {
                q(
                    'UPDATE savedata SET label = ?, adegan = ?, baris = 0, bab_judul = ?, catatan = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                    [$form['label'], $form['adegan'], story_judul_adegan($form['adegan']), $form['catatan'] ?: null, now(), $row['id'], $uid]
                );
            } else {
                q(
                    'UPDATE savedata SET label = ?, catatan = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                    [$form['label'], $form['catatan'] ?: null, now(), $row['id'], $uid]
                );
            }
            flash('success', 'Savedata diperbarui!');
            redirect('crud/savedata.php');
        }
    } elseif ($aksi === 'hapus') {
        $n = q('DELETE FROM savedata WHERE id = ? AND user_id = ?', [(int)post('id'), $uid])->rowCount();
        flash($n ? 'success' : 'error', $n ? 'Savedata dihapus.' : 'Savedata tidak ditemukan.');
        redirect('crud/savedata.php');
    }
} elseif (isset($_GET['ubah'])) {
    $row = one('SELECT * FROM savedata WHERE id = ? AND user_id = ?', [(int)$_GET['ubah'], $uid]);
    if ($row) {
        $form = [
            'id'      => (int)$row['id'],
            'label'   => $row['label'],
            'adegan'  => $row['adegan'],
            'catatan' => (string)$row['catatan'],
        ];
    }
}

// Render daftar save slot lengkap dengan chip afeksi snapshot masing-masing
$mode  = $form['id'] ? 'ubah' : 'tambah';
$saves = all('SELECT * FROM savedata WHERE user_id = ? ORDER BY updated_at DESC, id DESC', [$uid]);

$judul   = 'Savedata';
$halaman = 'savedata';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="h1">Savedata</h1>
        <p class="muted">Slot simpanan ceritamu. Simpan dari dalam permainan, atau buat slot di awal bab lewat form ini.</p>
    </div>
    <div class="page-head-actions">
        <sakuga-button variant="secondary" data-href="<?= e(url('vn/play.php?lanjut=1')) ?>" <?= $saves ? '' : 'disabled' ?>>Lanjutkan</sakuga-button>
    </div>
</div>

<div class="split">
    <section class="glass card form-card">
        <h2 class="card-title"><?= $mode === 'ubah' ? 'Ubah savedata' : 'Buat savedata' ?></h2>
        <?php foreach ($errors as $er): ?>
            <div class="alert alert-error" role="alert"><?= e($er) ?></div>
        <?php endforeach; ?>
        <form method="post" class="form fx-form" action="<?= e(url('crud/savedata.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $mode ?>">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
            <label class="field">
                <span>Label</span>
                <input type="text" name="label" value="<?= e($form['label']) ?>" maxlength="60" required placeholder="mis. Sebelum memilih di ruang musik">
            </label>
            <label class="field">
                <span><?= $mode === 'ubah' ? 'Posisi bab' : 'Mulai dari bab' ?></span>
                <select name="adegan">
                    <?php foreach ($daftarBab as $nama => $id): ?>
                        <option value="<?= e($id) ?>" <?= $form['adegan'] === $id ? 'selected' : '' ?>><?= e($nama) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($mode === 'ubah'): ?>
                    <small>Mengganti bab akan memindahkan savedata ke awal bab itu.</small>
                <?php endif; ?>
            </label>
            <label class="field">
                <span>Catatan <em>(opsional)</em></span>
                <input type="text" name="catatan" value="<?= e($form['catatan']) ?>" maxlength="255">
            </label>
            <?= submit_ghost() ?>
            <div class="form-actions">
                <sakuga-button type="submit"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Buat savedata' ?></sakuga-button>
                <?php if ($mode === 'ubah'): ?>
                    <sakuga-button variant="secondary" data-href="<?= e(url('crud/savedata.php')) ?>">Batal</sakuga-button>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="list-col">
        <?php if (!$saves): ?>
            <div class="glass card empty">
                <p class="big">Belum ada savedata</p>
                <p class="muted">Buat satu lewat form di samping, atau mulai permainan lalu tekan <em>Simpan</em>.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($saves as $s):
            $snap = json_decode((string)$s['snapshot'], true) ?: [];
            $peta = is_array($snap['afeksi'] ?? null) ? $snap['afeksi'] : [];
        ?>
            <article class="glass card item<?= $form['id'] === (int)$s['id'] ? ' editing' : '' ?>">
                <div class="item-head">
                    <h3 class="item-title"><?= e($s['label']) ?></h3>
                    <span class="badge"><?= e($s['bab_judul']) ?></span>
                </div>
                <p class="muted small">Adegan <code><?= e($s['adegan']) ?></code> · baris <?= (int)$s['baris'] + 1 ?> · diperbarui <?= e(waktu_relatif($s['updated_at'])) ?></p>
                <?= afeksi_chips($peta) ?>
                <?php if ($s['catatan']): ?>
                    <p class="note"><?= e($s['catatan']) ?></p>
                <?php endif; ?>
                <div class="item-actions">
                    <sakuga-button class="sm" data-href="<?= e(url('vn/play.php?slot=' . (int)$s['id'])) ?>">Muat</sakuga-button>
                    <sakuga-button class="sm" variant="secondary" data-href="<?= e(url('crud/savedata.php?ubah=' . (int)$s['id'])) ?>">Ubah</sakuga-button>
                    <form method="post" class="inline fx-form" data-confirm="Hapus savedata &quot;<?= e($s['label']) ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <sakuga-button class="sm" variant="secondary" type="submit">Hapus</sakuga-button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
