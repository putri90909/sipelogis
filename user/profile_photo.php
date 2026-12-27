<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$photoName = current_user()['profile_photo'] ?? '';
if (!is_string($photoName) || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $photoName)) {
    http_response_code(404);
    exit;
}

$extensions = [
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];
$extension = strtolower(pathinfo($photoName, PATHINFO_EXTENSION));
$photoPath = __DIR__ . '/../uploads/profile_photos/' . $photoName;
if (!isset($extensions[$extension]) || !is_file($photoPath) || !is_readable($photoPath)) {
    http_response_code(404);
    exit;
}
$photoSize = filesize($photoPath);
if ($photoSize === false) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $extensions[$extension]);
header('Content-Length: ' . $photoSize);
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($photoPath);
