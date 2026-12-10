<?php
// app/views/admin/messages.php — pesan dari form kontak
$activeAdmin  = 'messages';
$pageTitle    = $title;
$pageSubtitle = 'Pesan dan brief yang masuk dari form kontak situs.';
$navBadges    = ['messages' => (int) $unreadMessages];
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>.tag{display:inline-flex;align-items:center;padding:.2rem .55rem;border-radius:6px;font-family:var(--fm);font-size:.62rem;font-weight:500;letter-spacing:.04em;text-transform:uppercase;background:var(--cream-2);color:var(--muted);border:1px solid var(--line)}.tag-Klien{background:#EEFBF3;color:#14532D;border-color:#B5E8CB}.tag-Kerja{background:#EAF2FF;color:#1E3F7A;border-color:#B9D0F5}.tag-Karir{background:#FFF6E5;color:#7A4B0B;border-color:#EBCF9A}.msg-list{padding:0;overflow:hidden}.msg-row{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:1rem;padding:1rem 1.5rem;border-bottom:1px solid var(--line);transition:background .12s}.msg-row:last-child{border-bottom:0}.msg-row:hover{background:#FAFCFB}.msg-row.unread{background:#F6FDF9}.msg-dot{width:8px;height:8px;border-radius:50%;background:var(--accent)}.msg-row.read .msg-dot{background:transparent;border:1px solid var(--line)}.msg-top{display:flex;align-items:center;gap:.6rem;margin-bottom:.2rem}.msg-name{font-weight:600;font-size:.9rem}.msg-row.unread .msg-name{font-weight:700}.msg-subject{font-size:.84rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.msg-time{font-family:var(--fm);font-size:.68rem;color:var(--muted)}.empty-state{text-align:center;padding:3rem;color:var(--muted)}</style>
<form class="filter-bar" method="GET">
    <div class="filter-group">
      <label for="type">Jenis Kebutuhan</label>
      <select name="type" id="type">
        <option value="">Semua</option>
        <option value="Klien Baru" <?= ($_GET['type']??'')==='Klien Baru'?'selected':'' ?>>Klien Baru</option>
        <option value="Kerja Sama" <?= ($_GET['type']??'')==='Kerja Sama'?'selected':'' ?>>Kerja Sama</option>
        <option value="Karir" <?= ($_GET['type']??'')==='Karir'?'selected':'' ?>>Karir</option>
        <option value="Lainnya" <?= ($_GET['type']??'')==='Lainnya'?'selected':'' ?>>Lainnya</option>
      </select>
    </div>
    <div class="filter-group">
      <label for="status">Status</label>
      <select name="status" id="status">
        <option value="">Semua</option>
        <option value="unread" <?= ($_GET['status']??'')==='unread'?'selected':'' ?>>Belum Dibaca</option>
        <option value="read" <?= ($_GET['status']??'')==='read'?'selected':'' ?>>Sudah Dibaca</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
  </form>

  <div class="card msg-list">
    <?php foreach ($messages as $m): ?>
      <a href="<?= APP_URL ?>/admin/messages/<?= (int) $m['id'] ?>" class="msg-row <?= $m['is_read'] ? 'read' : 'unread' ?>">
        <span class="msg-dot"></span>
        <div class="msg-main">
          <div class="msg-top">
            <span class="msg-name"><?= e($m['name']) ?></span>
            <?php $type = $m['inquiry_type'] ?? 'Klien Baru'; $tagClass = explode(' ', $type)[0]; ?>
            <span class="tag tag-<?= e($tagClass) ?>"><?= e($type) ?></span>
          </div>
          <div class="msg-subject"><?= e($m['subject'] ?? mb_strimwidth($m['body'], 0, 80, '…')) ?></div>
        </div>
        <span class="msg-time"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></span>
      </a>
    <?php endforeach; ?>
    <?php if (empty($messages)): ?>
      <div class="empty-state">Tidak ada pesan untuk filter ini</div>
    <?php endif; ?>
  </div>
</div></main>

</body>
</html>
