<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$error = '';
$success = '';
if (empty($_SESSION['admin_users_csrf'])) {
    $_SESSION['admin_users_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_users_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    if (($_POST['action'] ?? '') === 'reset_password') {
        $respondentId = filter_var($_POST['respondent_id'] ?? 0, FILTER_VALIDATE_INT);
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirmation = is_string($_POST['password_confirmation'] ?? null)
            ? $_POST['password_confirmation']
            : '';

        if ($respondentId === false || $respondentId < 1) {
            $error = 'Akun responden tidak valid.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata sandi baru harus terdiri dari minimal 8 karakter.';
        } elseif ($password !== $passwordConfirmation) {
            $error = 'Konfirmasi kata sandi tidak sama.';
        } else {
            try {
                $pdo->beginTransaction();
                $accountCheck = $pdo->prepare(
                    "SELECT id FROM users WHERE id = ? AND role = 'user' FOR UPDATE"
                );
                $accountCheck->execute([(int) $respondentId]);

                if (!$accountCheck->fetchColumn()) {
                    $pdo->rollBack();
                    $error = 'Akun responden tidak ditemukan.';
                } else {
                    $updatePassword = $pdo->prepare(
                        "UPDATE users SET password = ? WHERE id = ? AND role = 'user'"
                    );
                    $updatePassword->execute([
                        password_hash($password, PASSWORD_DEFAULT),
                        (int) $respondentId,
                    ]);

                    $deleteResetTokens = $pdo->prepare(
                        'DELETE FROM password_reset_tokens WHERE user_id = ?'
                    );
                    $deleteResetTokens->execute([(int) $respondentId]);
                    $pdo->commit();
                    $success = 'Password akun berhasil direset. Sampaikan password baru kepada pemilik akun dengan aman.';
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Reset respondent password error: ' . $exception->getMessage());
                $error = 'Password akun gagal direset. Silakan coba lagi.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'update_profile') {
        $counselorId = filter_var($_POST['counselor_id'] ?? 0, FILTER_VALIDATE_INT);
        $title = trim(is_string($_POST['professional_title'] ?? null) ? $_POST['professional_title'] : '');
        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');
        if ($counselorId === false || $counselorId < 1
            || mb_strlen($title) < 2 || mb_strlen($title) > 120 || mb_strlen($bio) > 1000) {
            $error = 'Profil psikolog tidak valid. Jabatan wajib 2–120 karakter dan profil maksimal 1000 karakter.';
        } else {
            $accountCheck = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'counselor'");
            $accountCheck->execute([(int) $counselorId]);
            if (!$accountCheck->fetchColumn()) {
                $error = 'Akun psikolog tidak ditemukan.';
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO counselor_profiles (user_id, professional_title, bio)
                     SELECT id, ?, ? FROM users WHERE id = ? AND role = 'counselor'
                     ON DUPLICATE KEY UPDATE professional_title = VALUES(professional_title), bio = VALUES(bio)"
                );
                $stmt->execute([$title, $bio === '' ? null : $bio, (int) $counselorId]);
                $success = 'Profil psikolog berhasil disimpan.';
            }
        }
    } else {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
        $title = trim(is_string($_POST['professional_title'] ?? null) ? $_POST['professional_title'] : 'Psikolog PUSPAGA');
        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $error = 'Nama psikolog harus terdiri dari 2 sampai 100 karakter.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = 'Masukkan alamat email yang valid.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata sandi psikolog minimal 8 karakter.';
        } elseif ($password !== $passwordConfirmation) {
            $error = 'Ulangi kata sandi harus sama dengan kata sandi awal.';
        } elseif (mb_strlen($title) < 2 || mb_strlen($title) > 120 || mb_strlen($bio) > 1000) {
            $error = 'Jabatan wajib 2–120 karakter dan profil maksimal 1000 karakter.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password, role)
                     VALUES (?, ?, ?, 'counselor')"
                );
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $profile = $pdo->prepare(
                    'INSERT INTO counselor_profiles (user_id, professional_title, bio) VALUES (?, ?, ?)'
                );
                $profile->execute([(int) $pdo->lastInsertId(), $title, $bio === '' ? null : $bio]);
                $pdo->commit();
                $success = 'Akun psikolog berhasil ditambahkan dan sekarang tersedia untuk dipilih pengguna.';
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    $error = 'Email tersebut sudah digunakan oleh akun lain.';
                } else {
                    error_log('Create psychologist account error: ' . $exception->getMessage());
                    $error = 'Akun psikolog gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    }
}

$rows = $pdo->query(
    'SELECT u.id, u.name, u.birth_date, u.gender, u.phone, u.email, u.role, u.created_at,
            cp.professional_title, cp.bio
     FROM users u
     LEFT JOIN counselor_profiles cp ON cp.user_id = u.id
     ORDER BY created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$view = $_GET['view'] ?? 'responden';
if (!in_array($view, ['responden', 'psikolog'], true)) {
    $view = 'responden';
}
$resetTargetId = filter_var($_GET['reset_user'] ?? 0, FILTER_VALIDATE_INT);
$resetTargetUser = null;
if ($view === 'responden' && $resetTargetId !== false && $resetTargetId > 0) {
    $resetTargetStmt = $pdo->prepare(
        "SELECT id, name, email FROM users WHERE id = ? AND role = 'user'"
    );
    $resetTargetStmt->execute([(int) $resetTargetId]);
    $resetTargetUser = $resetTargetStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$resetTargetUser) {
        $error = 'Akun responden tidak ditemukan.';
    }
}
$respondents = array_values(array_filter($rows, static fn(array $row): bool => $row['role'] === 'user'));
$psychologists = array_values(array_filter($rows, static fn(array $row): bool => $row['role'] === 'counselor'));

$pageTitle = 'Kelola Responden dan Psikolog';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-users-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">MANAJEMEN AKUN</span>
                <h1>Responden dan psikolog</h1>
                <p>Kelola akun responden dan profil psikolog.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="notice"><?= e($success) ?></div>
        <?php endif; ?>

        <nav class="admin-user-tabs" aria-label="Kelola akun">
            <a class="<?= $view === 'responden' ? 'active' : '' ?>" href="<?= e(base_url('admin/users.php?view=responden')) ?>">
                Responden <span><?= count($respondents) ?></span>
            </a>
            <a class="<?= $view === 'psikolog' ? 'active' : '' ?>" href="<?= e(base_url('admin/users.php?view=psikolog')) ?>">
                Psikolog <span><?= count($psychologists) ?></span>
            </a>
        </nav>

        <?php if ($view === 'psikolog'): ?>
        <section class="panel admin-panel admin-users-create" style="margin-bottom:24px">
            <div class="panel-heading">
                <div>
                    <h3>Tambah akun psikolog</h3>
                    <p>Akun dapat langsung digunakan untuk masuk dan membalas chat pengguna.</p>
                </div>
            </div>
            <form method="post" class="stack-form" data-prevent-double-submit>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="name">Nama psikolog</label>
                <input id="name" name="name" maxlength="100" required value="<?= e($_POST['name'] ?? '') ?>">
                <label for="email">Email untuk login</label>
                <input id="email" name="email" type="email" maxlength="150" required value="<?= e($_POST['email'] ?? '') ?>">
                <label for="password">Kata sandi awal</label>
                <div class="password-input-wrap">
                    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <label for="password_confirmation">Ulangi kata sandi awal</label>
                <div class="password-input-wrap">
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <small id="password-match" class="muted" aria-live="polite"></small>
                <label for="professional_title">Jabatan / gelar profesional</label>
                <input id="professional_title" name="professional_title" maxlength="120" value="Psikolog PUSPAGA" required>
                <label for="bio">Profil singkat</label>
                <textarea id="bio" name="bio" rows="3" maxlength="1000" placeholder="Bidang layanan atau informasi profil yang boleh dilihat pengguna"></textarea>
                <small class="muted">Minimal 8 karakter. Sampaikan kata sandi dengan aman kepada pemilik akun.</small>
                <button class="btn" type="submit">Tambah psikolog</button>
            </form>
        </section>

        <section class="panel admin-panel admin-users-list">
            <div class="panel-heading">
                <div>
                    <h3>Daftar psikolog</h3>
                    <p>Kelola profil psikolog yang dapat dipilih pada halaman Ruang Curhat pengguna.</p>
                </div>
            </div>
            <div class="table-wrap admin-table-wrap">
                <table>
                    <thead>
                        <tr><th>Nama</th><th>Profil psikolog</th><th>Email</th><th>Terdaftar</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($psychologists as $row): ?>
                            <tr>
                                <td><?= e($row['name']) ?></td>
                                <td>
                                    <form method="post" class="stack-form compact-form" data-prevent-double-submit>
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="update_profile">
                                        <input type="hidden" name="counselor_id" value="<?= (int) $row['id'] ?>">
                                        <input name="professional_title" maxlength="120" required value="<?= e($row['professional_title'] ?: 'Psikolog PUSPAGA') ?>" aria-label="Jabatan psikolog">
                                        <textarea name="bio" rows="2" maxlength="1000" aria-label="Profil psikolog"><?= e($row['bio'] ?? '') ?></textarea>
                                        <button class="btn btn-small" type="submit">Simpan profil</button>
                                    </form>
                                </td>
                                <td><?= e($row['email']) ?></td>
                                <td><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$psychologists): ?>
                            <tr><td colspan="4"><div class="empty-state"><p>Belum ada akun psikolog.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php else: ?>
        <?php if ($resetTargetUser): ?>
        <section class="panel admin-panel admin-users-create" style="margin-bottom:24px">
            <div class="panel-heading">
                <div>
                    <h3>Reset password responden</h3>
                    <p><?= e($resetTargetUser['name']) ?> · <?= e($resetTargetUser['email']) ?></p>
                </div>
            </div>
            <div class="notice">
                Pastikan identitas pemilik akun sudah diverifikasi. Sampaikan password baru secara langsung dan aman.
            </div>
            <form method="post" class="stack-form" data-prevent-double-submit>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="respondent_id" value="<?= (int) $resetTargetUser['id'] ?>">
                <label for="password">Password baru</label>
                <div class="password-input-wrap">
                    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password" aria-label="Tampilkan password" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <label for="password_confirmation">Ulangi password baru</label>
                <div class="password-input-wrap">
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                    <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password_confirmation" aria-label="Tampilkan password" aria-pressed="false">
                        <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <small id="password-match" class="muted" aria-live="polite"></small>
                <div class="actions">
                    <button class="btn" type="submit">Simpan password baru</button>
                    <a class="btn btn-light" href="<?= e(base_url('admin/users.php?view=responden')) ?>">Batal</a>
                </div>
            </form>
        </section>
        <?php endif; ?>
        <section class="panel admin-panel admin-users-list">
            <div class="panel-heading">
                <div>
                    <h3>Daftar responden</h3>
                    <p>Akun responden yang terdaftar melalui formulir pendaftaran.</p>
                </div>
            </div>
            <div class="table-wrap admin-table-wrap">
                <table>
                    <thead>
                        <tr><th>Nama</th><th>Tanggal lahir</th><th>Kategori umur</th><th>Jenis kelamin</th><th>Nomor HP</th><th>Email</th><th>Terdaftar</th><th>Tindakan</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($respondents as $row): ?>
                            <tr>
                                <td><?= e($row['name']) ?></td>
                                <td><?= $row['birth_date'] ? e(date('d/m/Y', strtotime($row['birth_date']))) : '—' ?></td>
                                <td><?= e(user_age_category($row['birth_date']) ?? '—') ?></td>
                                <td><?= e($row['gender'] ?: '—') ?></td>
                                <td><?= e($row['phone'] ?: '—') ?></td>
                                <td><?= e($row['email']) ?></td>
                                <td><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
                                <td><a class="btn btn-small" href="<?= e(base_url('admin/users.php?view=responden&reset_user=' . (int) $row['id'])) ?>">Reset password</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$respondents): ?>
                            <tr><td colspan="8"><div class="empty-state"><p>Belum ada akun responden.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </main>
</div>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
