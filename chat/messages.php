<?php
require __DIR__ . '/../config/app.php';
require_role(['user', 'counselor']);

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Metode tidak diizinkan.']);
    exit;
}
header('Cache-Control: no-store, private');
$roomId = filter_var($_GET['room'] ?? $_POST['room'] ?? 0, FILTER_VALIDATE_INT);
$roomId = $roomId === false ? 0 : (int) $roomId;
$user = current_user();
$isCounselor = $user['role'] === 'counselor';

$roomStmt = $pdo->prepare(
    'SELECT id, user_id, counselor_id, status FROM chat_rooms WHERE id = ? LIMIT 1'
);
$roomStmt->execute([$roomId]);
$room = $roomStmt->fetch(PDO::FETCH_ASSOC);
$authorized = $room && ($isCounselor
    ? (int) $room['counselor_id'] === (int) $user['id']
    : (int) $room['user_id'] === (int) $user['id']);

if (!$authorized) {
    http_response_code(404);
    echo json_encode(['error' => 'Ruang percakapan tidak ditemukan.']);
    exit;
}

if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Sesi keamanan tidak valid. Muat ulang halaman.']);
        exit;
    }
    if ($room['status'] !== 'active') {
        http_response_code(409);
        echo json_encode(['error' => 'Sesi tidak sedang berlangsung.']);
        exit;
    }
    $message = trim(is_string($_POST['message'] ?? null) ? $_POST['message'] : '');
    if ($message === '' || mb_strlen($message) > 2000) {
        http_response_code(422);
        echo json_encode(['error' => 'Pesan wajib diisi dan maksimal 2000 karakter.']);
        exit;
    }
    $insert = $pdo->prepare(
        'INSERT INTO chat_messages (room_id, sender_id, message) VALUES (?, ?, ?)'
    );
    $insert->execute([$roomId, (int) $user['id'], $message]);
}

$afterRaw = filter_var($_GET['after'] ?? 0, FILTER_VALIDATE_INT);
$afterId = $afterRaw === false ? 0 : max(0, (int) $afterRaw);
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
], JSON_UNESCAPED_UNICODE);
