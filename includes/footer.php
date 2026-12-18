<?php
// Penutup halaman global + modal ganti nama MC (Main Character) dan container toast
$__toasts = $__toasts ?? [];
$layout   = $layout ?? 'app';
$user     = $user ?? null;

if ($layout === 'app' && $user):
    $curScript = ltrim(substr((string)($_SERVER['SCRIPT_NAME'] ?? ''), strlen(BASE_URL)), '/');
    $allowedBack = ['index.php', 'crud/savedata.php', 'crud/afeksi.php', 'crud/konfigurasi.php', 'vn/cek-cerita.php'];
    $backPage = in_array($curScript, $allowedBack, true) ? $curScript : 'index.php';
?>
</main>
<!-- Modal ganti nama protagonis yang muncul dari tombol "Ganti nama" di topbar -->
<div id="modal-nama" class="modal" hidden>
    <div class="modal-card glass" role="dialog" aria-modal="true" aria-labelledby="modal-nama-title">
        <h2 id="modal-nama-title" class="card-title">Ganti nama protagonis</h2>
        <p class="muted small">Nama ini dipakai sebagai nama tokoh utama di cerita.</p>
        <form method="post" class="form fx-form" action="<?= e(url('index.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="ganti_nama">
            <input type="hidden" name="back" value="<?= e($backPage) ?>">
            <label class="field">
                <span>Nama protagonis</span>
                <input type="text" id="input-nama" name="nama" value="<?= e($user['nama_tampilan']) ?>" required minlength="2" maxlength="50">
            </label>
            <?= submit_ghost() ?>
            <div class="form-actions">
                <sakuga-button type="submit">Simpan</sakuga-button>
                <sakuga-button variant="secondary" type="button" data-close>Batal</sakuga-button>
            </div>
        </form>
    </div>
</div>
<?php elseif ($layout !== 'game'): ?>
</main>
<?php endif; ?>
<sakuga-toast id="toast" class="toast-pos"></sakuga-toast>
<script>window.__FLASH = <?= json_encode($__toasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
</body>
</html>
