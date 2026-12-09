<?php
// app/views/finance/reports.php — pendapatan bulanan, per layanan, per klien
$activeAdmin  = 'reports';
$pageTitle    = $title;
$pageSubtitle = 'Dihitung dari pembayaran lunas, per tanggal uang diterima.';
require VIEW_PATH . '/finance/_shell.php';

$maxMonthly = $monthlyRevenue ? max(array_column($monthlyRevenue, 'total')) : 0;
?>
<style>
.bar-row{display:flex;align-items:center;gap:1rem;margin-bottom:.7rem}
.bar-label{width:90px;font-size:.82rem;color:var(--muted);flex-shrink:0}
.bar-track{flex:1;background:var(--cream-2);border-radius:6px;height:28px;position:relative;overflow:hidden}
.bar-fill{background:var(--accent);height:100%;border-radius:6px}
.bar-amount{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:.78rem;font-weight:600}
.table td.amount-col,.table th.amount-col{text-align:right}
</style>

<div class="card">
  <div class="card-head"><h2>Pendapatan 12 bulan terakhir</h2></div>
  <?php if (!$monthlyRevenue): ?>
    <div class="empty"><h3>Belum ada pembayaran lunas</h3></div>
  <?php else: foreach ($monthlyRevenue as $row): $pct = $maxMonthly > 0 ? max(6, $row['total'] / $maxMonthly * 100) : 0; ?>
    <div class="bar-row">
      <div class="bar-label"><?= date('M Y', strtotime($row['month'] . '-01')) ?></div>
      <div class="bar-track">
        <div class="bar-fill" style="width:<?= $pct ?>%"></div>
        <div class="bar-amount"><?= formatRupiah((float) $row['total']) ?> · <?= (int) $row['count'] ?> transaksi</div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php foreach (['Pendapatan per layanan' => [$revenueByService, 'service_name', 'Layanan'], 'Klien dengan pendapatan tertinggi' => [$topClients, 'client_name', 'Klien']] as $heading => [$rows, $col, $colLabel]): ?>
  <div class="card">
    <div class="card-head"><h2><?= $heading ?></h2></div>
    <?php if (!$rows): ?>
      <div class="empty"><h3>Belum ada data</h3></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th><?= $colLabel ?></th><th>Transaksi</th><th class="amount-col">Total</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr>
                <td><?= e($row[$col]) ?></td>
                <td><?= (int) $row['count'] ?></td>
                <td class="amount-col"><?= formatRupiah((float) $row['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

</div></main>
</body>
</html>
