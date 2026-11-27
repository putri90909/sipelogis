
<?php
require_once __DIR__ . '/config/database.php';

// GANTI password di bawah dengan password baru kamu.
$akun = [
    [
        'email' => 'admin@psychcare.local',
        'password' => 'AdminBaru2026!'
    ],
    [
        'email' => 'psikolog@psychcare.local',
        'password' => 'PsikologBaru2026!'
    ]
];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE users SET password = :password WHERE email = :email"
    );

    foreach ($akun as $data) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt->execute([
            ':password' => $hash,
            ':email' => $data['email']
        ]);

        if ($stmt->rowCount() === 0) {
            // Pastikan email ada di database.
            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );
            $check->execute([$data['email']]);

            if (!$check->fetch()) {
                throw new Exception(
                    "Akun tidak ditemukan: " . $data['email']
                );
            }
        }
    }

    $pdo->commit();

    echo "Password Admin dan Psikolog berhasil diperbarui.";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo "Gagal memperbarui password: "
        . htmlspecialchars($e->getMessage());
}
?>
