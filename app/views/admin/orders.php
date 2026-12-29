<?php
// app/views/admin/orders.php — daftar semua pesanan
$activeAdmin  = 'orders';
$pageTitle    = $title;
$pageSubtitle = 'Semua pesanan klien, dari konfirmasi sampai selesai.';
$pageActions  = '<a href="' . APP_URL . '/admin/orders/create" class="btn btn-primary">+ Buat Pesanan</a>';
require VIEW_PATH . '/partials/admin-nav.php';
$canEdit = RolePermission::can('manage_orders');
?>

<form class="filter-bar" method="GET">
  <div class="filter-group">
    <label for="q">Cari pesanan</label>
    <input type="search" id="q" name="q" maxlength="150" placeholder="Kode, nama, email" value="<?= e($search) ?>">
  </div>
  <div class="filter-group">
    <label for="status">Status</label>
    <select id="status" name="status">
      <option value="">Semua status</option>
      <?php foreach (ORDER_STATUS_LABELS as $key => $label): ?>
        <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Cari</button>
  <?php if ($search !== '' || $statusFilter !== ''): ?><a href="<?= APP_URL ?>/admin/orders" class="btn btn-ghost">Reset</a><?php endif; ?>
</form>

<div class="card">
  <div class="card-head"><h2>Daftar pesanan</h2><span class="num"><?= list_count($orders, 'pesanan') ?></span></div>
  <?php if (empty($orders)): ?>
    <div class="empty"><div class="ic">Kosong</div><h3><?= $search !== '' || $statusFilter !== '' ? 'Tidak ada pesanan yang cocok' : 'Tidak ada pesanan' ?></h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Status</th><th>Pembayaran</th><th>Total</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><?= $o['payment_status'] ? e(PAYMENT_STATUS_LABELS[$o['payment_status']] ?? $o['payment_status']) : '—' ?></td>
              <td><?= formatRupiah((float) $o['total']) ?></td>
              <td class="num"><?= tgl('d M Y', $o['created_at']) ?></td>
              <td><a class="btn btn-sm" href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit"><?= $canEdit ? 'Edit' : 'Lihat' ?> →</a></td>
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
