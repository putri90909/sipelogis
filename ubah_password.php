<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Tidak ditemukan.');
}

require_once __DIR__ . '/config/database.php';

$email = getenv('PSYCHCARE_RESET_EMAIL');
$password = getenv('PSYCHCARE_RESET_PASSWORD');
$allowedAccounts = [
    'admin@psychcare.local' => 'admin',
    'psikolog@psychcare.local' => 'counselor',
];

if (!is_string($email) || !isset($allowedAccounts[$email])) {
    fwrite(STDERR, "Pilih akun admin@psychcare.local atau psikolog@psychcare.local.\n");
    exit(1);
}
if (!is_string($password) || strlen($password) < 8) {
    fwrite(STDERR, "Kata sandi harus berisi minimal 8 karakter.\n");
    exit(1);
}

try {
    $stmt = $pdo->prepare(
        'UPDATE users SET password = ? WHERE email = ? AND role = ?'
    );
    $stmt->execute([
        password_hash($password, PASSWORD_DEFAULT),
        $email,
        $allowedAccounts[$email],
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Akun tidak ditemukan pada database aplikasi.');
    }

    echo "Password akun berhasil diperbarui. Silakan login dengan email tersebut.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Gagal memperbarui password: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
} finally {
    putenv('PSYCHCARE_RESET_EMAIL');
    putenv('PSYCHCARE_RESET_PASSWORD');
}
