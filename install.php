<?php
/**
 * Pemasang database. Buka sekali di browser lalu tekan tombol "Pasang Database".
 * Aman dijalankan berulang (CREATE TABLE IF NOT EXISTS). Hapus file ini kalau aplikasi sudah dipublikasikan.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/schema.php';

$log = [];
$ok  = null;

if (is_post()) {
    try {
        if (DB_DRIVER === 'mysql') {
            $root = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $log[] = 'Database "' . DB_NAME . '" siap.';
        } else {
            $log[] = 'Memakai SQLite: ' . DB_SQLITE_PATH;
        }

        foreach (schema_statements(DB_DRIVER) as $sql) {
            db()->exec($sql);
            if (preg_match('/CREATE TABLE IF NOT EXISTS (\w+)/', $sql, $m)) {
                $log[] = 'Tabel "' . $m[1] . '" siap.';
            }
        }

        // Akun demo supaya bisa langsung dicoba
        if ((int)val('SELECT COUNT(*) FROM users WHERE username = ?', ['demo']) === 0) {
            q('INSERT INTO users (username, nama_tampilan, password_hash, created_at) VALUES (?, ?, ?, ?)',
              ['demo', 'Pemain Demo', password_hash('demo1234', PASSWORD_DEFAULT), now()]);
            $uid = (int)db()->lastInsertId();
            seed_user_defaults($uid);
            afeksi_simpan_map($uid, ['a' => 12, 'b' => 35, 'c' => 6]);
            q('UPDATE afeksi SET catatan = ? WHERE user_id = ? AND karakter = ?', ['Contoh catatan: sering bertemu di ruang musik.', $uid, 'b']);
            $snap = json_encode(['afeksi' => ['a' => 12, 'b' => 35, 'c' => 6], 'flags' => new stdClass, 'bg' => 'ruang-musik', 'chars' => new stdClass, 'log' => []]);
            q('INSERT INTO savedata (user_id, label, adegan, baris, bab_judul, snapshot, catatan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$uid, 'Save contoh', 'bab1', 0, story_judul_adegan('bab1'), $snap, 'Dibuat otomatis oleh install.php', now(), now()]);
            $log[] = 'Akun demo dibuat (username: demo, password: demo1234).';
        } else {
            $log[] = 'Akun demo sudah ada, dilewati.';
        }
        $ok = true;
    } catch (Throwable $ex) {
        $ok    = false;
        $log[] = 'Gagal: ' . $ex->getMessage();
    }
}

$judul  = 'Pasang Database';
$layout = 'auth';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-card glass">
    <p class="eyebrow">Instalasi</p>
    <h1 class="title small">Pasang Database</h1>
    <p class="muted">Driver: <strong><?= e(DB_DRIVER) ?></strong><?= DB_DRIVER === 'mysql' ? ' · database: <strong>' . e(DB_NAME) . '</strong> di ' . e(DB_HOST) : '' ?>.
        Pengaturan bisa diubah di <code>config.php</code>.</p>

    <?php if ($ok === true): ?>
        <div class="alert alert-info">Instalasi selesai.</div>
    <?php elseif ($ok === false): ?>
        <div class="alert alert-error">Instalasi gagal. Pastikan MySQL di XAMPP sudah menyala.</div>
    <?php endif; ?>

    <?php if ($log): ?>
        <ul class="log">
            <?php foreach ($log as $l): ?><li><?= e($l) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" class="form fx-form">
        <?= submit_ghost() ?>
        <div class="form-actions">
            <?php if ($ok === true): ?>
                <sakuga-button type="button" data-href="<?= e(url('login.php')) ?>">Ke halaman login</sakuga-button>
            <?php else: ?>
                <sakuga-button type="submit">Pasang Database</sakuga-button>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
