<?php
// app/views/admin/clients.php — daftar klien
$activeAdmin  = 'clients';
$pageTitle    = $title;
$pageSubtitle = 'Akun klien beserta pesanannya. Buka satu klien untuk menyalin atau menghapus datanya.';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>.who small{display:block;color:var(--muted);font-size:.78rem}</style>
<form class="filter-bar" method="GET">
  <div class="filter-group">
    <label for="q">Cari klien</label>
    <input type="search" id="q" name="q" maxlength="150" placeholder="Nama, email, HP" value="<?= e($search) ?>">
  </div>
  <button type="submit" class="btn btn-primary">Cari</button>
</form>

<div class="card">
  <div class="card-head"><h2>Daftar klien</h2><span class="num"><?= count($clients) === 200 ? '200 terbaru' : count($clients) . ' klien' ?></span></div>
  <?php if (!$clients): ?>
    <div class="empty"><h3><?= $search !== '' ? 'Tidak ada klien yang cocok' : 'Belum ada klien' ?></h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Klien</th><th>Nomor HP</th><th>Pesanan</th><th>Pesanan terakhir</th><th>Terdaftar</th></tr></thead>
        <tbody>
          <?php foreach ($clients as $c): ?>
            <tr>
              <td class="who"><a href="<?= APP_URL ?>/admin/clients/<?= (int) $c['id'] ?>"><b><?= e($c['name']) ?></b><small><?= e($c['email']) ?></small></a></td>
              <td><?= e($c['phone'] ?: '—') ?></td>
              <td><?= (int) $c['order_count'] ?: '—' ?></td>
              <td class="num"><?= $c['last_order'] ? tgl('d M Y', $c['last_order']) : '—' ?></td>
              <td class="num"><?= tgl('d M Y', $c['created_at']) ?></td>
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
