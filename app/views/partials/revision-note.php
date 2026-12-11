<?php
// partials/revision-note.php — catatan revisi terakhir dari klien, tampil selama revisi dikerjakan.
// Variabel: $order (butuh status, revision_note, revision_count, max_revisions)
if (!empty($order['revision_note']) && in_array($order['status'], ['revision', 'in_progress'], true)): ?>
<div class="card">
  <div class="card-head"><h2>Catatan revisi dari klien</h2><span class="num">revisi <?= (int) $order['revision_count'] ?> dari <?= (int) $order['max_revisions'] ?></span></div>
  <div style="white-space:pre-wrap;line-height:1.75;font-size:.9rem;background:var(--cream-2);border:1px solid var(--line);border-left:3px solid var(--accent);border-radius:8px;padding:1rem 1.1rem"><?= e($order['revision_note']) ?></div>
</div>
<?php endif; ?>
