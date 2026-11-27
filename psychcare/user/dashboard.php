<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$userId = (int) current_user()['id'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM screening_results WHERE user_id = ?');
$stmt->execute([$userId]);
$count = (int) $stmt->fetchColumn();

$historyStmt = $pdo->prepare(
    'SELECT category, created_at
     FROM screening_results
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
);
$historyStmt->execute([$userId]);
$screeningHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">DASHBOARD PENGGUNA</span>
                <h1>Halo, <?= e(current_user()['name']) ?> 🌷</h1>
                <p>Senang kamu hadir hari ini. Luangkan waktu untuk dirimu.</p>
            </div>
            <div class="date-pill">♡ PsychCare</div>
        </div>

        <section class="welcome-banner">
            <div>
                <span class="eyebrow">KAMU TIDAK HARUS SENDIRIAN</span>
                <h2>Bagaimana kabarmu hari ini?</h2>
                <p>Mulai dengan mengenali apa yang sedang kamu rasakan.</p>
            </div>
            <div class="banner-heart">♡</div>
        </section>

        <div class="stats-grid">
            <article class="stat-card"><span class="stat-icon">✧</span><p>Total screening</p><h2><?= e($count) ?></h2><small>Riwayat milikmu</small></article>
            <article class="stat-card"><span class="stat-icon lavender">☏</span><p>Ruang curhat</p><h2>Terbuka</h2><small>Ajukan percakapan</small></article>
            <article class="stat-card"><span class="stat-icon mint">♡</span><p>Edukasi</p><h2>Belajar</h2><small>Langkah kecil setiap hari</small></article>
        </div>

        <div class="content-grid">
            <section class="panel">
                <div class="panel-heading">
                    <div><h3>Pilih kategori screening</h3><p>Screening awal untuk refleksi diri</p></div>
                    <span class="soft-tag">3 kategori</span>
                </div>
                <div class="category-grid">
                    <a class="category-card pink" href="<?= base_url('user/screening.php?category=Depresi') ?>"><span>♡</span><h3>Depresi</h3><p>Refleksi suasana hati dan minat.</p><b>Mulai →</b></a>
                    <a class="category-card purple" href="<?= base_url('user/screening.php?category=Kecemasan') ?>"><span>☁</span><h3>Kecemasan</h3><p>Refleksi rasa khawatir dan tegang.</p><b>Mulai →</b></a>
                    <a class="category-card orange" href="<?= base_url('user/screening.php?category=Stres') ?>"><span>✧</span><h3>Stres</h3><p>Refleksi tekanan sehari-hari.</p><b>Mulai →</b></a>
                </div>
            </section>
            <section class="panel">
                <div class="panel-heading">
                    <div><h3>Riwayat pengisian screening</h3><p>Lima pengisian terakhirmu</p></div>
                </div>
                <?php if (!$screeningHistory): ?>
                    <div class="empty-state"><span>♡</span><p>Belum ada riwayat screening.</p><small>Screening yang sudah kamu isi akan muncul di sini.</small></div>
                <?php else: ?>
                    <?php foreach ($screeningHistory as $history): ?>
                        <div class="list-row">
                            <div class="round-icon">♡</div>
                            <div class="grow">
                                <b><?= e($history['category']) ?></b>
                                <small><?= e(date('d M Y H:i', strtotime($history['created_at']))) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <div class="help-strip">
            <div><b>Ingin berbicara dengan seseorang?</b><p>Kamu bisa mengajukan sesi curhat dengan psikolog/konselor.</p></div>
            <a class="btn btn-light" href="<?= base_url('user/chat.php') ?>">Buka Ruang Curhat →</a>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
