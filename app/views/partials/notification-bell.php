<?php
/**
 * partials/notification-bell.php
 * Butuh variabel: $unreadCount (int), $recentNotifications (array)
 * Pakai <details>/<summary> native HTML agar dropdown jalan tanpa JS tambahan.
 */
$unreadCount = $unreadCount ?? 0;
$recentNotifications = $recentNotifications ?? [];
?>
<style>
.notif-bell{position:relative;display:inline-block}
.notif-bell summary{list-style:none;cursor:pointer;position:relative;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid var(--line,#DFE3DE);border-radius:9px;background:#fff;color:var(--ink,#0C3B2B)}
.notif-bell summary::-webkit-details-marker{display:none}
.notif-bell summary:hover,.notif-bell[open] summary{border-color:var(--ink,#0C3B2B)}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;padding:0 4px;border-radius:6px;background:var(--accent,#9DF5B4);color:var(--ink,#0C3B2B);font-family:var(--fm);font-size:.76rem;font-weight:600;display:flex;align-items:center;justify-content:center}
.notif-panel{position:absolute;right:0;top:calc(100% + 8px);width:340px;max-height:420px;overflow-y:auto;background:#fff;border:1px solid var(--line,#DFE3DE);border-radius:14px;box-shadow:0 24px 48px rgba(12,59,43,.14);z-index:200}
.notif-panel-head{display:flex;justify-content:space-between;align-items:center;padding:.85rem 1rem;border-bottom:1px solid var(--line,#DFE3DE)}
.notif-panel-head strong{font-family:var(--fm);font-size:.76rem;font-weight:500;color:var(--muted,#50605A)}
.notif-panel-head form button{background:none;border:none;color:var(--green,#17744F);font-size:.76rem;font-weight:600;cursor:pointer}
.notif-item{display:block;padding:.85rem 1rem;border-bottom:1px solid var(--line,#DFE3DE);color:inherit}
.notif-item:hover{background:#FAFCFB}
.notif-item.unread{background:#F6FDF9;box-shadow:inset 3px 0 0 var(--accent,#9DF5B4)}
.notif-item .notif-title{font-size:.85rem;font-weight:600;margin-bottom:.2rem}
.notif-item .notif-msg{font-size:.78rem;color:var(--muted,#50605A);line-height:1.45}
.notif-item .notif-time{font-family:var(--fm);font-size:.76rem;color:var(--muted,#50605A);margin-top:.35rem}
.notif-empty{padding:2rem 1rem;text-align:center;color:var(--muted,#50605A);font-size:.85rem}
.notif-footer{padding:.65rem 1rem;text-align:center}
.notif-footer a{font-size:.78rem;font-weight:600;color:var(--ink,#0C3B2B)}
@media(max-width:900px){
  .notif-bell summary{width:44px;height:44px}
  .notif-bell{position:static} /* panel mengikuti appbar, supaya tidak keluar dari layar HP */
  .notif-panel{left:1rem;right:1rem;width:auto;max-height:70vh}
  .notif-panel-head form button,.notif-footer a{display:inline-flex;align-items:center;min-height:44px}
}
</style>

<details class="notif-bell" data-poll="<?= APP_URL ?>/notifications/unread">
  <summary aria-label="Notifikasi">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
    <?php if ($unreadCount > 0): ?>
      <span class="notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
    <?php endif; ?>
  </summary>
  <div class="notif-panel">
    <div class="notif-panel-head">
      <strong>Notifikasi</strong>
      <?php if ($unreadCount > 0): ?>
        <form action="<?= APP_URL ?>/notifications/read-all" method="POST" data-async>
          <?= csrfField() ?>
          <button type="submit">Tandai semua dibaca</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (empty($recentNotifications)): ?>
      <div class="notif-empty">Belum ada notifikasi</div>
    <?php else: ?>
      <?php foreach ($recentNotifications as $n): ?>
        <form action="<?= APP_URL ?>/notifications/<?= (int) $n['id'] ?>/read" method="POST" style="margin:0;">
          <?= csrfField() ?>
          <button type="submit" class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>" style="width:100%;text-align:left;border:none;background:none;cursor:pointer;font-family:inherit;">
            <div class="notif-title"><?= e($n['title']) ?></div>
            <?php if ($n['message']): ?><div class="notif-msg"><?= e(mb_strimwidth($n['message'], 0, 90, '…')) ?></div><?php endif; ?>
            <div class="notif-time"><?= tgl('d M, H:i', $n['created_at']) ?></div>
          </button>
        </form>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="notif-footer">
      <a href="<?= APP_URL ?>/notifications">Lihat semua notifikasi →</a>
    </div>
  </div>
</details>
