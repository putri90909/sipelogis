<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$rows = $pdo->query(
    'SELECT instrument_code, COUNT(*) AS total
     FROM screening_results
     GROUP BY instrument_code'
)->fetchAll(PDO::FETCH_ASSOC);
$counts = ['dass21' => 0, 'sdq' => 0, 'legacy' => 0];
foreach ($rows as $row) {
    $instrumentCode = in_array($row['instrument_code'], ['dass21', 'sdq'], true)
        ? $row['instrument_code']
        : 'legacy';
    $counts[$instrumentCode] += (int) $row['total'];
}
$total = array_sum($counts);
$instrumentNames = [
    'dass21' => 'DASS-21',
    'sdq' => 'SDQ Self-Report',
    'legacy' => 'Formulir lama',
];

$pageTitle = 'Ringkasan Pengisian Screening';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-screening-results-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Ringkasan pengisian screening</h1>
                <p>Halaman admin hanya menampilkan jumlah pengisian, bukan hasil individu.</p>
            </div>
        </div>
        <div class="notice admin-privacy-notice">
            <b>Privasi hasil</b>
            <p>Skor dan rincian jawaban hanya tersedia untuk psikolog yang ditugaskan kepada responden dan setelah persetujuan berbagi hasil tercatat. Hasil screening bukan diagnosis.</p>
        </div>
        <section class="panel admin-panel">
            <div class="panel-heading">
                <div><h3>Total pengisian: <?= $total ?></h3><p>Ringkasan jumlah berdasarkan instrumen.</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Instrumen</th><th>Jumlah pengisian</th></tr></thead>
                    <tbody>
                    <?php foreach ($instrumentNames as $code => $name): ?>
                        <tr><td><?= e($name) ?></td><td><?= $counts[$code] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
