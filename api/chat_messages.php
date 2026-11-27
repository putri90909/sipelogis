<?php
require __DIR__ . '/../config/app.php';
require_role(['user', 'counselor']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$roomId = filter_var($_GET['room_id'] ?? 0, FILTER_VALIDATE_INT);
$afterId = filter_var($_GET['after_id'] ?? 0, FILTER_VALIDATE_INT);
if ($roomId === false || $roomId < 1 || $afterId === false || $afterId < 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter ruang chat tidak valid.']);
    exit;
}

$user = current_user();
$ownerColumn = $user['role'] === 'user' ? 'user_id' : 'counselor_id';
$roomStmt = $pdo->prepare(
    "SELECT id, status, privacy_consented_at
     FROM chat_rooms WHERE id = ? AND {$ownerColumn} = ? LIMIT 1"
);
$roomStmt->execute([$roomId, (int) $user['id']]);
$room = $roomStmt->fetch(PDO::FETCH_ASSOC);
if (!$room) {
    http_response_code(404);
    echo json_encode(['error' => 'Ruang chat tidak ditemukan atau akses tidak diizinkan.']);
    exit;
}

if ($user['role'] === 'counselor' && empty($room['privacy_consented_at'])) {
    echo json_encode(['messages' => [], 'status' => $room['status']], JSON_UNESCAPED_UNICODE);
    exit;
}

$messagesStmt = $pdo->prepare(
    'SELECT m.id, m.sender_id, m.message, m.created_at, u.name AS sender_name
     FROM chat_messages m
     JOIN users u ON u.id = m.sender_id
     WHERE m.room_id = ? AND m.id > ?
     ORDER BY m.id ASC
     LIMIT 100'
);
$messagesStmt->execute([$roomId, $afterId]);
echo json_encode([
    'messages' => $messagesStmt->fetchAll(PDO::FETCH_ASSOC),
    'status' => $room['status'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
