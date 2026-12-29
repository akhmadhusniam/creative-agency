<?php
// app/views/admin/message-detail.php — detail satu pesan
$activeAdmin  = 'messages';
$pageTitle    = $message['name'];
$pageKicker   = 'Pesan masuk';
$pageSubtitle = 'Diterima ' . tgl('d M Y, H:i', $message['created_at']);
$pageActions  = '<a href="' . APP_URL . '/admin/messages" class="btn">← Pesan Masuk</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>.tag{display:inline-flex;align-items:center;padding:.2rem .55rem;border-radius:6px;font-family:var(--fm);font-size:.76rem;font-weight:500;background:var(--cream-2);color:var(--muted);border:1px solid var(--line)}.tag-Klien{background:#EEFBF3;color:#14532D;border-color:#B5E8CB}.tag-Kerja{background:#EAF2FF;color:#1E3F7A;border-color:#B9D0F5}.tag-Karir{background:#FFF6E5;color:#7A4B0B;border-color:#EBCF9A}.msg-card{max-width:820px}.msg-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem}.msg-head .num{font-size:.72rem}.body-text{font-size:.95rem;line-height:1.75;white-space:pre-wrap;margin-bottom:1.5rem;padding:1.25rem;background:var(--cream-2);border-radius:12px}.msg-card .actions{gap:.6rem}.msg-delete{margin-left:auto}@media(max-width:900px){.msg-delete{flex-basis:100%;margin:.9rem 0 0;padding-top:1.25rem;border-top:1px solid var(--line)}}.btn-wa{background:#25D366;border-color:#25D366;color:var(--ink)}.btn-wa:hover{background:#4ADE80;border-color:#4ADE80;color:var(--ink)}</style>
<div class="card msg-card">
    <div class="msg-head">
      <span class="num">Detail pengirim</span>
      <?php $type = $message['inquiry_type'] ?? 'Klien Baru'; $tagClass = explode(' ', $type)[0]; ?>
      <span class="tag tag-<?= e($tagClass) ?>"><?= e(ucfirst($type)) ?></span>
    </div>

    <div class="info-grid">
      <div class="info-item"><strong>Email</strong><?= e($message['email']) ?></div>
      <div class="info-item"><strong>No. WhatsApp</strong><?= e($message['phone'] ?? '—') ?></div>
      <?php if (!empty($message['subject'])): ?>
        <div class="info-item"><strong>Jenis Layanan</strong><?= e($message['subject']) ?></div>
      <?php endif; ?>
      <?php if (!empty($message['budget'])): ?>
        <div class="info-item"><strong>Estimasi Budget</strong><?= e($message['budget']) ?></div>
      <?php endif; ?>
      <?php if (!empty($message['company'])): ?>
        <div class="info-item"><strong>Perusahaan</strong><?= e($message['company']) ?></div>
      <?php endif; ?>
    </div>

    <div class="body-text"><?= e($message['body']) ?></div>

    <div class="actions">
      <?php if (RolePermission::can('create_orders')): ?>
        <a href="<?= APP_URL ?>/admin/orders/create?message=<?= (int) $message['id'] ?>" class="btn btn-accent">Buat pesanan</a>
      <?php endif; ?>
      <?php if (!empty($message['phone'])): ?>
        <a href="https://wa.me/<?= e(wa_number($message['phone'])) ?>" class="btn btn-wa" target="_blank" rel="noopener">💬 Balas via WhatsApp</a>
      <?php endif; ?>
      <a href="mailto:<?= e($message['email']) ?>" class="btn btn-primary">✉ Balas via Email</a>
      <form method="POST" action="<?= APP_URL ?>/admin/messages/<?= (int) $message['id'] ?>/delete" class="msg-delete" onsubmit="return confirm('Hapus pesan ini secara permanen?')">
        <?= csrfField() ?>
        <button type="submit" class="btn btn-danger">Hapus pesan</button>
      </form>
    </div>
  </div>
</div></main>

</body>
</html>
