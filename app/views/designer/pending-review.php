<?php
// app/views/designer/pending-review.php — pesanan yang siap dikerjakan, sedang dikerjakan, atau perlu revisi
$activeAdmin  = 'pending';
$pageTitle    = $title;
$pageSubtitle = 'Pesanan yang siap dikerjakan, sedang dikerjakan, atau perlu revisi. Terbaru di atas.';
require VIEW_PATH . '/designer/_shell.php';
?>

<div class="card">
  <?php if (!$orders): ?>
    <div class="empty">
      <h3>Tidak ada yang perlu dikerjakan</h3>
      <p>Pesanan yang sudah lunas, sedang dikerjakan, atau diminta revisi akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Status</th><th>Terakhir diubah</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/designer/orders/<?= (int) $o['id'] ?>"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td class="num"><?= tgl('d M Y H:i', $o['updated_at']) ?></td>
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
