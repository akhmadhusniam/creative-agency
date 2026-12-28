<?php
// app/views/finance/dashboard.php — ringkasan pembayaran & pendapatan
$activeAdmin  = 'dashboard';
$pageTitle    = $title;
$pageSubtitle = 'Tagihan yang perlu dikonfirmasi dan pendapatan yang sudah masuk.';
$pageActions  = '<a href="' . APP_URL . '/finance/payments?status=pending" class="btn btn-primary">Proses tagihan</a>';
require VIEW_PATH . '/finance/_shell.php';
?>

<div class="stats">
  <a class="stat<?= $pendingCount ? ' is-alert' : '' ?>" href="<?= APP_URL ?>/finance/payments?status=pending"><b><?= (int) $pendingCount ?></b><span>Menunggu konfirmasi · <?= formatRupiah((float) $pendingAmount) ?></span></a>
  <div class="stat"><b><?= formatRupiah((float) $monthRevenue) ?></b><span>Pendapatan bulan ini</span></div>
  <div class="stat"><b><?= formatRupiah((float) $totalRevenue) ?></b><span>Total pendapatan</span></div>
  <a class="stat" href="<?= APP_URL ?>/finance/payments?status=paid"><b><?= (int) $paidCount ?></b><span>Transaksi lunas</span></a>
</div>

<div class="card">
  <div class="card-head"><h2>Ringkasan status</h2></div>
  <?php if (!$statusBreakdown): ?>
    <div class="empty"><h3>Belum ada tagihan</h3><p>Tagihan dibuat otomatis saat admin membuat pesanan.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Status</th><th>Transaksi</th><th>Jumlah</th></tr></thead>
        <tbody>
          <?php foreach ($statusBreakdown as $row): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/finance/payments?status=<?= e($row['status']) ?>"><span class="badge badge-<?= e($row['status']) ?>"><?= e(PAYMENT_STATUS_LABELS[$row['status']] ?? $row['status']) ?></span></a></td>
              <td><?= (int) $row['total'] ?></td>
              <td><?= formatRupiah((float) $row['amount']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Tagihan terbaru</h2><a href="<?= APP_URL ?>/finance/payments" class="btn btn-sm btn-ghost">Semua →</a></div>
  <?php if (!$recentPayments): ?>
    <div class="empty"><h3>Belum ada transaksi</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Pesanan</th><th>Klien</th><th>Layanan</th><th>Jumlah</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recentPayments as $p): ?>
            <tr>
              <td><b><?= e($p['order_code']) ?></b></td>
              <td><?= e($p['client_name']) ?></td>
              <td><?= e($p['service_name']) ?></td>
              <td><?= formatRupiah((float) $p['amount']) ?></td>
              <td><span class="badge badge-<?= e($p['status']) ?>"><?= e(PAYMENT_STATUS_LABELS[$p['status']] ?? $p['status']) ?></span></td>
              <td>
                <?php if ($p['status'] === 'pending'): ?>
                  <a href="<?= APP_URL ?>/finance/payments?status=pending#pay-<?= (int) $p['id'] ?>" class="btn btn-sm btn-primary">Proses</a>
                <?php elseif (in_array($p['status'], ['paid', 'refunded'], true)): ?>
                  <a href="<?= APP_URL ?>/finance/invoice/<?= (int) $p['id'] ?>" class="btn btn-sm" target="_blank">Invoice</a>
                <?php endif; ?>
              </td>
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
