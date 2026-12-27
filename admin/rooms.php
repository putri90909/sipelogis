<?php
require __DIR__ . '/../config/app.php';
require_role('admin');

$rooms = $pdo->query(
    "SELECT r.id, r.status, r.created_at, r.scheduled_at,
            u.name AS user_name, c.name AS counselor_name
     FROM chat_rooms r
     JOIN users u ON u.id = r.user_id
     JOIN users c ON c.id = r.counselor_id
     ORDER BY r.created_at DESC, r.id DESC
     LIMIT 250"
)->fetchAll(PDO::FETCH_ASSOC);
$statusLabels = [
    'pending' => 'Menunggu Psikolog',
    'active' => 'Sedang Berlangsung',
    'closed' => 'Selesai',
    'rejected' => 'Tidak diterima',
];

$pageTitle = 'Daftar Sesi Curhat';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="app-main">
        <div class="page-head"><div><span class="eyebrow">ADMINISTRATOR</span><h1>Daftar sesi curhat</h1><p>250 sesi terbaru untuk koordinasi layanan. Isi percakapan dan catatan rahasia tidak ditampilkan di halaman admin ini.</p></div></div>
        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Pengguna</th><th>Psikolog</th><th>Diajukan</th><th>Waktu yang diminta</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($rooms as $room): ?>
                        <tr>
                            <td><?= e($room['user_name']) ?></td>
                            <td><?= e($room['counselor_name']) ?></td>
                            <td><?= e(date('d M Y H:i', strtotime($room['created_at']))) ?></td>
                            <td><?= $room['scheduled_at'] ? e(date('d M Y H:i', strtotime($room['scheduled_at']))) : '—' ?></td>
                            <td><span class="soft-tag"><?= e($statusLabels[$room['status']] ?? $room['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rooms): ?><tr><td colspan="5"><div class="empty-state"><p>Belum ada sesi curhat.</p></div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
