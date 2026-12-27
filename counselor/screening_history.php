<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$selectedUserId = filter_var($_GET['user'] ?? 0, FILTER_VALIDATE_INT);
if ($selectedUserId === false) {
    $selectedUserId = 0;
}

$usersStmt = $pdo->prepare(
    "SELECT u.id, u.name, COUNT(DISTINCT sr.id) AS screening_count,
            MAX(sr.created_at) AS latest_screening
     FROM users u
     JOIN chat_rooms r ON r.user_id = u.id AND r.counselor_id = ?
                            AND r.privacy_consented_at IS NOT NULL
     JOIN screening_results sr ON sr.user_id = u.id
     WHERE u.role = 'user'
     GROUP BY u.id, u.name
     ORDER BY u.name"
);
$usersStmt->execute([(int) current_user()['id']]);
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedUser = null;
$results = [];
$answerCountsByResult = [];
$answerLabelsByResult = [];

if ($selectedUserId > 0) {
    $userStmt = $pdo->prepare(
        "SELECT u.id, u.name
         FROM users u
         WHERE u.id = ?
           AND u.role = 'user'
           AND EXISTS (
               SELECT 1 FROM chat_rooms r
               WHERE r.user_id = u.id AND r.counselor_id = ?
                 AND r.privacy_consented_at IS NOT NULL
           )
         LIMIT 1"
    );
    $userStmt->execute([$selectedUserId, (int) current_user()['id']]);
    $selectedUser = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$selectedUser) {
        http_response_code(404);
        exit('Riwayat screening user tidak tersedia.');
    }

    $resultsStmt = $pdo->prepare(
        'SELECT id, category, instrument_code, total_score, answer_count,
                result_note, scores_json, answers_json, created_at
         FROM screening_results
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $resultsStmt->execute([$selectedUserId]);
    $results = $resultsStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        $answersStmt = $pdo->prepare(
            'SELECT sa.result_id, sa.answer_value, COUNT(*) AS answer_total
             FROM screening_answers sa
             JOIN screening_results sr ON sr.id = sa.result_id
             WHERE sr.user_id = ? AND sr.instrument_code = \'legacy\'
             GROUP BY sa.result_id, sa.answer_value'
        );
        $answersStmt->execute([$selectedUserId]);
        foreach ($answersStmt->fetchAll(PDO::FETCH_ASSOC) as $answer) {
            $resultId = (int) $answer['result_id'];
            $value = (int) $answer['answer_value'];
            if ($value >= 0 && $value <= 3) {
                $answerCountsByResult[$resultId][$value] = (int) $answer['answer_total'];
            }
        }
        foreach ($results as $result) {
            if (!in_array($result['instrument_code'], ['sdq', 'dass21'], true)) {
                continue;
            }
            $resultId = (int) $result['id'];
            $answerCountsByResult[$resultId] = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
            $savedAnswers = json_decode($result['answers_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
            foreach ($savedAnswers as $savedAnswer) {
                $value = (int) $savedAnswer['value'];
                if ($value >= 0 && $value <= 3) {
                    $answerCountsByResult[$resultId][$value]++;
                    if (isset($savedAnswer['choice_label']) && is_string($savedAnswer['choice_label'])) {
                        $answerLabelsByResult[$resultId][$value] = $savedAnswer['choice_label'];
                    }
                }
            }
        }
    }
}

$answerLabels = [0 => 'Pilihan 0', 1 => 'Pilihan 1', 2 => 'Pilihan 2', 3 => 'Pilihan 3'];
$answerColors = [
    0 => '#6cae91',
    1 => '#e5b64e',
    2 => '#e5a060',
    3 => '#d87878',
];

$pageTitle = 'Riwayat Screening';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main counselor-main counselor-screening-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">DATA RESPONDEN</span>
                <h1>Riwayat Screening</h1>
                <p>Riwayat responden yang pernah ditugaskan kepada akun ini dan telah menyetujui berbagi hasil screening.</p>
            </div>
        </div>

        <div class="content-grid counselor-screening-grid">
            <section class="panel counselor-screening-users">
                <div class="panel-heading">
                    <div><h3>Pengguna yang mengisi screening</h3><p>Daftar pengguna dengan hasil screening tersimpan</p></div>
                </div>
                <?php if (!$users): ?>
                    <div class="empty-state">
                        <span>♡</span>
                        <p>Belum ada pengguna yang mengisi screening.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <a
                            class="list-row counselor-screening-user<?= $selectedUserId === (int) $user['id'] ? ' is-selected' : '' ?>"
                            href="<?= base_url('counselor/screening_history.php?user=' . (int) $user['id']) ?>"
                            style="text-decoration:none"
                        >
                            <div class="round-icon">♡</div>
                            <div class="grow">
                                <b><?= e($user['name']) ?></b>
                                <small>
                                    <?= (int) $user['screening_count'] ?> pengisian
                                    <?php if ($user['latest_screening']): ?>
                                        · terakhir <?= e(date('d M Y', strtotime($user['latest_screening']))) ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <span class="soft-tag">Screening <?= (int) $user['screening_count'] ?>×</span>
                            <span>›</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="panel counselor-screening-detail">
                <?php if (!$selectedUser): ?>
                    <div class="empty-state"><span>♡</span><p>Pilih responden untuk melihat riwayat screening.</p></div>
                <?php else: ?>
                    <div class="panel-heading">
                        <div>
                            <h3>Riwayat <?= e($selectedUser['name']) ?></h3>
                            <p>Hasil dan jawaban screening yang diisi pengguna.</p>
                        </div>
                    </div>
                    <?php if (!$results): ?>
                        <div class="empty-state"><p>User ini belum memiliki hasil screening.</p></div>
                    <?php else: ?>
                        <div class="counselor-screening-results">
                            <?php foreach ($results as $result): ?>
                                <?php
                                $resultId = (int) $result['id'];
                                $instrumentCode = in_array($result['instrument_code'], ['sdq', 'dass21'], true)
                                    ? $result['instrument_code']
                                    : 'legacy';
                                $instrumentTitle = [
                                    'dass21' => 'DASS-21',
                                    'sdq' => 'SDQ Self-Report',
                                    'legacy' => 'Formulir lama',
                                ][$instrumentCode];
                                $scores = $instrumentCode === 'legacy' || !$result['scores_json']
                                    ? []
                                    : json_decode($result['scores_json'], true, 512, JSON_THROW_ON_ERROR);
                                $answerLabels = $instrumentCode === 'sdq'
                                    ? [0 => 'Tidak Pernah', 1 => 'Jarang', 2 => 'Sering', 3 => 'Selalu']
                                    : ($instrumentCode === 'legacy'
                                        ? [0 => 'Pilihan 0', 1 => 'Pilihan 1', 2 => 'Pilihan 2', 3 => 'Pilihan 3']
                                        : [
                                        0 => 'Tidak sesuai sama sekali',
                                        1 => 'Sesuai tingkat tertentu',
                                        2 => 'Cukup sesuai',
                                        3 => 'Sangat sesuai',
                                    ]);
                                if (isset($answerLabelsByResult[$resultId])) {
                                    $answerLabels = array_replace($answerLabels, $answerLabelsByResult[$resultId]);
                                }
                                $counts = $answerCountsByResult[$resultId] ?? [0 => 0, 1 => 0, 2 => 0, 3 => 0];
                                $answerTotal = array_sum($counts);
                                $stops = [];
                                $cursor = 0;
                                if ($answerTotal > 0) {
                                    foreach ($counts as $value => $count) {
                                        if ($count === 0) {
                                            continue;
                                        }
                                        $next = $cursor + ($count / $answerTotal * 360);
                                        $stops[] = $answerColors[$value] . ' ' . $cursor . 'deg ' . $next . 'deg';
                                        $cursor = $next;
                                    }
                                }
                                ?>
                                <article class="counselor-screening-result">
                                    <div class="counselor-screening-result-heading">
                                        <b><?= e($instrumentTitle) ?></b>
                                        <time class="muted" datetime="<?= e(date('Y-m-d\TH:i:s', strtotime($result['created_at']))) ?>"><?= e(date('d M Y H:i', strtotime($result['created_at']))) ?></time>
                                    </div>
                                    <?php if ($instrumentCode === 'dass21'): ?>
                                        <p class="counselor-screening-score">
                                            <?php foreach ($scores as $domain => $score): ?>
                                                <b><?= e($domain) ?>:</b> <?= (int) $score['score'] ?> (<?= e($score['level']) ?>)<?= $domain !== array_key_last($scores) ? ' · ' : '' ?>
                                            <?php endforeach; ?>
                                        </p>
                                    <?php elseif ($instrumentCode === 'sdq'): ?>
                                        <p class="counselor-screening-score">
                                            <?php foreach ($scores as $domain => $score): ?>
                                                <b><?= e($domain) ?>:</b> <?= (int) $score['raw'] ?><?= isset($score['level']) ? ' (' . e($score['level']) . ')' : '' ?><?= $domain !== array_key_last($scores) ? ' · ' : '' ?>
                                            <?php endforeach; ?>
                                            <small>(skor domain mentah; kategori hanya untuk Total Difficulties)</small>
                                        </p>
                                    <?php else: ?>
                                        <p class="counselor-screening-score"><b>Skor lama:</b> <?= e($result['total_score']) ?> / <?= (int) $result['answer_count'] * 3 ?> · <?= e($result['answer_count']) ?> jawaban</p>
                                    <?php endif; ?>
                                    <p class="counselor-screening-note"><?= e($result['result_note']) ?></p>
                                    <?php if ($answerTotal > 0): ?>
                                        <div class="counselor-screening-chart-layout">
                                            <div class="counselor-screening-chart"
                                                role="img"
                                                aria-label="Diagram sebaran jawaban screening"
                                                style="background:conic-gradient(<?= e(implode(', ', $stops)) ?>)"
                                            >
                                                <div style="width:80px;height:80px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                                    <b><?= e($answerTotal) ?></b><small>jawaban</small>
                                                </div>
                                            </div>
                                            <div class="counselor-screening-legend">
                                                <?php foreach ($counts as $value => $count): ?>
                                                    <?php if ($count > 0): ?>
                                                        <div>
                                                            <span style="width:11px;height:11px;border-radius:50%;background:<?= $answerColors[$value] ?>"></span>
                                                            <?= e($answerLabels[$value]) ?> (<?= e($count) ?>)
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <small class="muted">Hasil screening bukan diagnosis. Kategori SDQ Total Difficulties adalah panduan umum remaja; gunakan norma lokal bila tersedia.</small>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
