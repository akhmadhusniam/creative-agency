<?php
// app/views/client/dashboard.php — ringkasan proyek klien
$orders = $orders ?? [];
$firstName = explode(' ', trim((string) Session::get('user_name')))[0] ?: 'Anda';
$activeAdmin  = 'dashboard';
$pageTitle    = 'Halo, ' . $firstName;
$pageKicker   = 'Dashboard klien';
$pageSubtitle = 'Pantau status proyek Anda bersama BTMD di satu tempat.';
$pageActions  = '<a href="' . APP_URL . '/services" class="btn btn-primary">+ Pesan Layanan</a>';
require VIEW_PATH . '/client/_shell.php';

$statusCounts = ['in_progress' => 0, 'completed' => 0, 'pending' => 0];
foreach ($orders as $o) {
    if (isset($statusCounts[$o['status']])) $statusCounts[$o['status']]++;
}
?>

<div class="stats">
  <a class="stat is-dark" href="<?= APP_URL ?>/dashboard/orders"><b><?= count($orders) ?></b><span>Total pesanan</span></a>
  <div class="stat"><b><?= $statusCounts['in_progress'] ?></b><span>Sedang dikerjakan</span></div>
  <div class="stat"><b><?= $statusCounts['completed'] ?></b><span>Selesai</span></div>
  <div class="stat"><b><?= $statusCounts['pending'] ?></b><span>Menunggu konfirmasi</span></div>
</div>

<div class="card">
  <div class="card-head"><h2>Pesanan terbaru</h2><a href="<?= APP_URL ?>/dashboard/orders" class="btn btn-sm">Semua pesanan →</a></div>
  <?php if (empty($orders)): ?>
    <div class="empty">
      <div class="ic">// belum ada proyek</div>
      <h3>Mulai proyek pertama Anda</h3>
      <p>Pilih paket desain atau web development yang sesuai kebutuhan.</p>
      <a href="<?= APP_URL ?>/services" class="btn btn-accent">Lihat Layanan</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Layanan</th><th>Total</th><th>Status</th><th>Tanggal</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($orders, 0, 5) as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $o['id'] ?>"><b><?= e($o['order_code']) ?></b></a></td>
              <td><?= e($o['service_name'] ?? '-') ?></td>
              <td><?= formatRupiah((float) $o['total']) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td class="num"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Akses cepat</h2></div>
  <div class="quick">
    <a href="<?= APP_URL ?>/services"><span class="num">01</span>Pesan layanan baru<i>→</i></a>
    <a href="<?= APP_URL ?>/portfolio"><span class="num">02</span>Lihat portfolio<i>→</i></a>
    <a href="<?= e(site_wa_url('Halo BTMD, saya ingin menanyakan proyek saya.')) ?>" target="_blank" rel="noopener"><span class="num">03</span>Chat via WhatsApp<i>↗</i></a>
    <a href="<?= APP_URL ?>/dashboard/profile"><span class="num">04</span>Edit profil<i>→</i></a>
  </div>
</div>
<style>.quick{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));border:1px solid var(--line);border-radius:12px;overflow:hidden}.quick a{display:flex;align-items:center;gap:.85rem;padding:1.1rem 1.15rem;border-left:1px solid var(--line);margin-left:-1px;font-weight:600;font-size:.88rem;transition:background .15s}.quick a i{margin-left:auto;font-style:normal;color:var(--muted);transition:transform .2s,color .2s}.quick a:hover{background:var(--ink);color:#fff}.quick a:hover .num{color:var(--accent)}.quick a:hover i{color:var(--accent);transform:translateX(3px)}</style>

</div></main>
</body>
</html>
