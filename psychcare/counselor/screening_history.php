<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$counselorId = (int) current_user()['id'];
$selectedUserId = filter_var($_GET['user'] ?? 0, FILTER_VALIDATE_INT);
if ($selectedUserId === false) {
    $selectedUserId = 0;
}

$usersStmt = $pdo->prepare(
    "SELECT u.id, u.name, COUNT(DISTINCT sr.id) AS screening_count,
            MAX(sr.created_at) AS latest_screening
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN screening_results sr ON sr.user_id = u.id
     WHERE r.counselor_id = ? AND r.status = 'active'
     GROUP BY u.id, u.name
     ORDER BY u.name"
);
$usersStmt->execute([$counselorId]);
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedUser = null;
$results = [];
$answerCountsByResult = [];

if ($selectedUserId > 0) {
    $userStmt = $pdo->prepare(
        "SELECT u.id, u.name
         FROM users u
         WHERE u.id = ?
           AND EXISTS (
               SELECT 1
               FROM chat_rooms r
               WHERE r.user_id = u.id
                 AND r.counselor_id = ?
                 AND r.status = 'active'
           )
         LIMIT 1"
    );
    $userStmt->execute([$selectedUserId, $counselorId]);
    $selectedUser = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$selectedUser) {
        http_response_code(404);
        exit('Riwayat screening user tidak tersedia.');
    }

    $resultsStmt = $pdo->prepare(
        'SELECT id, category, total_score, answer_count, result_note, created_at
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
             WHERE sr.user_id = ?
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
    }
}

$answerLabels = [
    0 => 'Tidak pernah',
    1 => 'Kadang-kadang',
    2 => 'Sering',
    3 => 'Hampir selalu',
];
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
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">DATA PENGGUNA</span>
                <h1>Riwayat Screening</h1>
                <p>Pilih user dengan sesi aktif untuk melihat riwayat screening-nya.</p>
            </div>
        </div>

        <div class="content-grid">
            <section class="panel">
                <div class="panel-heading">
                    <div><h3>User yang ditangani</h3><p>Sesi aktif dengan akun psikologmu</p></div>
                </div>
                <?php if (!$users): ?>
                    <div class="empty-state"><span>♡</span><p>Belum ada user dengan sesi aktif.</p></div>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <a
                            class="list-row"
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
                            <span>›</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="panel">
                <?php if (!$selectedUser): ?>
                    <div class="empty-state"><span>♡</span><p>Pilih user untuk melihat riwayat screening.</p></div>
                <?php else: ?>
                    <div class="panel-heading">
                        <div>
                            <h3>Riwayat <?= e($selectedUser['name']) ?></h3>
                            <p>Data screening untuk sesi aktif yang kamu tangani.</p>
                        </div>
                    </div>
                    <?php if (!$results): ?>
                        <div class="empty-state"><p>User ini belum memiliki hasil screening.</p></div>
                    <?php else: ?>
                        <div style="display:grid;gap:18px">
                            <?php foreach ($results as $result): ?>
                                <?php
                                $resultId = (int) $result['id'];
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
                                <article style="border-top:1px solid #f1dce8;padding-top:16px">
                                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                                        <b><?= e($result['category']) ?></b>
                                        <small class="muted"><?= e(date('d M Y H:i', strtotime($result['created_at']))) ?></small>
                                    </div>
                                    <p><b>Skor:</b> <?= e($result['total_score']) ?> / 60 · <?= e($result['answer_count']) ?> jawaban</p>
                                    <p><?= e($result['result_note']) ?></p>
                                    <?php if ($answerTotal > 0): ?>
                                        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
                                            <div
                                                role="img"
                                                aria-label="Diagram sebaran jawaban screening <?= e($result['category']) ?>"
                                                style="width:130px;height:130px;max-width:40vw;border-radius:50%;background:conic-gradient(<?= e(implode(', ', $stops)) ?>);display:grid;place-items:center;flex-shrink:0"
                                            >
                                                <div style="width:80px;height:80px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center">
                                                    <b><?= e($answerTotal) ?></b><small>jawaban</small>
                                                </div>
                                            </div>
                                            <div style="display:grid;gap:8px">
                                                <?php foreach ($counts as $value => $count): ?>
                                                    <?php if ($count > 0): ?>
                                                        <div style="display:flex;align-items:center;gap:8px">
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
                        <small class="muted">Hasil berasal dari pertanyaan demonstrasi, bukan instrumen klinis tervalidasi atau diagnosis.</small>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
