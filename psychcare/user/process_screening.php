<?php

require __DIR__ . '/../config/app.php';
require_role('user');

/*
|--------------------------------------------------------------------------
| DATA PENGGUNA
|--------------------------------------------------------------------------
*/

$user = current_user();
$userId = (int) $user['id'];

$categories = ['Depresi', 'Kecemasan', 'Stres'];

/*
|--------------------------------------------------------------------------
| FUNGSI REDIRECT
|--------------------------------------------------------------------------
*/

function redirectToScreening($category)
{
    header(
        'Location: ' . base_url(
            'user/screening.php?category=' . urlencode($category)
        )
    );
    exit;
}

/*
|--------------------------------------------------------------------------
| PASTIKAN REQUEST BERASAL DARI FORM POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('user/screening.php'));
    exit;
}

/*
|--------------------------------------------------------------------------
| VALIDASI KATEGORI
|--------------------------------------------------------------------------
*/

$category = $_POST['category'] ?? '';

if (!in_array($category, $categories, true)) {
    exit('Kategori screening tidak valid.');
}

/*
|--------------------------------------------------------------------------
| AMBIL 20 PERTANYAAN AKTIF DARI DATABASE
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, question_text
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
| PASTIKAN TERSEDIA TEPAT 20 PERTANYAAN
|--------------------------------------------------------------------------
*/

if (count($questions) !== 20) {
    exit(
        'Jumlah pertanyaan tidak sesuai. '
        . 'Pastikan kategori ini memiliki tepat 20 soal aktif '
        . 'di database.'
    );
}

/*
|--------------------------------------------------------------------------
| VALIDASI SEMUA JAWABAN
|--------------------------------------------------------------------------
*/

$submittedAnswers = $_POST['answers'] ?? [];

if (!is_array($submittedAnswers)) {
    exit('Format jawaban tidak valid.');
}

$answers = [];

foreach ($questions as $question) {
    $questionId = (int) $question['id'];

    // Pastikan jawaban untuk soal ini tersedia.
    if (!array_key_exists($questionId, $submittedAnswers)) {
        exit(
            'Semua 20 pertanyaan wajib dijawab. '
            . 'Silakan kembali dan lengkapi jawaban.'
        );
    }

    // Jawaban harus berupa angka bulat.
    $value = filter_var(
        $submittedAnswers[$questionId],
        FILTER_VALIDATE_INT
    );

    // Nilai jawaban yang diperbolehkan adalah 0 sampai 3.
    if (
        $value === false
        || $value < 0
        || $value > 3
    ) {
        exit('Terdapat jawaban yang tidak valid.');
    }

    $answers[$questionId] = $value;
}

/*
|--------------------------------------------------------------------------
| HITUNG TOTAL SKOR
|--------------------------------------------------------------------------
|
| Setiap pertanyaan memiliki nilai 0 sampai 3.
| Dengan 20 pertanyaan, total skor berada pada rentang 0 sampai 60.
|
*/

$totalScore = array_sum($answers);

/*
|--------------------------------------------------------------------------
| CATATAN HASIL
|--------------------------------------------------------------------------
|
| Batas berikut hanya contoh untuk proyek akademik,
| bukan ambang diagnosis klinis.
|
*/

if ($totalScore <= 15) {
    $resultNote =
        'Skor jawaban relatif rendah pada formulir contoh ini. '
        . 'Tetap perhatikan kebutuhan dan kesejahteraan diri.';
} elseif ($totalScore <= 35) {
    $resultNote =
        'Jawaban menunjukkan beberapa hal yang mungkin layak diperhatikan. '
        . 'Kamu dapat berbicara dengan orang tepercaya atau konselor.';
} elseif ($totalScore <= 50) {
    $resultNote =
        'Jawaban menunjukkan sejumlah hal yang kamu rasakan. '
        . 'Pertimbangkan mencari dukungan dari psikolog atau konselor.';
} else {
    $resultNote =
        'Jawaban menunjukkan banyak hal yang kamu rasakan. '
        . 'Pertimbangkan menghubungi tenaga profesional untuk mendapatkan dukungan.';
}

/*
|--------------------------------------------------------------------------
| SIMPAN HASIL DAN JAWABAN KE DATABASE
|--------------------------------------------------------------------------
*/

try {
    // Mulai transaksi agar data hasil dan jawaban tersimpan bersama.
    $pdo->beginTransaction();

    /*
    |----------------------------------------------------------------------
    | SIMPAN RINGKASAN HASIL
    |----------------------------------------------------------------------
    */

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

    // Ambil ID hasil yang baru dibuat.
    $resultId = (int) $pdo->lastInsertId();

    /*
    |----------------------------------------------------------------------
    | SIMPAN SETIAP JAWABAN
    |----------------------------------------------------------------------
    */

    $insertAnswer = $pdo->prepare("
        INSERT INTO screening_answers
        (
            result_id,
            question_id,
            answer_value
        )
        VALUES (?, ?, ?)
    ");

    foreach ($answers as $questionId => $value) {
        $insertAnswer->execute([
            $resultId,
            $questionId,
            $value
        ]);
    }

    /*
    |----------------------------------------------------------------------
    | SELESAIKAN TRANSAKSI
    |----------------------------------------------------------------------
    */

    $pdo->commit();

    header('Location: ' . base_url('user/result.php?id=' . $resultId));

    exit;

} catch (Throwable $exception) {

    // Batalkan penyimpanan jika terjadi kegagalan.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Catat detail untuk pemeriksaan di log server.
    error_log(
        'PsychCare screening error: ' . $exception->getMessage()
    );

    http_response_code(500);

    exit(
        'Jawaban gagal disimpan. '
        . 'Silakan periksa struktur tabel database '
        . 'dan log error PHP.'
    );
}