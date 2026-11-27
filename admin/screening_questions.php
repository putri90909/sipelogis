<?php
require __DIR__ . '/../config/app.php';
require __DIR__ . '/../includes/screening_instruments.php';
require_role('admin');

$instruments = screening_instruments();
$pageTitle = 'Instrumen Screening';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-questions-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Instrumen screening</h1>
                <p>Instrumen dipilih otomatis berdasarkan usia responden.</p>
            </div>
        </div>
        <div class="notice">
            <strong>Soal instrumen tidak dapat diedit dari panel admin</strong>
            <p>Perubahan terhadap pertanyaan atau pilihan jawaban dapat mengubah instrumen. Perubahan hanya dilakukan setelah versi dan skoring disetujui untuk penelitian.</p>
        </div>
        <?php foreach ($instruments as $code => $instrument): ?>
            <section class="panel admin-panel">
                <div class="panel-heading">
                    <div>
                        <h3><?= e($instrument['title']) ?></h3>
                        <p><?= e($instrument['age_label']) ?> · <?= e($instrument['period']) ?></p>
                    </div>
                    <span class="soft-tag"><?= count($instrument['questions']) ?> pertanyaan</span>
                </div>
                <p><?= $code === 'sdq'
                    ? 'Hasil hanya menampilkan jumlah jawaban mentah per domain. Kategori SDQ dinonaktifkan sampai aturan skoring dikonfirmasi.'
                    : 'Skor depresi, kecemasan, dan stres dihitung terpisah sesuai lembar skoring.' ?></p>
                <p class="muted small">Pilihan jawaban: <?= e(implode(' · ', array_values($instrument['choice_labels']))) ?></p>
            </section>
        <?php endforeach; ?>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
