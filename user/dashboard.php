<?php
require __DIR__ . '/../config/app.php';
require __DIR__ . '/../includes/screening_instruments.php';
require_role('user');

$userId = (int) current_user()['id'];
$whatsappRoomUrl = official_whatsapp_url('Halo Admin PUSPAGA Kota Bekasi, saya ingin berkonsultasi melalui PsychCare');

$screeningCountStmt = $pdo->prepare('SELECT COUNT(*) FROM screening_results WHERE user_id = ?');
$screeningCountStmt->execute([$userId]);
$screeningCount = (int) $screeningCountStmt->fetchColumn();

$chatCountStmt = $pdo->prepare('SELECT COUNT(*) FROM chat_rooms WHERE user_id = ?');
$chatCountStmt->execute([$userId]);
$chatCount = (int) $chatCountStmt->fetchColumn();

$educationCount = (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$profileStmt = $pdo->prepare('SELECT birth_date FROM users WHERE id = ?');
$profileStmt->execute([$userId]);
$birthDate = $profileStmt->fetchColumn();
$birthDateObject = $birthDate
    ? DateTimeImmutable::createFromFormat('!Y-m-d', (string) $birthDate)
    : false;
$screeningInstrumentCode = $birthDateObject
    ? screening_instrument_for_age($birthDateObject->diff(new DateTimeImmutable('today'))->y)
    : null;
$screeningInstrument = $screeningInstrumentCode
    ? screening_instruments()[$screeningInstrumentCode]
    : null;

$historyStmt = $pdo->prepare(
    'SELECT id, instrument_code, result_note, created_at
     FROM screening_results
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
);
$historyStmt->execute([$userId]);
$screeningHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

$pdo->prepare(
    "UPDATE consultation_followups
     SET status = 'pending_confirmation'
     WHERE user_id = ? AND status = 'scheduled' AND scheduled_at <= NOW()"
)->execute([$userId]);

$appointmentsStmt = $pdo->prepare(
    "SELECT f.id, f.scheduled_at, f.method, f.location, f.purpose, f.status,
            c.name AS counselor_name
     FROM consultation_followups f
     JOIN users c ON c.id = f.counselor_id
     WHERE f.user_id = ?
       AND f.status IN ('scheduled', 'pending_confirmation')
       AND f.scheduled_at >= NOW()
     ORDER BY f.scheduled_at ASC
     LIMIT 3"
);
$appointmentsStmt->execute([$userId]);
$upcomingAppointments = $appointmentsStmt->fetchAll(PDO::FETCH_ASSOC);
$unreadNotificationsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM user_notifications WHERE user_id = ? AND read_at IS NULL'
);
$unreadNotificationsStmt->execute([$userId]);
$unreadNotifications = (int) $unreadNotificationsStmt->fetchColumn();
$appointmentStatusLabels = [
    'scheduled' => 'Terjadwal',
    'pending_confirmation' => 'Menunggu konfirmasi',
];
$appointmentMethodLabels = [
    'online' => 'Online',
    'in_person' => 'Tatap muka',
];

$pageTitle = 'Dashboard Responden';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout dashboard-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main dashboard-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">DASHBOARD PENGGUNA</span>
                <h1>Halo, <?= e(current_user()['name']) ?> <span aria-hidden="true">🌷</span></h1>
                <p>Senang kamu hadir. Beri dirimu waktu dan ruang untuk merasa lebih baik.</p>
            </div>
            <div class="date-pill"><span aria-hidden="true">♡</span> PsychCare</div>
        </div>

        <section class="welcome-banner">
            <div class="welcome-copy">
                <span class="eyebrow">KAMU TIDAK HARUS SENDIRIAN</span>
                <h2>Bagaimana kabarmu hari ini?</h2>
                <p>Mulai dengan mengenali apa yang sedang kamu rasakan. Langkah kecil untuk merawat diri tetap berarti.</p>
            </div>
            <div class="dashboard-illustration" aria-hidden="true">
                <span class="illustration-orbit"></span>
                <span class="illustration-heart">♡</span>
                <span class="illustration-sparkle">✦</span>
            </div>
        </section>

        <div class="stats-grid dashboard-stats">
            <a class="stat-card dashboard-stat-card" href="<?= base_url('user/history.php') ?>">
                <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg></span>
                <span class="stat-label">Total screening</span>
                <strong class="stat-value"><?= e($screeningCount) ?></strong>
                <span class="stat-caption">Pengisian tersimpan · Lihat riwayat <span aria-hidden="true">→</span></span>
            </a>
            <a class="stat-card dashboard-stat-card" href="<?= base_url('user/chat.php') ?>">
                <span class="stat-icon lavender" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8Z"/></svg></span>
                <span class="stat-label">Ruang Curhat</span>
                <strong class="stat-value"><?= e($chatCount) ?></strong>
                <span class="stat-caption">Sesi dan permintaan · Buka Ruang Curhat <span aria-hidden="true">→</span></span>
            </a>
            <a class="stat-card dashboard-stat-card" href="<?= base_url('user/education.php') ?>">
                <span class="stat-icon mint" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 7v14"/><path d="M3 18V5a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z"/></svg></span>
                <span class="stat-label">Edukasi</span>
                <strong class="stat-value"><?= e($educationCount) ?></strong>
                <span class="stat-caption">Artikel tersedia · Jelajahi edukasi <span aria-hidden="true">→</span></span>
            </a>
        </div>

        <section class="panel dashboard-panel dashboard-appointments">
            <div class="panel-heading dashboard-panel-heading">
                <div>
                    <h3>Jadwal Konsultasi Saya</h3>
                    <p>
                        <?= $unreadNotifications
                            ? e($unreadNotifications) . ' notifikasi baru · '
                            : '' ?>
                        Jadwal lanjutan dari konselor.
                    </p>
                </div>
                <a class="btn btn-light" href="<?= base_url('user/appointments.php') ?>">Lihat Detail Jadwal <span aria-hidden="true">→</span></a>
            </div>
            <?php if (!$upcomingAppointments): ?>
                <div class="dashboard-empty-state">
                    <span class="dashboard-empty-icon" aria-hidden="true">◷</span>
                    <div><b>Belum ada jadwal konsultasi</b><p>Jadwal yang dibuat konselor akan tampil di sini.</p></div>
                </div>
            <?php else: ?>
                <?php foreach ($upcomingAppointments as $appointment): ?>
                    <?php $isReminder = strtotime($appointment['scheduled_at']) - time() <= 86400; ?>
                    <article class="dashboard-appointment">
                        <div class="dashboard-appointment-icon" aria-hidden="true">◷</div>
                        <div class="dashboard-appointment-info">
                            <div class="dashboard-appointment-topline">
                                <b><?= e($appointment['counselor_name']) ?></b>
                                <span class="soft-tag"><?= e($appointmentStatusLabels[$appointment['status']] ?? $appointment['status']) ?></span>
                            </div>
                            <div class="dashboard-appointment-details">
                                <span><?= e(date('d M Y', strtotime($appointment['scheduled_at']))) ?></span>
                                <span>Pukul <?= e(date('H:i', strtotime($appointment['scheduled_at']))) ?></span>
                                <span><?= e($appointmentMethodLabels[$appointment['method']] ?? $appointment['method']) ?></span>
                            </div>
                            <?php if ($appointment['method'] === 'in_person' && $appointment['location']): ?>
                                <small class="dashboard-appointment-location"><?= e($appointment['location']) ?></small>
                            <?php endif; ?>
                            <?php if ($isReminder): ?>
                                <small class="dashboard-reminder">Pengingat: jadwal dalam 24 jam.</small>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <div class="content-grid dashboard-content-grid">
            <section class="panel dashboard-panel dashboard-screening">
                <div class="panel-heading dashboard-panel-heading">
                    <div><h3>Screening Psikologis</h3><p>Kenali perasaanmu melalui refleksi singkat.</p></div>
                    <span class="soft-tag"><?= $screeningInstrument ? count($screeningInstrument['questions']) . ' pertanyaan' : 'Data usia belum tersedia' ?></span>
                </div>
                <p class="dashboard-screening-copy">
                    <?= $screeningInstrument
                        ? e($screeningInstrument['title'] . ' · ' . $screeningInstrument['period'] . '. Hasil skrining bukan diagnosis.')
                        : 'Lengkapi tanggal lahir pada data diri untuk menentukan instrumen yang sesuai.' ?>
                </p>
                <div class="dashboard-screening-prompt">
                    <span class="dashboard-screening-prompt-icon" aria-hidden="true">♡</span>
                    <b><?= $screeningInstrument ? 'Instrumen: ' . e($screeningInstrument['title']) : 'Instrumen belum tersedia' ?></b>
                    <p><?= $screeningInstrument
                        ? 'Jawab ' . count($screeningInstrument['questions']) . ' pertanyaan tentang ' . e($screeningInstrument['period']) . '.'
                        : 'Hubungi administrator untuk memperbarui data diri.' ?></p>
                </div>
                <?php if ($screeningInstrument): ?>
                    <a class="btn dashboard-screening-cta" href="<?= base_url('user/screening.php') ?>">Mulai Screening <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </section>
            <section class="panel dashboard-panel dashboard-history">
                <div class="panel-heading dashboard-panel-heading">
                    <div><h3>Riwayat Screening</h3><p><?= $screeningCount ? e($screeningCount) . ' hasil screening tersimpan' : 'Hasil screening sebelumnya akan tampil di sini.' ?></p></div>
                    <?php if ($screeningCount): ?>
                        <a class="dashboard-history-all" href="<?= base_url('user/history.php') ?>">Lihat semua <span aria-hidden="true">→</span></a>
                    <?php endif; ?>
                </div>
                <?php if (!$screeningHistory): ?>
                    <div class="dashboard-empty-state">
                        <span class="dashboard-empty-icon" aria-hidden="true">♡</span>
                        <div><b>Belum ada riwayat screening</b><p>Hasil screening yang sudah kamu isi akan muncul di sini.</p></div>
                    </div>
                <?php else: ?>
                    <?php foreach ($screeningHistory as $history): ?>
                        <article class="dashboard-history-row">
                            <div class="dashboard-history-icon" aria-hidden="true">♡</div>
                            <div class="dashboard-history-info">
                                <b><?= e([
                                    'dass21' => 'DASS-21',
                                    'sdq' => 'SDQ Self-Report',
                                    'legacy' => 'Formulir lama',
                                ][$history['instrument_code'] ?? 'legacy'] ?? 'Screening') ?></b>
                                <time datetime="<?= e(date(DATE_ATOM, strtotime($history['created_at']))) ?>"><?= e(date('d M Y, H:i', strtotime($history['created_at']))) ?></time>
                                <p>Indikator warna tersedia pada ringkasan hasil. Hubungi psikolog atau admin untuk penjelasan.</p>
                            </div>
                            <a class="dashboard-result-link" href="<?= base_url('user/result.php?id=' . (int) $history['id']) ?>">Lihat Hasil <span aria-hidden="true">→</span></a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <section class="dashboard-curhat-banner">
            <div class="dashboard-curhat-copy">
                <span class="eyebrow">DUKUNGAN UNTUKMU</span>
                <h2>Ingin berbicara dengan seseorang?</h2>
                <p>Kamu bisa membaca informasi layanan atau langsung menghubungi Admin PUSPAGA Kota Bekasi.</p>
            </div>
            <div class="dashboard-curhat-actions">
                <a class="btn btn-light" href="<?= base_url('user/chat.php') ?>">Lihat Ruang Curhat</a>
                <a class="btn btn-whatsapp" href="<?= e($whatsappRoomUrl) ?>" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
