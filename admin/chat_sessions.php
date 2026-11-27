<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$rooms = $pdo->query(
    'SELECT r.id, r.status, r.created_at, r.scheduled_at, r.privacy_consented_at,
            u.name AS user_name, c.name AS counselor_name,
            (SELECT COUNT(*) FROM chat_messages m WHERE m.room_id = r.id) AS message_count
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     JOIN users c ON c.id = r.counselor_id
     ORDER BY r.created_at DESC, r.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);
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

$pageTitle = 'Sesi Curhat';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main admin-main admin-sessions-main">
        <div class="page-head">
            <div>
                <span class="eyebrow">ADMINISTRATOR</span>
                <h1>Daftar sesi curhat</h1>
                <p>Kelola metadata dan status layanan. Isi percakapan dan catatan rahasia tidak ditampilkan di dashboard admin.</p>
            </div>
        </div>
        <section class="panel admin-panel admin-sessions-panel">
            <div class="table-wrap admin-table-wrap">
                <table>
                    <thead>
                        <tr><th>Pengguna</th><th>Psikolog</th><th>Dibuat</th><th>Jadwal</th><th>Status</th><th>Pesan</th><th>Persetujuan privasi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td><?= e($room['user_name']) ?></td>
                                <td><?= e($room['counselor_name']) ?></td>
                                <td><?= e(date('d M Y H:i', strtotime($room['created_at']))) ?></td>
                                <td><?= $room['scheduled_at'] ? e(date('d M Y H:i', strtotime($room['scheduled_at']))) : '—' ?></td>
                                <td><span class="soft-tag admin-status-badge admin-status-<?= e($statusClasses[$room['status']] ?? 'unknown') ?>"><?= e($statusLabels[$room['status']] ?? $room['status']) ?></span></td>
                                <td><?= (int) $room['message_count'] ?></td>
                                <td><?= $room['privacy_consented_at'] ? e(date('d M Y H:i', strtotime($room['privacy_consented_at']))) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$rooms): ?><tr><td colspan="7"><div class="empty-state"><p>Belum ada sesi curhat.</p><small>Data sesi akan tampil di sini setelah pengguna mengirim permintaan.</small></div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
