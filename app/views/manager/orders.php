<?php
// app/views/manager/orders.php — semua pesanan dengan filter status & prioritas
$activeAdmin  = 'orders';
$pageTitle    = $title;
$pageSubtitle = 'Assign designer, atur jadwal, dan tinjau hasil kerja.';
require VIEW_PATH . '/manager/_shell.php';
$today = date('Y-m-d');
?>
<style>
.filters{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-bottom:1.1rem}
.filters select,.filters input{font:inherit;font-size:1rem;border:1px solid var(--line);border-radius:8px;padding:.55rem .7rem;background:#fff}
</style>

<div class="card">
  <form method="GET" class="filters">
    <input type="search" name="q" maxlength="150" placeholder="Kode, nama, email" aria-label="Cari pesanan" value="<?= e($search) ?>">
    <select name="status" aria-label="Filter status">
      <option value="">Semua status</option>
      <?php foreach (ORDER_STATUS_LABELS as $key => $label): ?>
        <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="priority" aria-label="Filter prioritas">
      <option value="">Semua prioritas</option>
      <?php foreach (ORDER_PRIORITY_LABELS as $key => $label): ?>
        <option value="<?= $key ?>" <?= $priorityFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Terapkan</button>
    <?php if ($statusFilter || $priorityFilter || $search !== ''): ?><a href="<?= APP_URL ?>/manager/orders" class="btn btn-ghost">Reset</a><?php endif; ?>
    <span class="num"><?= list_count($orders, 'pesanan') ?></span>
  </form>

  <?php if (!$orders): ?>
    <div class="empty"><h3>Tidak ada pesanan</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Klien</th><th>Layanan</th><th>Designer</th><th>Status</th><th>Prioritas</th><th>Deadline</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o):
            $late = !empty($o['deadline_date']) && $o['deadline_date'] < $today && !in_array($o['status'], ['completed', 'cancelled'], true); ?>
            <tr>
              <td><a href="<?= APP_URL ?>/manager/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['client_name']) ?></td>
              <td><?= e($o['service_name']) ?></td>
              <td><?= $o['designer_name'] ? e($o['designer_name']) : '<span class="late">Belum di-assign</span>' ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><span class="badge badge-<?= e($o['priority']) ?>"><?= e(ORDER_PRIORITY_LABELS[$o['priority']] ?? $o['priority']) ?></span></td>
              <td class="<?= $late ? 'late' : '' ?>"><?= !empty($o['deadline_date']) ? tgl('d M Y', $o['deadline_date']) . ($late ? ' · terlambat' : '') : '—' ?></td>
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
