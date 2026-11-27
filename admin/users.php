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

    if (($_POST['action'] ?? '') === 'update_profile') {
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
        $title = trim(is_string($_POST['professional_title'] ?? null) ? $_POST['professional_title'] : 'Psikolog PUSPAGA');
        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $error = 'Nama psikolog harus terdiri dari 2 sampai 100 karakter.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = 'Masukkan alamat email yang valid.';
        } elseif (strlen($password) < 8) {
            $error = 'Kata sandi psikolog minimal 8 karakter.';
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
                <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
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
                        <tr><th>Nama</th><th>Tanggal lahir</th><th>Kategori umur</th><th>Jenis kelamin</th><th>Nomor HP</th><th>Email</th><th>Terdaftar</th></tr>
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
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$respondents): ?>
                            <tr><td colspan="7"><div class="empty-state"><p>Belum ada akun responden.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
