<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

if (empty($_SESSION['admin_appointments_csrf'])) {
    $_SESSION['admin_appointments_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_appointments_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $roomIdRaw = $_POST['room_id'] ?? 0;
    $roomId = filter_var(is_scalar($roomIdRaw) ? $roomIdRaw : 0, FILTER_VALIDATE_INT);
    $attendance = is_string($_POST['attendance_status'] ?? null) ? $_POST['attendance_status'] : '';
    if ($roomId === false || $roomId < 1 || !in_array($attendance, ['pending', 'present', 'absent'], true)) {
        http_response_code(400);
        exit('Data kehadiran tidak valid.');
    }
    $stmt = $pdo->prepare(
        'UPDATE chat_rooms SET attendance_status = ? WHERE id = ? AND scheduled_at IS NOT NULL'
    );
    $stmt->execute([$attendance, (int) $roomId]);

    $_SESSION['admin_appointments_success'] = 'Status kehadiran berhasil disimpan.';
    header('Location: ' . base_url('admin/appointments.php'));
    exit;
}

$stmt = $pdo->query(
    "SELECT r.id, r.status, r.scheduled_at, r.attendance_status,
            u.name AS user_name, c.name AS counselor_name
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     JOIN users c ON c.id = r.counselor_id
     WHERE r.scheduled_at IS NOT NULL
     ORDER BY r.scheduled_at DESC, r.id DESC"
);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
$success = (string) ($_SESSION['admin_appointments_success'] ?? '');
unset($_SESSION['admin_appointments_success']);
$attendanceLabels = [
    'pending' => 'Belum dikonfirmasi',
    'present' => 'Hadir',
    'absent' => 'Tidak hadir',
];
$statusLabels = [
    'pending' => 'Menunggu Psikolog',
    'active' => 'Sedang Berlangsung',
    'closed' => 'Selesai',
    'rejected' => 'Ditolak',
];
$attendanceClasses = [
    'pending' => 'pending',
    'present' => 'present',
    'absent' => 'absent',
];
$statusClasses = [
    'pending' => 'pending',
    'active' => 'active',
    'closed' => 'closed',
    'rejected' => 'rejected',
];

$pageTitle = 'Kehadiran Psikolog';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-appointments-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Jadwal konsultasi</h1>
                <p>Konfirmasi kehadiran psikolog pada jadwal yang diajukan pengguna.</p>
            </div>
        </div>
        <?php if ($success !== ''): ?><div class="notice" role="status"><?= e($success) ?></div><?php endif; ?>
        <section class="panel admin-panel admin-appointments-panel">
            <div class="table-wrap admin-table-wrap">
                <table>
                    <thead>
                        <tr><th>Pengguna</th><th>Psikolog</th><th>Jadwal</th><th>Status sesi</th><th>Kehadiran</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?= e($appointment['user_name']) ?></td>
                                <td><?= e($appointment['counselor_name']) ?></td>
                                <td><?= e(date('d M Y H:i', strtotime($appointment['scheduled_at']))) ?></td>
                                <td><span class="soft-tag admin-status-badge admin-status-<?= e($statusClasses[$appointment['status']] ?? 'unknown') ?>"><?= e($statusLabels[$appointment['status']] ?? $appointment['status']) ?></span></td>
                                <td>
                                    <form method="post" class="inline-form" data-prevent-double-submit>
                                        <input type="hidden" name="room_id" value="<?= (int) $appointment['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <select name="attendance_status" aria-label="Status kehadiran psikolog" class="admin-attendance-select admin-attendance-select-<?= e($attendanceClasses[$appointment['attendance_status']] ?? 'pending') ?>">
                                            <?php foreach ($attendanceLabels as $value => $label): ?>
                                                <option value="<?= e($value) ?>" <?= $appointment['attendance_status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-small" type="submit">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$appointments): ?>
                            <tr><td colspan="5"><div class="empty-state"><p>Belum ada jadwal konsultasi.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>