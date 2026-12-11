<?php
// app/views/client/orders.php — semua pesanan klien
$activeAdmin  = 'orders';
$pageTitle    = 'Pesanan Saya';
$pageKicker   = 'Dashboard klien';
$pageSubtitle = 'Riwayat dan status semua pesanan Anda.';
$pageActions  = '<a href="' . APP_URL . '/services" class="btn btn-primary">+ Pesan Layanan</a>';
require VIEW_PATH . '/client/_shell.php';
?>

<div class="card">
  <div class="card-head"><h2>Semua pesanan</h2><span class="num"><?= count($orders ?? []) ?> pesanan</span></div>
  <?php if (empty($orders)): ?>
    <div class="empty">
      <div class="ic">// kosong</div>
      <h3>Belum ada pesanan</h3>
      <p>Coba pesan layanan kami sekarang.</p>
      <a href="<?= APP_URL ?>/services" class="btn btn-accent">Lihat Layanan</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Layanan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tanggal</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): $pay = $o['payment_status'] ?? ''; ?>
            <tr>
              <td><a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $o['id'] ?>"><b><?= e($o['order_code'] ?? '-') ?></b></a></td>
              <td><?= e($o['service_name'] ?? '-') ?></td>
              <td><?= formatRupiah((float) ($o['total'] ?? 0)) ?></td>
              <td><?= $pay !== '' ? '<span class="badge badge-' . e($pay) . '">' . e($pay === 'paid' ? 'Lunas' : $pay) . '</span>' : '<span class="num">—</span>' ?></td>
              <td><span class="badge badge-<?= e($o['status'] ?? 'pending') ?>"><?= e(ORDER_STATUS_LABELS[$o['status'] ?? 'pending'] ?? ($o['status'] ?? '-')) ?></span></td>
              <td class="num"><?= date('d M Y', strtotime($o['created_at'] ?? 'now')) ?></td>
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
