<?php
require __DIR__ . '/config/app.php';

if (current_user()) {
    redirect_dashboard();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
    $stmt->execute([$email ? strtolower($email) : '']);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        redirect_dashboard();
    }

    $error = 'Email atau kata sandi tidak sesuai.';
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap">
    <div class="auth-illustration">
        <span class="big-heart">♡</span>
        <h2>Senang kamu kembali.</h2>
        <p>Tempat yang tenang untuk mengenali diri dan menemukan dukungan.</p>
    </div>
    <form class="auth-card" method="post">
        <span class="eyebrow">SELAMAT DATANG</span>
        <h1>Masuk ke PsychCare</h1>
        <p class="muted">Gunakan akunmu untuk melanjutkan.</p>
        <?php if (($_GET['registered'] ?? '') === '1'): ?>
            <div class="notice">Pendaftaran berhasil. Silakan masuk menggunakan email dan kata sandi yang baru dibuat.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" required autocomplete="email" placeholder="nama@email.com">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
        <button class="btn full" type="submit">Masuk ke akun →</button>
        <p class="form-foot">Belum punya akun? <a href="<?= base_url('register.php') ?>">Daftar sekarang</a></p>
        <div class="demo-note">Kata sandi <b>password</b> hanya berlaku untuk akun demo baru setelah impor database dan sebelum kata sandi diubah. Jika admin mengatur kata sandi khusus, gunakan kata sandi tersebut.</div>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
