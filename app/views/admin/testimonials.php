<?php
// app/views/admin/testimonials.php — ulasan klien: tampilkan di beranda atau sembunyikan
$activeAdmin  = 'testimonials';
$pageSubtitle = 'Ulasan dari klien setelah pesanan selesai. Hanya yang diizinkan klien bisa ditampilkan di beranda.';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>
.testi-text{max-width:46ch;white-space:pre-wrap;overflow-wrap:anywhere;font-size:.88rem;line-height:1.6}
.stars{color:#B7791F;letter-spacing:.05em;white-space:nowrap}
</style>
<div class="card">
  <div class="card-head"><h2>Daftar testimoni <span class="num">(<?= count($testimonials) ?>)</span></h2></div>
  <?php if (!$testimonials): ?>
    <div class="empty">
      <div class="ic">❝</div>
      <h3>Belum ada testimoni</h3>
      <p>Klien bisa memberi ulasan dari halaman pesanan setelah pesanan selesai.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Klien</th><th>Ulasan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($testimonials as $t): ?>
            <tr>
              <td>
                <b><?= e($t['client_name']) ?></b>
                <?php if (!empty($t['client_title'])): ?><br><small><?= e($t['client_title']) ?></small><?php endif; ?>
                <?php if (!empty($t['order_code'])): ?><br><a class="num" href="<?= APP_URL ?>/admin/orders/<?= (int) $t['order_id'] ?>/edit"><?= e($t['order_code']) ?></a><?php endif; ?>
                <br><small class="num"><?= date('d M Y', strtotime($t['created_at'])) ?></small>
              </td>
              <td>
                <div class="stars" aria-label="Rating <?= (int) $t['rating'] ?> dari 5"><?= str_repeat('★', (int) $t['rating']) . str_repeat('☆', 5 - (int) $t['rating']) ?></div>
                <div class="testi-text"><?= e($t['content']) ?></div>
              </td>
              <td>
                <?= !empty($t['is_featured']) ? '<span class="badge badge-live">Tampil</span>' : '<span class="badge badge-draft">Tersembunyi</span>' ?>
                <?php if (!empty($t['is_sample'])): ?><span class="badge badge-sample">Contoh</span><?php endif; ?>
                <?php if (empty($t['consent_public'])): ?><span class="badge badge-cancelled">Tanpa izin publik</span><?php endif; ?>
              </td>
              <td>
                <div class="actions">
                  <?php if (!empty($t['is_featured']) || !empty($t['consent_public'])): ?>
                    <form method="post" action="<?= APP_URL ?>/admin/testimonials/<?= (int) $t['id'] ?>/toggle" style="display:inline">
                      <?= csrfField() ?>
                      <button type="submit" class="btn btn-sm btn-ghost"><?= !empty($t['is_featured']) ? 'Sembunyikan' : 'Tampilkan' ?></button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= APP_URL ?>/admin/testimonials/<?= (int) $t['id'] ?>/delete" style="display:inline"
                        onsubmit="return confirm('Hapus testimoni ini? Tindakan ini tidak bisa dibatalkan.');">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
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
