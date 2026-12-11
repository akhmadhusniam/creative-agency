<?php
// partials/order-comments.php — diskusi per pesanan (klien ↔ tim)
// Variabel: $order (butuh id), $comments (order_comments())
$myId = Session::userId();
?>
<style>
.thread{list-style:none;display:grid;gap:.8rem;margin-bottom:1rem}
.thread li{display:flex;gap:.7rem;align-items:flex-start}
.thread .av{width:2.2rem;height:2.2rem;border-radius:8px;flex-shrink:0;object-fit:cover;background:var(--cream-2);display:grid;place-items:center;font-weight:700;font-size:.8rem}
.thread .bubble{flex:1;border:1px solid var(--line);border-radius:10px;padding:.6rem .85rem;min-width:0}
.thread li.mine .bubble{background:var(--cream-2)}
.thread .who{font-size:.78rem;color:var(--muted);margin-bottom:.2rem}
.thread .who b{color:var(--ink)}
.thread .body{white-space:pre-wrap;overflow-wrap:anywhere;font-size:.9rem;line-height:1.6}
.comment-form{display:grid;gap:.5rem}
.comment-form textarea{width:100%;font:inherit;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px}
.comment-form .btn{justify-self:start}
</style>
<div class="card" id="komentar">
  <div class="card-head"><h2>Diskusi</h2><span class="num"><?= count($comments) ?> komentar</span></div>
  <?php if (!$comments): ?>
    <p class="meta" style="margin-bottom:1rem">Belum ada komentar. Tulis pertanyaan atau masukan tentang pesanan ini di sini.</p>
  <?php else: ?>
    <ol class="thread">
      <?php foreach ($comments as $c):
        $name = $c['author_name'] ?? 'Akun terhapus';
        $roleLabel = ($c['author_role'] ?? '') === 'client' ? 'Klien' : (RolePermission::ROLES[$c['author_role'] ?? ''] ?? '');
      ?>
        <li class="<?= (int) $c['user_id'] === $myId ? 'mine' : '' ?>">
          <?php if (!empty($c['author_avatar'])): ?>
            <img class="av" src="<?= APP_URL ?>/uploads/<?= e($c['author_avatar']) ?>" alt="" width="35" height="35">
          <?php else: ?>
            <span class="av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
          <?php endif; ?>
          <div class="bubble">
            <div class="who"><b><?= e($name) ?></b><?= $roleLabel !== '' ? ' · ' . e($roleLabel) : '' ?> · <time datetime="<?= e(date('c', strtotime($c['created_at']))) ?>"><?= date('d M Y H:i', strtotime($c['created_at'])) ?></time></div>
            <div class="body"><?= e($c['body']) ?></div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <form method="POST" action="<?= APP_URL ?>/orders/<?= (int) $order['id'] ?>/comments" class="comment-form">
    <?= csrfField() ?>
    <label for="comment-body" class="sr-only">Tulis komentar</label>
    <textarea id="comment-body" name="body" rows="3" maxlength="2000" required placeholder="Tulis komentar…"></textarea>
    <button type="submit" class="btn btn-primary">Kirim komentar</button>
  </form>
</div>
