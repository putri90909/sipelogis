<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

if (empty($_SESSION['admin_settings_csrf'])) {
    $_SESSION['admin_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_settings_csrf'];
$error = '';
$success = '';
$whatsappStmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = 'official_whatsapp'");
$whatsappStmt->execute();
$whatsappNumber = (string) $whatsappStmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedNumber = trim(is_string($_POST['whatsapp_number'] ?? null) ? $_POST['whatsapp_number'] : '');
    $digits = preg_replace('/\D+/', '', $submittedNumber);
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
    if (strlen($digits) < 8 || strlen($digits) > 15) {
        $error = 'Masukkan nomor WhatsApp internasional yang valid, 8 sampai 15 digit termasuk kode negara.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO app_settings (setting_key, setting_value)
             VALUES ('official_whatsapp', ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
        $stmt->execute([$digits]);
        $whatsappNumber = $digits;
        $success = 'Nomor WhatsApp Admin PUSPAGA berhasil diperbarui.';
    }
}

$pageTitle = 'Pengaturan Layanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-settings-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Pengaturan layanan</h1>
                <p>Kelola kanal resmi yang digunakan untuk permintaan konsultasi lanjutan.</p>
            </div>
        </div>
        <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>
        <section class="panel admin-panel admin-settings-panel">
            <div class="panel-heading">
                <div>
                    <h3>WhatsApp Admin PUSPAGA</h3>
                    <p>Masukkan kode negara dan nomor tanpa tanda plus, spasi, atau tanda baca (contoh format: 62812...).</p>
                </div>
            </div>
            <form method="post" class="stack-form" data-prevent-double-submit>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="whatsapp_number">Nomor WhatsApp resmi</label>
                <input id="whatsapp_number" name="whatsapp_number" inputmode="tel" maxlength="24" required value="<?= e($whatsappNumber) ?>">
                <button class="btn" type="submit">Simpan nomor WhatsApp</button>
            </form>
        </section>
        <section class="panel admin-panel admin-settings-followups" style="margin-top:24px">
            <h3>Pengelolaan jadwal psikolog</h3>
            <p>Jadwal konsultasi lanjutan yang telah disepakati dapat dibuat dan diperbarui oleh admin melalui halaman jadwal. Pengguna akan melihat tanggal, jam, psikolog, metode, dan lokasi jika tatap muka.</p>
            <a class="btn btn-light" href="<?= base_url('counselor/followups.php') ?>">Buka jadwal konsultasi lanjutan →</a>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
