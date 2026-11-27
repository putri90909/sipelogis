<?php
require __DIR__ . '/../config/app.php';
require_role('user');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || empty($_SESSION['chat_csrf']) || !hash_equals($_SESSION['chat_csrf'], $token)) {
    http_response_code(400);
    exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
}
$roomId = filter_var($_POST['room_id'] ?? 0, FILTER_VALIDATE_INT);
$message = $_POST['message'] ?? '';
if ($roomId === false || $roomId < 1 || !is_string($message)) {
    http_response_code(400);
    exit('Pesan tidak valid.');
}
$message = trim($message);
if ($message === '' || mb_strlen($message) > 2000) {
    http_response_code(400);
    exit('Pesan harus berisi 1 sampai 2000 karakter.');
}
$stmt = $pdo->prepare("SELECT id, privacy_consented_at FROM chat_rooms WHERE id = ? AND user_id = ? AND status = 'active'");
$stmt->execute([(int) $roomId, (int) current_user()['id']]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$room) {
    http_response_code(403);
    exit('Sesi tidak aktif atau Anda tidak memiliki akses.');
}
if (empty($room['privacy_consented_at'])) {
    http_response_code(403);
    exit('Persetujuan privasi belum tercatat untuk sesi ini.');
}
$insert = $pdo->prepare('INSERT INTO chat_messages (room_id, sender_id, message) VALUES (?, ?, ?)');
$insert->execute([(int) $roomId, (int) current_user()['id'], $message]);
header('Location: ' . base_url('user/chat.php?room=' . (int) $roomId));
exit;
