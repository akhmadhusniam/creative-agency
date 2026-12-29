<?php
// app/views/admin/dashboard.php — ringkasan admin
$activeAdmin  = 'dashboard';
$pageTitle    = 'Dashboard';
$pageSubtitle = 'Ringkasan pesanan, pembayaran, dan tim BTMD.';
$pageActions  = '<a href="' . APP_URL . '/admin/orders/create" class="btn btn-primary">+ Buat Pesanan</a>';
require VIEW_PATH . '/partials/admin-nav.php';
$staffTotal = array_sum(array_map(static fn($r) => (int) $r['count'], $staffStats ?? []));
?>

<div class="stats">
  <a class="stat is-dark" href="<?= APP_URL ?>/admin/orders"><b><?= (int) $totalOrders ?></b><span>Total pesanan</span></a>
  <a class="stat<?= $pendingOrders ? ' is-alert' : '' ?>" href="<?= APP_URL ?>/admin/orders?status=pending"><b><?= (int) $pendingOrders ?></b><span>Menunggu pembayaran</span></a>
  <div class="stat"><b><?= (int) $paidOrders ?></b><span>Pembayaran lunas</span></div>
  <a class="stat" href="<?= APP_URL ?>/admin/users"><b><?= $staffTotal ?></b><span>Staf aktif</span></a>
</div>

<div class="card">
  <div class="card-head"><h2>Pesanan terbaru</h2><a href="<?= APP_URL ?>/admin/orders" class="btn btn-sm">Semua pesanan →</a></div>
  <?php if (empty($recentOrders)): ?>
    <div class="empty"><div class="ic">Kosong</div><h3>Belum ada pesanan</h3><p>Pesanan dibuat dari menu Pesanan setelah konsultasi.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Designer</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><?= $o['designer_name'] ? e($o['designer_name']) : '<span class="num">—</span>' ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td class="num"><?= tgl('d M Y', $o['created_at']) ?></td>
              <td><a href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit" class="btn btn-sm">Buka</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if (!empty($staffStats)): ?>
<div class="card">
  <div class="card-head"><h2>Komposisi tim</h2><a href="<?= APP_URL ?>/admin/users" class="btn btn-sm">Kelola staf →</a></div>
  <div class="info-grid" style="margin:0">
    <?php foreach ($staffStats as $s): ?>
      <div class="info-item"><strong><?= e(RolePermission::ROLES[$s['role']] ?? $s['role']) ?></strong><?= (int) $s['count'] ?> orang</div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

</div></main>
</body>
</html>
