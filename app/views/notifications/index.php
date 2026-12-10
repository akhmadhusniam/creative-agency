<?php
// app/views/notifications/index.php — notifikasi, memakai shell sesuai peran
$notifications = $notifications ?? [];
$roleShell = ['client' => 'client', 'designer' => 'designer', 'manager' => 'manager', 'finance' => 'finance'][$userRole ?? Session::userRole()] ?? null;
$activeAdmin  = 'notif';
$pageTitle    = $title;
$pageSubtitle = 'Update terbaru tentang pesanan dan pekerjaan Anda.';
$pageActions  = '<form action="' . APP_URL . '/notifications/read-all" method="POST" data-async>' . csrfField() . '<button type="submit" class="btn">Tandai semua dibaca</button></form>';
require VIEW_PATH . ($roleShell ? "/$roleShell/_shell.php" : '/partials/admin-nav.php');
?>
<style>.notif-list{padding:0;overflow:hidden;max-width:820px}.notif-list form{margin:0}.n-item{display:grid;grid-template-columns:10px 1fr auto;gap:1rem;align-items:start;width:100%;text-align:left;padding:1.1rem 1.5rem;border:0;border-bottom:1px solid var(--line);background:#fff;cursor:pointer;font-family:inherit;color:inherit;transition:background .12s}.notif-list form:last-child .n-item{border-bottom:0}.n-item:hover{background:#FAFCFB}.n-item.unread{background:#F6FDF9}.n-dot{width:8px;height:8px;margin-top:.4rem;border-radius:50%;border:1px solid var(--line)}.n-item.unread .n-dot{background:var(--accent);border-color:var(--accent)}.n-title{font-weight:600;font-size:.9rem;margin-bottom:.2rem}.n-msg{font-size:.84rem;color:var(--muted);line-height:1.55}.n-time{font-family:var(--fm);font-size:.66rem;color:var(--muted);white-space:nowrap}</style>

<div class="card notif-list">
  <?php foreach ($notifications as $n): ?>
    <form action="<?= APP_URL ?>/notifications/<?= (int) $n['id'] ?>/read" method="POST">
      <?= csrfField() ?>
      <button type="submit" class="n-item <?= !$n['is_read'] ? 'unread' : '' ?>">
        <span class="n-dot" aria-hidden="true"></span>
        <span>
          <span class="n-title" style="display:block"><?= e($n['title']) ?></span>
          <?php if ($n['message']): ?><span class="n-msg" style="display:block"><?= e($n['message']) ?></span><?php endif; ?>
        </span>
        <span class="n-time"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></span>
      </button>
    </form>
  <?php endforeach; ?>
  <?php if (empty($notifications)): ?>
    <div class="empty"><div class="ic">// kosong</div><h3>Belum ada notifikasi</h3></div>
  <?php endif; ?>
</div>

</div></main>
</body>
</html>
