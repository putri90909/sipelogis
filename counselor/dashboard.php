<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$id = (int) current_user()['id'];
$counts = ['pending' => 0, 'active' => 0, 'closed' => 0, 'rejected' => 0];

$stmt = $pdo->prepare(
    'SELECT status, COUNT(*) AS total
     FROM chat_rooms
     WHERE counselor_id = ?
     GROUP BY status'
);
$stmt->execute([$id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (array_key_exists($row['status'], $counts)) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$pending = $counts['pending'];
$active = $counts['active'];
$completed = $counts['closed'];
$totalRooms = array_sum($counts);
$pendingDeg = $totalRooms ? ($pending / $totalRooms) * 360 : 0;
$activeDeg = $totalRooms ? ($active / $totalRooms) * 360 : 0;
$completedDeg = $totalRooms ? ($completed / $totalRooms) * 360 : 0;

$screeningStatsStmt = $pdo->prepare(
    'SELECT sr.instrument_code, COUNT(DISTINCT sr.id) AS total
     FROM screening_results sr
     WHERE EXISTS (
         SELECT 1
         FROM chat_rooms r
         WHERE r.user_id = sr.user_id
           AND r.counselor_id = ?
           AND r.privacy_consented_at IS NOT NULL
     )
     GROUP BY sr.instrument_code'
);
$screeningStatsStmt->execute([$id]);
$screeningStats = $screeningStatsStmt->fetchAll(PDO::FETCH_ASSOC);
$screeningCounts = ['DASS-21' => 0, 'SDQ' => 0, 'Formulir lama' => 0];
foreach ($screeningStats as $stat) {
    $key = [
        'dass21' => 'DASS-21',
        'sdq' => 'SDQ',
    ][$stat['instrument_code']] ?? 'Formulir lama';
    $screeningCounts[$key] += (int) $stat['total'];
}
$screeningTotal = array_sum($screeningCounts);
$screeningColors = ['DASS-21' => '#d87878', 'SDQ' => '#6cae91', 'Formulir lama' => '#8b65cf'];
$screeningStops = [];
$screeningCursor = 0;
foreach ($screeningCounts as $category => $value) {
    if ($value === 0 || $screeningTotal === 0) {
        continue;
    }
    $next = $screeningCursor + ($value / $screeningTotal * 360);
    $screeningStops[] = $screeningColors[$category] . ' ' . $screeningCursor . 'deg ' . $next . 'deg';
    $screeningCursor = $next;
}
$screeningGradient = implode(', ', $screeningStops);

$pageTitle = 'Dashboard Psikolog';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main counselor-main counselor-dashboard-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG DUKUNGAN</span>
                <h1>Halo, <?= e(current_user()['name']) ?></h1>
                <p>Kelola permintaan percakapan dan dukungan yang tersedia.</p>
            </div>
        </div>

        <div class="stats-grid">
            <article class="stat-card counselor-stat-card"><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><p>Permintaan baru</p><h2><?= $pending ?></h2><small>Menunggu respons</small></article>
            <article class="stat-card counselor-stat-card"><span class="stat-icon mint" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8Z"/></svg></span><p>Chat aktif</p><h2><?= $active ?></h2><small>Percakapan diterima</small></article>
            <article class="stat-card counselor-stat-card"><span class="stat-icon lavender" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><p>Chat selesai</p><h2><?= $completed ?></h2><small>Percakapan ditutup</small></article>
        </div>

        <div class="content-grid">
            <section class="panel counselor-dashboard-panel">
                <div class="panel-heading">
                    <div><h3>Diagram status permintaan</h3><p>Ringkasan ruang curhat yang ditangani akunmu</p></div>
                </div>
                <?php if ($totalRooms === 0): ?>
                    <div class="empty-state"><span>♡</span><p>Belum ada permintaan curhat.</p><small>Diagram akan terisi ketika ada permintaan masuk.</small></div>
                <?php else: ?>
                    <div class="counselor-chart-layout">
                        <div class="counselor-status-chart" role="img" aria-label="Diagram donat status permintaan" style="background:conic-gradient(#e77eaf 0deg <?= $pendingDeg ?>deg,#bd91d8 <?= $pendingDeg ?>deg <?= ($pendingDeg + $activeDeg) ?>deg,#8bc9b1 <?= ($pendingDeg + $activeDeg) ?>deg <?= ($pendingDeg + $activeDeg + $completedDeg) ?>deg,#e5a060 <?= ($pendingDeg + $activeDeg + $completedDeg) ?>deg 360deg)">
                            <div style="width:105px;height:105px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                <b style="font-size:25px;color:#5b4552"><?= $totalRooms ?></b>
                                <small style="color:#9b8290">Total chat</small>
                            </div>
                        </div>
                        <div class="counselor-chart-legend">
                            <div><span class="counselor-legend-dot pending"></span><span>Menunggu</span><b><?= $pending ?></b></div>
                            <div><span class="counselor-legend-dot active"></span><span>Aktif</span><b><?= $active ?></b></div>
                            <div><span class="counselor-legend-dot completed"></span><span>Selesai</span><b><?= $completed ?></b></div>
                            <div><span class="counselor-legend-dot rejected"></span><span>Ditolak</span><b><?= $counts['rejected'] ?></b></div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel counselor-dashboard-panel">
                <div class="panel-heading">
                    <div><h3>Diagram formulir screening</h3><p>Ringkasan agregat pengguna yang berbagi hasil dengan akunmu</p></div>
                </div>
                <?php if ($screeningTotal): ?>
                    <div class="counselor-chart-layout">
                        <div class="counselor-status-chart" role="img" aria-label="Diagram lingkaran kategori screening pengguna" style="background:conic-gradient(<?= e($screeningGradient) ?>)">
                            <div style="width:105px;height:105px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                <b style="font-size:25px;color:#5b4552"><?= $screeningTotal ?></b><small style="color:#9b8290">screening</small>
                            </div>
                        </div>
                        <div class="counselor-chart-legend">
                            <?php foreach ($screeningCounts as $category => $value): ?>
                                <div><span class="counselor-legend-dot" style="background:<?= e($screeningColors[$category]) ?>"></span><span><?= e($category) ?></span><b><?= $value ?></b></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><p>Belum ada data screening.</p></div>
                <?php endif; ?>
                <small class="muted">Ringkasan hanya mencakup responden yang menyetujui berbagi hasil kepada akun ini. Screening bukan diagnosis psikologis.</small>
            </section>

            <section class="panel counselor-dashboard-panel counselor-manage-panel">
                <div class="panel-heading">
                    <div><h3>Kelola permintaan</h3><p>Terima permintaan sebelum chat dimulai.</p></div>
                    <a class="btn" href="<?= base_url('counselor/requests.php') ?>">Buka permintaan →</a>
                </div>
            </section>
        </div>

        <div class="notice counselor-privacy-notice">
            <b>Privasi dan batasan screening</b>
            <p>Riwayat screening hanya tersedia untuk pengguna yang pernah ditugaskan kepada akun ini dan menyetujui berbagi hasil. Hasil screening merupakan informasi pendukung, bukan diagnosis psikologis.</p>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
