<?php
// Gerbang login player sebelum masuk ke title screen atau lanjutin rute
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$errors   = [];
$username = '';

// Proses form login dengan CSRF check & rate-limit anti-bruteforce
if (is_post()) {
    csrf_verify();
    $username = post('username');
    $password = $_POST['password'] ?? '';
    [$id, $pesan] = login_attempt($username, is_string($password) ? $password : '');
    if ($id) {
        login_user($id);
        flash('success', 'Selamat datang kembali!');
        redirect('index.php');
    }
    $errors[] = $pesan;
}

$judul  = 'Masuk';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-card glass">
    <p class="eyebrow"><?= e(APP_TAGLINE) ?></p>
    <h1 class="title"><?= e(APP_NAME) ?></h1>
    <p class="muted">Masuk dulu sebelum membuka ceritanya.</p>

    <?php foreach ($errors as $er): ?>
        <div class="alert alert-error" role="alert"><?= e($er) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form fx-form" autocomplete="on">
        <?= csrf_field() ?>
        <label class="field">
            <span>Username</span>
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username" maxlength="30">
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <?= submit_ghost() ?>
        <div class="form-actions">
            <sakuga-button type="submit">Masuk</sakuga-button>
        </div>
    </form>

    <p class="muted center">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar di sini</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
