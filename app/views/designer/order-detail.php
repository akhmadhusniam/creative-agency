<?php
// app/views/designer/order-detail.php — detail pesanan + aksi designer
$activeAdmin  = 'dashboard';
$pageTitle    = 'Pesanan ' . $order['order_code'];
$pageSubtitle = ORDER_STATUS_LABELS[$order['status']] ?? $order['status'];
$pageActions  = '<a href="' . APP_URL . '/designer/dashboard" class="btn btn-ghost">← Kembali</a>';
require VIEW_PATH . '/designer/_shell.php';

$info = [
    'Klien'      => $order['client_name'],
    'Kontak'     => $order['client_email'] . (!empty($order['phone']) ? ' · ' . $order['phone'] : ''),
    'Layanan'    => $order['service_name'],
    'Manager'    => $order['manager_name'] ?? '—',
    'Prioritas'  => ORDER_PRIORITY_LABELS[$order['priority']] ?? $order['priority'],
    'Deadline'   => !empty($order['deadline_date']) ? tgl('d M Y', $order['deadline_date']) : '—',
    'Pembayaran' => in_array($order['payment_status'] ?? '', ['paid', 'refunded'], true) ? PAYMENT_STATUS_LABELS[$order['payment_status']] : 'Belum dikonfirmasi',
];
?>
<style>
.info{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem 1.5rem}
.info dt{font-size:.72rem;color:var(--muted);margin-bottom:.15rem}
.info dd{font-weight:600;font-size:.9rem;overflow-wrap:anywhere}
.brief{white-space:pre-wrap;line-height:1.75;font-size:.9rem;background:var(--cream-2);border:1px solid var(--line);border-radius:8px;padding:1rem 1.1rem}
.step-actions{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center}
.step-actions p{font-size:.85rem;color:var(--muted)}
</style>

<div class="card">
  <div class="card-head"><h2>Informasi</h2></div>
  <dl class="info">
    <?php foreach ($info as $label => $value): ?>
      <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
    <?php endforeach; ?>
  </dl>
</div>

<div class="card">
  <div class="card-head"><h2>Brief klien</h2></div>
  <div class="brief"><?= !empty($order['brief']) ? e($order['brief']) : '—' ?></div>
</div>

<?php require VIEW_PATH . '/partials/client-files.php'; ?>

<?php require VIEW_PATH . '/partials/revision-note.php'; ?>

<div class="card">
  <div class="card-head"><h2>File hasil</h2><span class="num"><?= count($files) ?> file</span></div>
  <?php
    $canDelete = $order['status'] === 'in_progress';
    $emptyText = $canDelete ? 'Belum ada file. Unggah hasil sebelum meminta review manager.' : 'Belum ada file hasil.';
    require VIEW_PATH . '/partials/order-files.php';
  ?>
  <?php if ($order['status'] === 'in_progress'): ?>
    <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/files" enctype="multipart/form-data" class="step-actions" style="margin-top:1rem">
      <?= csrfField() ?>
      <input type="file" name="file" required aria-label="File hasil" accept="image/jpeg,image/png,image/webp,application/pdf,application/zip,.zip,video/mp4">
      <button type="submit" class="btn btn-primary">Unggah file</button>
      <p>JPG, PNG, WEBP, PDF, ZIP, atau MP4, maks. <?= DELIVERABLE_MAX_MB ?> MB per file. File kerja (AI, PSD, dll.) kirim dalam ZIP.</p>
    </form>
  <?php endif; ?>
</div>

<?php require VIEW_PATH . '/partials/order-comments.php'; ?>

<div class="card">
  <div class="card-head"><h2>Langkah berikutnya</h2></div>
  <div class="step-actions">
    <?php if (in_array($order['status'], ['confirmed', 'revision'], true)): ?>
      <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/status" data-async>
        <?= csrfField() ?>
        <input type="hidden" name="status" value="in_progress">
        <button type="submit" class="btn btn-primary"><?= $order['status'] === 'revision' ? 'Mulai revisi' : 'Mulai kerjakan' ?></button>
      </form>
    <?php elseif ($order['status'] === 'in_progress'): ?>
      <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/submit" data-async>
        <?= csrfField() ?>
        <button type="submit" class="btn btn-accent">Selesai — minta review manager</button>
      </form>
      <p>Manager akan menyetujui hasil atau meminta revisi.</p>
    <?php elseif ($order['status'] === 'client_review'): ?>
      <p>Hasil lolos review manager dan sedang ditinjau klien. Bila klien minta revisi, catatannya muncul di halaman ini.</p>
    <?php elseif ($order['status'] === 'pending'): ?>
      <p>Menunggu pembayaran dikonfirmasi finance sebelum pesanan bisa dikerjakan.</p>
    <?php else: ?>
      <p>Tidak ada aksi untuk pesanan dengan status ini.</p>
    <?php endif; ?>
  </div>
</div>

</div></main>
</body>
</html>
