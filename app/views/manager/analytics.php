<?php
// app/views/manager/analytics.php — completion rate, distribusi status, pendapatan, performa designer
$activeAdmin  = 'analytics';
$pageTitle    = $title;
$pageSubtitle = 'Ringkasan performa tim dan pendapatan.';
require VIEW_PATH . '/manager/_shell.php';

$maxMonthly = $monthlyRevenue ? max(array_column($monthlyRevenue, 'total')) : 0;
$maxStatus  = $statusDistribution ? max(array_column($statusDistribution, 'total')) : 0;
$statusColors = [
    'pending' => '#B7791F', 'confirmed' => '#2B6CC8', 'in_progress' => '#6B46C1',
    'revision' => '#B83260', 'client_review' => '#0E7A63', 'completed' => '#2F7A1F', 'cancelled' => '#8A968F',
];
?>
<style>
.bar-row{display:flex;align-items:center;gap:1rem;margin-bottom:.7rem}
.bar-label{width:150px;font-size:.82rem;color:var(--muted);flex-shrink:0}
.bar-track{flex:1;background:var(--cream-2);border-radius:6px;height:28px;position:relative;overflow:hidden}
.bar-fill{height:100%;border-radius:6px}
.bar-amount{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:.78rem;font-weight:600}
.rate-high{color:#254A1E;font-weight:700}.rate-mid{color:#7A4B0B;font-weight:700}.rate-low{color:var(--danger);font-weight:700}
</style>

<div class="stats">
  <div class="stat"><b><?= $completeRate['rate'] ?? 0 ?>%</b><span>Completion rate 30 hari (<?= (int) ($completeRate['completed'] ?? 0) ?> dari <?= (int) ($completeRate['total'] ?? 0) ?>)</span></div>
  <div class="stat"><b><?= $avgTurnaround['avg_days'] ?? '—' ?></b><span>Rata-rata hari pengerjaan (perkiraan)</span></div>
</div>

<div class="card">
  <div class="card-head"><h2>Distribusi status (90 hari)</h2></div>
  <?php if (!$statusDistribution): ?>
    <div class="empty"><h3>Belum ada data</h3></div>
  <?php else: foreach ($statusDistribution as $row): $pct = $maxStatus > 0 ? max(6, $row['total'] / $maxStatus * 100) : 0; ?>
    <div class="bar-row">
      <div class="bar-label"><?= e(ORDER_STATUS_LABELS[$row['status']] ?? $row['status']) ?></div>
      <div class="bar-track">
        <div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $statusColors[$row['status']] ?? '#0C3B2B' ?>;opacity:.25"></div>
        <div class="bar-amount"><?= (int) $row['total'] ?> pesanan</div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Pendapatan 12 bulan (per tanggal lunas)</h2></div>
  <?php if (!$monthlyRevenue): ?>
    <div class="empty"><h3>Belum ada pembayaran lunas</h3></div>
  <?php else: foreach ($monthlyRevenue as $row): $pct = $maxMonthly > 0 ? max(6, $row['total'] / $maxMonthly * 100) : 0; ?>
    <div class="bar-row">
      <div class="bar-label"><?= date('M Y', strtotime($row['month'] . '-01')) ?></div>
      <div class="bar-track">
        <div class="bar-fill" style="width:<?= $pct ?>%;background:var(--accent)"></div>
        <div class="bar-amount"><?= formatRupiah((float) $row['total']) ?></div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Performa designer (90 hari)</h2></div>
  <?php if (!$designerPerformance): ?>
    <div class="empty"><h3>Belum ada data designer</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Designer</th><th>Ditugaskan</th><th>Selesai</th><th>Completion rate</th><th>Rata-rata waktu</th></tr></thead>
        <tbody>
          <?php foreach ($designerPerformance as $d):
            $rate = $d['completion_rate'];
            $cls = $rate === null ? '' : ($rate >= 80 ? 'rate-high' : ($rate >= 50 ? 'rate-mid' : 'rate-low')); ?>
            <tr>
              <td><b><?= e($d['name']) ?></b></td>
              <td><?= (int) $d['total_assigned'] ?></td>
              <td><?= (int) $d['completed'] ?></td>
              <td class="<?= $cls ?>"><?= $rate !== null ? $rate . '%' : '—' ?></td>
              <td><?= $d['avg_days'] !== null ? $d['avg_days'] . ' hari' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

</div></main>
</body>
</html>
