<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    http_response_code(404);
    exit('Hasil screening tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT id, category, total_score, answer_count, result_note, created_at
     FROM screening_results
     WHERE id = ? AND user_id = ?
     LIMIT 1'
);
$stmt->execute([$id, current_user()['id']]);
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$result) {
    http_response_code(404);
    exit('Hasil screening tidak ditemukan.');
}

$score = (int) $result['total_score'];
if ($score <= 15) {
    $level = 'Skor contoh relatif rendah';
    $levelClass = 'level-green';
    $resultClass = 'result-level-green';
} elseif ($score <= 35) {
    $level = 'Perlu diperhatikan';
    $levelClass = 'level-yellow';
    $resultClass = 'result-level-yellow';
} else {
    $level = 'Pertimbangkan mencari dukungan';
    $levelClass = 'level-red';
    $resultClass = 'result-level-red';
}

$recommendations = [
    'Depresi' => [
        'low' => [
            'Pertahankan rutinitas sederhana yang membantu, seperti waktu tidur dan makan yang teratur.',
            'Sisihkan waktu untuk kegiatan kecil yang biasanya terasa menyenangkan, tanpa memaksakan diri.',
            'Tetap terhubung dengan orang yang kamu percaya.',
        ],
        'medium' => [
            'Coba pecah kegiatan harian menjadi langkah kecil yang terasa lebih mudah dilakukan.',
            'Catat perubahan suasana hati dan kegiatan yang membantu atau membuatmu lebih nyaman.',
            'Berbagi cerita dengan orang tepercaya dapat membantu; pertimbangkan sesi dengan psikolog atau konselor jika perasaan ini berlanjut.',
        ],
        'high' => [
            'Pertimbangkan segera berbicara dengan psikolog, konselor, atau tenaga kesehatan agar kamu mendapat dukungan yang sesuai.',
            'Untuk sementara, hubungi orang yang kamu percaya dan ceritakan bahwa kamu sedang membutuhkan dukungan.',
            'Fokus pada kebutuhan dasar dan langkah kecil; kamu tidak harus menghadapi semuanya sendirian.',
        ],
    ],
    'Kecemasan' => [
        'low' => [
            'Jaga waktu istirahat dan beri jeda singkat ketika mulai merasa tegang.',
            'Saat merasa khawatir, coba tarik napas perlahan dan arahkan perhatian pada hal-hal yang kamu lihat atau dengar di sekitar.',
            'Bicarakan kekhawatiran dengan orang yang kamu percaya bila itu terasa membantu.',
        ],
        'medium' => [
            'Coba latihan grounding: sebutkan hal-hal yang kamu lihat, dengar, dan rasakan untuk membantu kembali fokus pada saat ini.',
            'Bagi tugas atau kekhawatiran menjadi hal yang bisa dilakukan sekarang dan yang bisa menunggu.',
            'Jika rasa khawatir mengganggu keseharian atau terus berulang, pertimbangkan konsultasi dengan psikolog atau konselor.',
        ],
        'high' => [
            'Pertimbangkan segera menghubungi psikolog, konselor, atau tenaga kesehatan untuk membicarakan kecemasan yang kamu alami.',
            'Minta ditemani orang tepercaya ketika kamu merasa kewalahan.',
            'Ambil jeda dan fokus pada satu hal sederhana yang terasa aman saat ini.',
        ],
    ],
    'Stres' => [
        'low' => [
            'Jadwalkan jeda istirahat singkat di antara aktivitas.',
            'Pilih satu prioritas utama terlebih dahulu dan beri ruang untuk menunda hal yang kurang mendesak.',
            'Jaga rutinitas tidur, makan, dan aktivitas yang membuat tubuh terasa lebih nyaman.',
        ],
        'medium' => [
            'Tuliskan hal-hal yang membuatmu tertekan, lalu pilih satu langkah kecil yang bisa dilakukan untuk mengatasinya.',
            'Coba atur batas waktu aktivitas dan sisihkan waktu pemulihan tanpa menyalahkan diri.',
            'Bila tekanan berlanjut atau mulai mengganggu kegiatan, berbicara dengan konselor atau psikolog bisa menjadi pilihan.',
        ],
        'high' => [
            'Pertimbangkan segera berbicara dengan psikolog, konselor, atau tenaga kesehatan untuk mencari dukungan menghadapi tekanan.',
            'Kurangi sementara beban yang bisa ditunda dan minta bantuan orang tepercaya untuk hal yang terasa berat.',
            'Utamakan istirahat dan kebutuhan dasar sambil mencari dukungan yang sesuai.',
        ],
    ],
];
$recommendationLevel = $score <= 15 ? 'low' : ($score <= 35 ? 'medium' : 'high');
$categoryRecommendations = $recommendations[$result['category']] ?? $recommendations['Depresi'];

$pageTitle = 'Hasil Screening';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main narrow-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RINGKASAN SCREENING</span>
                <h1>Terima kasih sudah meluangkan waktu 🌷</h1>
                <p>Ini adalah ringkasan jawaban yang kamu kirim.</p>
            </div>
        </div>

        <section class="result-card <?= e($resultClass) ?>">
            <span class="eyebrow">HASIL SCREENING</span>
            <div class="score-circle <?= e($levelClass) ?>" role="img" aria-label="Indikator warna hasil screening"></div>
            <div class="level-label <?= e($levelClass) ?>"><?= e($level) ?></div>
            <p><?= e($result['result_note']) ?></p>
            <p class="muted small">
                <?= e($result['answer_count']) ?> jawaban ·
                <?= e(date('d M Y H:i', strtotime($result['created_at']))) ?>
            </p>
            <p>
                Hasil ini berasal dari pertanyaan demonstrasi, bukan instrumen
                klinis tervalidasi. Hasilnya tidak dapat digunakan untuk
                mendeteksi atau mendiagnosis kondisi klinis.
            </p>
        </section>

        <section class="notice" style="margin-top:24px">
            <b>Langkah yang bisa dicoba</b>
            <p>
                Berikut beberapa saran umum berdasarkan tema pertanyaan dan
                pola jawaban. Pilih yang terasa sesuai untukmu; tidak perlu
                melakukan semuanya sekaligus.
            </p>
            <ul>
                <?php foreach ($categoryRecommendations[$recommendationLevel] as $recommendation): ?>
                    <li><?= e($recommendation) ?></li>
                <?php endforeach; ?>
            </ul>
            <a class="btn" href="<?= base_url('user/chat.php') ?>">Ajukan sesi curhat / konsultasi →</a>
        </section>

        <div class="result-actions" style="margin-top:20px">
            <a class="btn btn-light" href="<?= base_url('user/dashboard.php') ?>">Kembali ke dashboard</a>
            <a class="btn btn-light" href="<?= base_url('user/screening.php') ?>">Isi screening lagi</a>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
