<?php
require __DIR__ . '/../config/app.php';
require __DIR__ . '/../includes/screening_instruments.php';
require_role('user');

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    http_response_code(404);
    exit('Hasil screening tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT id, instrument_code, total_score, answer_count, result_note,
            scores_json, created_at
     FROM screening_results
     WHERE id = ? AND user_id = ?
     LIMIT 1'
);
$stmt->execute([$id, current_user()['id']]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$result) {
    http_response_code(404);
    exit('Hasil screening tidak ditemukan.');
}

$consultationStmt = $pdo->prepare(
    'SELECT r.id, r.scheduled_at, r.attendance_status, r.status,
            r.counselor_result, r.consultation_completed_at,
            c.name AS counselor_name
     FROM chat_rooms r
     JOIN users c ON c.id = r.counselor_id
     WHERE r.user_id = ? AND r.scheduled_at IS NOT NULL
     ORDER BY r.scheduled_at DESC, r.id DESC'
);
$consultationStmt->execute([current_user()['id']]);
$consultations = $consultationStmt->fetchAll(PDO::FETCH_ASSOC);
$whatsappRoomUrl = official_whatsapp_url('Halo Admin PUSPAGA Kota Bekasi, perkenalkan saya pengguna PsychCare. Saya ingin melakukan konsultasi melalui layanan Ruang Curhat.');

$instrumentCode = $result['instrument_code'] ?? 'legacy';
$scores = in_array($instrumentCode, ['sdq', 'dass21'], true)
    ? json_decode($result['scores_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR)
    : [];
$indicator = screening_result_indicator(
    in_array($instrumentCode, ['sdq', 'dass21'], true) ? $instrumentCode : 'legacy',
    $scores,
    (int) $result['total_score'],
    (int) $result['answer_count']
);
$indicatorColors = [
    'green' => '#6cae91',
    'yellow' => '#e5b64e',
    'red' => '#d87878',
    'neutral' => '#a8a0aa',
];
$instrumentTitle = [
    'dass21' => 'DASS-21',
    'sdq' => 'SDQ Self-Report',
    'legacy' => 'Hasil screening',
][$instrumentCode] ?? 'Hasil screening';

$pageTitle = 'Hasil Screening';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main narrow-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RINGKASAN SCREENING</span>
                <h1>Terima kasih sudah mengisi</h1>
                <p>Berikut ringkasan jawaban yang tersimpan.</p>
            </div>
        </div>

        <section class="result-card">
            <span class="eyebrow">HASIL SCREENING</span>
            <h2><?= e($instrumentTitle) ?></h2>
            <span
                class="screening-result-color"
                role="img"
                aria-label="Indikator hasil berwarna <?= e($indicator) ?>"
                style="background-color:<?= e($indicatorColors[$indicator]) ?>"
            ></span>
            <p class="muted small">
                <?= e(date('d M Y H:i', strtotime($result['created_at']))) ?>
            </p>
            <p class="muted small">Warna ini adalah indikator screening, bukan diagnosis.</p>
            <?php if ($instrumentCode === 'sdq'): ?>
                <p class="muted small">Indikator netral berarti hasil SDQ belum ditafsirkan otomatis.</p>
            <?php endif; ?>
        </section>

        <section class="notice" style="margin-top:24px">
            <b>Langkah selanjutnya untuk mengetahui hasil rinci</b>
            <p>1. Ajukan sesi di <b>Ruang Curhat</b> dan setujui izin privasi agar psikolog dapat meninjau riwayat skriningmu.<br>2. Atau hubungi <b>Admin PUSPAGA</b> via WhatsApp untuk bantuan penjadwalan.<br>3. Pantau jadwal dan catatan hasil konsultasi pada bagian di bawah ini.</p>
            <div class="result-actions">
                <a class="btn" href="<?= base_url('user/chat.php') ?>">Lanjut ke Ruang Curhat →</a>
                <a class="btn btn-light" href="<?= e($whatsappRoomUrl) ?>" target="_blank" rel="noopener noreferrer">Hubungi Admin WhatsApp ↗</a>
            </div>
        </section>

        <section class="panel" style="margin-top:24px">
            <div class="panel-heading">
                <div><h3>Jadwal dan hasil konsultasi</h3><p>Jadwal konsultasi dan catatan yang dibagikan psikolog akan tersimpan di sini.</p></div>
            </div>
            <?php if (!$consultations): ?>
                <div class="empty-state">
                    <span>♡</span>
                    <p>Belum ada jadwal konsultasi.</p>
                    <small>Ajukan sesi melalui Ruang Curhat untuk melihat jadwal dan hasil konsultasi di sini.</small>
                </div>
            <?php else: ?>
                <?php foreach ($consultations as $consultation): ?>
                    <article style="border-top:1px solid var(--line);padding:16px 0">
                        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                            <b><?= e($consultation['counselor_name']) ?></b>
                            <span class="soft-tag">
                                <?= $consultation['consultation_completed_at']
                                    ? 'Konsultasi selesai'
                                    : ($consultation['status'] === 'rejected'
                                        ? 'Permintaan ditolak'
                                        : ($consultation['status'] === 'closed'
                                            ? 'Sesi ditutup'
                                            : 'Menunggu konsultasi')) ?>
                            </span>
                        </div>
                        <p><b>Jadwal:</b> <?= e(date('d M Y H:i', strtotime($consultation['scheduled_at']))) ?></p>
                        <p><b>Kehadiran psikolog:</b>
                            <?= e([
                                'pending' => 'Belum dikonfirmasi',
                                'present' => 'Hadir',
                                'absent' => 'Tidak hadir',
                            ][$consultation['attendance_status']] ?? 'Belum dikonfirmasi') ?>
                        </p>
                        <?php if ($consultation['consultation_completed_at']): ?>
                            <p><b>Tanggal konsultasi:</b> <?= e(date('d M Y H:i', strtotime($consultation['consultation_completed_at']))) ?></p>
                        <?php endif; ?>
                        <?php if ($consultation['counselor_result']): ?>
                            <div class="notice">
                                <b>Hasil dan saran psikolog</b>
                                <p><?= nl2br(e($consultation['counselor_result'])) ?></p>
                            </div>
                        <?php else: ?>
                            <p class="muted small">Hasil konsultasi akan ditampilkan setelah psikolog mengisi catatan sesi.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <div class="result-actions" style="margin-top:20px">
            <button class="btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="btn btn-light" href="<?= base_url('user/dashboard.php') ?>">Kembali ke dashboard</a>
            <a class="btn btn-light" href="<?= base_url('user/screening.php') ?>">Isi screening lagi</a>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
