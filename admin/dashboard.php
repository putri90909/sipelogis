<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$users = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$counselors = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'counselor'")->fetchColumn();
$screens = (int) $pdo->query('SELECT COUNT(*) FROM screening_results')->fetchColumn();
$rooms = (int) $pdo->query("SELECT COUNT(*) FROM chat_rooms WHERE status = 'pending'")->fetchColumn();
$allRooms = (int) $pdo->query('SELECT COUNT(*) FROM chat_rooms')->fetchColumn();

$stats = $pdo->query(
    'SELECT instrument_code, COUNT(*) AS total
     FROM screening_results
     GROUP BY instrument_code'
)->fetchAll(PDO::FETCH_ASSOC);

$countMap = ['DASS-21' => 0, 'SDQ' => 0, 'Formulir lama' => 0];
foreach ($stats as $stat) {
    $key = [
        'dass21' => 'DASS-21',
        'sdq' => 'SDQ',
    ][$stat['instrument_code']] ?? 'Formulir lama';
    $countMap[$key] += (int) $stat['total'];
}
$maxCategory = max(1, ...array_values($countMap));
$categoryTotal = array_sum($countMap);
$categoryColors = ['DASS-21' => '#d87878', 'SDQ' => '#6cae91', 'Formulir lama' => '#8b65cf'];
$pieStops = [];
$pieCursor = 0;
foreach ($countMap as $category => $value) {
    if ($value === 0 || $categoryTotal === 0) {
        continue;
    }
    $next = $pieCursor + ($value / $categoryTotal * 360);
    $pieStops[] = $categoryColors[$category] . ' ' . $pieCursor . 'deg ' . $next . 'deg';
    $pieCursor = $next;
}
$pieGradient = implode(', ', $pieStops);

$pageTitle = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-dashboard-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Dashboard sistem</h1>
                <p>Ringkasan penggunaan PsychCare. Hormati privasi hasil individu.</p>
            </div>
        </div>

        <div class="stats-grid">
            <article class="stat-card"><span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span><p>Total responden</p><h2><?= $users ?></h2><small>Akun masyarakat</small></article>
            <article class="stat-card"><span class="stat-icon lavender" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span><p>Total screening</p><h2><?= $screens ?></h2><small>Semua formulir</small></article>
            <article class="stat-card"><span class="stat-icon mint" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 7.8 7.5 9.5 4.3-1.7 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg></span><p>Psikolog</p><h2><?= $counselors ?></h2><small>Akun terdaftar</small></article>
            <article class="stat-card"><span class="stat-icon peach" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><p>Permintaan curhat</p><h2><?= $rooms ?></h2><small>Menunggu respons</small></article>
        </div>

        <div class="content-grid">
            <section class="panel admin-panel admin-dashboard-chart">
                <h3>Diagram formulir screening</h3>
                <p class="muted">Perbandingan pengisian berdasarkan instrumen</p>
                <?php if ($categoryTotal): ?>
                    <div style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;padding:16px 0">
                        <div role="img" aria-label="Diagram lingkaran kategori screening" style="width:170px;height:170px;max-width:45vw;border-radius:50%;background:conic-gradient(<?= e($pieGradient) ?>);display:grid;place-items:center;flex-shrink:0">
                            <div style="width:105px;height:105px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                <b style="font-size:25px;color:#5b4552"><?= $categoryTotal ?></b><small style="color:#9b8290">screening</small>
                            </div>
                        </div>
                        <div style="display:grid;gap:12px">
                            <?php foreach ($countMap as $category => $value): ?>
                                <div style="display:flex;align-items:center;gap:9px"><span style="width:12px;height:12px;border-radius:4px;background:<?= $categoryColors[$category] ?>"></span><span><?= e($category) ?></span><b><?= $value ?></b></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><p>Belum ada data screening.</p></div>
                <?php endif; ?>
                <small class="muted">Diagram menampilkan data agregat, bukan hasil individu.</small>
            </section>

            <section class="panel admin-panel admin-quick-links">
                <h3>Akses cepat</h3>
                <a class="list-row clickable" href="<?= base_url('admin/users.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div class="grow"><b>Kelola pengguna &amp; psikolog</b><small>Atur akun dan profil psikolog</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/chat_sessions.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8Z"/></svg></div><div class="grow"><b>Sesi curhat</b><small><?= $allRooms ?> sesi · status dan informasi layanan</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/settings.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg></div><div class="grow"><b>Pengaturan layanan</b><small>Nomor WhatsApp Admin PUSPAGA</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/screening_results.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div><div class="grow"><b>Hasil screening pengguna</b><small>Lihat pengguna dan diagram per kategori</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/appointments.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div><div class="grow"><b>Kehadiran psikolog</b><small>Konfirmasi jadwal konsultasi</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/articles.php') ?>"><div class="round-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v14"/><path d="M3 18V5a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z"/></svg></div><div class="grow"><b>Kelola edukasi</b><small>Tambah artikel</small></div><span>→</span></a>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
