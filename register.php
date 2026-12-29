<?php
require __DIR__ . '/config/app.php';

if (current_user()) {
    redirect_dashboard();
}

if (empty($_SESSION['auth_csrf'])) {
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$name = '';
$birthDate = '';
$gender = '';
$phone = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['auth_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
    $name = trim($_POST['name'] ?? '');
    $birthDate = trim($_POST['birth_date'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $emailValue = trim($_POST['email'] ?? '');
    $email = filter_var($emailValue, FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    $parsedBirthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
    $validBirthDate = $parsedBirthDate
        && $parsedBirthDate->format('Y-m-d') === $birthDate
        && $parsedBirthDate <= new DateTimeImmutable('today');
    $ageCategory = user_age_category($birthDate);
    $validAge = $ageCategory !== null;
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    $validPhone = preg_match('/^\+?[0-9][0-9\s-]{7,18}$/', $phone)
        && strlen($phoneDigits) >= 8
        && strlen($phoneDigits) <= 15;
    $validGender = in_array($gender, ['Perempuan', 'Laki-laki', 'Memilih tidak menjawab'], true);

    if (
        strlen($name) < 2
        || !$email
        || !$validBirthDate
        || !$validAge
        || !$validGender
        || !$validPhone
        || strlen($password) < 8
        || $password !== $passwordConfirmation
    ) {
        $error = 'Lengkapi data diri dengan benar. Pendaftaran hanya untuk usia 11 tahun ke atas, kata sandi minimal 8 karakter, dan kedua kolom kata sandi harus sama.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, birth_date, gender, phone, email, password, role)
                 VALUES (?, ?, ?, ?, ?, ?, 'user')"
            );
            $stmt->execute([
                $name,
                $birthDate,
                $gender,
                $phone,
                strtolower($email),
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            header('Location: ' . base_url('login.php?registered=1'));
            exit;
        } catch (PDOException $exception) {
            $mysqlErrorCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($mysqlErrorCode === 1062) {
                $error = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } elseif ($exception->getCode() === '42S22' || $mysqlErrorCode === 1054) {
                $error = 'Database belum diperbarui. Jalankan migration data diri sebelum mendaftar.';
            } else {
                $error = 'Data akun tidak dapat disimpan. Coba lagi beberapa saat.';
            }
        }
    }
    }
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap">
    <div class="auth-illustration">
        <span class="big-heart" aria-hidden="true"><svg viewBox="0 0 24 24" width="76" height="76" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20.2 9.2c0 5-8.2 10.1-8.2 10.1S3.8 14.2 3.8 9.2a4.2 4.2 0 0 1 7.4-2.7l.8.9.8-.9a4.2 4.2 0 0 1 7.4 2.7Z"/><path d="M8.5 12h2l1.2-2.2 1.6 4.4 1.1-2.2h1.6"/></svg></span>
        <h2>Mulai dengan langkah kecil.</h2>
        <p>Buat akun untuk mengakses skrining psikologi, edukasi keluarga, dan ruang curhat privat bersama konselor.</p>
    </div>
    <form class="auth-card" method="post">
        <span class="eyebrow">BUAT AKUN</span>
        <h1>Daftar PsychCare</h1>
        <p class="muted">Lengkapi data diri untuk membuat akun layanan.</p>
        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <label class="form-label" for="name">Nama lengkap</label>
        <input class="form-control" id="name" name="name" required maxlength="100" autocomplete="name" placeholder="Nama lengkap Anda" value="<?= e($name) ?>">

        <label class="form-label" for="birth_date">Tanggal lahir</label>
        <input class="form-control" id="birth_date" type="date" name="birth_date" required max="<?= e((new DateTimeImmutable('today'))->modify('-11 years')->format('Y-m-d')) ?>" value="<?= e($birthDate) ?>">
        <small id="age-category" class="muted" aria-live="polite"><?= $birthDate ? e($ageCategory ?? 'Usia minimum untuk mendaftar adalah 11 tahun.') : 'Usia di bawah 11 tahun tidak dapat mendaftar.' ?></small>
        <small class="muted">Responden berusia 11–12 tahun wajib didampingi orang tua/wali saat mengisi screening.</small>

        <label class="form-label" for="gender">Jenis kelamin</label>
        <select class="form-select" id="gender" name="gender" required>
            <option value="">Pilih jenis kelamin</option>
            <option value="Perempuan" <?= $gender === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
            <option value="Laki-laki" <?= $gender === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="Memilih tidak menjawab" <?= $gender === 'Memilih tidak menjawab' ? 'selected' : '' ?>>Memilih tidak menjawab</option>
        </select>

        <label class="form-label" for="phone">Nomor HP</label>
        <input class="form-control" id="phone" type="tel" name="phone" required maxlength="20" autocomplete="tel" placeholder="081234567890" value="<?= e($phone) ?>">

        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" type="email" name="email" required autocomplete="email" placeholder="nama@email.com" value="<?= e($emailValue) ?>">

        <label class="form-label" for="password">Kata sandi</label>
        <div class="password-input-wrap">
            <input class="form-control" id="password" type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="Minimal 8 karakter">
            <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
            </button>
        </div>
        <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
        <div class="password-input-wrap">
            <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password" placeholder="Masukkan kata sandi yang sama">
            <button class="password-visibility-toggle" type="button" data-password-toggle data-password-target="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false">
                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
            </button>
        </div>
        <small id="password-match" class="muted" aria-live="polite"></small>

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['auth_csrf']) ?>">
        <button class="btn full" type="submit">Buat akun →</button>
        <p class="form-foot">Sudah punya akun? <a href="<?= base_url('login.php') ?>">Masuk</a></p>
    </form>
</main>
<script>
(() => {
    const birthDateInput = document.getElementById('birth_date');
    const categoryLabel = document.getElementById('age-category');
    const passwordInput = document.getElementById('password');
    const passwordConfirmationInput = document.getElementById('password_confirmation');
    const passwordMatchLabel = document.getElementById('password-match');
    const categories = [
        [11, 17, '11–17 tahun'],
        [18, 24, '18–24 tahun'],
        [25, 34, '25–34 tahun'],
        [35, 44, '35–44 tahun'],
        [45, Infinity, '45 tahun ke atas'],
    ];

    function updateAgeCategory() {
        if (!birthDateInput.value) {
            categoryLabel.textContent = 'Usia di bawah 11 tahun tidak dapat mendaftar.';
            return;
        }

        const [year, month, day] = birthDateInput.value.split('-').map(Number);
        const today = new Date();
        let age = today.getFullYear() - year;
        if (
            today.getMonth() + 1 < month
            || (today.getMonth() + 1 === month && today.getDate() < day)
        ) {
            age--;
        }

        const category = categories.find(([minimum, maximum]) => age >= minimum && age <= maximum);
        categoryLabel.textContent = category
            ? `Kategori umur: ${category[2]}`
            : 'Usia minimum untuk mendaftar adalah 11 tahun.';
    }

    birthDateInput.addEventListener('change', updateAgeCategory);
    updateAgeCategory();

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
