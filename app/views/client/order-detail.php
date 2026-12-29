<?php
// app/views/client/order-detail.php — detail pesanan, progres, dan tagihan untuk klien
$activeAdmin  = 'orders';
$pageTitle    = 'Pesanan ' . $order['order_code'];
$pageKicker   = 'Dashboard klien';
$pageSubtitle = ORDER_STATUS_LABELS[$order['status']] ?? $order['status'];
$pageActions  = '<a href="' . APP_URL . '/dashboard/orders" class="btn btn-ghost">← Semua pesanan</a>';
require VIEW_PATH . '/client/_shell.php';

$status = $order['status'];
$isPaid = in_array($order['payment_status'], ['paid', 'refunded'], true);
// Revisi dihitung sebagai tahap "Dikerjakan" — pesanan kembali ke desainer.
$steps = ['pending' => 'Pembayaran', 'confirmed' => 'Dikonfirmasi', 'in_progress' => 'Dikerjakan', 'client_review' => 'Tinjau hasil', 'completed' => 'Selesai'];
$reached = array_search($status === 'revision' ? 'in_progress' : $status, array_keys($steps), true);

$info = [
    'Layanan'    => $order['service_name'],
    'Total'      => formatRupiah((float) $order['total']),
    'Pembayaran' => $order['payment_status'] ? (PAYMENT_STATUS_LABELS[$order['payment_status']] ?? $order['payment_status']) : '—',
    'Deadline'   => !empty($order['deadline_date']) ? tgl('d M Y', $order['deadline_date']) : '—',
    'Revisi'     => (int) $order['revision_count'] . ' dari ' . (int) $order['max_revisions'],
    'Dipesan'    => tgl('d M Y', $order['created_at']),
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
.steps li::before{content:counter(s,decimal-leading-zero) ' ';font-family:var(--fm);font-size:.76rem}
.steps li.done{border-color:var(--accent);color:inherit;font-weight:600}
.next-step{display:flex;align-items:center;justify-content:space-between;gap:.8rem 1.5rem;flex-wrap:wrap;margin-top:1.1rem;font-size:.9rem}
#tinjau,#tagihan{scroll-margin-top:72px}
.pay-actions{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center}
.pay-to{margin-top:1.2rem;display:grid;gap:.6rem}
.pay-to p{font-size:.85rem;color:var(--muted)} .pay-to p a,.proof-form p a,.review-actions p a{text-decoration:underline;text-underline-offset:3px}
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
.testi-form{display:grid;gap:.5rem}
.testi-form>label{font-weight:600}
.testi-form textarea,.testi-form input:not([type]){width:100%;font:inherit;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px}
.testi-form .inline{display:flex;gap:.5rem;align-items:center;font-weight:400;font-size:.88rem}
.testi-form .btn{justify-self:start;margin-top:.3rem}
/* Bintang dari kanan ke kiri supaya ~ bisa mewarnai bintang di "kiri" yang terpilih/dihover */
.rating{border:0;display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:.15rem;margin-bottom:.4rem}
.rating legend{font-weight:600;margin-bottom:.3rem;float:left;width:100%}
.rating input{position:absolute;opacity:0;width:1px;height:1px}
.rating label{font-size:1.9rem;line-height:1;color:var(--line);cursor:pointer}
.rating input:checked~label,.rating label:hover,.rating label:hover~label{color:#B7791F}
.rating input:focus-visible+label{outline:3px solid var(--accent);outline-offset:2px;border-radius:4px}
.stars-lg{font-size:1.4rem;color:#A16207;margin-bottom:.5rem}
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
    <?php if ($status === 'pending' && $order['payment_status'] === 'pending' && !empty($order['proof_path'])): ?>
      <p style="margin-top:.8rem;font-size:.85rem">Bukti transfer sudah kami terima dan sedang dicek finance.</p>
    <?php elseif ($status === 'pending' && in_array($order['payment_status'], ['pending', 'failed'], true)): ?>
      <div class="next-step"><p><?= $order['payment_status'] === 'failed' ? 'Pembayaran belum bisa kami konfirmasi. Unggah ulang bukti transfernya.' : 'Pengerjaan dimulai setelah pembayaran dikonfirmasi.' ?></p><a href="#tagihan" class="btn btn-primary">Bayar <?= formatRupiah((float) $order['payment_amount']) ?> ↓</a></div>
    <?php endif; ?>
    <?php if ($status === 'revision'): ?><p style="margin-top:.8rem;font-size:.85rem">Sedang direvisi oleh desainer.</p><?php endif; ?>
    <?php if ($status === 'client_review'): ?><div class="next-step"><p>Hasil sudah siap. Periksa, lalu setujui atau minta revisi.</p><a href="#tinjau" class="btn btn-primary">Tinjau hasil ↓</a></div><?php endif; ?>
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

<?php $canSend = OrderState::nextStates($status) !== []; if ($canSend || $clientFiles) { require VIEW_PATH . '/partials/client-files.php'; } ?>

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

<?php if ($status === 'completed'): ?>
<div class="card" id="ulasan">
  <div class="card-head"><h2>Ulasan Anda</h2></div>
  <?php if ($testimonial): ?>
    <p class="stars-lg" aria-label="Rating <?= (int) $testimonial['rating'] ?> dari 5"><?= str_repeat('★', (int) $testimonial['rating']) . str_repeat('☆', 5 - (int) $testimonial['rating']) ?></p>
    <div class="brief"><?= e($testimonial['content']) ?></div>
    <p class="meta" style="margin-top:.6rem">Terima kasih! <?= $testimonial['consent_public'] ? 'Ulasan ini mungkin kami tampilkan di website setelah ditinjau.' : 'Ulasan ini hanya untuk tim kami dan tidak ditampilkan publik.' ?></p>
  <?php else: ?>
    <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/testimonial" class="testi-form">
      <?= csrfField() ?>
      <fieldset class="rating">
        <legend>Seberapa puas Anda dengan hasilnya?</legend>
        <?php for ($r = 5; $r >= 1; $r--): ?>
          <input type="radio" id="rating-<?= $r ?>" name="rating" value="<?= $r ?>" required>
          <label for="rating-<?= $r ?>" title="<?= $r ?> dari 5"><span class="sr-only"><?= $r ?> bintang</span>★</label>
        <?php endfor; ?>
      </fieldset>
      <label for="t-content">Ulasan</label>
      <textarea id="t-content" name="content" rows="4" minlength="20" maxlength="1000" required placeholder="Ceritakan pengalaman Anda bekerja dengan kami."></textarea>
      <label for="t-title">Jabatan / perusahaan <span class="meta">(opsional)</span></label>
      <input id="t-title" name="client_title" maxlength="100" placeholder="Contoh: Owner, Kopi Senja">
      <label class="inline"><input type="checkbox" name="consent_public" value="1" checked> Boleh ditampilkan di website BTMD beserta nama saya</label>
      <button type="submit" class="btn btn-accent">Kirim ulasan</button>
    </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require VIEW_PATH . '/partials/order-comments.php'; ?>

<?php if (!empty($order['payment_id'])): ?>
<div class="card" id="tagihan">
  <div class="card-head"><h2><?= $isPaid ? 'Invoice' : 'Tagihan' ?></h2></div>
  <div class="pay-actions">
    <a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/invoice" class="btn btn-primary" target="_blank" rel="noopener"><?= $isPaid ? 'Lihat invoice' : 'Lihat tagihan' ?></a>
    <?php if (!empty($order['proof_path'])): ?>
      <a href="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/proof" class="btn btn-ghost" target="_blank" rel="noopener">Lihat bukti transfer</a>
    <?php endif; ?>
  </div>
  <?php if ($order['payment_status'] === 'refunded'): ?>
    <div class="pay-to">
      <b>Dana dikembalikan: <?= formatRupiah((float) $order['refund_amount']) ?></b>
      <p>Ditransfer <?= tgl('d M Y', $order['refund_date']) ?>.<?php if ($order['refund_note']): ?> <?= e($order['refund_note']) ?><?php endif; ?></p>
    </div>
  <?php elseif ($isPaid && $status === 'cancelled'): ?>
    <div class="pay-to"><p>Pengembalian dana sedang diproses sesuai <a href="<?= APP_URL ?>/terms" target="_blank" rel="noopener">Syarat Layanan</a>.</p></div>
  <?php endif; ?>
  <?php if (in_array($order['payment_status'], ['pending', 'failed'], true) && $status !== 'cancelled'): ?>
    <div class="pay-to">
      <p>Dengan membayar, Anda menyetujui <a href="<?= APP_URL ?>/terms" target="_blank" rel="noopener">Syarat Layanan</a> kami, termasuk aturan revisi dan pengembalian dana.</p>
      <b>Transfer <?= formatRupiah((float) $order['payment_amount']) ?> ke:</b>
      <?php if (site_setting('payment_info') !== ''): ?>
        <div class="brief"><?= e(site_setting('payment_info')) ?></div>
        <p>Tulis <?= e($order['order_code']) ?> di berita transfer, lalu unggah buktinya di bawah.</p>
      <?php else: ?>
        <p>Minta nomor rekening resmi lewat <a href="<?= e(site_wa_url("Halo, saya ingin membayar pesanan {$order['order_code']}. Mohon info nomor rekeningnya.")) ?>" target="_blank" rel="noopener">WhatsApp kami</a>, lalu unggah bukti transfernya di bawah.</p>
      <?php endif; ?>
    </div>
    <form method="POST" action="<?= APP_URL ?>/dashboard/orders/<?= (int) $order['id'] ?>/proof" enctype="multipart/form-data" class="proof-form">
      <?= csrfField() ?>
      <label for="proof"><?= empty($order['proof_path']) ? 'Unggah bukti transfer' : 'Ganti bukti transfer' ?></label>
      <?php if ($order['payment_status'] === 'failed'): ?>
        <p role="alert">Pembayaran belum bisa kami konfirmasi. Periksa nominal dan rekening tujuannya, lalu unggah ulang bukti transfer.</p>
      <?php elseif (!empty($order['proof_uploaded_at'])): ?>
        <p>Bukti diunggah <?= tgl('d M Y H:i', $order['proof_uploaded_at']) ?>, menunggu konfirmasi finance.</p>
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
