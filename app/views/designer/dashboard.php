<?php
// app/views/designer/dashboard.php — daftar pesanan yang di-assign ke designer
$activeAdmin  = 'dashboard';
$pageTitle    = $title;
$pageSubtitle = 'Pesanan yang di-assign kepada Anda, diurutkan dari yang paling mendesak.';
require VIEW_PATH . '/designer/_shell.php';
?>

<div class="stats">
  <div class="stat"><b><?= $stats['total'] ?></b><span>Total pesanan</span></div>
  <div class="stat"><b><?= $stats['in_progress'] ?></b><span>Sedang dikerjakan</span></div>
  <div class="stat<?= $stats['urgent'] ? ' is-alert' : '' ?>"><b><?= $stats['urgent'] ?></b><span>Prioritas tinggi / mendesak</span></div>
  <div class="stat<?= $stats['overdue'] ? ' is-alert' : '' ?>"><b><?= $stats['overdue'] ?></b><span>Lewat deadline</span></div>
</div>

<div class="card">
  <div class="card-head"><h2>Daftar pesanan</h2></div>
  <?php if (!$assignedOrders): ?>
    <div class="empty">
      <h3>Belum ada pesanan</h3>
      <p>Pesanan muncul di sini setelah admin atau manager meng-assign-nya kepada Anda.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Status</th><th>Prioritas</th><th>Deadline</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($assignedOrders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/designer/orders/<?= (int) $o['id'] ?>"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><span class="badge badge-<?= e($o['priority']) ?>"><?= e(ORDER_PRIORITY_LABELS[$o['priority']] ?? $o['priority']) ?></span></td>
              <td>
                <?php if (!empty($o['deadline_date'])): ?>
                  <span class="<?= $isOverdue($o) ? 'late' : '' ?>"><?= tgl('d M Y', $o['deadline_date']) ?><?= $isOverdue($o) ? ' · terlambat' : '' ?></span>
                <?php else: ?>
                  <span class="num">—</span>
                <?php endif; ?>
              </td>
              <td><a href="<?= APP_URL ?>/designer/orders/<?= (int) $o['id'] ?>" class="btn btn-sm">Buka</a></td>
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
