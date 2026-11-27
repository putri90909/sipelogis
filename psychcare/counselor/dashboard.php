<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$id = (int) current_user()['id'];
$counts = ['pending' => 0, 'active' => 0, 'completed' => 0];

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
$completed = $counts['completed'];
$totalRooms = array_sum($counts);
$pendingDeg = $totalRooms ? ($pending / $totalRooms) * 360 : 0;
$activeDeg = $totalRooms ? ($active / $totalRooms) * 360 : 0;
$completedDeg = $totalRooms ? ($completed / $totalRooms) * 360 : 0;

$pageTitle = 'Dashboard Psikolog';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG DUKUNGAN</span>
                <h1>Halo, <?= e(current_user()['name']) ?></h1>
                <p>Kelola permintaan percakapan dan dukungan yang tersedia.</p>
            </div>
        </div>

        <div class="stats-grid">
            <article class="stat-card"><span class="stat-icon">◷</span><p>Permintaan baru</p><h2><?= $pending ?></h2><small>Menunggu respons</small></article>
            <article class="stat-card"><span class="stat-icon mint">☏</span><p>Chat aktif</p><h2><?= $active ?></h2><small>Percakapan diterima</small></article>
            <article class="stat-card"><span class="stat-icon lavender">✓</span><p>Chat selesai</p><h2><?= $completed ?></h2><small>Percakapan ditutup</small></article>
        </div>

        <div class="content-grid">
            <section class="panel">
                <div class="panel-heading">
                    <div><h3>Diagram status permintaan</h3><p>Ringkasan ruang curhat yang ditangani akunmu</p></div>
                </div>
                <?php if ($totalRooms === 0): ?>
                    <div class="empty-state"><span>♡</span><p>Belum ada permintaan curhat.</p><small>Diagram akan terisi ketika ada permintaan masuk.</small></div>
                <?php else: ?>
                    <div style="display:flex;align-items:center;gap:26px;flex-wrap:wrap;padding:12px 0">
                        <div role="img" aria-label="Diagram donat status permintaan" style="width:170px;height:170px;max-width:45vw;border-radius:50%;background:conic-gradient(#92336F 0deg <?= $pendingDeg ?>deg,#B58AD0 <?= $pendingDeg ?>deg <?= ($pendingDeg + $activeDeg) ?>deg,#6FB59B <?= ($pendingDeg + $activeDeg) ?>deg 360deg);display:grid;place-items:center;flex-shrink:0">
                            <div style="width:105px;height:105px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                <b style="font-size:25px;color:#5b4552"><?= $totalRooms ?></b>
                                <small style="color:#9b8290">Total chat</small>
                            </div>
                        </div>
                        <div style="display:grid;gap:14px;min-width:150px">
                            <div style="display:flex;align-items:center;gap:9px"><span style="width:12px;height:12px;border-radius:4px;background:#92336F"></span><span>Menunggu</span><b><?= $pending ?></b></div>
                            <div style="display:flex;align-items:center;gap:9px"><span style="width:12px;height:12px;border-radius:4px;background:#B58AD0"></span><span>Aktif</span><b><?= $active ?></b></div>
                            <div style="display:flex;align-items:center;gap:9px"><span style="width:12px;height:12px;border-radius:4px;background:#6FB59B"></span><span>Selesai</span><b><?= $completed ?></b></div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <div><h3>Kelola permintaan</h3><p>Terima permintaan sebelum chat dimulai.</p></div>
                    <a class="btn" href="<?= base_url('counselor/requests.php') ?>">Buka permintaan →</a>
                </div>
            </section>
        </div>

        <div class="notice">
            <b>Batasan demo</b>
            <p>Gunakan akun ini hanya untuk uji coba akademik. Untuk layanan nyata, verifikasi kredensial profesional, siapkan persetujuan pengguna, kebijakan privasi, dan protokol penanganan risiko.</p>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
