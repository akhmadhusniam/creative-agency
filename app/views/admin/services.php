<?php
// app/views/admin/services.php — daftar paket layanan
$activeAdmin  = 'services';
$pageTitle    = $title;
$pageSubtitle = 'Paket layanan yang tampil di halaman publik.';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<div class="card">
  <div class="card-head"><h2>Daftar layanan</h2><span class="num"><?= count($services ?? []) ?> paket</span></div>
  <?php if (empty($services)): ?>
    <div class="empty"><div class="ic">// kosong</div><h3>Tidak ada layanan</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Pesanan</th></tr></thead>
        <tbody>
          <?php foreach ($services as $s): ?>
            <tr>
              <td><b><?= e($s['name']) ?></b></td>
              <td><?= e($s['category_name'] ?? '-') ?></td>
              <td><?= formatRupiah((float) $s['price']) ?></td>
              <td><span class="badge <?= $s['is_active'] ? 'badge-live' : 'badge-draft' ?>"><?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td class="num"><?= (int) $s['order_count'] ?></td>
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
