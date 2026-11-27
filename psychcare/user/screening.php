
<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$user = current_user();
$userId = (int) $user['id'];

$categories = ['Depresi', 'Kecemasan', 'Stres'];

$category = $_GET['category'] ?? 'Depresi';

if (!in_array($category, $categories, true)) {
    $category = 'Depresi';
}

$error = '';

/*
|--------------------------------------------------------------------------
| PROSES SIMPAN JAWABAN SCREENING
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCategory = $_POST['category'] ?? '';

    if (!in_array($postedCategory, $categories, true)) {
        $error = 'Kategori screening tidak valid.';
    } else {
        $category = $postedCategory;

        try {
            // Ambil 20 soal aktif untuk kategori yang dipilih.
            $stmt = $pdo->prepare("
                SELECT id, question_text
                FROM screening_questions
                WHERE category = ?
                  AND is_active = 1
                ORDER BY question_order ASC, id ASC
                LIMIT 20
            ");

            $stmt->execute([$category]);
            $activeQuestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($activeQuestions) !== 20) {
                $error = 'Kategori ini harus memiliki tepat 20 soal aktif. '
                       . 'Silakan periksa data soal di database.';
            } else {
                $submittedAnswers = $_POST['answers'] ?? [];
                $answers = [];

                // Validasi jawaban berdasarkan soal di database.
                foreach ($activeQuestions as $question) {
                    $questionId = (int) $question['id'];

                    $value = filter_var(
                        $submittedAnswers[$questionId] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if (
                        $value === false
                        || $value === null
                        || $value < 0
                        || $value > 3
                    ) {
                        $error = 'Mohon jawab seluruh 20 pertanyaan.';
                        break;
                    }

                    $answers[$questionId] = $value;
                }

                if ($error === '') {
                    $totalScore = array_sum($answers);

                    /*
                     * Interpretasi berikut hanya contoh akademik,
                     * bukan ambang diagnosis klinis tervalidasi.
                     */
                    if ($totalScore <= 15) {
                        $resultNote =
                            'Skor jawaban relatif rendah pada formulir '
                            . 'contoh ini. Tetap perhatikan kebutuhan '
                            . 'dan kesejahteraan diri.';
                    } elseif ($totalScore <= 35) {
                        $resultNote =
                            'Jawaban menunjukkan beberapa hal yang '
                            . 'mungkin layak diperhatikan. Kamu dapat '
                            . 'berbicara dengan orang tepercaya '
                            . 'atau konselor.';
                    } elseif ($totalScore <= 50) {
                        $resultNote =
                            'Jawaban menunjukkan sejumlah hal yang '
                            . 'kamu rasakan. Pertimbangkan mencari '
                            . 'dukungan dari psikolog atau konselor.';
                    } else {
                        $resultNote =
                            'Jawaban menunjukkan banyak hal yang '
                            . 'kamu rasakan. Pertimbangkan menghubungi '
                            . 'tenaga profesional untuk mendapatkan dukungan.';
                    }

                    // Simpan hasil dan jawaban dalam satu transaksi.
                    $pdo->beginTransaction();

                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO screening_results
                                (
                                    user_id,
                                    category,
                                    total_score,
                                    answer_count,
                                    result_note
                                )
                            VALUES (?, ?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $userId,
                            $category,
                            $totalScore,
                            count($answers),
                            $resultNote
                        ]);

                        $resultId = (int) $pdo->lastInsertId();

                        $insertAnswer = $pdo->prepare("
                            INSERT INTO screening_answers
                                (result_id, question_id, answer_value)
                            VALUES (?, ?, ?)
                        ");

                        foreach ($answers as $questionId => $value) {
                            $insertAnswer->execute([
                                $resultId,
                                $questionId,
                                $value
                            ]);
                        }

                        $pdo->commit();

                        // Buka halaman hasil tersendiri setelah penyimpanan berhasil.
                        header(
                            'Location: '
                            . base_url('user/result.php?id=' . $resultId)
                        );
                        exit;

                    } catch (Throwable $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log(
                            'Screening save error: '
                            . $exception->getMessage()
                        );

                        $error = 'Jawaban gagal disimpan. '
                               . 'Periksa struktur tabel database '
                               . 'dan log error PHP.';
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log(
                'Screening question error: '
                . $exception->getMessage()
            );

            $error = 'Soal screening gagal dimuat dari database.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| AMBIL HASIL SCREENING YANG TERSIMPAN
|--------------------------------------------------------------------------
*/

if (isset($_GET['result'])) {
    header('Location: ' . base_url('user/dashboard.php'));
    exit;
}

/*
|--------------------------------------------------------------------------
| AMBIL SOAL SESUAI KATEGORI
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, question_text, question_order
    FROM screening_questions
    WHERE category = ?
      AND is_active = 1
    ORDER BY question_order ASC, id ASC
    LIMIT 20
");

$stmt->execute([$category]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| TAMPILAN HALAMAN
|--------------------------------------------------------------------------
*/

$pageTitle = 'Screening';

require __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">

    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-head">
            <div>
                <span class="eyebrow">PEMERIKSAAN DIRI</span>

                <h1>Screening Psikologis</h1>

                <p>
                    Kenali apa yang kamu rasakan dan temukan informasi
                    untuk membantu menjaga kesejahteraan dirimu.
                </p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="notice">
            <strong>Informasi penting</strong>

            <p>
                Pertanyaan ini merupakan contoh untuk proyek akademik,
                bukan alat diagnosis atau instrumen klinis tervalidasi.
                Hasilnya tidak dapat memastikan kondisi psikologis seseorang.
            </p>
        </div>

        <section class="panel screening-form">

            <div class="panel-heading">

                <div>
                    <h3>Formulir Screening</h3>

                    <p>
                        Pilih kategori dan jawab seluruh pertanyaan.
                    </p>
                </div>

                <span class="soft-tag">
                    <?= count($questions) ?> / 20 soal
                </span>

            </div>

            <!-- Pilih kategori soal -->
            <form
                method="get"
                class="stack-form screening-category-form"
                style="margin-bottom: 24px;"
            >

                <label for="category">
                    Kategori Screening
                </label>

                <select
                    id="category"
                    name="category"
                    onchange="this.form.submit()"
                >
                    <?php foreach ($categories as $item): ?>

                        <option
                            value="<?= e($item) ?>"
                            <?= $category === $item ? 'selected' : '' ?>
                        >
                            <?= e($item) ?>
                        </option>

                    <?php endforeach; ?>
                </select>

                <noscript>
                    <button
                        type="submit"
                        class="btn btn-light"
                    >
                        Tampilkan kategori
                    </button>
                </noscript>

            </form>

            <?php if (count($questions) !== 20): ?>

                <div class="alert error">
                    Kategori <?= e($category) ?> memiliki
                    <?= count($questions) ?> soal aktif.
                    Admin perlu memastikan tersedia tepat 20 soal aktif.
                </div>

            <?php else: ?>

                <p class="muted small">
                    Untuk formulir contoh ini, pikirkan pengalamanmu
                    selama dua minggu terakhir ketika memilih jawaban.
                </p>

                <div class="progress-line">
                    <span style="width: 100%;"></span>
                </div>

                <p class="muted small">
                    20 pertanyaan · Pilih satu jawaban untuk setiap soal.
                </p>

                <!--
                    PENTING:
                    Form dikirim kembali ke screening.php.
                    Jangan tambahkan action="process_screening.php".
                -->
                <form method="post">

                    <input
                        type="hidden"
                        name="category"
                        value="<?= e($category) ?>"
                    >

                    <?php
                    $choices = [
                        0 => 'Tidak pernah',
                        1 => 'Kadang-kadang',
                        2 => 'Sering',
                        3 => 'Hampir selalu'
                    ];
                    ?>

                    <?php foreach ($questions as $index => $question): ?>

                        <fieldset class="question">

                            <legend>
                                <?= $index + 1 ?>.
                                <?= e($question['question_text']) ?>
                            </legend>

                            <?php foreach ($choices as $value => $label): ?>

                                <label class="radio-option">

                                    <input
                                        type="radio"
                                        name="answers[<?= (int) $question['id'] ?>]"
                                        value="<?= $value ?>"
                                        required
                                    >

                                    <span>
                                        <?= e($label) ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </fieldset>

                    <?php endforeach; ?>

                    <button
                        type="submit"
                        name="submit_screening"
                        value="1"
                        class="btn full"
                    >
                        Simpan Jawaban dan Lihat Hasil
                    </button>

                </form>

            <?php endif; ?>

        </section>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
