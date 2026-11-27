<?php
require __DIR__.'/../config/app.php';
require_role('admin');

$categoryNames = ['Depresi' => 'Depresi', 'Kecemasan' => 'Kecemasan', 'Stres' => 'Stres'];
$category = $_GET['category'] ?? '';
$search = trim($_GET['q'] ?? '');
if (!in_array($category, ['', 'Depresi', 'Kecemasan', 'Stres'], true)) $category = '';

$where = [];
$params = [];
if ($category !== '') {
    $where[] = 's.category = ?';
    $params[] = $category;
}
if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    $params[] = '%'.$search.'%'; $params[] = '%'.$search.'%';
}
$sql = 'SELECT s.id, s.user_id, s.category, s.total_score, s.result_note, s.created_at, u.name, u.email
        FROM screening_results s JOIN users u ON u.id = s.user_id';
if ($where) $sql .= ' WHERE '.implode(' AND ', $where);
$sql .= ' ORDER BY s.created_at DESC, s.id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params); $results = $stmt->fetchAll();

$total = (int)$pdo->query('SELECT COUNT(*) FROM screening_results')->fetchColumn();
$categoryCounts = $pdo->query('SELECT category, COUNT(*) total FROM screening_results GROUP BY category')->fetchAll();
$countMap = ['Depresi'=>0, 'Kecemasan'=>0, 'Stres'=>0];
foreach ($categoryCounts as $row) if (isset($countMap[$row['category']])) $countMap[$row['category']] = (int)$row['total'];
function demoLevel($score) {
    if ((int)$score <= 15) return ['Relatif rendah', 'level-green'];
    if ((int)$score <= 35) return ['Perlu diperhatikan', 'level-yellow'];
    return ['Pertimbangkan dukungan', 'level-red'];
}
$pageTitle = 'Hasil Screening Pengguna';
require __DIR__.'/../includes/header.php';
?>
<div class="app-layout">
<?php require __DIR__.'/../includes/sidebar.php'; ?>
<main class="app-main">
  <div class="page-head"><div><span class="eyebrow">ADMINISTRATOR</span><h1>Hasil screening pengguna</h1><p>Lihat riwayat hasil screening depresi, kecemasan, dan stres.</p></div></div>
  <div class="notice"><b>Privasi data</b><p>Hasil screening merupakan data sensitif. Gunakan hanya untuk kebutuhan layanan yang sah, jangan membagikan atau mengekspor data tanpa kewenangan. Rentang skor di halaman ini masih kategori demo, bukan diagnosis klinis.</p></div>
  <div class="stats-grid">
    <article class="stat-card"><span class="stat-icon">▤</span><p>Total screening</p><h2><?=$total?></h2><small>Semua pengiriman</small></article>
    <article class="stat-card"><span class="stat-icon">♡</span><p>Depresi</p><h2><?=$countMap['Depresi']?></h2><small>Jumlah sesi</small></article>
    <article class="stat-card"><span class="stat-icon mint">◌</span><p>Kecemasan</p><h2><?=$countMap['Kecemasan']?></h2><small>Jumlah sesi</small></article>
    <article class="stat-card"><span class="stat-icon peach">⌁</span><p>Stres</p><h2><?=$countMap['Stres']?></h2><small>Jumlah sesi</small></article>
  </div>
  <section class="panel">
    <div class="panel-heading"><div><h3>Riwayat hasil</h3><p>Data terbaru ditampilkan lebih dahulu.</p></div></div>
    <form method="get" class="filter-row" action="<?=base_url('admin/screening_results.php')?>">
      <input type="search" name="q" value="<?=e($search)?>" placeholder="Cari nama atau email pengguna..." aria-label="Cari pengguna">
      <select name="category" aria-label="Filter kategori" onchange="this.form.submit()"><option value="">Semua kategori</option><?php foreach($categoryNames as $key=>$label):?><option value="<?=e($key)?>" <?=$category===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select>
      <button class="btn" type="submit">Filter</button>
      <a class="btn btn-light" href="<?=base_url('admin/screening_results.php')?>">Reset</a>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Pengguna</th><th>Kategori</th><th>Skor demo</th><th>Tingkat contoh</th><th>Tanggal</th></tr></thead><tbody>
    <?php if (!$results): ?><tr><td colspan="5"><div class="empty-state"><span>♡</span><p>Belum ada hasil yang cocok.</p><small>Coba ubah kata kunci atau filter kategori.</small></div></td></tr>
    <?php else: foreach($results as $r): [$level,$levelClass]=demoLevel($r['total_score']); ?><tr>
      <td><b><?=e($r['name'])?></b><br><small><?=e($r['email'])?></small></td>
      <td><?=e($categoryNames[$r['category']] ?? ucfirst($r['category']))?></td>
      <td><b><?=e($r['total_score'])?></b> / 60</td>
      <td><span class="level-label <?=e($levelClass)?>"><?=e($level)?></span></td>
      <td><?=e(date('d-m-Y H:i', strtotime($r['created_at'])))?></td>
    </tr><?php endforeach; endif; ?>
    </tbody></table></div>
    <p class="muted small" style="margin-top:14px">Rentang demo: 0–15 relatif rendah, 16–35 perlu diperhatikan, 36–60 pertimbangkan dukungan. Kuesioner ini hanya demonstrasi dan hasilnya tidak boleh digunakan untuk diagnosis.</p>
  </section>
</main></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
