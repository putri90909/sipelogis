<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$userId = (int) current_user()['id'];
if (empty($_SESSION['appointments_csrf'])) {
    $_SESSION['appointments_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['appointments_csrf'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $notificationRaw = $_POST['notification_id'] ?? 0;
    $notificationId = filter_var(
        is_scalar($notificationRaw) ? $notificationRaw : 0,
        FILTER_VALIDATE_INT
    );
    if ($notificationId === false || $notificationId < 1) {
        $error = 'Notifikasi tidak ditemukan.';
    } else {
        $stmt = $pdo->prepare(
            'UPDATE user_notifications
             SET read_at = NOW()
             WHERE id = ? AND user_id = ? AND read_at IS NULL'
        );
        $stmt->execute([$notificationId, $userId]);
        header('Location: ' . base_url('user/appointments.php'));
        exit;
    }
}

$stmt = $pdo->prepare(
    "UPDATE consultation_followups
     SET status = 'pending_confirmation'
     WHERE user_id = ?
       AND status = 'scheduled'
       AND scheduled_at <= NOW()"
);
$stmt->execute([$userId]);

$notificationStmt = $pdo->prepare(
    'SELECT id, message, created_at, read_at
     FROM user_notifications
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 20'
);
$notificationStmt->execute([$userId]);
$notifications = $notificationStmt->fetchAll(PDO::FETCH_ASSOC);
$unreadCountStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM user_notifications
     WHERE user_id = ? AND read_at IS NULL'
);
$unreadCountStmt->execute([$userId]);
$unreadNotificationCount = (int) $unreadCountStmt->fetchColumn();

$appointmentStmt = $pdo->prepare(
    'SELECT f.*, c.name AS counselor_name
     FROM consultation_followups f
     JOIN users c ON c.id = f.counselor_id
     WHERE f.user_id = ?
     ORDER BY f.scheduled_at ASC, f.id DESC'
);
$appointmentStmt->execute([$userId]);
$allAppointments = $appointmentStmt->fetchAll(PDO::FETCH_ASSOC);
$completedSessionStmt = $pdo->prepare(
    "SELECT r.id, r.scheduled_at, r.consultation_completed_at,
            r.attendance_status, r.counselor_result, c.name AS counselor_name
     FROM chat_rooms r
     JOIN users c ON c.id = r.counselor_id
     WHERE r.user_id = ?
       AND r.consultation_completed_at IS NOT NULL
     ORDER BY r.consultation_completed_at DESC, r.id DESC"
);
$completedSessionStmt->execute([$userId]);
$completedSessions = $completedSessionStmt->fetchAll(PDO::FETCH_ASSOC);
$upcomingAppointments = [];
$consultationHistory = [];
$reminders = [];
$statusLabels = [
    'scheduled' => 'Terjadwal',
    'pending_confirmation' => 'Menunggu konfirmasi',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
$statusClasses = [
    'scheduled' => 'scheduled',
    'pending_confirmation' => 'pending_confirmation',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
];
$methodLabels = [
    'online' => 'Online',
    'in_person' => 'Tatap muka',
];
$now = time();

foreach ($allAppointments as $appointment) {
    $scheduledTimestamp = strtotime($appointment['scheduled_at']);
    $isHistory = in_array($appointment['status'], ['completed', 'cancelled'], true)
        || $scheduledTimestamp < $now;

    if ($isHistory) {
        $consultationHistory[] = $appointment;
        continue;
    }

    $upcomingAppointments[] = $appointment;
    $timeUntilAppointment = $scheduledTimestamp - $now;
    if ($timeUntilAppointment > 0 && $timeUntilAppointment <= 86400) {
        $reminders[] = $appointment;
    }
}

$pageTitle = 'Jadwal Konsultasi Saya';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main appointments-main">
        <div class="page-head appointments-page-head">
            <div>
                <span class="eyebrow">RUANG DUKUNGAN</span>
                <h1>Jadwal Konsultasi Saya</h1>
                <p>Lihat jadwal lanjutan, pengingat, dan riwayat konsultasimu.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?><div class="alert error appointments-error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <?php if ($reminders): ?>
            <?php foreach ($reminders as $reminder): ?>
                <div class="notice appointments-reminder">
                    <span class="appointments-reminder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <div>
                    <b>Pengingat konsultasi</b>
                    <p>Konsultasimu dengan <?= e($reminder['counselor_name']) ?> akan berlangsung pada
                        <?= e(date('d M Y', strtotime($reminder['scheduled_at']))) ?> pukul
                        <?= e(date('H:i', strtotime($reminder['scheduled_at']))) ?>.
                    </p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <section class="panel appointments-panel appointments-notifications">
            <div class="panel-heading appointments-section-heading">
                <div>
                    <h3>Notifikasi</h3>
                    <p>Pembaruan jadwal dari konselor atau admin.</p>
                </div>
                <?php if ($unreadNotificationCount > 0): ?><span class="soft-tag appointments-unread-count"><?= $unreadNotificationCount ?> belum dibaca</span><?php endif; ?>
            </div>
            <?php if (!$notifications): ?>
                <div class="empty-state appointments-empty-state">
                    <span class="appointments-empty-icon" aria-hidden="true">♡</span>
                    <p>Tidak ada notifikasi.</p>
                    <small>Pembaruan jadwal akan tampil di sini.</small>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <?php $isUnread = $notification['read_at'] === null; ?>
                    <div class="list-row appointment-notification<?= $isUnread ? ' is-unread' : ' is-read' ?>">
                        <div class="round-icon appointment-notification-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg></div>
                        <div class="grow appointment-notification-content">
                            <b><?= e($notification['message']) ?></b>
                            <small class="appointment-notification-date"><?= e(date('d M Y', strtotime($notification['created_at']))) ?> <span aria-hidden="true">·</span> <?= e(date('H:i', strtotime($notification['created_at']))) ?></small>
                        </div>
                        <?php if ($isUnread): ?>
                            <span class="appointment-read-badge is-unread">Belum dibaca</span>
                            <form method="post" class="appointment-read-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
                                <button class="btn btn-small btn-light appointment-read-button" type="submit">Tandai dibaca</button>
                            </form>
                        <?php else: ?>
                            <span class="appointment-read-badge is-read">Sudah dibaca</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="panel appointments-panel appointments-upcoming">
            <div class="panel-heading appointments-section-heading"><div><h3>Jadwal mendatang</h3><p>Konsultasi lanjutan yang belum masuk riwayat.</p></div></div>
            <?php if (!$upcomingAppointments): ?>
                <div class="empty-state appointments-empty-state">
                    <span class="appointments-empty-icon" aria-hidden="true">▦</span>
                    <p>Belum ada jadwal konsultasi mendatang.</p>
                    <small>Jadwal yang dibuat konselor akan tampil otomatis di sini.</small>
                </div>
            <?php else: ?>
                <?php foreach ($upcomingAppointments as $appointment): ?>
                    <?php $appointmentStatusClass = $statusClasses[$appointment['status']] ?? 'unknown'; ?>
                    <article class="appointments-item appointments-upcoming-item">
                        <div class="appointments-item-heading">
                            <b class="appointments-counselor-name"><?= e($appointment['counselor_name']) ?></b>
                            <span class="soft-tag appointment-status appointment-status-<?= e($appointmentStatusClass) ?>"><?= e($statusLabels[$appointment['status']] ?? $appointment['status']) ?></span>
                        </div>
                        <div class="appointments-meta">
                            <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><b>Tanggal</b><?= e(date('d M Y', strtotime($appointment['scheduled_at']))) ?></span>
                            <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><b>Waktu</b><?= e(date('H:i', strtotime($appointment['scheduled_at']))) ?></span>
                            <span><span class="appointments-meta-icon" aria-hidden="true">◎</span><b>Metode</b><?= e($methodLabels[$appointment['method']] ?? $appointment['method']) ?></span>
                        </div>
                        <?php if ($appointment['method'] === 'in_person' && $appointment['location']): ?>
                            <p class="appointments-description"><b>Lokasi:</b> <?= e($appointment['location']) ?></p>
                        <?php endif; ?>
                        <p class="appointments-description"><b>Keterangan:</b> <?= e($appointment['purpose']) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="panel appointments-panel appointments-completed">
            <div class="panel-heading appointments-section-heading"><div><h3>Riwayat konsultasi sebelumnya</h3><p>Ringkasan dari sesi bersama konselor.</p></div></div>
            <?php if (!$completedSessions): ?>
                <div class="empty-state appointments-empty-state">
                    <span class="appointments-empty-icon" aria-hidden="true">↺</span>
                    <p>Belum ada sesi konsultasi yang selesai.</p>
                    <small>Ringkasan sesi akan tersedia setelah konsultasi selesai.</small>
                </div>
            <?php else: ?>
                <?php foreach ($completedSessions as $session): ?>
                    <article class="appointments-item appointments-completed-item">
                        <div class="appointments-item-heading">
                            <b class="appointments-counselor-name"><?= e($session['counselor_name']) ?></b>
                            <span class="soft-tag appointment-status appointment-status-completed">Selesai</span>
                        </div>
                        <?php if ($session['scheduled_at']): ?>
                            <div class="appointments-meta">
                                <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><b>Tanggal</b><?= e(date('d M Y', strtotime($session['scheduled_at']))) ?></span>
                                <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><b>Waktu</b><?= e(date('H:i', strtotime($session['scheduled_at']))) ?></span>
                            </div>
                        <?php endif; ?>
                        <p class="appointments-completed-date">Konsultasi selesai <?= e(date('d M Y', strtotime($session['consultation_completed_at']))) ?> pukul <?= e(date('H:i', strtotime($session['consultation_completed_at']))) ?></p>
                        <?php if ($session['counselor_result']): ?>
                            <p class="appointments-description"><?= nl2br(e($session['counselor_result'])) ?></p>
                        <?php else: ?>
                            <p class="muted small appointments-description">Tidak ada ringkasan sesi yang dibagikan.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="panel appointments-panel appointments-history">
            <div class="panel-heading appointments-section-heading"><div><h3>Riwayat konsultasi</h3><p>Jadwal yang sudah selesai, dibatalkan, atau telah berlalu.</p></div></div>
            <?php if (!$consultationHistory): ?>
                <div class="empty-state appointments-empty-state">
                    <span class="appointments-empty-icon" aria-hidden="true">↺</span>
                    <p>Belum ada riwayat konsultasi lanjutan.</p>
                    <small>Jadwal yang selesai atau dibatalkan akan tampil di sini.</small>
                </div>
            <?php else: ?>
                <?php foreach (array_reverse($consultationHistory) as $appointment): ?>
                    <?php $appointmentStatusClass = $statusClasses[$appointment['status']] ?? 'unknown'; ?>
                    <article class="appointments-item appointments-history-item">
                        <div class="appointments-item-heading">
                            <b class="appointments-counselor-name"><?= e($appointment['counselor_name']) ?></b>
                            <span class="soft-tag appointment-status appointment-status-<?= e($appointmentStatusClass) ?>"><?= e($statusLabels[$appointment['status']] ?? $appointment['status']) ?></span>
                        </div>
                        <div class="appointments-meta">
                            <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><b>Tanggal</b><?= e(date('d M Y', strtotime($appointment['scheduled_at']))) ?></span>
                            <span><svg class="appointments-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><b>Waktu</b><?= e(date('H:i', strtotime($appointment['scheduled_at']))) ?></span>
                            <span><span class="appointments-meta-icon" aria-hidden="true">◎</span><b>Metode</b><?= e($methodLabels[$appointment['method']] ?? $appointment['method']) ?></span>
                        </div>
                        <?php if ($appointment['method'] === 'in_person' && $appointment['location']): ?>
                            <p class="appointments-description"><b>Lokasi:</b> <?= e($appointment['location']) ?></p>
                        <?php endif; ?>
                        <p class="appointments-description"><b>Keterangan:</b> <?= e($appointment['purpose']) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
