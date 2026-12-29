<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$articles = $pdo->query(
    'SELECT id, title, body, image_filename, created_at FROM articles ORDER BY created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);
$articleCount = count($articles);
$articleGridClass = $articleCount < 2
    ? 'education-article-grid article-count-one'
    : ($articleCount === 2 ? 'education-article-grid article-count-two' : 'education-article-grid');
$pageTitle = 'Edukasi';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main education-main">
        <div class="page-head education-page-head">
            <div>
                <span class="eyebrow">BELAJAR DAN BERTUMBUH</span>
                <h1>Edukasi kesehatan mental</h1>
                <p>Bacaan untuk menambah pemahaman dan mendukung langkah kecil dalam merawat kesejahteraan diri.</p>
            </div>
            <?php if ($articleCount > 0): ?>
                <span class="education-article-count"><?= $articleCount ?> artikel</span>
            <?php endif; ?>
        </div>

        <?php if ($articles): ?>
            <div class="education-search-bar">
                <input class="form-control" id="education-search" type="search" placeholder="Cari topik atau judul artikel edukasi..." aria-label="Cari artikel edukasi">
                <span class="muted small" id="education-search-count"><?= $articleCount ?> artikel ditampilkan</span>
            </div>
            <div class="<?= e($articleGridClass) ?>">
                <?php foreach ($articles as $article): ?>
                    <article class="panel education-article-card">
                        <?php
                        $imageFilename = is_string($article['image_filename'])
                            && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $article['image_filename'])
                                ? $article['image_filename']
                                : '';
                        ?>
                        <?php if ($imageFilename !== ''): ?>
                            <div class="education-article-art education-article-photo">
                                <img src="<?= e(base_url('uploads/articles/' . $imageFilename)) ?>" alt="<?= e('Foto artikel: ' . $article['title']) ?>" loading="lazy">
                            </div>
                        <?php else: ?>
                        <div class="education-article-art" aria-hidden="true">
                            <span class="education-art-orbit education-art-orbit-one"></span>
                            <span class="education-art-orbit education-art-orbit-two"></span>
                            <span class="education-art-book">
                                <svg viewBox="0 0 48 48" fill="none">
                                    <path d="M24 15.5c-3.1-3.3-8-4.1-15-3.2v20.2c6.7-.8 11.6.1 15 3.5m0-20.5c3.1-3.3 8-4.1 15-3.2v20.2c-6.7-.8-11.6.1-15 3.5m0-20.5v20.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M20 22.5c-2-.9-4.2-1.2-7-1m7 6c-2-.9-4.2-1.2-7-1m22-5c-2.8-.2-5 .1-7 1m7 5c-2.8-.2-5 .1-7 1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                    <path d="M31.8 9.2c1.7-2 4.7-.8 4.7 1.6 0 2.2-4.7 5.2-4.7 5.2s-4.7-3-4.7-5.2c0-2.4 3-3.6 4.7-1.6Z" fill="currentColor" opacity=".8"/>
                                </svg>
                            </span>
                            <span class="education-art-label">PSYCHCARE · EDUKASI</span>
                        </div>
                        <?php endif; ?>
                        <div class="education-article-content">
                            <span class="education-article-category">MATERI EDUKASI</span>
                            <h2><?= e($article['title']) ?></h2>
                            <p><?= nl2br(e($article['body'])) ?></p>
                            <div class="education-article-footer">
                                <span class="education-calendar-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                                        <path d="M16 3v4M8 3v4M3 11h18"/>
                                    </svg>
                                </span>
                                <time datetime="<?= e(date('Y-m-d', strtotime($article['created_at']))) ?>">
                                    Dipublikasikan <?= e(date('d M Y', strtotime($article['created_at']))) ?>
                                </time>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="education-empty-state">
                <span class="education-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none">
                        <path d="M24 15.5c-3.1-3.3-8-4.1-15-3.2v20.2c6.7-.8 11.6.1 15 3.5m0-20.5c3.1-3.3 8-4.1 15-3.2v20.2c-6.7-.8-11.6.1-15 3.5m0-20.5v20.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <h2>Artikel edukasi belum tersedia</h2>
                <p>Konten kesehatan mental akan ditampilkan di sini setelah tersedia.</p>
            </div>
        <?php endif; ?>

        <aside class="education-disclaimer" aria-label="Informasi penting">
            <span class="education-disclaimer-icon" aria-hidden="true">i</span>
            <div>
                <b>Ingat</b>
                <p>Artikel ini bersifat edukasi umum dan tidak menggantikan saran profesional. Jika membutuhkan dukungan, hubungi tenaga profesional yang sesuai.</p>
            </div>
        </aside>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
