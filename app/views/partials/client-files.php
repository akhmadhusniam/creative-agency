<?php
// partials/client-files.php — bahan kerja kiriman klien (logo, foto, teks, referensi)
// Variabel: $order (butuh id), $clientFiles (order_files($id, true)), $canSend (bool, klien selama pesanan berjalan)
$canSend ??= false;
?>
<div class="card" id="bahan">
  <div class="card-head"><h2><?= Session::userRole() === 'client' ? 'Bahan dari Anda' : 'Bahan dari klien' ?></h2><span class="num"><?= count($clientFiles) ?> file</span></div>
  <?php
    // Closure: $files/$emptyText/$canDelete milik kartu "File hasil" tidak ikut tertimpa.
    (static function (array $files, string $emptyText): void {
        require VIEW_PATH . '/partials/order-files.php';
    })($clientFiles, $canSend ? 'Belum ada file. Kirim logo, foto, teks, atau referensi yang dibutuhkan untuk pesanan ini.' : 'Klien belum mengirim bahan.');
  ?>
  <?php if ($canSend): ?>
    <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/files" enctype="multipart/form-data" class="proof-form">
      <?= csrfField() ?>
      <label for="client-file">Kirim bahan</label>
      <div class="pay-actions">
        <input type="file" id="client-file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf,application/zip,.zip,video/mp4" required>
        <button type="submit" class="btn btn-primary">Kirim file</button>
      </div>
      <p>JPG, PNG, WEBP, PDF, ZIP, atau MP4, maks. <?= DELIVERABLE_MAX_MB ?> MB per file. Banyak file atau format lain (Word, AI, PSD) kirim dalam satu ZIP.</p>
    </form>
  <?php endif; ?>
</div>
