<?php
// app/views/admin/services.php — daftar paket layanan
$activeAdmin  = 'services';
$pageTitle    = $title;
$pageSubtitle = 'Paket layanan yang tampil di halaman publik.';
$pageActions  = '<a href="' . APP_URL . '/admin/services/create" class="btn btn-accent">+ Tambah Layanan</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<div class="card">
  <div class="card-head"><h2>Daftar layanan</h2><span class="num"><?= count($services ?? []) ?> paket</span></div>
  <?php if (empty($services)): ?>
    <div class="empty"><div class="ic">// kosong</div><h3>Tidak ada layanan</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Pesanan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($services as $s): ?>
            <tr>
              <td><b><?= e($s['name']) ?></b><br><small>/services/<?= e($s['slug']) ?></small></td>
              <td><?= e($s['category_name'] ?? '-') ?></td>
              <td><?= $s['price_type'] === 'custom' ? 'Sesuai brief' : ($s['price_type'] === 'starting_from' ? 'Mulai ' : '') . formatRupiah((float) $s['price']) ?></td>
              <td><span class="badge <?= $s['is_active'] ? 'badge-live' : 'badge-draft' ?>"><?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td class="num"><?= (int) $s['order_count'] ?></td>
              <td>
                <div class="actions">
                  <a href="<?= APP_URL ?>/admin/services/<?= (int) $s['id'] ?>/edit" class="btn btn-sm btn-ghost" aria-label="Edit <?= e($s['name']) ?>">Edit</a>
                  <form method="POST" action="<?= APP_URL ?>/admin/services/<?= (int) $s['id'] ?>/toggle" data-async>
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-ghost" aria-label="<?= $s['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($s['name']) ?>"><?= $s['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                </div>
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
