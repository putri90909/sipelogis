<?php
require __DIR__ . '/../config/app.php';
require __DIR__ . '/../includes/screening_instruments.php';
require_role('user');

$userId = (int) current_user()['id'];
$profileStmt = $pdo->prepare('SELECT birth_date FROM users WHERE id = ? AND role = \'user\' LIMIT 1');
$profileStmt->execute([$userId]);
$birthDate = $profileStmt->fetchColumn();
$birthDateObject = $birthDate
    ? DateTimeImmutable::createFromFormat('!Y-m-d', (string) $birthDate)
    : false;
$today = new DateTimeImmutable('today');

if (!$birthDateObject || $birthDateObject > $today) {
    http_response_code(403);
    exit('Lengkapi tanggal lahir pada data diri sebelum mengisi screening.');
}

$age = $birthDateObject->diff($today)->y;
$instrumentCode = screening_instrument_for_age($age);
if ($instrumentCode === null) {
    http_response_code(403);
    exit('Screening tersedia untuk responden berusia 11 tahun ke atas.');
}

$instrument = screening_instruments()[$instrumentCode];
$questions = $instrument['questions'];
$choiceLabels = $instrument['choice_labels'];
$questionCount = count($questions);
$needsGuardian = $age >= 11 && $age <= 12;
$error = '';
$submittedAnswers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];

if (empty($_SESSION['screening_csrf'])) {
    $_SESSION['screening_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['screening_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    if (($_POST['instrument_code'] ?? '') !== $instrumentCode) {
        http_response_code(400);
        exit('Instrumen tidak sesuai dengan kelompok usia responden.');
    }

    $respondentAssent = ($_POST['respondent_assent'] ?? '') === '1';
    $guardianPresent = !$needsGuardian || ($_POST['guardian_present'] ?? '') === '1';
    $guardianConsent = !$needsGuardian || ($_POST['guardian_consent'] ?? '') === '1';
    if (!$respondentAssent || !$guardianPresent || !$guardianConsent) {
        $error = $needsGuardian
            ? 'Persetujuan responden dan pendampingan serta persetujuan orang tua/wali wajib dikonfirmasi.'
            : 'Persetujuan responden wajib dikonfirmasi sebelum melanjutkan.';
    } elseif (count($submittedAnswers) !== $questionCount) {
        $error = 'Mohon jawab seluruh pertanyaan.';
    } else {
        $answers = [];
        $maximumAnswerValue = $instrumentCode === 'sdq' ? 2 : 3;
        for ($number = 1; $number <= $questionCount; $number++) {
            $value = filter_var($submittedAnswers[$number] ?? null, FILTER_VALIDATE_INT);
            if ($value === false || $value === null || $value < 0 || $value > $maximumAnswerValue) {
                $error = 'Mohon jawab seluruh pertanyaan dengan pilihan yang tersedia.';
                break;
            }
            $answers[$number] = $value;
        }

        if ($error === '') {
            $scores = calculate_screening_scores($instrumentCode, $answers);
            $totalScore = $instrumentCode === 'dass21'
                ? array_sum(array_column($scores, 'score'))
                : $scores['Total Difficulties']['raw'];
            $answerPayload = [];
            $questionDomains = [];
            foreach ($instrument['domains'] as $domain => $questionNumbers) {
                foreach ($questionNumbers as $number) {
                    $questionDomains[$number] = $domain;
                }
            }
            foreach ($answers as $number => $value) {
                $answerPayload[] = [
                    'number' => $number,
                    'question' => $questions[$number - 1],
                    'domain' => $questionDomains[$number],
                    'value' => $value,
                    'choice_label' => $choiceLabels[$value],
                ];
            }

            $consent = [
                'respondent_assent' => true,
                'respondent_assent_at' => date(DATE_ATOM),
                'guardian_present' => $needsGuardian,
                'guardian_consent' => $needsGuardian,
                'guardian_confirmed_at' => $needsGuardian ? date(DATE_ATOM) : null,
            ];
            $resultNote = $instrumentCode === 'sdq'
                ? 'Skor domain tersimpan. Kategori Total Difficulties menggunakan panduan umum remaja dan bukan diagnosis; norma lokal dapat memberi interpretasi yang lebih akurat.'
                : 'Hasil DASS-21 adalah skrining, bukan diagnosis. Jika hasil ini menimbulkan kekhawatiran, pertimbangkan berdiskusi dengan tenaga profesional.';

            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO screening_results
                        (user_id, category, instrument_code, total_score, answer_count,
                         result_note, scores_json, answers_json, consent_json)
                     VALUES (?, \'Umum\', ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $userId,
                    $instrumentCode,
                    $totalScore,
                    $questionCount,
                    $resultNote,
                    json_encode($scores, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    json_encode($answerPayload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    json_encode($consent, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
                $resultId = (int) $pdo->lastInsertId();
                $pdo->commit();
                header('Location: ' . base_url('user/result.php?id=' . $resultId));
                exit;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Instrument screening save error: ' . $exception->getMessage());
                $error = 'Jawaban gagal disimpan. Pastikan migrasi instrumen screening sudah dijalankan, lalu coba lagi.';
            }
        }
    }
}

$pageTitle = 'Screening ' . $instrument['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">FORMULIR RESPONDEN</span>
                <h1><?= e($instrument['title']) ?></h1>
                <p>Instrumen dipilih berdasarkan usia pada data diri. Periode pertanyaan: <?= e($instrument['period']) ?>.</p>
            </div>
        </div>

        <div class="notice">
            <strong>Informasi penting</strong>
            <p>Instrumen ini adalah alat skrining, bukan alat diagnosis. Kategori Total Difficulties SDQ menggunakan panduan umum remaja; gunakan norma lokal bila tersedia.</p>
        </div>

        <?php if ($needsGuardian): ?>
            <div class="notice">
                <strong>Pendampingan orang tua/wali</strong>
                <p>Responden usia 11–12 tahun harus mengisi formulir ini dengan didampingi orang tua/wali. Orang tua/wali dapat membantu menjelaskan alur, tetapi jawaban dipilih oleh responden.</p>
            </div>
        <?php endif; ?>

        <section class="panel screening-form">
            <div class="panel-heading">
                <div>
                    <h3><?= e($instrument['title']) ?> — <?= e($instrument['age_label']) ?></h3>
                    <p>Jawab sesuai pengalaman selama <?= e($instrument['period']) ?>.</p>
                </div>
                <span class="soft-tag"><?= $questionCount ?> pertanyaan</span>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <p class="muted small">Pilih satu jawaban pada setiap pertanyaan.</p>
            <div class="progress-line"><span style="width: 100%;"></span></div>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="instrument_code" value="<?= e($instrumentCode) ?>">
                <fieldset class="question">
                    <legend>Persetujuan</legend>
                    <label class="privacy-consent">
                        <input type="checkbox" name="respondent_assent" value="1" required <?= ($_POST['respondent_assent'] ?? '') === '1' ? 'checked' : '' ?>>
                        <span>Saya memahami bahwa ini adalah skrining, bukan diagnosis, dan saya bersedia mengisi pertanyaan ini.</span>
                    </label>
                    <?php if ($needsGuardian): ?>
                        <label class="privacy-consent">
                            <input type="checkbox" name="guardian_present" value="1" required <?= ($_POST['guardian_present'] ?? '') === '1' ? 'checked' : '' ?>>
                            <span>Saya mengonfirmasi orang tua/wali hadir mendampingi selama pengisian.</span>
                        </label>
                        <label class="privacy-consent">
                            <input type="checkbox" name="guardian_consent" value="1" required <?= ($_POST['guardian_consent'] ?? '') === '1' ? 'checked' : '' ?>>
                            <span>Saya orang tua/wali dan menyetujui responden mengisi formulir skrining ini.</span>
                        </label>
                    <?php endif; ?>
                </fieldset>
                <?php foreach ($questions as $index => $question): ?>
                    <?php $number = $index + 1; ?>
                    <fieldset class="question">
                        <legend><?= $number ?>. <?= e($question) ?></legend>
                        <?php foreach ($choiceLabels as $value => $label): ?>
                            <label class="radio-option">
                                <input
                                    type="radio"
                                    name="answers[<?= $number ?>]"
                                    value="<?= $value ?>"
                                    required
                                    <?= isset($submittedAnswers[$number]) && (string) $submittedAnswers[$number] === (string) $value ? 'checked' : '' ?>
                                >
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
                <button type="submit" class="btn full">Simpan Jawaban dan Lihat Ringkasan</button>
            </form>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
