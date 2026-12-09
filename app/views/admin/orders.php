<?php
// app/views/admin/orders.php — daftar semua pesanan
$activeAdmin  = 'orders';
$pageTitle    = $title;
$pageSubtitle = 'Semua pesanan klien, dari konfirmasi sampai selesai.';
$pageActions  = '<a href="' . APP_URL . '/admin/orders/create" class="btn btn-primary">+ Buat Pesanan</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<div class="card">
  <div class="card-head"><h2>Daftar pesanan</h2><span class="num"><?= count($orders ?? []) ?> pesanan</span></div>
  <?php if (empty($orders)): ?>
    <div class="empty"><div class="ic">// kosong</div><h3>Tidak ada pesanan</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Status</th><th>Total</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><b><?= e($o['order_code']) ?></b></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><?= formatRupiah((float) $o['total']) ?></td>
              <td class="num"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
              <td><a class="btn btn-sm" href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit">Edit →</a></td>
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
