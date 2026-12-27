<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$error = '';
if (empty($_SESSION['admin_articles_csrf'])) {
    $_SESSION['admin_articles_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_articles_csrf'];
$imageDirectory = __DIR__ . '/../uploads/articles';
$storeArticleImage = static function () use (&$error, $imageDirectory): ?string {
    $upload = $_FILES['image'] ?? null;
    if ($upload === null || (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        return null;
    }
    if (!is_array($upload)) {
        $error = 'File foto tidak valid.';
        return null;
    }

    $uploadError = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        $error = match ($uploadError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto maksimal 5 MB.',
            UPLOAD_ERR_PARTIAL => 'Foto tidak terunggah secara lengkap. Silakan coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Server tidak dapat menyimpan foto. Silakan coba lagi.',
            default => 'Foto tidak dapat diunggah. Silakan pilih ulang foto.',
        };
        return null;
    }
    if (!is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
        $error = 'File foto tidak valid.';
        return null;
    }

    $fileSize = filesize($upload['tmp_name']);
    if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 5 MB.';
        return null;
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mime) || !isset($extensions[$mime])) {
        $error = 'Gunakan foto berformat JPG, PNG, atau WebP.';
        return null;
    }

    $imageInfo = @getimagesize($upload['tmp_name']);
    if (!$imageInfo || ($imageInfo['mime'] ?? '') !== $mime) {
        $error = 'File foto tidak valid. Pilih foto JPG, PNG, atau WebP.';
        return null;
    }
    if (
        $imageInfo[0] > 5000
        || $imageInfo[1] > 5000
        || $imageInfo[0] * $imageInfo[1] > 16000000
    ) {
        $error = 'Dimensi foto terlalu besar. Maksimal 5.000 piksel per sisi.';
        return null;
    }
    if (!is_dir($imageDirectory) && !@mkdir($imageDirectory, 0755, true) && !is_dir($imageDirectory)) {
        $error = 'Folder foto artikel tidak dapat dibuat. Silakan hubungi administrator.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!@move_uploaded_file($upload['tmp_name'], $imageDirectory . DIRECTORY_SEPARATOR . $filename)) {
        $error = 'Foto gagal disimpan. Silakan coba lagi.';
        return null;
    }
    return $filename;
};
$removeArticleImage = static function ($filename) use ($imageDirectory): void {
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $filename)) {
        return;
    }
    $imagePath = $imageDirectory . DIRECTORY_SEPARATOR . $filename;
    if (is_file($imagePath) && !@unlink($imagePath)) {
        error_log('Unable to remove education article image: ' . $filename);
    }
};
$titleValue = is_string($_POST['title'] ?? null) ? $_POST['title'] : '';
$bodyValue = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
$editingArticleId = null;
$editingImageFilename = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'delete') {
        $articleId = filter_var($_POST['article_id'] ?? null, FILTER_VALIDATE_INT);
        if ($articleId === false || $articleId === null || $articleId < 1) {
            $error = 'Artikel yang dipilih tidak valid.';
        } else {
            try {
                $imageStmt = $pdo->prepare('SELECT image_filename FROM articles WHERE id = ?');
                $imageStmt->execute([(int) $articleId]);
                $imageFilename = $imageStmt->fetchColumn();
                if ($imageFilename === false) {
                    $error = 'Artikel tidak ditemukan atau sudah dihapus.';
                } else {
                    $stmt = $pdo->prepare('DELETE FROM articles WHERE id = ?');
                    $stmt->execute([(int) $articleId]);
                    if ($stmt->rowCount() === 0) {
                        $error = 'Artikel tidak ditemukan atau sudah dihapus.';
                    } else {
                        $removeArticleImage($imageFilename);
                        $_SESSION['admin_articles_success'] = 'Artikel berhasil dihapus.';
                        header('Location: ' . base_url('admin/articles.php'));
                        exit;
                    }
                }
            } catch (PDOException $exception) {
                error_log('Delete education article error: ' . $exception->getMessage());
                $error = 'Artikel gagal dihapus. Silakan coba lagi.';
            }
        }
    } elseif ($action === 'create' || $action === 'update') {
        $title = trim($titleValue);
        $body = trim($bodyValue);
        $articleId = null;

        if ($action === 'update') {
            $validatedId = filter_var($_POST['article_id'] ?? null, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId === null || $validatedId < 1) {
                $error = 'Artikel yang dipilih tidak valid.';
            } else {
                $articleId = (int) $validatedId;
                $editingArticleId = $articleId;
                $checkStmt = $pdo->prepare('SELECT image_filename FROM articles WHERE id = ?');
                $checkStmt->execute([$articleId]);
                $existingArticle = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$existingArticle) {
                    $error = 'Artikel tidak ditemukan.';
                } else {
                    $editingImageFilename = $existingArticle['image_filename'];
                }
            }
        }

        if ($error === '' && ($title === '' || $body === '')) {
            $error = 'Judul dan isi artikel wajib diisi.';
        } elseif ($error === '' && mb_strlen($title) > 180) {
            $error = 'Judul artikel maksimal 180 karakter.';
        }

        $newImageFilename = null;
        if ($error === '') {
            $newImageFilename = $storeArticleImage();
        }

        if ($error === '' && $action === 'update') {
            $imageFilename = $newImageFilename ?? $editingImageFilename;
            try {
                $stmt = $pdo->prepare('UPDATE articles SET title = ?, body = ?, image_filename = ? WHERE id = ?');
                $stmt->execute([$title, $body, $imageFilename, $articleId]);
                if ($newImageFilename !== null && $editingImageFilename !== $newImageFilename) {
                    $removeArticleImage($editingImageFilename);
                }
                $_SESSION['admin_articles_success'] = 'Artikel berhasil diperbarui.';
                header('Location: ' . base_url('admin/articles.php'));
                exit;
            } catch (PDOException $exception) {
                if ($newImageFilename !== null) {
                    $removeArticleImage($newImageFilename);
                }
                error_log('Update education article error: ' . $exception->getMessage());
                $error = 'Artikel gagal diperbarui. Silakan coba lagi.';
            }
        } elseif ($error === '' && $action === 'create') {
            try {
                $stmt = $pdo->prepare('INSERT INTO articles (title, body, image_filename) VALUES (?, ?, ?)');
                $stmt->execute([$title, $body, $newImageFilename]);
                $_SESSION['admin_articles_success'] = 'Artikel berhasil disimpan.';
                header('Location: ' . base_url('admin/articles.php'));
                exit;
            } catch (PDOException $exception) {
                if ($newImageFilename !== null) {
                    $removeArticleImage($newImageFilename);
                }
                error_log('Create education article error: ' . $exception->getMessage());
                $error = 'Artikel gagal disimpan. Silakan coba lagi.';
            }
        }
    } else {
        $error = 'Aksi artikel tidak valid.';
    }
} elseif (isset($_GET['edit'])) {
    $validatedId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($validatedId === false || $validatedId < 1) {
        $error = 'Artikel yang dipilih tidak valid.';
    } else {
        $editingArticleId = (int) $validatedId;
        $editStmt = $pdo->prepare('SELECT title, body, image_filename FROM articles WHERE id = ?');
        $editStmt->execute([$editingArticleId]);
        $editingArticle = $editStmt->fetch(PDO::FETCH_ASSOC);
        if (!$editingArticle) {
            $editingArticleId = null;
            $error = 'Artikel tidak ditemukan.';
        } else {
            $titleValue = (string) $editingArticle['title'];
            $bodyValue = (string) $editingArticle['body'];
            $editingImageFilename = $editingArticle['image_filename'];
        }
    }
}
$success = (string) ($_SESSION['admin_articles_success'] ?? '');
unset($_SESSION['admin_articles_success']);
$rows = $pdo->query('SELECT id, title, image_filename, created_at FROM articles ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$editingImageUrl = is_string($editingImageFilename)
    && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $editingImageFilename)
        ? base_url('uploads/articles/' . $editingImageFilename)
        : '';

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
            <form class="panel admin-panel stack-form admin-article-form" method="post" enctype="multipart/form-data" data-prevent-double-submit>
                <div class="panel-heading"><div><h3><?= $editingArticleId === null ? 'Tambah artikel' : 'Edit artikel' ?></h3><p>Artikel tersimpan akan tampil melalui halaman edukasi pengguna.</p></div></div>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="<?= $editingArticleId === null ? 'create' : 'update' ?>">
                <?php if ($editingArticleId !== null): ?><input type="hidden" name="article_id" value="<?= e($editingArticleId) ?>"><?php endif; ?>
                <label for="article-title">Judul</label>
                <input id="article-title" name="title" maxlength="180" required value="<?= e($titleValue) ?>">
                <label for="article-body">Isi artikel</label>
                <textarea id="article-body" name="body" rows="10" required><?= e($bodyValue) ?></textarea>
                <label for="article-image">Foto artikel (opsional)</label>
                <input id="article-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                <small class="muted">Format JPG, PNG, atau WebP. Maksimal 5 MB.</small>
                <?php if ($editingImageUrl !== ''): ?>
                    <div class="admin-article-image-preview">
                        <img src="<?= e($editingImageUrl) ?>" alt="Foto artikel saat ini">
                        <small>Foto saat ini. Pilih foto baru untuk menggantinya.</small>
                    </div>
                <?php endif; ?>
                <div class="admin-article-form-actions">
                    <button class="btn" type="submit"><?= $editingArticleId === null ? 'Simpan artikel' : 'Perbarui artikel' ?></button>
                    <?php if ($editingArticleId !== null): ?><a class="btn btn-light" href="<?= base_url('admin/articles.php') ?>">Batal</a><?php endif; ?>
                </div>
            </form>
            <section class="panel admin-panel admin-article-list">
                <div class="panel-heading"><div><h3>Artikel tersimpan</h3><p><?= count($rows) ?> artikel</p></div></div>
                <?php if (!$rows): ?>
                    <div class="empty-state"><p>Belum ada artikel edukasi.</p><small>Artikel yang ditambahkan akan tercatat di sini.</small></div>
                <?php else: ?>
                    <div class="admin-article-items">
                        <?php foreach ($rows as $article): ?>
                            <?php
                            $listImageFilename = is_string($article['image_filename'])
                                && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $article['image_filename'])
                                    ? $article['image_filename']
                                    : '';
                            ?>
                            <article class="list-row admin-article-item">
                                <?php if ($listImageFilename !== ''): ?>
                                    <img class="admin-article-thumbnail" src="<?= e(base_url('uploads/articles/' . $listImageFilename)) ?>" alt="">
                                <?php else: ?>
                                    <div class="round-icon">✧</div>
                                <?php endif; ?>
                                <div class="grow"><b><?= e($article['title']) ?></b><small><?= e(date('d M Y', strtotime($article['created_at']))) ?></small></div>
                                <div class="admin-article-actions">
                                    <a class="btn btn-small btn-light" href="<?= base_url('admin/articles.php?edit=' . (int) $article['id']) ?>" aria-label="Edit artikel <?= e($article['title']) ?>">Edit</a>
                                    <form method="post" data-confirm="Yakin ingin menghapus artikel ini? Tindakan ini tidak dapat dibatalkan." data-prevent-double-submit>
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="article_id" value="<?= e($article['id']) ?>">
                                        <button class="btn btn-small admin-article-delete" type="submit" aria-label="Hapus artikel <?= e($article['title']) ?>">Hapus</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
