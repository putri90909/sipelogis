<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$users = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$counselors = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'counselor'")->fetchColumn();
$screens = (int) $pdo->query('SELECT COUNT(*) FROM screening_results')->fetchColumn();
$rooms = (int) $pdo->query("SELECT COUNT(*) FROM chat_rooms WHERE status = 'pending'")->fetchColumn();

$stats = $pdo->query(
    'SELECT category, COUNT(*) AS total
     FROM screening_results
     GROUP BY category'
)->fetchAll(PDO::FETCH_ASSOC);

$countMap = ['Depresi' => 0, 'Kecemasan' => 0, 'Stres' => 0];
foreach ($stats as $stat) {
    if (isset($countMap[$stat['category']])) {
        $countMap[$stat['category']] = (int) $stat['total'];
    }
}
$maxCategory = max(1, ...array_values($countMap));

$pageTitle = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Dashboard sistem</h1>
                <p>Ringkasan penggunaan PsychCare. Hormati privasi hasil individu.</p>
            </div>
        </div>

        <div class="stats-grid">
            <article class="stat-card"><span class="stat-icon">♙</span><p>Total pengguna</p><h2><?= $users ?></h2><small>Akun masyarakat</small></article>
            <article class="stat-card"><span class="stat-icon lavender">♡</span><p>Total screening</p><h2><?= $screens ?></h2><small>Semua kategori</small></article>
            <article class="stat-card"><span class="stat-icon mint">☏</span><p>Psikolog</p><h2><?= $counselors ?></h2><small>Akun terdaftar</small></article>
            <article class="stat-card"><span class="stat-icon peach">◷</span><p>Permintaan curhat</p><h2><?= $rooms ?></h2><small>Menunggu respons</small></article>
        </div>

        <div class="content-grid">
            <section class="panel">
                <h3>Diagram kategori screening</h3>
                <p class="muted">Jumlah sesi screening berdasarkan kategori (data agregat)</p>
                <?php foreach ($countMap as $category => $value): ?>
                    <?php $percent = (int) round(($value / $maxCategory) * 100); ?>
                    <div class="bar-row" style="margin-top:18px">
                        <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:8px">
                            <span><?= e($category) ?></span><b><?= $value ?> sesi</b>
                        </div>
                        <div class="bar-track" style="height:13px;background:#f8e8f0;border-radius:20px;overflow:hidden">
                            <span style="display:block;width:<?= $percent ?>%;height:100%;background:linear-gradient(90deg,#ec80b4,#d94f91);border-radius:20px;transition:width .3s"></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                <small class="muted" style="display:block;margin-top:18px">Diagram diperbarui berdasarkan data screening yang tersimpan.</small>
            </section>

            <section class="panel">
                <h3>Akses cepat</h3>
                <a class="list-row clickable" href="<?= base_url('admin/users.php') ?>"><div class="round-icon">♙</div><div class="grow"><b>Kelola pengguna</b><small>Lihat akun dan role</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/screening_results.php') ?>"><div class="round-icon">♡</div><div class="grow"><b>Hasil screening pengguna</b><small>Lihat kategori, skor, dan tingkat hasil</small></div><span>→</span></a>
                <a class="list-row clickable" href="<?= base_url('admin/articles.php') ?>"><div class="round-icon">✧</div><div class="grow"><b>Kelola edukasi</b><small>Tambah artikel</small></div><span>→</span></a>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
