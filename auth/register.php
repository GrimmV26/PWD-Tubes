<?php
// Halaman daftar akun baru (bikin profile player + auto-seed afeksi & preset awal)
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$old    = ['username' => '', 'nama' => ''];

// Validasi registrasi akun baru lalu langsung login ke beranda
if (is_post()) {
    csrf_verify();
    $old['username'] = post('username');
    $old['nama']     = post('nama');
    [$id, $errors] = register_user(
        $old['username'],
        $old['nama'],
        (string)($_POST['password'] ?? ''),
        (string)($_POST['password2'] ?? '')
    );
    if ($id) {
        login_user($id);
        flash('success', 'Akun berhasil dibuat!');
        redirect('index.php');
    }
}

$judul  = 'Daftar';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-card glass">
    <p class="eyebrow"><?= e(APP_TAGLINE) ?></p>
    <h1 class="title small">Buat akun</h1>
    <p class="muted">Akun dipakai untuk menyimpan savedata, afeksi, dan konfigurasimu.</p>

    <?php foreach ($errors as $er): ?>
        <div class="alert alert-error" role="alert"><?= e($er) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form fx-form">
        <?= csrf_field() ?>
        <label class="field">
            <span>Username</span>
            <input type="text" name="username" value="<?= e($old['username']) ?>" required maxlength="30" autocomplete="username" autofocus>
            <small>3-30 karakter: huruf, angka, garis bawah.</small>
        </label>
        <label class="field">
            <span>Nama tampilan</span>
            <input type="text" name="nama" value="<?= e($old['nama']) ?>" required maxlength="50">
            <small>Dipakai sebagai nama tokoh utama di cerita.</small>
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
            <p style="font-size: small;">Password minimal harus 6 karakter</p>
        </label>
        <label class="field">
            <span>Ulangi password</span>
            <input type="password" name="password2" required minlength="6" autocomplete="new-password">
            
        </label>
        <?= submit_ghost() ?>
        <div class="form-actions">
            <sakuga-button type="submit">Daftar</sakuga-button>
        </div>
    </form>

    <p class="muted center">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
