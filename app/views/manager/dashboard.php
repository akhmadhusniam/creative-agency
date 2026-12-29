<?php
// app/views/manager/dashboard.php — ringkasan yang perlu ditindaklanjuti manager
$activeAdmin  = 'dashboard';
$pageTitle    = $title;
$pageSubtitle = 'Pesanan yang perlu di-assign, ditinjau, atau dikejar deadline-nya.';
$pageActions  = '<a href="' . APP_URL . '/manager/orders" class="btn btn-primary">Semua Pesanan</a>';
require VIEW_PATH . '/manager/_shell.php';

$load = static fn(int $n): array => $n > 5 ? ['Penuh', 'high'] : ($n > 3 ? ['Sibuk', 'pending'] : ['Tersedia', 'completed']);
?>

<div class="stats">
  <a class="stat<?= $stats['unassigned'] ? ' is-alert' : '' ?>" href="<?= APP_URL ?>/manager/orders"><b><?= $stats['unassigned'] ?></b><span>Belum di-assign</span></a>
  <a class="stat" href="<?= APP_URL ?>/manager/orders?status=in_progress"><b><?= $stats['in_progress'] ?></b><span>Dikerjakan — siap ditinjau</span></a>
  <a class="stat" href="<?= APP_URL ?>/manager/orders?status=revision"><b><?= $stats['revision'] ?></b><span>Revisi</span></a>
  <div class="stat<?= $stats['overdue'] ? ' is-alert' : '' ?>"><b><?= $stats['overdue'] ?></b><span>Lewat deadline</span></div>
</div>

<?php if ($overdueOrders): ?>
  <div class="alert alert-error" role="alert">
    <b><?= count($overdueOrders) ?> pesanan lewat deadline:</b>
    <ul>
      <?php foreach ($overdueOrders as $o): ?>
        <li><a href="<?= APP_URL ?>/manager/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a> — <?= e($o['client_name']) ?>, <?= e($o['designer_name'] ?? 'belum di-assign') ?>, deadline <?= tgl('d M Y', $o['deadline_date']) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-head"><h2>Beban kerja designer</h2><a href="<?= APP_URL ?>/manager/team" class="btn btn-sm btn-ghost">Detail tim →</a></div>
  <?php if (!$designerWorkload): ?>
    <div class="empty"><h3>Belum ada designer aktif</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Designer</th><th>Pesanan aktif</th><th>Dikerjakan</th><th>Revisi</th><th>Prioritas tinggi</th><th>Kapasitas</th></tr></thead>
        <tbody>
          <?php foreach ($designerWorkload as $d): [$label, $tone] = $load((int) $d['active_orders']); ?>
            <tr>
              <td><b><?= e($d['name']) ?></b></td>
              <td><?= (int) $d['active_orders'] ?></td>
              <td><?= (int) $d['in_progress'] ?></td>
              <td><?= (int) $d['revision'] ?></td>
              <td><?= (int) $d['urgent_orders'] ?></td>
              <td><span class="badge badge-<?= $tone ?>"><?= $label ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Pesanan terbaru</h2></div>
  <?php if (!$recentOrders): ?>
    <div class="empty"><h3>Belum ada pesanan</h3><p>Pesanan dibuat admin dari menu Pesanan setelah konsultasi.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Designer</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/manager/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><?= $o['designer_name'] ? e($o['designer_name']) : '<span class="late">Belum di-assign</span>' ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><?= ($o['payment_status'] ?? '') === 'paid' ? '<span class="badge badge-paid">Lunas</span>' : '<span class="num">Belum</span>' ?></td>
              <td><a href="<?= APP_URL ?>/manager/orders/<?= (int) $o['id'] ?>/edit" class="btn btn-sm">Buka</a></td>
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
