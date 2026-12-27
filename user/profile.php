<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$userId = (int) current_user()['id'];
$profileStmt = $pdo->prepare(
    'SELECT name, birth_date, gender, phone, email, profile_photo
     FROM users
     WHERE id = ? AND role = \'user\''
);
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
    http_response_code(404);
    exit('Profil tidak ditemukan.');
}
$_SESSION['user']['profile_photo'] = $profile['profile_photo'];

if (empty($_SESSION['user_profile_csrf'])) {
    $_SESSION['user_profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['user_profile_csrf'];
$error = '';
$success = '';
$photoDirectory = __DIR__ . '/../uploads/profile_photos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $birthDate = trim(is_string($_POST['birth_date'] ?? null) ? $_POST['birth_date'] : '');
    $gender = is_string($_POST['gender'] ?? null) ? $_POST['gender'] : '';
    $phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
    $emailInput = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);
    $profile['name'] = $name;
    $profile['birth_date'] = $birthDate;
    $profile['gender'] = $gender;
    $profile['phone'] = $phone;
    $profile['email'] = $emailInput;
    $parsedBirthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
    $validBirthDate = $parsedBirthDate
        && $parsedBirthDate->format('Y-m-d') === $birthDate
        && $parsedBirthDate <= new DateTimeImmutable('today');
    $validPhone = preg_match('/^\+?[0-9][0-9\s-]{7,18}$/', $phone)
        && strlen(preg_replace('/\D+/', '', $phone)) >= 8
        && strlen(preg_replace('/\D+/', '', $phone)) <= 15;
    $validGender = in_array($gender, ['Perempuan', 'Laki-laki', 'Memilih tidak menjawab'], true);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $error = 'Nama lengkap harus terdiri dari 2 sampai 100 karakter.';
    } elseif (!$email || strlen($emailInput) > 150) {
        $error = 'Masukkan alamat email yang valid.';
    } elseif (!$validBirthDate || user_age_category($birthDate) === null) {
        $error = 'Tanggal lahir tidak valid. Pendaftaran hanya untuk usia 11 tahun ke atas.';
    } elseif (!$validGender) {
        $error = 'Pilih jenis kelamin yang tersedia.';
    } elseif (!$validPhone) {
        $error = 'Masukkan nomor HP yang valid.';
    } else {
        $newPhoto = null;
        $removePhoto = ($_POST['remove_photo'] ?? '') === '1';
        $upload = $_FILES['profile_photo'] ?? null;

        if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadError = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_OK) {
                $error = match ($uploadError) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto melebihi batas 2 MB.',
                    UPLOAD_ERR_PARTIAL => 'Foto tidak terunggah secara lengkap. Silakan coba lagi.',
                    UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Server tidak dapat menyimpan foto. Silakan coba lagi.',
                    default => 'Foto tidak dapat diunggah. Silakan pilih ulang foto.',
                };
            } elseif (!is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
                $error = 'File foto tidak valid.';
            } elseif ((int) ($upload['size'] ?? 0) > 2 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 2 MB.';
            } else {
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $fileInfo->file($upload['tmp_name']);
                $extensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($extensions[$mime])) {
                    $error = 'Gunakan foto berformat JPG, PNG, atau WebP.';
                } else {
                    $imageInfo = @getimagesize($upload['tmp_name']);
                    if (!$imageInfo || ($imageInfo['mime'] ?? '') !== $mime) {
                        $error = 'File foto tidak valid. Pilih foto JPG, PNG, atau WebP.';
                    } elseif (
                        $imageInfo[0] > 5000
                        || $imageInfo[1] > 5000
                        || $imageInfo[0] * $imageInfo[1] > 16000000
                    ) {
                        $error = 'Dimensi foto terlalu besar. Maksimal 5.000 piksel per sisi.';
                    } else {
                        if (!is_dir($photoDirectory) && !@mkdir($photoDirectory, 0755, true) && !is_dir($photoDirectory)) {
                            $error = 'Folder foto profil tidak dapat dibuat. Silakan hubungi administrator.';
                        } else {
                            $newPhoto = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                            if (!@move_uploaded_file($upload['tmp_name'], $photoDirectory . DIRECTORY_SEPARATOR . $newPhoto)) {
                                $newPhoto = null;
                                $error = 'Foto gagal disimpan. Silakan coba lagi.';
                            }
                        }
                    }
                }
            }
        }

        if ($error === '') {
            $photoFilename = $newPhoto
                ?? ($removePhoto ? null : $profile['profile_photo']);

            try {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET name = ?, birth_date = ?, gender = ?, phone = ?, email = ?, profile_photo = ?
                     WHERE id = ? AND role = \'user\''
                );
                $updateStmt->execute([
                    $name,
                    $birthDate,
                    $gender,
                    $phone,
                    $emailInput,
                    $photoFilename,
                    $userId,
                ]);

                $oldPhotoName = $profile['profile_photo'];
                if (
                    ($newPhoto !== null || $removePhoto)
                    && is_string($oldPhotoName)
                    && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $oldPhotoName)
                ) {
                    $oldPhotoPath = $photoDirectory . DIRECTORY_SEPARATOR . $oldPhotoName;
                    if (is_file($oldPhotoPath) && !@unlink($oldPhotoPath)) {
                        error_log('Unable to remove replaced profile photo for user ' . $userId);
                    }
                }

                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $emailInput;
                $_SESSION['user']['profile_photo'] = $photoFilename;
                $profile = [
                    'name' => $name,
                    'birth_date' => $birthDate,
                    'gender' => $gender,
                    'phone' => $phone,
                    'email' => $emailInput,
                    'profile_photo' => $photoFilename,
                ];
                $success = 'Profil berhasil diperbarui.';
            } catch (PDOException $exception) {
                if ($newPhoto !== null) {
                    $newPhotoPath = $photoDirectory . DIRECTORY_SEPARATOR . $newPhoto;
                    if (is_file($newPhotoPath) && !@unlink($newPhotoPath)) {
                        error_log('Unable to remove unreferenced profile photo for user ' . $userId);
                    }
                }
                if ($exception->getCode() === '23000') {
                    $error = 'Email tersebut sudah digunakan oleh akun lain.';
                } else {
                    error_log('Update user profile error: ' . $exception->getMessage());
                    $error = 'Profil gagal diperbarui. Silakan coba lagi.';
                }
            }
        }
    }
}

$photoName = is_string($profile['profile_photo'] ?? null)
    && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $profile['profile_photo'])
        ? $profile['profile_photo']
        : '';
$photoUrl = $photoName !== ''
    ? base_url('user/profile_photo.php')
    : '';
$pageTitle = 'Profil Saya';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main profile-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">PROFIL AKUN</span>
                <h1>Profil saya</h1>
                <p>Perbarui data diri yang kamu daftarkan di PsychCare.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error profile-alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="notice profile-success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <section class="panel profile-panel">
            <form class="stack-form profile-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="profile-photo-section">
                    <?php if ($photoUrl !== ''): ?>
                        <img class="profile-photo-preview" src="<?= e($photoUrl) ?>" alt="Foto profil saat ini">
                    <?php else: ?>
                        <div class="profile-photo-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></div>
                    <?php endif; ?>
                    <div class="profile-photo-controls">
                        <h2>Foto profil</h2>
                        <p>Pilih foto JPG, PNG, atau WebP. Ukuran maksimal 2 MB.</p>
                        <label for="profile_photo">Unggah atau ganti foto</label>
                        <input id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                        <?php if ($photoUrl !== ''): ?>
                            <label class="profile-remove-photo"><input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini</label>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-fields">
                    <div>
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?= e($profile['name']) ?>">
                    </div>
                    <div>
                        <label for="birth_date">Tanggal lahir</label>
                        <input id="birth_date" type="date" name="birth_date" required max="<?= e((new DateTimeImmutable('today'))->format('Y-m-d')) ?>" value="<?= e($profile['birth_date'] ?? '') ?>">
                        <small class="muted">Tanggal lahir digunakan untuk menentukan kategori screening.</small>
                    </div>
                    <div>
                        <label for="gender">Jenis kelamin</label>
                        <select id="gender" name="gender" required>
                            <option value="">Pilih jenis kelamin</option>
                            <option value="Perempuan" <?= $profile['gender'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            <option value="Laki-laki" <?= $profile['gender'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="Memilih tidak menjawab" <?= $profile['gender'] === 'Memilih tidak menjawab' ? 'selected' : '' ?>>Memilih tidak menjawab</option>
                        </select>
                    </div>
                    <div>
                        <label for="phone">Nomor HP</label>
                        <input id="phone" type="tel" name="phone" required maxlength="20" autocomplete="tel" value="<?= e($profile['phone'] ?? '') ?>">
                    </div>
                    <div class="profile-field-wide">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($profile['email']) ?>">
                    </div>
                </div>

                <p class="muted profile-password-note">Kata sandi tidak ditampilkan di halaman profil.</p>
                <button class="btn profile-save-button" type="submit">Simpan perubahan</button>
            </form>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
