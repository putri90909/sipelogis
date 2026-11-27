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
            <article class="stat-card"><span class="stat-icon">♙</span><p>Total responden</p><h2><?= $users ?></h2><small>Akun masyarakat</small></article>
            <article class="stat-card"><span class="stat-icon lavender">♡</span><p>Total screening</p><h2><?= $screens ?></h2><small>Semua formulir</small></article>
            <article class="stat-card"><span class="stat-icon mint">☏</span><p>Psikolog</p><h2><?= $counselors ?></h2><small>Akun terdaftar</small></article>
            <article class="stat-card"><span class="stat-icon peach">◷</span><p>Permintaan curhat</p><h2><?= $rooms ?></h2><small>Menunggu respons</small></article>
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
                <a class="list-row clickable" href="<?= base_url('admin/users.php') ?>"><div class="round-icon">♙</div><div class="grow"><b>Kelola pengguna & psikolog</b><small>Atur akun dan profil psikolog</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/chat_sessions.php') ?>"><div class="round-icon">☏</div><div class="grow"><b>Sesi curhat</b><small><?= $allRooms ?> sesi · status dan informasi layanan</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/settings.php') ?>"><div class="round-icon">⚙</div><div class="grow"><b>Pengaturan layanan</b><small>Nomor WhatsApp Admin PUSPAGA</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/screening_results.php') ?>"><div class="round-icon">♡</div><div class="grow"><b>Hasil screening pengguna</b><small>Lihat pengguna dan diagram per kategori</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/appointments.php') ?>"><div class="round-icon">◷</div><div class="grow"><b>Kehadiran psikolog</b><small>Konfirmasi jadwal konsultasi</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/articles.php') ?>"><div class="round-icon">✧</div><div class="grow"><b>Kelola edukasi</b><small>Tambah artikel</small></div><span>→</span></a>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
