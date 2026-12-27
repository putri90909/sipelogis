
<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$cid = current_user()['id'];
if (empty($_SESSION['counselor_requests_csrf'])) {
    $_SESSION['counselor_requests_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['counselor_requests_csrf'];

// Proses tombol Terima dan Tolak
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
    $rid = (int) ($_POST['room_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'accept') {
        $status = 'active';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    } else {
        $status = '';
    }

    if ($status !== '') {
        $st = $pdo->prepare("
            UPDATE chat_rooms
            SET status = ?
            WHERE id = ?
              AND counselor_id = ?
              AND status = 'pending'
        ");

        $st->execute([$status, $rid, $cid]);
    }

    header('Location: ' . base_url('counselor/requests.php'));
    exit;
}

// Ambil satu sesi terbaru untuk setiap pengguna
// pada masing-masing status sesi.
$st = $pdo->prepare("
    SELECT r.*, u.name AS user_name
    FROM chat_rooms r
    JOIN users u ON u.id = r.user_id
    WHERE r.counselor_id = ?
      AND r.id = (
          SELECT MAX(r2.id)
          FROM chat_rooms r2
          WHERE r2.counselor_id = r.counselor_id
            AND r2.user_id = r.user_id
            AND r2.status = r.status
      )
    ORDER BY r.id DESC
");

$st->execute([$cid]);
$rows = $st->fetchAll();
$statusLabels = [
    'pending' => 'Menunggu Psikolog',
    'active' => 'Sedang Berlangsung',
    'closed' => 'Selesai',
    'rejected' => 'Ditolak',
];
$statusClasses = [
    'pending' => 'pending',
    'active' => 'active',
    'closed' => 'closed',
    'rejected' => 'rejected',
];

$pageTitle = 'Permintaan Curhat';

require __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">

    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main counselor-main counselor-requests-main">

        <div class="page-head">
            <div>
                <span class="eyebrow">KONEKSI DUKUNGAN</span>
                <h1>Permintaan sesi curhat</h1>
                <p>Tinjau dan tanggapi permintaan percakapan.</p>
            </div>
        </div>

        <section class="panel counselor-requests-panel">
            <div class="table-wrap counselor-table-wrap">

                <table class="counselor-request-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Jadwal</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <?= e($r['user_name']) ?>
                                </td>

                                <td>
                                    <?= !empty($r['scheduled_at']) ? e(date('d M Y H:i', strtotime($r['scheduled_at']))) : '—' ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd M Y H:i',
                                        strtotime($r['created_at'])
                                    )) ?>
                                </td>

                                <td>
                                    <span class="soft-tag counselor-request-status counselor-request-status-<?= e($statusClasses[$r['status']] ?? 'unknown') ?>">
                                        <?= e($statusLabels[$r['status']] ?? $r['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>

                                        <form
                                            class="inline-form"
                                            method="post"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input
                                                type="hidden"
                                                name="room_id"
                                                value="<?= (int) $r['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-small"
                                                type="submit"
                                                name="action"
                                                value="accept"
                                            >
                                                Terima
                                            </button>

                                            <button
                                                class="btn btn-small btn-light"
                                                type="submit"
                                                name="action"
                                                value="reject"
                                                data-reject-confirm
                                            >
                                                Tolak
                                            </button>
                                        </form>

                                    <?php elseif ($r['status'] === 'active'): ?>

                                        <a href="<?= base_url(
                                            'counselor/chat.php?room=' .
                                            (int) $r['id']
                                        ) ?>">
                                            Buka chat →
                                        </a>

                                    <?php elseif ($r['status'] === 'closed'): ?>

                                        <a href="<?= base_url(
                                            'counselor/chat.php?room=' .
                                            (int) $r['id']
                                        ) ?>">
                                            Lihat hasil →
                                        </a>

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($rows)): ?>
                            <tr class="counselor-request-empty-row">
                                <td colspan="5">
                                    <div class="counselor-request-empty">
                                        <span aria-hidden="true">♡</span>
                                        <b>Belum ada permintaan sesi curhat</b>
                                        <small>Permintaan baru akan ditampilkan di sini.</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            </div>
        </section>

    </main>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
