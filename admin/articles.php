<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$error = '';
if (empty($_SESSION['admin_articles_csrf'])) {
    $_SESSION['admin_articles_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_articles_csrf'];
$titleValue = is_string($_POST['title'] ?? null) ? $_POST['title'] : '';
$bodyValue = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $title = trim($titleValue);
    $body = trim($bodyValue);
    if ($title === '' || $body === '') {
        $error = 'Judul dan isi artikel wajib diisi.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO articles (title, body) VALUES (?, ?)');
        $stmt->execute([mb_substr($title, 0, 180), $body]);
        $_SESSION['admin_articles_success'] = 'Artikel berhasil disimpan.';
        header('Location: ' . base_url('admin/articles.php'));
        exit;
    }
}
$success = (string) ($_SESSION['admin_articles_success'] ?? '');
unset($_SESSION['admin_articles_success']);
$rows = $pdo->query('SELECT * FROM articles ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Kelola Edukasi';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-articles-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">KONTEN</span>
                <h1>Artikel edukasi</h1>
                <p>Kelola informasi kesehatan mental yang ditampilkan kepada pengguna.</p>
            </div>
        </div>
        <?php if ($error !== ''): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="notice" role="status"><?= e($success) ?></div><?php endif; ?>

        <div class="content-grid admin-articles-grid">
            <form class="panel admin-panel stack-form admin-article-form" method="post" data-prevent-double-submit>
                <div class="panel-heading"><div><h3>Tambah artikel</h3><p>Artikel tersimpan akan tampil melalui halaman edukasi pengguna.</p></div></div>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="article-title">Judul</label>
                <input id="article-title" name="title" maxlength="180" required value="<?= e($titleValue) ?>">
                <label for="article-body">Isi artikel</label>
                <textarea id="article-body" name="body" rows="10" required><?= e($bodyValue) ?></textarea>
                <button class="btn" type="submit">Simpan artikel</button>
            </form>
            <section class="panel admin-panel admin-article-list">
                <div class="panel-heading"><div><h3>Artikel tersimpan</h3><p><?= count($rows) ?> artikel</p></div></div>
                <?php if (!$rows): ?>
                    <div class="empty-state"><p>Belum ada artikel edukasi.</p><small>Artikel yang ditambahkan akan tercatat di sini.</small></div>
                <?php else: ?>
                    <div class="admin-article-items">
                        <?php foreach ($rows as $article): ?>
                            <article class="list-row admin-article-item">
                                <div class="round-icon">✧</div>
                                <div class="grow"><b><?= e($article['title']) ?></b><small><?= e(date('d M Y', strtotime($article['created_at']))) ?></small></div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
