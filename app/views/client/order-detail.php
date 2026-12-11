<?php
// app/views/client/order-detail.php — detail pesanan, progres, dan tagihan untuk klien
$activeAdmin  = 'orders';
$pageTitle    = 'Pesanan ' . $order['order_code'];
$pageKicker   = 'Dashboard klien';
$pageSubtitle = ORDER_STATUS_LABELS[$order['status']] ?? $order['status'];
$pageActions  = '<a href="' . APP_URL . '/dashboard/orders" class="btn btn-ghost">← Semua pesanan</a>';
require VIEW_PATH . '/client/_shell.php';

$status = $order['status'];
$isPaid = ($order['payment_status'] ?? '') === 'paid';
// Revisi dihitung sebagai tahap "Dikerjakan" — pesanan kembali ke desainer.
$steps = ['pending' => 'Pembayaran', 'confirmed' => 'Dikonfirmasi', 'in_progress' => 'Dikerjakan', 'client_review' => 'Tinjau hasil', 'completed' => 'Selesai'];
$reached = array_search($status === 'revision' ? 'in_progress' : $status, array_keys($steps), true);

$info = [
    'Layanan'    => $order['service_name'],
    'Total'      => formatRupiah((float) $order['total']),
    'Pembayaran' => $order['payment_status'] ? (PAYMENT_STATUS_LABELS[$order['payment_status']] ?? $order['payment_status']) : '—',
    'Deadline'   => !empty($order['deadline_date']) ? date('d M Y', strtotime($order['deadline_date'])) : '—',
    'Revisi'     => (int) $order['revision_count'] . ' dari ' . (int) $order['max_revisions'],
    'Dipesan'    => date('d M Y', strtotime($order['created_at'])),
];
$waText = "Halo, saya ingin konfirmasi pembayaran pesanan {$order['order_code']} sebesar " . formatRupiah((float) $order['total']) . '.';
?>
<style>
.info{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem 1.5rem}
.info dt{font-size:.72rem;color:var(--muted);margin-bottom:.15rem}
.info dd{font-weight:600;font-size:.9rem;overflow-wrap:anywhere}
.brief{white-space:pre-wrap;line-height:1.75;font-size:.9rem;background:var(--cream-2);border:1px solid var(--line);border-radius:8px;padding:1rem 1.1rem}
.steps{display:grid;grid-template-columns:repeat(5,1fr);gap:.5rem;list-style:none;counter-reset:s}
.steps li{counter-increment:s;padding-top:.7rem;border-top:3px solid var(--line);font-size:.85rem;color:var(--muted)}
.steps li::before{content:counter(s,decimal-leading-zero) ' ';font-family:var(--fm);font-size:.7rem}
.steps li.done{border-color:var(--accent);color:inherit;font-weight:600}
.pay-actions{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center}
.proof-form{margin-top:1.2rem;padding-top:1.2rem;border-top:1px solid var(--line);display:grid;gap:.6rem}
.proof-form label{font-weight:600}
.proof-form p{font-size:.85rem;color:var(--muted)}
.review-actions{margin-top:1.2rem;padding-top:1.2rem;border-top:1px solid var(--line);display:grid;gap:1rem}
.review-actions p{font-size:.85rem;color:var(--muted)}
.revision-form{display:grid;gap:.5rem}
.revision-form label{font-weight:600}
.revision-form label span{font-weight:400;color:var(--muted)}
.revision-form textarea{width:100%;font:inherit;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px}
.revision-form .btn{justify-self:start}
@media(max-width:560px){.steps{grid-template-columns:1fr 1fr}}
</style>

<div class="card">
  <div class="card-head"><h2>Progres</h2></div>
  <?php if ($status === 'cancelled'): ?>
    <p>Pesanan ini dibatalkan. Hubungi kami bila ada pertanyaan.</p>
  <?php else: ?>
    <ol class="steps">
      <?php foreach (array_values($steps) as $i => $label): ?>
        <li class="<?= $i <= $reached ? 'done' : '' ?>"<?= $i === $reached ? ' aria-current="step"' : '' ?>><?= e($label) ?></li>
      <?php endforeach; ?>
    </ol>
    <?php if ($status === 'revision'): ?><p style="margin-top:.8rem;font-size:.85rem">Sedang direvisi oleh desainer.</p><?php endif; ?>
    <?php if ($status === 'client_review'): ?><p style="margin-top:.8rem;font-size:.85rem"><a href="#tinjau">Hasil sudah siap — tinjau dan beri persetujuan di bawah.</a></p><?php endif; ?>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><h2>Informasi</h2></div>
  <dl class="info">
    <?php foreach ($info as $label => $value): ?>
      <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
    <?php endforeach; ?>
  </dl>
</div>

<div class="card">
  <div class="card-head"><h2>Brief</h2></div>
  <div class="brief"><?= !empty($order['brief']) ? e($order['brief']) : '—' ?></div>
</div>

<?php if (in_array($status, CLIENT_FILE_STATUSES, true)): $revisionsLeft = (int) $order['max_revisions'] - (int) $order['revision_count']; ?>
<div class="card"<?= $status === 'client_review' ? ' id="tinjau"' : '' ?>>
  <div class="card-head"><h2><?= $status === 'client_review' ? 'Tinjau hasil' : 'File hasil' ?></h2><span class="num"><?= count($files) ?> file</span></div>
  <?php $emptyText = 'File hasil sedang disiapkan tim kami.'; require VIEW_PATH . '/partials/order-files.php'; ?>
  <?php if ($status === 'client_review'): ?>
    <div class="review-actions">
      <p>Unduh dan periksa hasilnya. Setujui bila sudah sesuai brief, atau minta revisi dengan catatan yang jelas.</p>
      <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/review" onsubmit="return confirm('Setujui hasil dan selesaikan pesanan?')">
        <?= csrfField() ?><input type="hidden" name="action" value="approve">
        <button type="submit" class="btn btn-accent">Setujui hasil</button>
      </form>
      <?php if ($revisionsLeft > 0): ?>
        <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/review" class="revision-form">
          <?= csrfField() ?><input type="hidden" name="action" value="revision">
          <label for="note">Minta revisi <span>(sisa <?= $revisionsLeft ?> dari <?= (int) $order['max_revisions'] ?>)</span></label>
          <textarea id="note" name="note" rows="4" minlength="10" maxlength="2000" required placeholder="Contoh: warna logo lebih gelap, ganti font judul, perbesar teks di halaman 2."></textarea>
          <button type="submit" class="btn btn-ghost">Kirim permintaan revisi</button>
        </form>
      <?php else: ?>
        <p>Jatah revisi sudah habis. Untuk revisi tambahan, <a href="<?= e(site_wa_url('Halo, saya ingin revisi tambahan untuk pesanan ' . $order['order_code'] . '.')) ?>" target="_blank" rel="noopener">hubungi kami via WhatsApp</a>.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require VIEW_PATH . '/partials/order-comments.php'; ?>

<?php if (!empty($order['payment_id'])): ?>
<div class="card">
  <div class="card-head"><h2><?= $isPaid ? 'Invoice' : 'Tagihan' ?></h2></div>
  <div class="pay-actions">
    <a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/invoice" class="btn btn-primary" target="_blank" rel="noopener"><?= $isPaid ? 'Lihat invoice' : 'Lihat tagihan' ?></a>
    <?php if (!empty($order['proof_path'])): ?>
      <a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/proof" class="btn btn-ghost" target="_blank" rel="noopener">Lihat bukti transfer</a>
    <?php endif; ?>
  </div>
  <?php if (($order['payment_status'] ?? '') === 'pending' && $status !== 'cancelled'): ?>
    <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/proof" enctype="multipart/form-data" class="proof-form">
      <?= csrfField() ?>
      <label for="proof"><?= empty($order['proof_path']) ? 'Unggah bukti transfer' : 'Ganti bukti transfer' ?></label>
      <?php if (!empty($order['proof_uploaded_at'])): ?>
        <p>Bukti diunggah <?= date('d M Y H:i', strtotime($order['proof_uploaded_at'])) ?>, menunggu konfirmasi finance.</p>
      <?php endif; ?>
      <div class="pay-actions">
        <input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required>
        <button type="submit" class="btn btn-accent">Kirim bukti</button>
      </div>
      <p>JPG, PNG, WEBP, atau PDF, maks. <?= MAX_UPLOAD_MB ?> MB. Pesanan mulai dikerjakan setelah finance mengonfirmasi pembayaran.
        Kendala? <a href="<?= e(site_wa_url($waText)) ?>" target="_blank" rel="noopener">Hubungi kami via WhatsApp</a>.</p>
    </form>
  <?php endif; ?>
</div>
<?php endif; ?>

</div></main>
</body>
</html>
