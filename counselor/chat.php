<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$roomId = filter_var($_GET['room'] ?? 0, FILTER_VALIDATE_INT);
$roomId = $roomId === false ? 0 : $roomId;
$counselorId = (int) current_user()['id'];
$error = '';
$success = '';
if (empty($_SESSION['chat_csrf'])) {
    $_SESSION['chat_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['chat_csrf'];

$stmt = $pdo->prepare(
    "SELECT r.*, u.name AS user_name
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     WHERE r.id = ? AND r.counselor_id = ? AND r.status IN ('active', 'closed')
     LIMIT 1"
);
$stmt->execute([$roomId, $counselorId]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    http_response_code(404);
    exit('Ruang konsultasi tidak tersedia.');
}

$canRecordResult = !empty($room['scheduled_at'])
    && $room['attendance_status'] === 'present'
    && strtotime($room['scheduled_at']) <= time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    if ($action === 'close_session') {
        $recommendation = $_POST['followup_recommended'] ?? '';
        $privateNoteRaw = $_POST['confidential_followup_note'] ?? '';
        $privateNote = is_string($privateNoteRaw) ? trim($privateNoteRaw) : '';
        if ($room['status'] !== 'active') {
            $error = 'Sesi ini sudah selesai.';
        } elseif (!in_array($recommendation, ['0', '1'], true)) {
            $error = 'Pilih rekomendasi konsultasi lanjutan.';
        } elseif (mb_strlen($privateNote) > 5000) {
            $error = 'Catatan rahasia maksimal 5000 karakter.';
        } else {
            $update = $pdo->prepare(
                "UPDATE chat_rooms
                 SET status = 'closed', consultation_completed_at = NOW(),
                     followup_recommended = ?, confidential_followup_note = ?
                 WHERE id = ? AND counselor_id = ? AND status = 'active'"
            );
            $update->execute([
                (int) $recommendation,
                $privateNote === '' ? null : $privateNote,
                $roomId,
                $counselorId,
            ]);
            if ($update->rowCount() > 0) {
                header('Location: ' . base_url('counselor/chat.php?room=' . $roomId . '&closed=1'));
                exit;
            }
            $error = 'Sesi tidak dapat diselesaikan. Muat ulang halaman dan coba lagi.';
        }
    } elseif ($action === 'save_recommendation') {
        $recommendation = $_POST['followup_recommended'] ?? '';
        $privateNoteRaw = $_POST['confidential_followup_note'] ?? '';
        $privateNote = is_string($privateNoteRaw) ? trim($privateNoteRaw) : '';
        if ($room['status'] !== 'closed' || $room['followup_recommended'] !== null) {
            $error = 'Rekomendasi tindak lanjut tidak dapat diubah pada sesi ini.';
        } elseif (!in_array($recommendation, ['0', '1'], true) || mb_strlen($privateNote) > 5000) {
            $error = 'Pilih rekomendasi yang valid dan pastikan catatan rahasia maksimal 5000 karakter.';
        } else {
            $update = $pdo->prepare(
                'UPDATE chat_rooms
                 SET followup_recommended = ?, confidential_followup_note = ?
                 WHERE id = ? AND counselor_id = ? AND status = \'closed\'
                   AND followup_recommended IS NULL'
            );
            $update->execute([
                (int) $recommendation,
                $privateNote === '' ? null : $privateNote,
                $roomId,
                $counselorId,
            ]);
            if ($update->rowCount() > 0) {
                header('Location: ' . base_url('counselor/chat.php?room=' . $roomId . '&closed=1'));
                exit;
            }
            $error = 'Rekomendasi gagal disimpan. Muat ulang halaman dan coba lagi.';
        }
    } elseif ($action === 'save_result') {
        $consultationRaw = $_POST['counselor_result'] ?? '';
        $consultationResult = is_string($consultationRaw) ? trim($consultationRaw) : '';
        if (!$canRecordResult) {
            $error = 'Catatan hasil hanya dapat disimpan setelah jadwal konsultasi yang dikonfirmasi hadir.';
        } elseif (mb_strlen($consultationResult) < 10 || mb_strlen($consultationResult) > 5000) {
            $error = 'Catatan hasil harus berisi 10 sampai 5000 karakter.';
        } else {
            $update = $pdo->prepare(
                "UPDATE chat_rooms
                 SET counselor_result = ?, consultation_completed_at = NOW(), status = 'closed'
                 WHERE id = ?
                   AND counselor_id = ?
                   AND status IN ('active', 'closed')
                   AND scheduled_at IS NOT NULL
                   AND scheduled_at <= NOW()
                   AND attendance_status = 'present'"
            );
            $update->execute([$consultationResult, $roomId, $counselorId]);

            if ($update->rowCount() > 0) {
                header('Location: ' . base_url('counselor/chat.php?room=' . $roomId . '&saved=1'));
                exit;
            }

            $error = 'Hasil konsultasi tidak dapat disimpan. Periksa kembali status kehadiran dan jadwalnya.';
        }
    } else {
        $error = 'Permintaan tidak valid.';
    }
}

if (($_GET['saved'] ?? '') === '1') {
    $success = 'Hasil konsultasi tersimpan dan sesi telah ditandai selesai.';
}
if (($_GET['closed'] ?? '') === '1') {
    $success = 'Sesi curhat telah diakhiri.';
}

$messages = [];
if (!empty($room['privacy_consented_at'])) {
    $stmt = $pdo->prepare(
        'SELECT m.*, u.name AS sender_name
         FROM chat_messages m
         JOIN users u ON u.id = m.sender_id
         WHERE m.room_id = ?
         ORDER BY m.id'
    );
    $stmt->execute([$roomId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$lastMessageId = $messages ? (int) $messages[count($messages) - 1]['id'] : 0;
$screeningStmt = $pdo->prepare(
    'SELECT id, category, instrument_code, total_score, answer_count,
            result_note, scores_json, created_at
     FROM screening_results
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 10'
);
$screeningResults = [];
if (!empty($room['privacy_consented_at'])) {
    $screeningStmt->execute([(int) $room['user_id']]);
    $screeningResults = $screeningStmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = 'Chat Konseling';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG DUKUNGAN</span>
                <h1>Percakapan dengan <?= e($room['user_name']) ?></h1>
                <p>Jaga kerahasiaan dan komunikasi yang profesional.</p>
            </div>
        </div>
        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="notice"><?= e($success) ?></div>
        <?php endif; ?>
        <section class="chat-shell" data-chat-room="<?= (int) $roomId ?>" data-current-user="<?= $counselorId ?>" data-initial-status="<?= e($room['status']) ?>" data-last-message-id="<?= $lastMessageId ?>" data-poll-url="<?= e(base_url('api/chat_messages.php')) ?>" data-send-url="<?= e(base_url('api/chat_send.php')) ?>">
            <div class="chat-head">
                <div class="avatar">♡</div>
                <div>
                    <b><?= e($room['user_name']) ?></b>
                    <small>
                        <span data-room-status>Sesi <?= $room['status'] === 'closed' ? 'selesai' : 'aktif' ?></span>
                        <?php if ($room['scheduled_at']): ?>
                            · Jadwal <?= e(date('d M Y H:i', strtotime($room['scheduled_at']))) ?>
                            · Kehadiran <?= e($room['attendance_status']) ?>
                        <?php endif; ?>
                    </small>
                </div>
            </div>
            <div class="chat-body">
                <?php foreach ($messages as $message): ?>
                    <div class="bubble-row <?= $message['sender_id'] == $counselorId ? 'mine' : 'theirs' ?>" data-message-id="<?= (int) $message['id'] ?>">
                        <div class="bubble">
                            <p><?= nl2br(e($message['message'])) ?></p>
                            <small><?= e(date('H:i', strtotime($message['created_at']))) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$messages): ?>
                    <div class="empty-state"><p>Belum ada pesan di percakapan ini.</p></div>
                <?php endif; ?>
            </div>
            <?php if ($room['status'] === 'active' && !empty($room['privacy_consented_at'])): ?>
                <form class="chat-compose" method="post" action="<?= base_url('api/chat_send.php') ?>">
                    <input type="hidden" name="room_id" value="<?= (int) $roomId ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input name="message" maxlength="2000" required placeholder="Tulis balasan...">
                    <button class="btn">Kirim ↑</button>
                </form>
            <?php elseif ($room['status'] === 'active'): ?>
                <div class="notice">Chat belum dapat dimulai karena pengguna belum memberikan persetujuan privasi.</div>
            <?php endif; ?>
        </section>

        <section class="panel" style="margin-top:24px">
            <div class="panel-heading">
                <div>
                    <h3>Informasi screening pendukung</h3>
                    <p>Hasil screening hanya ditampilkan setelah persetujuan pengguna dan bukan diagnosis.</p>
                </div>
                <?php if ($screeningResults): ?>
                    <a class="btn btn-small btn-light" href="<?= base_url('counselor/screening_history.php?user=' . (int) $room['user_id']) ?>">Buka riwayat →</a>
                <?php endif; ?>
            </div>
            <?php if (empty($room['privacy_consented_at'])): ?>
                <div class="empty-state"><p>Persetujuan berbagi screening belum tercatat untuk sesi ini; hasil screening disembunyikan.</p></div>
            <?php elseif (!$screeningResults): ?>
                <div class="empty-state"><p>Pengguna belum memiliki hasil screening.</p></div>
            <?php else: ?>
                <?php foreach ($screeningResults as $screening): ?>
                    <article class="screening-summary">
                        <b><?= e([
                            'dass21' => 'DASS-21',
                            'sdq' => 'SDQ Self-Report',
                            'legacy' => 'Formulir lama',
                        ][$screening['instrument_code'] ?? 'legacy'] ?? 'Screening') ?></b>
                        <small><?= e(date('d M Y H:i', strtotime($screening['created_at']))) ?></small>
                        <p><?= e($screening['result_note']) ?></p>
                        <?php if (in_array($screening['instrument_code'], ['dass21', 'sdq'], true) && $screening['scores_json']): ?>
                            <?php $screeningScores = json_decode($screening['scores_json'], true, 512, JSON_THROW_ON_ERROR); ?>
                            <small class="muted">
                                <?php foreach ($screeningScores as $domain => $score): ?>
                                    <?= e($domain) ?>:
                                    <?= $screening['instrument_code'] === 'dass21'
                                        ? (int) $score['score'] . ' (' . e($score['level']) . ')'
                                        : (int) $score['raw'] . (isset($score['level']) ? ' (' . e($score['level']) . ')' : ' (mentah)') ?><?= $domain !== array_key_last($screeningScores) ? ' · ' : '' ?>
                                <?php endforeach; ?>
                            </small>
                        <?php else: ?>
                            <small class="muted">Skor lama: <?= (int) $screening['total_score'] ?> · bukan diagnosis.</small>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="panel" style="margin-top:24px">
            <div class="panel-heading">
                <div>
                    <h3>Rekomendasi tindak lanjut</h3>
                    <p>Catatan rahasia hanya terlihat oleh psikolog yang ditugaskan.</p>
                </div>
            </div>
            <?php if ($room['status'] === 'active' || ($room['status'] === 'closed' && $room['followup_recommended'] === null)): ?>
                <form method="post" class="stack-form">
                    <input type="hidden" name="action" value="<?= $room['status'] === 'active' ? 'close_session' : 'save_recommendation' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <label for="followup_recommended">Apakah pengguna membutuhkan konsultasi lanjutan?</label>
                    <select id="followup_recommended" name="followup_recommended" required>
                        <option value="">Pilih rekomendasi</option>
                        <option value="1">Ya, disarankan</option>
                        <option value="0">Tidak</option>
                    </select>
                    <label for="confidential_followup_note">Catatan tindak lanjut rahasia</label>
                    <textarea id="confidential_followup_note" name="confidential_followup_note" rows="4" maxlength="5000" placeholder="Catatan internal untuk penanganan profesional berikutnya..."></textarea>
                    <small class="muted">Catatan ini tidak ditampilkan kepada pengguna atau pada dashboard admin.</small>
                    <button class="btn" type="submit"><?= $room['status'] === 'active' ? 'Akhiri sesi curhat' : 'Simpan rekomendasi tindak lanjut' ?></button>
                </form>
            <?php else: ?>
                <p><b>Rekomendasi:</b>
                    <?php if ($room['followup_recommended'] === null): ?>
                        Belum dicatat
                    <?php else: ?>
                        <?= (int) $room['followup_recommended'] === 1 ? 'Konsultasi lanjutan disarankan' : 'Tidak ada rekomendasi lanjutan' ?>
                    <?php endif; ?>
                </p>
                <?php if (!empty($room['confidential_followup_note'])): ?>
                    <p><b>Catatan rahasia:</b><br><?= nl2br(e($room['confidential_followup_note'])) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="panel" style="margin-top:24px">
            <div class="panel-heading">
                <div>
                    <h3>Hasil konsultasi</h3>
                    <p>Catatan ini akan terlihat oleh pengguna di halaman hasil mereka.</p>
                </div>
                <?php if ($room['consultation_completed_at']): ?>
                    <span class="soft-tag">Selesai <?= e(date('d M Y H:i', strtotime($room['consultation_completed_at']))) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($canRecordResult): ?>
                <form method="post" class="stack-form">
                    <input type="hidden" name="action" value="save_result">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <label for="counselor_result">Ringkasan konsultasi dan saran untuk pengguna</label>
                    <textarea id="counselor_result" name="counselor_result" rows="6" minlength="10" maxlength="5000" required placeholder="Tuliskan rangkuman yang boleh dibagikan kepada pengguna, termasuk saran atau tindak lanjut..."><?= e($room['counselor_result'] ?? '') ?></textarea>
                    <small class="muted">Sesi dapat diselesaikan setelah jadwal terlewati dan kehadiran psikolog dikonfirmasi.</small>
                    <button class="btn" type="submit">Simpan hasil dan selesaikan sesi</button>
                </form>
            <?php elseif ($room['counselor_result']): ?>
                <p><?= nl2br(e($room['counselor_result'])) ?></p>
            <?php elseif ($room['status'] === 'closed'): ?>
                <div class="empty-state"><p>Sesi ditutup tanpa catatan hasil konsultasi.</p></div>
            <?php else: ?>
                <div class="empty-state"><p>Catatan hasil dapat diisi setelah konsultasi terjadwal selesai dan kehadiran dikonfirmasi admin.</p></div>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
