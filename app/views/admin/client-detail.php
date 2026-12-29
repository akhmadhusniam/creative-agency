<?php
// app/views/admin/client-detail.php — satu klien: data, pesanan, salinan data, hapus data
$activeAdmin  = 'clients';
$pageTitle    = $client['name'];
$pageKicker   = 'Klien';
$pageSubtitle = $client['email'];
$pageActions  = '<a href="' . APP_URL . '/admin/clients" class="btn btn-ghost">← Semua klien</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>
.data-text{font-size:.9rem;color:var(--muted);max-width:68ch}
.data-text + .data-text,.data-text + .btn,.data-list + .data-text{margin-top:.8rem}
.data-list{margin:.8rem 0 0 1.2rem;font-size:.9rem;color:var(--muted);max-width:68ch}
.data-list li{margin-bottom:.35rem}
.erase{margin-top:1.25rem;max-width:460px}
.erase .btn{margin-top:.9rem}
</style>

<div class="card">
  <div class="card-head"><h2>Profil</h2></div>
  <div class="info-grid">
    <div class="info-item"><strong>Email</strong><?= e($client['email']) ?></div>
    <div class="info-item"><strong>Nomor HP</strong><?= e($client['phone'] ?: '—') ?></div>
    <div class="info-item"><strong>Terdaftar</strong><?= tgl('d M Y', $client['created_at']) ?></div>
    <div class="info-item"><strong>Pesan masuk</strong><?= count($messages) ?></div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Pesanan</h2><span class="num"><?= count($orders) ?> pesanan</span></div>
  <?php if (!$orders): ?>
    <div class="empty"><h3>Belum ada pesanan</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kode</th><th>Status</th><th>Layanan</th><th>Total</th><th>Pembayaran</th><th>Tanggal</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/admin/orders/<?= (int) $o['id'] ?>/edit"><b><?= e($o['order_code']) ?></b></a></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(ORDER_STATUS_LABELS[$o['status']] ?? $o['status']) ?></span></td>
              <td><?= e($o['service_name']) ?></td>
              <td><?= formatRupiah((float) $o['total']) ?></td>
              <td><?= e(PAYMENT_STATUS_LABELS[$o['payment_status'] ?? ''] ?? '—') ?></td>
              <td class="num"><?= tgl('d M Y', $o['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Salinan data</h2></div>
  <p class="data-text">Satu file JSON berisi profil, pesanan, komentar, pesan, ulasan, notifikasi, dan catatan aktivitas klien ini. File desain dan bahan hanya tercantum namanya. Kirim hanya ke <?= e($client['email']) ?>.</p>
  <a href="<?= APP_URL ?>/admin/clients/<?= (int) $client['id'] ?>/export" class="btn">Unduh salinan data</a>
</div>

<div class="card">
  <div class="card-head"><h2>Hapus data klien</h2></div>
  <?php if ($activeOrders): ?>
    <p class="data-text">Klien ini masih punya <?= $activeOrders ?> pesanan berjalan. Data baru bisa dihapus setelah pesanannya selesai atau dibatalkan.</p>
  <?php else: ?>
    <p class="data-text">Lakukan hanya bila permintaannya datang dari email yang terdaftar. Penghapusan tidak bisa dibatalkan.</p>
    <ul class="data-list">
      <li>Dihapus: nama, email, nomor HP, foto, brief, semua file pesanan (termasuk hasil desain), komentar, pesan masuk, ulasan, dan notifikasi.</li>
      <li>Disimpan untuk pembukuan: kode pesanan, layanan, dan nominal. Pembayaran yang sudah lunas juga disimpan bersama bukti transfernya.</li>
      <li>Klien tidak bisa masuk lagi. Salinan di cadangan server ikut hilang saat cadangan itu terhapus.</li>
    </ul>
    <?php if ($refundDue): ?>
      <p class="data-text"><b><?= e(implode(', ', array_column($refundDue, 'order_code'))) ?> dibatalkan setelah lunas dan belum ada catatan pengembalian dana.</b> Selesaikan dulu dengan finance, karena kontak klien akan hilang.</p>
    <?php endif; ?>
    <form method="POST" action="<?= APP_URL ?>/admin/clients/<?= (int) $client['id'] ?>/erase" class="erase" onsubmit="return confirm('Hapus data klien ini secara permanen?')">
      <?= csrfField() ?>
      <div class="field">
        <label for="confirm_email">Ketik email klien untuk konfirmasi</label>
        <input type="email" id="confirm_email" name="confirm_email" required autocomplete="off" aria-describedby="confirm-hint">
        <span class="hint" id="confirm-hint"><?= e($client['email']) ?></span>
      </div>
      <button type="submit" class="btn btn-danger">Hapus data klien</button>
    </form>
  <?php endif; ?>
</div>

</div></main>
</body>
</html>
