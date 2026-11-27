<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$roomId = (int) ($_GET['room'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT r.*, u.name AS user_name
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     WHERE r.id = ? AND r.counselor_id = ? AND r.status = 'active'
     LIMIT 1"
);
$stmt->execute([$roomId, current_user()['id']]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    http_response_code(404);
    exit('Ruang chat tidak tersedia atau belum aktif.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    if ($message !== '') {
        $stmt = $pdo->prepare(
            'INSERT INTO chat_messages (room_id, sender_id, message)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $roomId,
            current_user()['id'],
            mb_substr($message, 0, 2000),
        ]);
    }

    header('Location: ' . base_url('counselor/chat.php?room=' . $roomId));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT m.*, u.name AS sender_name
     FROM chat_messages m
     JOIN users u ON u.id = m.sender_id
     WHERE m.room_id = ?
     ORDER BY m.id'
);
$stmt->execute([$roomId]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Chat Konseling';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG CURHAT</span>
                <h1>Percakapan dengan <?= e($room['user_name']) ?></h1>
                <p>Jaga kerahasiaan dan komunikasi yang profesional.</p>
            </div>
        </div>
        <section class="chat-shell">
            <div class="chat-head">
                <div class="avatar">♡</div>
                <div><b><?= e($room['user_name']) ?></b><small>Chat aktif</small></div>
            </div>
            <div class="chat-body">
                <?php foreach ($messages as $message): ?>
                    <div class="bubble-row <?= $message['sender_id'] == current_user()['id'] ? 'mine' : 'theirs' ?>">
                        <div class="bubble">
                            <p><?= nl2br(e($message['message'])) ?></p>
                            <small><?= e(date('H:i', strtotime($message['created_at']))) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$messages): ?>
                    <div class="empty-state"><p>Belum ada pesan. Kamu dapat menyapa pengguna terlebih dahulu.</p></div>
                <?php endif; ?>
            </div>
            <form class="chat-compose" method="post">
                <input name="message" maxlength="2000" required placeholder="Tulis balasan...">
                <button class="btn">Kirim ↑</button>
            </form>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
