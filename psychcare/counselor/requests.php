
<?php
require __DIR__ . '/../config/app.php';
require_role('counselor');

$cid = current_user()['id'];

// Proses tombol Terima dan Tolak
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

$pageTitle = 'Permintaan Curhat';

require __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">

    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-head">
            <div>
                <span class="eyebrow">KONEKSI DUKUNGAN</span>
                <h1>Permintaan sesi curhat</h1>
                <p>Tinjau dan tanggapi permintaan percakapan.</p>
            </div>
        </div>

        <section class="panel">
            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>Pengguna</th>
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
                                    <?= e(date(
                                        'd M Y H:i',
                                        strtotime($r['created_at'])
                                    )) ?>
                                </td>

                                <td>
                                    <span class="soft-tag">
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>

                                        <form
                                            class="inline-form"
                                            method="post"
                                        >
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

                                    <?php else: ?>

                                        —

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="4">
                                    Belum ada permintaan sesi curhat.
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
