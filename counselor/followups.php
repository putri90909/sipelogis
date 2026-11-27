<?php
require __DIR__ . '/../config/app.php';
require_role(['counselor', 'admin']);

$currentUser = current_user();
$isAdmin = $currentUser['role'] === 'admin';
$actorId = (int) $currentUser['id'];
$error = '';
$success = '';
$minimumSchedule = (new DateTimeImmutable())->modify('+1 minute')->format('Y-m-d\TH:i');
$statusLabels = [
    'scheduled' => 'Terjadwal',
    'pending_confirmation' => 'Menunggu konfirmasi',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
$statusClasses = [
    'scheduled' => 'scheduled',
    'pending_confirmation' => 'pending',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
];
$methodLabels = [
    'online' => 'Online',
    'in_person' => 'Tatap muka',
];

if (empty($_SESSION['followup_csrf'])) {
    $_SESSION['followup_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['followup_csrf'];
$isFollowupScheduleAvailable = static function (
    int $counselorId,
    string $scheduledAt,
    ?int $excludeFollowupId = null
) use ($pdo): bool {
    $followupExclusion = $excludeFollowupId === null ? '' : ' AND id <> ?';
    $stmt = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM chat_rooms
             WHERE counselor_id = ? AND scheduled_at = ? AND status IN ('pending', 'active'))
            +
            (SELECT COUNT(*) FROM consultation_followups
             WHERE counselor_id = ? AND scheduled_at = ?
               AND status IN ('scheduled', 'pending_confirmation')"
            . $followupExclusion . ')'
    );
    $params = [$counselorId, $scheduledAt, $counselorId, $scheduledAt];
    if ($excludeFollowupId !== null) {
        $params[] = $excludeFollowupId;
    }
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() === 0;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $followupRaw = $_POST['followup_id'] ?? 0;
    $followupId = filter_var(is_scalar($followupRaw) ? $followupRaw : 0, FILTER_VALIDATE_INT);
    $followupId = $followupId === false ? 0 : (int) $followupId;

    if ($action === 'create') {
        $sourceRaw = $_POST['source_room_id'] ?? 0;
        $sourceRoomId = filter_var(is_scalar($sourceRaw) ? $sourceRaw : 0, FILTER_VALIDATE_INT);
        $sourceRoomId = $sourceRoomId === false ? 0 : (int) $sourceRoomId;
        $scheduleInput = is_string($_POST['scheduled_at'] ?? null) ? trim($_POST['scheduled_at']) : '';
        $scheduledAt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $scheduleInput);
        $dateErrors = DateTimeImmutable::getLastErrors();
        $method = is_string($_POST['method'] ?? null) ? $_POST['method'] : '';
        $location = is_string($_POST['location'] ?? null) ? trim($_POST['location']) : '';
        $purpose = is_string($_POST['purpose'] ?? null) ? trim($_POST['purpose']) : '';
        $validDate = $scheduledAt
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $scheduledAt->format('Y-m-d\TH:i') === $scheduleInput
            && $scheduledAt > new DateTimeImmutable();

        if (!$sourceRoomId || !$validDate || !in_array($method, ['online', 'in_person'], true)) {
            $error = 'Pilih konsultasi sebelumnya, jadwal mendatang, dan metode konsultasi yang valid.';
        } elseif ($method === 'in_person' && ($location === '' || mb_strlen($location) > 255)) {
            $error = 'Lokasi wajib diisi untuk konsultasi tatap muka (maksimal 255 karakter).';
        } elseif (mb_strlen($purpose) < 3 || mb_strlen($purpose) > 500) {
            $error = 'Keterangan tujuan konsultasi harus berisi 3 sampai 500 karakter.';
        } else {
            $sourceSql = "SELECT r.id, r.user_id, r.counselor_id, u.name AS user_name
                          FROM chat_rooms r
                          JOIN users u ON u.id = r.user_id
                          WHERE r.id = ?
                            AND r.status = 'closed'
                            AND r.consultation_completed_at IS NOT NULL";
            $sourceParams = [$sourceRoomId];
            if (!$isAdmin) {
                $sourceSql .= ' AND r.counselor_id = ?';
                $sourceParams[] = $actorId;
            }
            $sourceStmt = $pdo->prepare($sourceSql);
            $sourceStmt->execute($sourceParams);
            $source = $sourceStmt->fetch(PDO::FETCH_ASSOC);

            if (!$source) {
                $error = 'Jadwal lanjutan hanya dapat dibuat untuk pengguna yang pernah menyelesaikan konsultasi dengan Anda.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $counselorLock = $pdo->prepare(
                        "SELECT id FROM users WHERE id = ? AND role = 'counselor' FOR UPDATE"
                    );
                    $counselorLock->execute([(int) $source['counselor_id']]);
                    if (!$counselorLock->fetchColumn()) {
                        throw new RuntimeException('Follow-up counselor is no longer available.');
                    }
                    $scheduledAtValue = $scheduledAt->format('Y-m-d H:i:s');
                    if (!$isFollowupScheduleAvailable((int) $source['counselor_id'], $scheduledAtValue)) {
                        $pdo->rollBack();
                        $error = 'Jadwal konselor pada waktu tersebut sudah terisi. Pilih waktu lain.';
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO consultation_followups
                                (source_room_id, user_id, counselor_id, scheduled_at, method, location, purpose)
                             VALUES (?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([
                            $sourceRoomId,
                            $source['user_id'],
                            $source['counselor_id'],
                            $scheduledAtValue,
                            $method,
                            $method === 'in_person' ? $location : null,
                            $purpose,
                        ]);
                        $newFollowupId = (int) $pdo->lastInsertId();
                        $notification = $pdo->prepare(
                            'INSERT INTO user_notifications (user_id, followup_id, message)
                             VALUES (?, ?, ?)'
                        );
                        $notification->execute([
                            $source['user_id'],
                            $newFollowupId,
                            'Konselor membuat jadwal konsultasi lanjutan pada '
                                . $scheduledAt->format('d-m-Y H:i') . '.',
                        ]);
                        $pdo->commit();
                        header('Location: ' . base_url('counselor/followups.php?saved=created'));
                        exit;
                    }
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Create consultation follow-up error: ' . $exception->getMessage());
                    $error = 'Jadwal lanjutan gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    } elseif (in_array($action, ['update', 'cancel', 'complete'], true) && $followupId > 0) {
        $ownerSql = 'SELECT * FROM consultation_followups WHERE id = ?';
        $ownerParams = [$followupId];
        if (!$isAdmin) {
            $ownerSql .= ' AND counselor_id = ?';
            $ownerParams[] = $actorId;
        }
        $ownerStmt = $pdo->prepare($ownerSql);
        $ownerStmt->execute($ownerParams);
        $followup = $ownerStmt->fetch(PDO::FETCH_ASSOC);

        if (!$followup) {
            $error = 'Jadwal tidak ditemukan atau Anda tidak memiliki akses.';
        } elseif (in_array($followup['status'], ['completed', 'cancelled'], true)) {
            $error = 'Jadwal yang sudah selesai atau dibatalkan tidak dapat diubah.';
        } elseif ($action === 'cancel') {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    "UPDATE consultation_followups SET status = 'cancelled'
                     WHERE id = ? AND status IN ('scheduled', 'pending_confirmation')"
                );
                $stmt->execute([$followupId]);
                if (!$stmt->rowCount()) {
                    throw new RuntimeException('Follow-up cancellation did not change a row.');
                }
                $notification = $pdo->prepare(
                    'INSERT INTO user_notifications (user_id, followup_id, message)
                     VALUES (?, ?, ?)'
                );
                $notification->execute([
                    $followup['user_id'],
                    $followupId,
                    'Jadwal konsultasi lanjutan tanggal '
                        . date('d-m-Y H:i', strtotime($followup['scheduled_at']))
                        . ' dibatalkan.',
                ]);
                $pdo->commit();
                header('Location: ' . base_url('counselor/followups.php?saved=cancelled'));
                exit;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Cancel consultation follow-up error: ' . $exception->getMessage());
                $error = 'Jadwal gagal dibatalkan. Silakan coba lagi.';
            }
        } elseif ($action === 'complete') {
            if (strtotime($followup['scheduled_at']) > time()) {
                $error = 'Jadwal mendatang belum dapat ditandai selesai.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare(
                        "UPDATE consultation_followups SET status = 'completed'
                         WHERE id = ? AND status IN ('scheduled', 'pending_confirmation')"
                    );
                    $stmt->execute([$followupId]);
                    if (!$stmt->rowCount()) {
                        throw new RuntimeException('Follow-up completion did not change a row.');
                    }
                    $notification = $pdo->prepare(
                        'INSERT INTO user_notifications (user_id, followup_id, message)
                         VALUES (?, ?, ?)'
                    );
                    $notification->execute([
                        $followup['user_id'],
                        $followupId,
                        'Konsultasi lanjutan tanggal '
                            . date('d-m-Y H:i', strtotime($followup['scheduled_at']))
                            . ' telah ditandai selesai.',
                    ]);
                    $pdo->commit();
                    header('Location: ' . base_url('counselor/followups.php?saved=completed'));
                    exit;
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Complete consultation follow-up error: ' . $exception->getMessage());
                    $error = 'Jadwal gagal diperbarui. Silakan coba lagi.';
                }
            }
        } else {
            $scheduleInput = is_string($_POST['scheduled_at'] ?? null) ? trim($_POST['scheduled_at']) : '';
            $scheduledAt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $scheduleInput);
            $dateErrors = DateTimeImmutable::getLastErrors();
            $method = is_string($_POST['method'] ?? null) ? $_POST['method'] : '';
            $location = is_string($_POST['location'] ?? null) ? trim($_POST['location']) : '';
            $purpose = is_string($_POST['purpose'] ?? null) ? trim($_POST['purpose']) : '';
            $validDate = $scheduledAt
                && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
                && $scheduledAt->format('Y-m-d\TH:i') === $scheduleInput
                && $scheduledAt > new DateTimeImmutable();

            if (!$validDate || !in_array($method, ['online', 'in_person'], true)) {
                $error = 'Masukkan jadwal mendatang dan metode konsultasi yang valid.';
            } elseif ($method === 'in_person' && ($location === '' || mb_strlen($location) > 255)) {
                $error = 'Lokasi wajib diisi untuk konsultasi tatap muka (maksimal 255 karakter).';
            } elseif (mb_strlen($purpose) < 3 || mb_strlen($purpose) > 500) {
                $error = 'Keterangan tujuan konsultasi harus berisi 3 sampai 500 karakter.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $counselorLock = $pdo->prepare(
                        "SELECT id FROM users WHERE id = ? AND role = 'counselor' FOR UPDATE"
                    );
                    $counselorLock->execute([(int) $followup['counselor_id']]);
                    if (!$counselorLock->fetchColumn()) {
                        throw new RuntimeException('Follow-up counselor is no longer available.');
                    }
                    $scheduledAtValue = $scheduledAt->format('Y-m-d H:i:s');
                    if (!$isFollowupScheduleAvailable(
                        (int) $followup['counselor_id'],
                        $scheduledAtValue,
                        $followupId
                    )) {
                        $pdo->rollBack();
                        $error = 'Jadwal konselor pada waktu tersebut sudah terisi. Pilih waktu lain.';
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE consultation_followups
                             SET scheduled_at = ?, method = ?, location = ?, purpose = ?, status = 'scheduled'
                             WHERE id = ? AND status IN ('scheduled', 'pending_confirmation')"
                        );
                        $stmt->execute([
                            $scheduledAtValue,
                            $method,
                            $method === 'in_person' ? $location : null,
                            $purpose,
                            $followupId,
                        ]);
                        if (!$stmt->rowCount()) {
                            throw new RuntimeException('Follow-up update did not change a row.');
                        }
                        $notification = $pdo->prepare(
                            'INSERT INTO user_notifications (user_id, followup_id, message)
                             VALUES (?, ?, ?)'
                        );
                        $notification->execute([
                            $followup['user_id'],
                            $followupId,
                            'Jadwal konsultasi lanjutan diperbarui menjadi '
                                . $scheduledAt->format('d-m-Y H:i') . '.',
                        ]);
                        $pdo->commit();
                        header('Location: ' . base_url('counselor/followups.php?saved=updated'));
                        exit;
                    }
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Update consultation follow-up error: ' . $exception->getMessage());
                    $error = 'Perubahan jadwal gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    } else {
        $error = 'Permintaan tidak valid.';
    }
}

if (isset($_GET['saved'])) {
    $success = [
        'created' => 'Jadwal konsultasi lanjutan berhasil dibuat dan pengguna telah diberi notifikasi.',
        'updated' => 'Jadwal berhasil diperbarui dan pengguna telah diberi notifikasi.',
        'cancelled' => 'Jadwal berhasil dibatalkan dan pengguna telah diberi notifikasi.',
        'completed' => 'Konsultasi ditandai selesai dan dipindahkan ke riwayat.',
    ][$_GET['saved']] ?? '';
}

$sourceSql = "SELECT r.id, r.consultation_completed_at,
                     u.name AS user_name, c.name AS counselor_name
              FROM chat_rooms r
              JOIN users u ON u.id = r.user_id
              JOIN users c ON c.id = r.counselor_id
              WHERE r.status = 'closed'
                AND r.consultation_completed_at IS NOT NULL";
$sourceParams = [];
if (!$isAdmin) {
    $sourceSql .= ' AND r.counselor_id = ?';
    $sourceParams[] = $actorId;
}
$sourceSql .= ' ORDER BY r.consultation_completed_at DESC, r.id DESC';
$sourceStmt = $pdo->prepare($sourceSql);
$sourceStmt->execute($sourceParams);
$completedConsultations = $sourceStmt->fetchAll(PDO::FETCH_ASSOC);

$pendingUpdateSql = "UPDATE consultation_followups
                     SET status = 'pending_confirmation'
                     WHERE status = 'scheduled' AND scheduled_at <= NOW()";
$pendingUpdateParams = [];
if (!$isAdmin) {
    $pendingUpdateSql .= ' AND counselor_id = ?';
    $pendingUpdateParams[] = $actorId;
}
$pendingUpdate = $pdo->prepare($pendingUpdateSql);
$pendingUpdate->execute($pendingUpdateParams);

$followupSql = 'SELECT f.*, u.name AS user_name, c.name AS counselor_name
                FROM consultation_followups f
                JOIN users u ON u.id = f.user_id
                JOIN users c ON c.id = f.counselor_id';
$followupParams = [];
if (!$isAdmin) {
    $followupSql .= ' WHERE f.counselor_id = ?';
    $followupParams[] = $actorId;
}
$followupSql .= " ORDER BY CASE WHEN f.status IN ('completed', 'cancelled') THEN 1 ELSE 0 END,
                  f.scheduled_at ASC, f.id DESC";
$followupStmt = $pdo->prepare($followupSql);
$followupStmt->execute($followupParams);
$followups = $followupStmt->fetchAll(PDO::FETCH_ASSOC);
$upcoming = [];
$history = [];
foreach ($followups as $followup) {
    if (in_array($followup['status'], ['completed', 'cancelled'], true)
        || strtotime($followup['scheduled_at']) < time()) {
        $history[] = $followup;
    } else {
        $upcoming[] = $followup;
    }
}

$pageTitle = 'Jadwal Konsultasi Lanjutan';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main counselor-main counselor-followups-main">
        <div class="page-head">
            <div>
                <span class="eyebrow"><?= $isAdmin ? 'ADMINISTRATOR' : 'RUANG DUKUNGAN' ?></span>
                <h1>Jadwal konsultasi lanjutan</h1>
                <p>Buat dan kelola jadwal lanjutan berdasarkan konsultasi yang telah selesai.</p>
            </div>
        </div>
        <?php if ($error !== ''): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>

        <section class="panel counselor-followups-panel counselor-followup-create">
            <div class="panel-heading">
                <div>
                    <h3>Buat jadwal baru</h3>
                    <p>Pilih pengguna dari sesi konsultasi yang sudah selesai.</p>
                </div>
            </div>
            <?php if (!$completedConsultations): ?>
                <div class="empty-state">
                    <p>Belum ada konsultasi selesai yang dapat dijadwalkan tindak lanjut.</p>
                    <small>
                        Pengguna akan muncul di sini setelah sesi konsultasinya selesai:
                        psikolog menerima permintaan, kehadiran dikonfirmasi, lalu psikolog menyimpan hasil konsultasi.
                        Setelah itu, buat jadwal berikutnya di halaman ini dan pengguna akan menerima notifikasi.
                    </small>
                    <a class="btn btn-light" href="<?= base_url($isAdmin ? 'admin/appointments.php' : 'counselor/requests.php') ?>">
                        <?= $isAdmin ? 'Lihat konfirmasi kehadiran' : 'Lihat permintaan curhat' ?>
                    </a>
                </div>
            <?php else: ?>
                <form method="post" class="stack-form" data-prevent-double-submit>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="create">
                    <label for="source_room_id">Konsultasi sebelumnya</label>
                    <select id="source_room_id" name="source_room_id" required>
                        <option value="">Pilih pengguna dan sesi</option>
                        <?php foreach ($completedConsultations as $consultation): ?>
                            <option value="<?= (int) $consultation['id'] ?>">
                                <?= e($consultation['user_name']) ?> · <?= e($consultation['counselor_name']) ?> · <?= e(date('d M Y', strtotime($consultation['consultation_completed_at']))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label for="new_scheduled_at">Tanggal dan jam</label>
                    <input id="new_scheduled_at" type="datetime-local" name="scheduled_at" min="<?= e($minimumSchedule) ?>" required>
                    <label for="new_method">Metode konsultasi</label>
                    <select id="new_method" name="method" required>
                        <option value="online">Online</option>
                        <option value="in_person">Tatap muka</option>
                    </select>
                    <div data-location-field>
                        <label for="new_location">Lokasi tatap muka</label>
                        <input id="new_location" name="location" maxlength="255" placeholder="Alamat atau lokasi konsultasi">
                    </div>
                    <label for="new_purpose">Tujuan atau keterangan singkat</label>
                    <textarea id="new_purpose" name="purpose" rows="3" maxlength="500" required placeholder="Contoh: tindak lanjut perkembangan dan strategi yang sudah dibahas"></textarea>
                    <button class="btn" type="submit">Buat jadwal konsultasi</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="panel counselor-followups-panel counselor-followup-upcoming">
            <div class="panel-heading"><div><h3>Jadwal mendatang</h3><p>Jadwal yang masih berlangsung atau menunggu konsultasi.</p></div></div>
            <?php if (!$upcoming): ?>
                <div class="empty-state"><p>Tidak ada jadwal mendatang.</p></div>
            <?php else: ?>
                <?php foreach ($upcoming as $followup): ?>
                    <?php $followupStatusClass = $statusClasses[$followup['status']] ?? 'unknown'; ?>
                    <article class="counselor-followup-item">
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                            <div>
                                <b><?= e($followup['user_name']) ?></b>
                                <?php if ($isAdmin): ?><small class="muted"> · <?= e($followup['counselor_name']) ?></small><?php endif; ?>
                            </div>
                            <span class="soft-tag counselor-followup-status counselor-followup-status-<?= e($followupStatusClass) ?>"><?= e($statusLabels[$followup['status']] ?? $followup['status']) ?></span>
                        </div>
                        <p><b>Jadwal:</b> <?= e(date('d M Y', strtotime($followup['scheduled_at']))) ?> pukul <?= e(date('H:i', strtotime($followup['scheduled_at']))) ?></p>
                        <p><b>Metode:</b> <?= e($methodLabels[$followup['method']] ?? $followup['method']) ?>
                            <?php if ($followup['method'] === 'in_person' && $followup['location']): ?> · <b>Lokasi:</b> <?= e($followup['location']) ?><?php endif; ?>
                        </p>
                        <p><b>Tujuan:</b> <?= e($followup['purpose']) ?></p>
                        <details>
                            <summary style="cursor:pointer">Ubah jadwal atau status</summary>
                            <form method="post" class="stack-form" style="margin-top:14px" data-prevent-double-submit>
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="followup_id" value="<?= (int) $followup['id'] ?>">
                                <label>Tanggal dan jam</label>
                                <input type="datetime-local" name="scheduled_at" min="<?= e($minimumSchedule) ?>" value="<?= e(date('Y-m-d\TH:i', strtotime($followup['scheduled_at']))) ?>" required>
                                <label>Metode konsultasi</label>
                                <select name="method" required>
                                    <option value="online" <?= $followup['method'] === 'online' ? 'selected' : '' ?>>Online</option>
                                    <option value="in_person" <?= $followup['method'] === 'in_person' ? 'selected' : '' ?>>Tatap muka</option>
                                </select>
                                <div data-location-field>
                                    <label>Lokasi tatap muka (wajib jika tatap muka)</label>
                                    <input name="location" maxlength="255" value="<?= e($followup['location'] ?? '') ?>">
                                </div>
                                <label>Tujuan atau keterangan</label>
                                <textarea name="purpose" rows="3" maxlength="500" required><?= e($followup['purpose']) ?></textarea>
                                <button class="btn" type="submit">Simpan perubahan</button>
                            </form>
                        </details>
                        <div class="inline-form" style="margin-top:12px">
                            <form method="post" data-prevent-double-submit>
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="followup_id" value="<?= (int) $followup['id'] ?>">
                                <button class="btn btn-small btn-light" type="submit">Batalkan jadwal</button>
                            </form>
                            <?php if (strtotime($followup['scheduled_at']) <= time()): ?>
                                <form method="post" data-prevent-double-submit>
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <input type="hidden" name="followup_id" value="<?= (int) $followup['id'] ?>">
                                    <button class="btn btn-small" type="submit">Tandai selesai</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="panel counselor-followups-panel counselor-followup-history">
            <div class="panel-heading"><div><h3>Riwayat konsultasi lanjutan</h3><p>Jadwal yang selesai, dibatalkan, atau sudah lewat.</p></div></div>
            <?php if (!$history): ?>
                <div class="empty-state"><p>Belum ada riwayat konsultasi lanjutan.</p></div>
            <?php else: ?>
                <?php foreach ($history as $followup): ?>
                    <?php $followupStatusClass = $statusClasses[$followup['status']] ?? 'unknown'; ?>
                    <article class="counselor-followup-item counselor-followup-history-item">
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                            <b><?= e($followup['user_name']) ?><?php if ($isAdmin): ?> · <?= e($followup['counselor_name']) ?><?php endif; ?></b>
                            <span class="soft-tag counselor-followup-status counselor-followup-status-<?= e($followupStatusClass) ?>"><?= e($statusLabels[$followup['status']] ?? $followup['status']) ?></span>
                        </div>
                        <p><?= e(date('d M Y', strtotime($followup['scheduled_at']))) ?> pukul <?= e(date('H:i', strtotime($followup['scheduled_at']))) ?> · <?= e($methodLabels[$followup['method']] ?? $followup['method']) ?></p>
                        <?php if ($followup['location']): ?><p><b>Lokasi:</b> <?= e($followup['location']) ?></p><?php endif; ?>
                        <p><b>Tujuan:</b> <?= e($followup['purpose']) ?></p>
                        <?php if (!in_array($followup['status'], ['completed', 'cancelled'], true)): ?>
                            <form method="post" style="margin-top:12px" data-prevent-double-submit>
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="followup_id" value="<?= (int) $followup['id'] ?>">
                                <button class="btn btn-small" type="submit">Tandai selesai</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>
<script>
document.querySelectorAll('form.stack-form').forEach((form) => {
    const method = form.querySelector('select[name="method"]');
    const locationField = form.querySelector('[data-location-field]');
    if (!method || !locationField) return;
    const locationInput = locationField.querySelector('input');
    const updateLocation = () => {
        const inPerson = method.value === 'in_person';
        locationField.hidden = !inPerson;
        if (locationInput) locationInput.required = inPerson;
    };
    method.addEventListener('change', updateLocation);
    updateLocation();
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
