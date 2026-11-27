<?php
require __DIR__ . '/../config/app.php';
require_role(['user', 'counselor']);

header('Cache-Control: no-store, private');
$expectsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
if ($expectsJson) {
    header('Content-Type: application/json; charset=utf-8');
}

function chat_send_error($status, $message)
{
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chat_send_error(405, 'Metode permintaan tidak diizinkan.');
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || empty($_SESSION['chat_csrf']) || !hash_equals($_SESSION['chat_csrf'], $token)) {
    chat_send_error(400, 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
}
$roomId = filter_var($_POST['room_id'] ?? 0, FILTER_VALIDATE_INT);
$message = $_POST['message'] ?? '';
if ($roomId === false || $roomId < 1 || !is_string($message)) {
    chat_send_error(400, 'Pesan tidak valid.');
}
$message = trim($message);
if ($message === '' || mb_strlen($message) > 2000) {
    chat_send_error(400, 'Pesan harus berisi 1 sampai 2000 karakter.');
}

$user = current_user();
$ownerColumn = $user['role'] === 'user' ? 'user_id' : 'counselor_id';
$roomStmt = $pdo->prepare(
    "SELECT id, privacy_consented_at FROM chat_rooms
     WHERE id = ? AND {$ownerColumn} = ? AND status = 'active'
     LIMIT 1"
);
$roomStmt->execute([(int) $roomId, (int) $user['id']]);
$room = $roomStmt->fetch(PDO::FETCH_ASSOC);
if (!$room) {
    chat_send_error(403, 'Sesi tidak aktif atau Anda tidak memiliki akses.');
}
if (empty($room['privacy_consented_at'])) {
    chat_send_error(403, 'Persetujuan privasi belum tercatat untuk sesi ini.');
}

$insert = $pdo->prepare(
    'INSERT INTO chat_messages (room_id, sender_id, message) VALUES (?, ?, ?)'
);
$insert->execute([(int) $roomId, (int) $user['id'], $message]);
$id = (int) $pdo->lastInsertId();
$stmt = $pdo->prepare(
    'SELECT m.id, m.sender_id, m.message, m.created_at, u.name AS sender_name
     FROM chat_messages m JOIN users u ON u.id = m.sender_id WHERE m.id = ?'
);
$stmt->execute([$id]);
$messageData = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$expectsJson) {
    $chatPage = $user['role'] === 'user' ? 'user/chat.php' : 'counselor/chat.php';
    header('Location: ' . base_url($chatPage . '?room=' . (int) $roomId), true, 303);
    exit;
}

echo json_encode(['message' => $messageData], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
