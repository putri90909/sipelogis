
<?php
require __DIR__ . '/../config/app.php';
require_role('user');

$uid = current_user()['id'];
$msg = '';
$room = null;
$messages = [];
$roomId = 0;

// Proses pengajuan percakapan
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['request_chat'])
) {
    $cid = (int) ($_POST['counselor_id'] ?? 0);

    // Pastikan psikolog terdaftar
    $st = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ? AND role = 'counselor'
    ");
    $st->execute([$cid]);

    if (!$st->fetch()) {
        $msg = 'Psikolog tidak ditemukan.';
    } else {
        // Cek apakah pengguna sudah memiliki sesi aktif
        // atau permintaan yang masih menunggu psikolog yang sama.
        $st = $pdo->prepare("
            SELECT id
            FROM chat_rooms
            WHERE user_id = ?
              AND counselor_id = ?
              AND status IN ('pending', 'active')
            LIMIT 1
        ");
        $st->execute([$uid, $cid]);
        $existingRoom = $st->fetch();

        if ($existingRoom) {
            $msg = 'Kamu sudah memiliki permintaan atau sesi aktif '
                 . 'dengan psikolog ini. Silakan buka percakapan '
                 . 'yang sudah ada.';
        } else {
            $st = $pdo->prepare("
                INSERT INTO chat_rooms
                    (user_id, counselor_id, status)
                VALUES (?, ?, 'pending')
            ");
            $st->execute([$uid, $cid]);

            header('Location: ' . base_url('user/chat.php'));
            exit;
        }
    }
}

// Ambil satu sesi terbaru per psikolog untuk daftar riwayat.
// Sesi lama dengan psikolog yang sama tidak ditampilkan berulang.
$st = $pdo->prepare("
    SELECT r.*, u.name AS counselor_name
    FROM chat_rooms r
    JOIN users u ON u.id = r.counselor_id
    WHERE r.user_id = ?
      AND r.id = (
          SELECT MAX(r2.id)
          FROM chat_rooms r2
          WHERE r2.user_id = r.user_id
            AND r2.counselor_id = r.counselor_id
      )
    ORDER BY r.id DESC
");
$st->execute([$uid]);
$rooms = $st->fetchAll();

// Ambil daftar psikolog
$st = $pdo->query("
    SELECT id, name
    FROM users
    WHERE role = 'counselor'
    ORDER BY name
");
$c = $st->fetchAll();

// Buka ruang percakapan yang dipilih
if (isset($_GET['room'])) {
    $roomId = (int) $_GET['room'];

    $st = $pdo->prepare("
        SELECT r.*, u.name AS counselor_name
        FROM chat_rooms r
        JOIN users u ON u.id = r.counselor_id
        WHERE r.id = ? AND r.user_id = ?
        LIMIT 1
    ");
    $st->execute([$roomId, $uid]);
    $room = $st->fetch();

    if ($room) {
        $st = $pdo->prepare("
            SELECT m.*, u.name AS sender_name
            FROM chat_messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.room_id = ?
            ORDER BY m.id ASC
        ");
        $st->execute([$roomId]);
        $messages = $st->fetchAll();
    }
}

$pageTitle = 'Ruang Curhat';
require __DIR__ . '/../includes/header.php';
?>

<div class="app-layout">

    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-head">
            <div>
                <span class="eyebrow">RUANG CURHAT</span>
                <h1>Percakapan yang aman</h1>
                <p>
                    Ajukan percakapan kepada psikolog/konselor
                    yang terdaftar.
                </p>
            </div>
        </div>

        <?php if ($room): ?>

            <section class="chat-shell">

                <div class="chat-head">
                    <div class="avatar">♡</div>

                    <div>
                        <b><?= e($room['counselor_name']) ?></b>
                        <small>
                            <?= e(ucfirst($room['status'])) ?>
                            · PsychCare
                        </small>
                    </div>
                </div>

                <div class="chat-body" id="chat-body">

                    <?php foreach ($messages as $m): ?>
                        <div class="bubble-row
                            <?= $m['sender_id'] == $uid
                                ? 'mine'
                                : 'theirs' ?>">

                            <div class="bubble">
                                <p><?= nl2br(e($m['message'])) ?></p>
                                <small>
                                    <?= e(date(
                                        'H:i',
                                        strtotime($m['created_at'])
                                    )) ?>
                                </small>
                            </div>

                        </div>
                    <?php endforeach; ?>

                    <?php if (!$messages): ?>
                        <div class="empty-state">
                            <span>♡</span>
                            <p>Ruang percakapan dibuat.</p>

                            <small>
                                <?php if ($room['status'] === 'pending'): ?>
                                    Tunggu psikolog menerima permintaan
                                    ini sebelum mengirim pesan.
                                <?php else: ?>
                                    Kirim pesan untuk memulai percakapan.
                                <?php endif; ?>
                            </small>
                        </div>
                    <?php endif; ?>

                </div>

                <?php if ($room['status'] === 'active'): ?>

                    <form
                        class="chat-compose"
                        method="post"
                        action="<?= base_url('user/send_message.php') ?>"
                    >
                        <input
                            type="hidden"
                            name="room_id"
                            value="<?= (int) $roomId ?>"
                        >

                        <input
                            name="message"
                            maxlength="2000"
                            required
                            placeholder="Tulis pesan dengan nyaman..."
                        >

                        <button class="btn" type="submit">
                            Kirim ↑
                        </button>
                    </form>

                <?php else: ?>

                    <div class="notice">
                        Status percakapan:
                        <?= e($room['status']) ?>.
                        Chat akan aktif setelah permintaan diterima.
                    </div>

                <?php endif; ?>

                <p style="padding: 0 20px 16px;">
                    <a href="<?= base_url('user/chat.php') ?>">
                        ← Kembali ke riwayat percakapan
                    </a>
                </p>

            </section>

        <?php else: ?>

            <div class="content-grid">

                <section class="panel">

                    <div class="panel-heading">
                        <div>
                            <h3>Mulai sesi curhat</h3>
                            <p>
                                Pilih psikolog/konselor untuk
                                mengajukan percakapan.
                            </p>
                        </div>
                    </div>

                    <?php if ($msg): ?>
                        <div class="alert error">
                            <?= e($msg) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="stack-form">

                        <label for="counselor_id">
                            Pilih psikolog
                        </label>

                        <select
                            id="counselor_id"
                            name="counselor_id"
                            required
                        >
                            <?php foreach ($c as $x): ?>
                                <option value="<?= (int) $x['id'] ?>">
                                    <?= e($x['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button
                            class="btn"
                            type="submit"
                            name="request_chat"
                            value="1"
                            <?= empty($c) ? 'disabled' : '' ?>
                        >
                            Ajukan percakapan →
                        </button>

                    </form>

                    <p class="muted small">
                        Kamu tidak dapat membuat pengajuan baru
                        kepada psikolog yang sama selama permintaan
                        masih menunggu atau sesi masih aktif.
                    </p>

                </section>

                <section class="panel">

                    <h3>Riwayat percakapan</h3>

                    <?php foreach ($rooms as $r): ?>

                        <a
                            class="list-row clickable"
                            href="<?= base_url(
                                'user/chat.php?room=' . (int) $r['id']
                            ) ?>"
                        >
                            <div class="round-icon">♡</div>

                            <div class="grow">
                                <b><?= e($r['counselor_name']) ?></b>
                                <small>
                                    <?= e(date(
                                        'd M Y',
                                        strtotime($r['created_at'])
                                    )) ?>
                                </small>
                            </div>

                            <span class="soft-tag">
                                <?= e($r['status']) ?>
                            </span>
                        </a>

                    <?php endforeach; ?>

                    <?php if (empty($rooms)): ?>
                        <div class="empty-state">
                            <span>☏</span>
                            <p>Belum ada percakapan.</p>
                        </div>
                    <?php endif; ?>

                </section>

            </div>

        <?php endif; ?>

    </main>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
