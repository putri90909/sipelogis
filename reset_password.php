<?php
require __DIR__ . '/config/app.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

if (current_user()) {
    redirect_dashboard();
}

$token = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['token'] ?? '')
    : ($_GET['token'] ?? '');
$token = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) ? $token : '';
$error = '';
$success = false;
$validToken = false;

if (empty($_SESSION['password_reset_form_csrf'])) {
    $_SESSION['password_reset_form_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['password_reset_form_csrf'];

if ($token !== '') {
    $checkToken = $pdo->prepare(
        'SELECT user_id FROM password_reset_tokens
         WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    $checkToken->execute([hash('sha256', $token)]);
    $validToken = (bool) $checkToken->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedCsrfToken) || !hash_equals($csrfToken, $submittedCsrfToken)) {
        http_response_code(400);
        $error = 'Permintaan tidak valid. Muat ulang tautan pemulihan lalu coba kembali.';
    } elseif (!$validToken) {
        $error = 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan yang baru.';
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirmation'] ?? null)
            ? $_POST['password_confirmation']
            : '';

        if (strlen($password) < 8) {
            $error = 'Kata sandi baru harus terdiri dari minimal 8 karakter.';
        } elseif ($password !== $confirmation) {
            $error = 'Konfirmasi kata sandi tidak sama.';
        } else {
            try {
                $pdo->beginTransaction();
                $lockToken = $pdo->prepare(
                    'SELECT user_id FROM password_reset_tokens
                     WHERE token_hash = ? AND expires_at > NOW() LIMIT 1 FOR UPDATE'
                );
                $lockToken->execute([hash('sha256', $token)]);
                $userId = $lockToken->fetchColumn();

                if (!$userId) {
                    $pdo->rollBack();
                    $error = 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan yang baru.';
                } else {
                    $updatePassword = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                    $updatePassword->execute([password_hash($password, PASSWORD_DEFAULT), (int) $userId]);

                    $deleteTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                    $deleteTokens->execute([(int) $userId]);
                    $pdo->commit();
                    $success = true;
                    unset($_SESSION['password_reset_form_csrf']);
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('PsychCare password reset failed: ' . $exception->getMessage());
                $error = 'Kata sandi belum dapat diperbarui. Silakan coba kembali.';
            }
        }
    }
}

$pageTitle = 'Atur ulang kata sandi';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap">
    <div class="auth-illustration">
        <span class="big-heart" aria-hidden="true"><svg viewBox="0 0 24 24" width="76" height="76" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
        <h2>Amankan kembali akunmu.</h2>
        <p>Buat kata sandi baru yang kuat dan hanya Anda ketahui.</p>
    </div>
    <form class="auth-card" method="post">
        <span class="eyebrow">PEMULIHAN AKUN</span>
        <h1>Atur kata sandi baru</h1>
        <p class="muted">Gunakan minimal 8 karakter.</p>
        <?php if ($success): ?>
            <div class="notice" role="status">Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.</div>
            <a class="btn full" href="<?= base_url('login.php') ?>">Kembali ke halaman masuk</a>
        <?php else: ?>
            <?php if ($error !== ''): ?>
                <div class="alert error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($validToken): ?>
                <label for="password">Kata sandi baru</label>
                <div class="password-input-wrap">
                    <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <div class="password-input-wrap">
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <small id="password-match" class="muted" aria-live="polite"></small>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button class="btn full" type="submit">Simpan kata sandi baru</button>
            <?php elseif ($error === ''): ?>
                <div class="alert error" role="alert">Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan yang baru.</div>
            <?php endif; ?>
            <p class="form-foot"><a href="<?= base_url('lupa_password.php') ?>">Minta tautan pemulihan baru</a></p>
        <?php endif; ?>
    </form>
</main>
<script>
(() => {
    const passwordInput = document.getElementById('password');
    const passwordConfirmationInput = document.getElementById('password_confirmation');
    const passwordMatchLabel = document.getElementById('password-match');

    if (!passwordInput || !passwordConfirmationInput || !passwordMatchLabel) {
        return;
    }

    function updatePasswordMatch() {
        if (!passwordConfirmationInput.value) {
            passwordMatchLabel.textContent = '';
            passwordConfirmationInput.setCustomValidity('');
            return;
        }

        const passwordsMatch = passwordInput.value === passwordConfirmationInput.value;
        passwordMatchLabel.textContent = passwordsMatch
            ? 'Kata sandi sama.'
            : 'Kata sandi belum sama.';
        passwordConfirmationInput.setCustomValidity(
            passwordsMatch ? '' : 'Kata sandi harus sama.'
        );
    }

    passwordInput.addEventListener('input', updatePasswordMatch);
    passwordConfirmationInput.addEventListener('input', updatePasswordMatch);
    updatePasswordMatch();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
