<?php
// Modul CRUD Affection / Love Meter (skor afeksi cuma naik-turun lewat pilihan cerita, di sini buat pantau & kasih catatan)
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];

$chars  = story_karakter();
$errors = [];
$form   = ['id' => 0, 'karakter' => '', 'nilai' => 0, 'catatan' => ''];

// Handle tambah/ubah catatan atau reset data afeksi karakter (nilai skor tetep dikunci server)
if (is_post()) {
    csrf_verify();
    $aksi = post('aksi');
    $form = [
        'id'       => (int)post('id'),
        'karakter' => post('karakter'),
        'nilai'    => 0,   // nilai tidak pernah diterima dari form: hanya pilihan di cerita yang mengubahnya
        'catatan'  => post('catatan'),
    ];

    if ($aksi === 'tambah') {
        if (!isset($chars[$form['karakter']])) {
            $errors[] = 'Pilih karakter yang valid.';
        } elseif (val('SELECT COUNT(*) FROM afeksi WHERE user_id = ? AND karakter = ?', [$uid, $form['karakter']]) > 0) {
            $errors[] = 'Karakter itu sudah punya data afeksi. Gunakan Ubah.';
        }
        if (mb_strlen($form['catatan']) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }
        if (!$errors) {
            q(
                'INSERT INTO afeksi (user_id, karakter, nilai, catatan, updated_at) VALUES (?, ?, ?, ?, ?)',
                [$uid, $form['karakter'], 0, $form['catatan'] ?: null, now()]
            );
            flash('success', 'Data afeksi ditambahkan!');
            redirect('crud/afeksi.php');
        }
    } elseif ($aksi === 'ubah') {
        $row = one('SELECT * FROM afeksi WHERE id = ? AND user_id = ?', [$form['id'], $uid]);
        if (!$row) {
            flash('error', 'Data afeksi tidak ditemukan.');
            redirect('crud/afeksi.php');
        }
        if (mb_strlen($form['catatan']) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }
        $form['karakter'] = $row['karakter'];
        $form['nilai']    = (int)$row['nilai'];   // hanya untuk ditampilkan, tidak ikut disimpan
        if (!$errors) {
            q(
                'UPDATE afeksi SET catatan = ?, updated_at = ? WHERE id = ? AND user_id = ?',
                [$form['catatan'] ?: null, now(), $row['id'], $uid]
            );
            flash('success', 'Afeksi diperbarui!');
            redirect('crud/afeksi.php');
        }
    } elseif ($aksi === 'hapus') {
        $n = q('DELETE FROM afeksi WHERE id = ? AND user_id = ?', [(int)post('id'), $uid])->rowCount();
        flash($n ? 'success' : 'error', $n ? 'Data afeksi dihapus.' : 'Data tidak ditemukan.');
        redirect('crud/afeksi.php');
    }
} elseif (isset($_GET['ubah'])) {
    $row = one('SELECT * FROM afeksi WHERE id = ? AND user_id = ?', [(int)$_GET['ubah'], $uid]);
    if ($row) {
        $form = [
            'id'       => (int)$row['id'],
            'karakter' => $row['karakter'],
            'nilai'    => (int)$row['nilai'],
            'catatan'  => (string)$row['catatan'],
        ];
    }
}

// Susun kartu affection meter tiap heroine diurutin dari skor paling tinggi
$mode   = $form['id'] ? 'ubah' : 'tambah';
$rows   = all('SELECT * FROM afeksi WHERE user_id = ? ORDER BY nilai DESC, id', [$uid]);
$terisi = array_column($rows, 'karakter');
$kosong = array_diff(array_keys($chars), $terisi);

$judul   = 'Afeksi';
$halaman = 'afeksi';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1 class="h1">Afeksi</h1>
        <p class="muted">Seberapa dekat kamu dengan tiap karakter. Nilainya hanya berubah lewat pilihanmu di cerita (tidak bisa diatur manual) dan menentukan ending. Di sini kamu bisa menambahkan catatan untuk tiap karakter.</p>
    </div>
</div>

<div class="split">
    <section class="glass card form-card">
        <h2 class="card-title"><?= $mode === 'ubah' ? 'Ubah catatan' : 'Tambah afeksi' ?></h2>
        <?php foreach ($errors as $er): ?>
            <div class="alert alert-error" role="alert"><?= e($er) ?></div>
        <?php endforeach; ?>

        <?php if ($mode === 'tambah' && !$kosong): ?>
            <p class="muted">Semua karakter sudah punya data afeksi. Hapus salah satu kalau ingin menambahkannya lagi, atau pilih Ubah catatan pada kartu di samping.</p>
        <?php else: ?>
        <form method="post" class="form fx-form" action="<?= e(url('crud/afeksi.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="<?= $mode ?>">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <label class="field">
                <span>Karakter</span>
                <?php if ($mode === 'ubah'): ?>
                    <input type="text" value="<?= e($chars[$form['karakter']]['nama'] ?? $form['karakter']) ?>" disabled>
                <?php else: ?>
                    <select name="karakter">
                        <?php foreach ($kosong as $id): ?>
                            <option value="<?= e($id) ?>" <?= $form['karakter'] === $id ? 'selected' : '' ?>><?= e($chars[$id]['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </label>

            <?php if ($mode === 'ubah'): ?>
            <label class="field">
                <span>Nilai afeksi <em>(dari cerita, tidak bisa diubah manual)</em></span>
                <input type="text" value="<?= (int)$form['nilai'] ?> · <?= e(tingkat_afeksi((int)$form['nilai'])) ?>" disabled>
            </label>
            <?php endif; ?>

            <label class="field">
                <span>Catatan <em>(opsional)</em></span>
                <input type="text" name="catatan" value="<?= e($form['catatan']) ?>" maxlength="255" placeholder="mis. janji bertemu lagi di festival">
            </label>
            <?= submit_ghost() ?>
            <div class="form-actions">
                <sakuga-button type="submit"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Tambah' ?></sakuga-button>
                <?php if ($mode === 'ubah'): ?>
                    <sakuga-button variant="secondary" data-href="<?= e(url('crud/afeksi.php')) ?>">Batal</sakuga-button>
                <?php endif; ?>
            </div>
        </form>
        <?php endif; ?>
    </section>

    <section class="list-col">
        <?php if (!$rows): ?>
            <div class="glass card empty">
                <p class="big">Belum ada data afeksi</p>
                <p class="muted">Tambahkan lewat form, atau mulai permainan dan biarkan pilihanmu yang mengisinya.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($rows as $r):
            $c = $chars[$r['karakter']] ?? null;
            if (!$c) {
                continue;
            }
            $n = (int)$r['nilai'];
        ?>
            <article class="glass card item<?= $form['id'] === (int)$r['id'] ? ' editing' : '' ?>" style="--c:<?= e($c['warna']) ?>">
                <div class="item-head">
                    <span class="avatar" aria-hidden="true"><?= e($c['inisial'] ?? mb_strtoupper(mb_substr($c['nama'], 0, 1))) ?></span>
                    <div class="grow">
                        <h3 class="item-title"><?= e($c['nama']) ?></h3>
                        <p class="muted small"><?= e(tingkat_afeksi($n)) ?> · diperbarui <?= e(waktu_relatif($r['updated_at'])) ?></p>
                    </div>
                    <span class="score"><?= $n ?></span>
                </div>
                <div class="bar" role="progressbar" aria-valuenow="<?= $n ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $n ?>%"></i></div>
                <?php if ($r['catatan']): ?>
                    <p class="note"><?= e($r['catatan']) ?></p>
                <?php endif; ?>
                <div class="item-actions">
                    <sakuga-button class="sm" variant="secondary" data-href="<?= e(url('crud/afeksi.php?ubah=' . (int)$r['id'])) ?>">Ubah catatan</sakuga-button>
                    <form method="post" class="inline fx-form" data-confirm="Hapus data afeksi <?= e($c['nama']) ?>? Nilainya kembali dianggap 0.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <sakuga-button class="sm" variant="secondary" type="submit">Hapus</sakuga-button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
