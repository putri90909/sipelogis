<?php
require __DIR__ . '/config/app.php';

if (current_user()) {
    redirect_dashboard();
}

if (empty($_SESSION['auth_csrf'])) {
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['auth_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare('SELECT id, name, email, password, role, profile_photo FROM users WHERE email = ?');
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
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap">
    <div class="auth-illustration">
        <span class="big-heart" aria-hidden="true"><svg viewBox="0 0 24 24" width="76" height="76" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20.2 9.2c0 5-8.2 10.1-8.2 10.1S3.8 14.2 3.8 9.2a4.2 4.2 0 0 1 7.4-2.7l.8.9.8-.9a4.2 4.2 0 0 1 7.4 2.7Z"/><path d="M8.5 12h2l1.2-2.2 1.6 4.4 1.1-2.2h1.6"/></svg></span>
        <h2>Senang kamu kembali.</h2>
        <p>Ruang aman dan privat untuk mengenali diri, membaca edukasi, serta terhubung dengan konselor PUSPAGA.</p>
    </div>
    <form class="auth-card" method="post">
        <span class="eyebrow">SELAMAT DATANG</span>
        <h1>Masuk ke PsychCare</h1>
        <p class="muted">Gunakan akun terdaftar untuk melanjutkan layanan.</p>
        <?php if (($_GET['registered'] ?? '') === '1'): ?>
            <div class="notice">Pendaftaran berhasil. Silakan masuk menggunakan email dan kata sandi yang baru dibuat.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" type="email" name="email" required autocomplete="email" placeholder="nama@email.com">
        <label class="form-label" for="password">Kata sandi</label>
        <div class="password-input-wrap">
            <input class="form-control" id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
            <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
            </button>
        </div>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['auth_csrf']) ?>">
        <button class="btn full" type="submit">Masuk ke akun →</button>
        <p class="form-foot">Belum punya akun? <a href="<?= base_url('register.php') ?>">Daftar sekarang</a></p>
        <div class="auth-support-note">Lupa kata sandi? Hubungi admin PUSPAGA Kota Bekasi untuk bantuan pemulihan akun Anda.</div>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
