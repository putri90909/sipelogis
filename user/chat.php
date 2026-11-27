
<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$uid = current_user()['id'];
$msg = '';
$notice = $_SESSION['chat_flash'] ?? null;
unset($_SESSION['chat_flash']);
$room = null;
$messages = [];
$roomId = 0;
$lastMessageId = 0;
$selectedCounselorId = 0;
$submittedSchedule = '';
if (empty($_SESSION['chat_csrf'])) {
    $_SESSION['chat_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['chat_csrf'];
$postAction = $_POST['action'] ?? '';
$statusLabels = [
    'pending' => 'Menunggu',
    'active' => 'Disetujui',
    'closed' => 'Selesai',
    'rejected' => 'Ditolak',
    'cancelled' => 'Dibatalkan',
];
$statusClasses = [
    'pending' => 'pending',
    'active' => 'active',
    'closed' => 'closed',
    'rejected' => 'rejected',
    'cancelled' => 'cancelled',
];
$parseScheduledAt = static function ($value): ?DateTimeImmutable {
    if (!is_string($value)) {
        return null;
    }

    $scheduledAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', trim($value));
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        !$scheduledAt
        || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
        || $scheduledAt->format('Y-m-d\\TH:i') !== trim($value)
    ) {
        return null;
    }

    return $scheduledAt;
};
$isScheduleAvailable = static function (int $counselorId, string $scheduledAt) use ($pdo): bool {
    $stmt = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM chat_rooms
             WHERE counselor_id = ? AND scheduled_at = ? AND status IN ('pending', 'active'))
            +
            (SELECT COUNT(*) FROM consultation_followups
             WHERE counselor_id = ? AND scheduled_at = ? AND status IN ('scheduled', 'pending_confirmation'))
            AS reservations"
    );
    $stmt->execute([$counselorId, $scheduledAt, $counselorId, $scheduledAt]);
    return (int) $stmt->fetchColumn() === 0;
};

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['availability'])) {
    header('Content-Type: application/json; charset=utf-8');
    $counselorRaw = $_GET['counselor_id'] ?? 0;
    $counselorId = filter_var(is_scalar($counselorRaw) ? $counselorRaw : 0, FILTER_VALIDATE_INT);
    $scheduledAt = $parseScheduledAt($_GET['scheduled_at'] ?? null);
    if ($counselorId === false || $counselorId < 1 || !$scheduledAt || $scheduledAt <= new DateTimeImmutable()) {
        http_response_code(400);
        echo json_encode(['available' => false, 'message' => 'Pilih konselor serta tanggal dan waktu yang valid di masa mendatang.']);
        exit;
    }

    try {
        $counselorStmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'counselor'");
        $counselorStmt->execute([(int) $counselorId]);
        if (!$counselorStmt->fetchColumn()) {
            http_response_code(404);
            echo json_encode(['available' => false, 'message' => 'Konselor tidak ditemukan.']);
            exit;
        }

        $duplicateStmt = $pdo->prepare(
            "SELECT id FROM chat_rooms
             WHERE user_id = ? AND counselor_id = ? AND status IN ('pending', 'active')
             LIMIT 1"
        );
        $duplicateStmt->execute([(int) $uid, (int) $counselorId]);
        $hasActiveRequest = (bool) $duplicateStmt->fetchColumn();
        $available = !$hasActiveRequest && $isScheduleAvailable(
            (int) $counselorId,
            $scheduledAt->format('Y-m-d H:i:s')
        );
    } catch (PDOException $exception) {
        error_log('Counseling availability check error: ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['available' => false, 'message' => 'Ketersediaan jadwal gagal diperiksa. Silakan coba kembali.']);
        exit;
    }
    echo json_encode([
        'available' => $available,
        'message' => $hasActiveRequest
            ? 'Kamu sudah memiliki permintaan atau sesi aktif dengan konselor ini. Buka percakapan yang sudah ada.'
            : ($available
                ? 'Jadwal tersedia untuk diajukan. Ketersediaan akan diperiksa kembali saat dikirim.'
                : 'Jadwal tersebut sudah memiliki sesi. Silakan pilih waktu lain.'),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $postAction === 'consent_existing') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $roomRaw = $_POST['room_id'] ?? 0;
    $existingRoomId = filter_var(is_scalar($roomRaw) ? $roomRaw : 0, FILTER_VALIDATE_INT);
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
    if ($existingRoomId === false || $existingRoomId < 1 || ($_POST['privacy_consent'] ?? '') !== '1') {
        $msg = 'Persetujuan privasi diperlukan sebelum melanjutkan sesi.';
    } else {
        $consentStmt = $pdo->prepare(
            "UPDATE chat_rooms SET privacy_consented_at = NOW()
             WHERE id = ? AND user_id = ? AND status = 'active' AND privacy_consented_at IS NULL"
        );
        $consentStmt->execute([(int) $existingRoomId, (int) $uid]);
        if ($consentStmt->rowCount() > 0) {
            header('Location: ' . base_url('user/chat.php?room=' . (int) $existingRoomId));
            exit;
        }
        $msg = 'Persetujuan sesi tidak dapat disimpan. Periksa status sesi dan coba lagi.';
    }
}

// Proses pengajuan percakapan
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['request_chat'])
) {
    $cidRaw = $_POST['counselor_id'] ?? 0;
    $cid = filter_var(is_scalar($cidRaw) ? $cidRaw : 0, FILTER_VALIDATE_INT);
    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedSchedule = is_string($_POST['scheduled_at'] ?? null) ? trim($_POST['scheduled_at']) : '';
    $selectedCounselorId = $cid !== false && $cid > 0 ? (int) $cid : 0;
    $scheduledAt = $parseScheduledAt($submittedSchedule);

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    } elseif ($cid === false || $cid < 1) {
        $msg = 'Pilih psikolog yang valid.';
    } elseif (($_POST['privacy_consent'] ?? '') !== '1') {
        $msg = 'Persetujuan privasi diperlukan sebelum mengajukan sesi.';
    } elseif (!$scheduledAt || $scheduledAt <= new DateTimeImmutable()) {
        $msg = 'Pilih jadwal konsultasi yang valid dan masih akan datang.';
    } else {
        try {
            $pdo->beginTransaction();
            $counselorStmt = $pdo->prepare(
                "SELECT id FROM users WHERE id = ? AND role = 'counselor' FOR UPDATE"
            );
            $counselorStmt->execute([(int) $cid]);
            if (!$counselorStmt->fetchColumn()) {
                $msg = 'Psikolog tidak ditemukan.';
            } else {
                $duplicateStmt = $pdo->prepare(
                    "SELECT id
                     FROM chat_rooms
                     WHERE user_id = ?
                       AND counselor_id = ?
                       AND status IN ('pending', 'active')
                     LIMIT 1"
                );
                $duplicateStmt->execute([(int) $uid, (int) $cid]);
                if ($duplicateStmt->fetchColumn()) {
                    $msg = 'Kamu sudah memiliki permintaan atau sesi aktif dengan psikolog ini. Silakan buka percakapan yang sudah ada.';
                } elseif (!$isScheduleAvailable(
                    (int) $cid,
                    $scheduledAt->format('Y-m-d H:i:s')
                )) {
                    $msg = 'Jadwal tersebut baru saja terisi. Silakan pilih tanggal atau waktu lain.';
                } else {
                    $insertStmt = $pdo->prepare(
                        "INSERT INTO chat_rooms
                            (user_id, counselor_id, scheduled_at, privacy_consented_at, status)
                         VALUES (?, ?, ?, NOW(), 'pending')"
                    );
                    $insertStmt->execute([
                        (int) $uid,
                        (int) $cid,
                        $scheduledAt->format('Y-m-d H:i:s'),
                    ]);
                    $pdo->commit();
                    $_SESSION['chat_flash'] = [
                        'type' => 'success',
                        'message' => 'Pengajuan konsultasi berhasil dikirim. Kamu dapat melihat pembaruan statusnya di riwayat percakapan.',
                    ];
                    header('Location: ' . base_url('user/chat.php'));
                    exit;
                }
            }
            $pdo->rollBack();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Counseling request error: ' . $exception->getMessage());
            $msg = 'Pengajuan konsultasi gagal disimpan. Silakan coba kembali.';
        }
    }
}

// Tampilkan seluruh sesi agar pengguna dapat membuka riwayat percakapan sebelumnya.
$st = $pdo->prepare("
    SELECT r.*, u.name AS counselor_name
    FROM chat_rooms r
    JOIN users u ON u.id = r.counselor_id
    WHERE r.user_id = ?
    ORDER BY r.id DESC
");
$st->execute([$uid]);
$rooms = $st->fetchAll();

// Ambil daftar psikolog
$st = $pdo->query("
    SELECT u.id, u.name, cp.professional_title, cp.bio
    FROM users u
    LEFT JOIN counselor_profiles cp ON cp.user_id = u.id
    WHERE u.role = 'counselor'
    ORDER BY u.name
");
$c = $st->fetchAll();
$attendanceLabels = [
    'pending' => 'Menunggu konfirmasi admin',
    'present' => 'Psikolog dikonfirmasi hadir',
    'absent' => 'Psikolog dikonfirmasi tidak hadir',
];
$st = $pdo->prepare("
    SELECT r.*, u.name AS counselor_name, cp.professional_title, cp.bio
    FROM chat_rooms r
    JOIN users u ON u.id = r.counselor_id
    LEFT JOIN counselor_profiles cp ON cp.user_id = u.id
    WHERE r.id = ? AND r.user_id = ?
    LIMIT 1
");
if (isset($_GET['room'])) {
    $roomId = (int) $_GET['room'];
    $st->execute([$roomId, $uid]);
    $room = $st->fetch();
    if ($room) {
        $st = $pdo->prepare("
            SELECT m.*, u.name AS sender_name
            FROM chat_messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.room_id = ?
            ORDER BY m.id ASC
        ");
        $st->execute([$roomId]);
        $messages = $st->fetchAll();
        if ($messages) {
            $lastMessageId = (int) $messages[count($messages) - 1]['id'];
        }
    }
}

$whatsappMessage = 'Halo Admin PUSPAGA Kota Bekasi, perkenalkan saya '
    . current_user()['name']
    . ', pengguna PsychCare. Psikolog saya merekomendasikan konsultasi lanjutan. '
    . 'Saya ingin mendapatkan informasi mengenai psikolog yang bertugas serta pilihan jadwal dan metode konsultasi. '
    . 'Mohon bantuannya. Terima kasih.';
$whatsappUrl = official_whatsapp_url($whatsappMessage);
$whatsappContactUrl = official_whatsapp_url(
    'Halo Admin PUSPAGA Kota Bekasi, saya ingin berkonsultasi melalui PsychCare'
);

$pageTitle = 'Ruang Curhat';
require __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main curhat-main">

        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG CURHAT</span>
                <h1>Ruang aman untuk bercerita</h1>
                <p>Dapatkan dukungan dari psikolog/konselor melalui percakapan privat.</p>
            </div>
        </div>

        <section class="curhat-service panel">
            <div class="curhat-service-main">
                <span class="eyebrow">DUKUNGAN YANG PEDULI DAN PRIVAT</span>
                <h2>Informasi layanan konsultasi</h2>
                <p>
                    Ruang Curhat membantu kamu berbicara dengan psikolog/konselor terdaftar tentang hal yang sedang dirasakan.
                    Layanan ini bertujuan memberi ruang dukungan, bukan diagnosis psikologis.
                </p>
                <div class="curhat-service-points">
                    <div><span aria-hidden="true">♡</span><p><b>Privat dan suportif</b><small>Ceritakan pengalamanmu dengan nyaman dalam sesi chat PsychCare.</small></p></div>
                    <div><span aria-hidden="true">1</span><p><b>Cara mengajukan</b><small>Pilih konselor, tentukan jadwal, setujui informasi privasi, lalu kirim pengajuan.</small></p></div>
                    <div><span aria-hidden="true">✦</span><p><b>Admin PUSPAGA Kota Bekasi</b><small>Untuk bertanya atau meminta bantuan, hubungi admin melalui WhatsApp.</small></p></div>
                </div>
            </div>
            <div class="curhat-service-action">
                <span class="curhat-admin-chip"><span aria-hidden="true">●</span> Admin PUSPAGA Kota Bekasi</span>
                <a class="btn btn-whatsapp" href="<?= e($whatsappContactUrl) ?>" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <span aria-hidden="true">↗</span></a>
            </div>
        </section>

        <?php if (is_array($notice) && ($notice['type'] ?? '') === 'success'): ?>
            <div class="alert curhat-alert-success" role="status"><?= e($notice['message'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($msg !== ''): ?>
            <div class="alert error curhat-alert" role="alert"><?= e($msg) ?></div>
        <?php endif; ?>

        <?php if ($room): ?>

            <section class="chat-shell curhat-chat-shell" data-chat-room="<?= (int) $roomId ?>" data-current-user="<?= (int) $uid ?>" data-initial-status="<?= e($room['status']) ?>" data-last-message-id="<?= $lastMessageId ?>" data-poll-url="<?= e(base_url('api/chat_messages.php')) ?>" data-send-url="<?= e(base_url('api/chat_send.php')) ?>">

                <div class="chat-head">
                    <div class="curhat-avatar"><?= e(mb_substr($room['counselor_name'], 0, 1)) ?></div>

                    <div>
                        <b><?= e($room['counselor_name']) ?></b>
                        <small>
                            <span class="room-status-badge room-status-<?= e($statusClasses[$room['status']] ?? 'unknown') ?>" data-room-status><?= e($statusLabels[$room['status']] ?? $room['status']) ?></span>
                            <?php if (!empty($room['scheduled_at'])): ?>
                                · Jadwal <?= e(date('d M Y H:i', strtotime($room['scheduled_at']))) ?>
                                · <?= e($attendanceLabels[$room['attendance_status']] ?? 'Menunggu konfirmasi admin') ?>
                            <?php endif; ?>
                            · <?= e($room['professional_title'] ?: 'Psikolog PUSPAGA') ?>
                        </small>
                    </div>
                </div>
                <?php if (!empty($room['bio'])): ?>
                    <p class="chat-profile"><?= e($room['bio']) ?></p>
                <?php endif; ?>

                <div class="chat-body" id="chat-body">

                    <?php foreach ($messages as $m): ?>
                        <div class="bubble-row
                            <?= $m['sender_id'] == $uid
                                ? 'mine'
                                : 'theirs' ?>" data-message-id="<?= (int) $m['id'] ?>">

                            <div class="bubble">
                                <p><?= nl2br(e($m['message'])) ?></p>
                                <small>
                                    <?= e(date(
                                        'H:i',
                                        strtotime($m['created_at'])
                                    )) ?>
                                </small>
                            </div>

                        </div>
                    <?php endforeach; ?>

                    <?php if (!$messages): ?>
                        <div class="empty-state">
                            <span>♡</span>
                            <p>Ruang percakapan dibuat.</p>

                            <small>
                                <?php if ($room['status'] === 'pending'): ?>
                                    Tunggu psikolog menerima permintaan
                                    ini sebelum mengirim pesan.
                                <?php else: ?>
                                    Kirim pesan untuk memulai percakapan.
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endif; ?>

                </div>

                <?php if ($room['status'] === 'active' && !empty($room['privacy_consented_at'])): ?>

                    <form
                        class="chat-compose"
                        method="post"
                        action="<?= base_url('api/chat_send.php') ?>"
                    >
                        <input
                            type="hidden"
                            name="room_id"
                            value="<?= (int) $roomId ?>"
                        >
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                        <input
                            name="message"
                            maxlength="2000"
                            required
                            placeholder="Tulis pesan dengan nyaman..."
                        >

                        <button class="btn" type="submit">
                            Kirim ↑
                        </button>
                    </form>

                <?php elseif ($room['status'] === 'active'): ?>
                    <form method="post" class="stack-form chat-consent-form">
                        <input type="hidden" name="action" value="consent_existing">
                        <input type="hidden" name="room_id" value="<?= (int) $roomId ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <label class="privacy-consent">
                            <input type="checkbox" name="privacy_consent" value="1" required>
                            <span>Saya menyetujui percakapan ini diproses secara rahasia oleh psikolog yang menangani. Saya juga menyetujui hasil screening saya ditampilkan hanya kepada psikolog tersebut sebagai informasi pendukung, bukan sebagai diagnosis psikologis.</span>
                        </label>
                        <button class="btn" type="submit">Setujui privasi dan buka chat</button>
                    </form>

                <?php else: ?>

                    <div class="notice" data-chat-status-notice>
                        <?= $room['status'] === 'pending'
                            ? 'Permintaan menunggu psikolog menerima sesi sebelum chat dapat dimulai.'
                            : e($statusLabels[$room['status']] ?? $room['status']) . '.' ?>
                    </div>

                <?php endif; ?>

                <?php if ($room['status'] === 'closed' && (int) ($room['followup_recommended'] ?? 0) === 1): ?>
                    <div class="followup-cta">
                        <div>
                            <b>Psikolog merekomendasikan konsultasi lanjutan</b>
                            <p>Hubungi admin untuk mendapatkan informasi psikolog yang bertugas serta pilihan tanggal, jam, dan metode konsultasi.</p>
                        </div>
                        <?php if ($whatsappUrl !== ''): ?>
                            <a class="btn btn-whatsapp" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">Hubungi Admin untuk Konsultasi Lanjutan</a>
                            <p class="muted">WhatsApp akan terbuka dengan pesan perkenalan yang sudah disiapkan. Periksa pesannya, lalu tekan Kirim.</p>
                        <?php else: ?>
                            <p class="muted">Nomor WhatsApp resmi belum tersedia. Silakan hubungi admin PUSPAGA melalui kanal resmi.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <p style="padding: 0 20px 16px;">
                    <a href="<?= base_url('user/chat.php') ?>">
                        ← Kembali ke riwayat percakapan
                    </a>
                </p>

            </section>

        <?php else: ?>

            <div class="content-grid curhat-workspace">

                <section class="panel curhat-request-panel">

                    <div class="panel-heading curhat-panel-heading">
                        <div>
                            <span class="eyebrow">LANGKAH 1</span>
                            <h3>Ajukan konsultasi</h3>
                            <p>Pilih konselor dan waktu yang sesuai untukmu.</p>
                        </div>
                        <span class="curhat-count-chip"><?= count($c) ?> konselor</span>
                    </div>

                    <form method="post" class="stack-form curhat-request-form" data-consultation-form data-availability-url="<?= e(base_url('user/chat.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="request_chat" value="1">
                        <fieldset class="counselor-fieldset">
                            <legend>Pilih psikolog/konselor</legend>
                            <?php if ($c): ?>
                                <div class="counselor-card-grid">
                                    <?php foreach ($c as $x): ?>
                                        <label class="counselor-card" data-counselor-card data-counselor-name="<?= e($x['name']) ?>">
                                            <input type="radio" name="counselor_id" value="<?= (int) $x['id'] ?>" required <?= $selectedCounselorId === (int) $x['id'] ? 'checked' : '' ?>>
                                            <span class="counselor-card-content">
                                                <span class="counselor-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($x['name'], 0, 1))) ?></span>
                                                <span class="counselor-card-copy">
                                                    <b><?= e($x['name']) ?></b>
                                                    <small><?= e($x['professional_title'] ?: 'Psikolog/Konselor PUSPAGA') ?></small>
                                                    <?php if (!empty($x['bio'])): ?>
                                                        <span class="counselor-bio"><?= e(mb_strimwidth($x['bio'], 0, 150, '…', 'UTF-8')) ?></span>
                                                    <?php endif; ?>
                                                    <span class="counselor-availability" data-counselor-availability>Atur jadwal untuk cek ketersediaan</span>
                                                </span>
                                                <span class="counselor-radio-mark" aria-hidden="true"></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="curhat-empty-state">
                                    <span aria-hidden="true">♡</span>
                                    <div><b>Belum ada psikolog/konselor terdaftar</b><p>Silakan hubungi Admin PUSPAGA Kota Bekasi untuk informasi layanan.</p></div>
                                </div>
                            <?php endif; ?>
                        </fieldset>

                        <div class="curhat-schedule-field">
                            <label for="scheduled_at">Tanggal dan waktu konsultasi</label>
                        <input
                            id="scheduled_at"
                            name="scheduled_at"
                            type="datetime-local"
                            min="<?= e(date('Y-m-d\\TH:i')) ?>"
                            value="<?= e($submittedSchedule) ?>"
                            step="60"
                            required
                            <?= empty($c) ? 'disabled' : '' ?>
                        >
                        </div>
                        <p class="schedule-availability-message" id="schedule-availability-message" role="status" aria-live="polite">Pilih konselor dan waktu untuk memeriksa ketersediaan jadwal.</p>

                        <fieldset class="curhat-privacy-fieldset">
                            <legend>Persetujuan privasi</legend>
                            <label class="privacy-consent curhat-privacy-consent">
                                <input type="checkbox" name="privacy_consent" value="1" required>
                                <span>
                                    <b>Saya memahami dan menyetujui bahwa:</b>
                                    <span>Data konsultasi digunakan untuk keperluan layanan dan dikelola sesuai kebijakan privasi PsychCare.</span>
                                    <span>Hasil screening hanya dibagikan kepada psikolog/konselor yang menangani sesuai persetujuan saya, sebagai informasi pendukung dan bukan diagnosis psikologis.</span>
                                </span>
                            </label>
                        </fieldset>

                        <button class="btn curhat-submit-button" type="submit" <?= empty($c) ? 'disabled' : '' ?>>Ajukan Konsultasi <span aria-hidden="true">→</span></button>
                    </form>

                    <p class="curhat-duplicate-note">
                        Pengajuan baru ke konselor yang sama tidak dapat dibuat selama permintaan atau sesi masih aktif.
                    </p>

                </section>

                <section class="panel curhat-history-panel">
                    <div class="curhat-history-heading">
                        <span class="eyebrow">PERCAKAPANMU</span>
                        <h3>Riwayat konsultasi</h3>
                        <p>Status dan jadwal dari pengajuan konsultasimu.</p>
                    </div>

                    <?php foreach ($rooms as $r): ?>
                        <?php
                        $historyStatus = $r['status'];
                        $historyStatusClass = $statusClasses[$historyStatus] ?? 'unknown';
                        $historyStatusLabel = $statusLabels[$historyStatus] ?? $historyStatus;
                        ?>
                        <a class="curhat-history-item" href="<?= base_url('user/chat.php?room=' . (int) $r['id']) ?>">
                            <span class="counselor-avatar curhat-history-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['counselor_name'], 0, 1))) ?></span>
                            <span class="curhat-history-content">
                                <span class="curhat-history-topline"><b><?= e($r['counselor_name']) ?></b><span class="room-status-badge room-status-<?= e($historyStatusClass) ?>"><?= e($historyStatusLabel) ?></span></span>
                                <span class="curhat-history-details">
                                    <span><?= !empty($r['scheduled_at']) ? e(date('d M Y', strtotime($r['scheduled_at']))) : 'Jadwal belum ditentukan' ?></span>
                                    <?php if (!empty($r['scheduled_at'])): ?>
                                        <span>Pukul <?= e(date('H:i', strtotime($r['scheduled_at']))) ?></span>
                                    <?php endif; ?>
                                    <span>Chat PsychCare</span>
                                </span>
                                <?php if ($historyStatus === 'pending'): ?>
                                    <small class="curhat-history-note">Menunggu konselor meninjau pengajuan.</small>
                                <?php elseif ($historyStatus === 'active'): ?>
                                    <small class="curhat-history-note">Sesi disetujui. Buka percakapan untuk melanjutkan.</small>
                                <?php endif; ?>
                            </span>
                            <span class="curhat-history-arrow" aria-hidden="true">→</span>
                        </a>
                    <?php endforeach; ?>

                    <?php if (empty($rooms)): ?>
                        <div class="curhat-empty-state curhat-history-empty">
                            <span aria-hidden="true">♡</span>
                            <div><b>Belum ada riwayat konsultasi</b><p>Pengajuan dan percakapanmu akan tampil di sini setelah kamu mengirim permintaan.</p></div>
                        </div>
                    <?php endif; ?>

                </section>

            </div>

        <?php endif; ?>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
