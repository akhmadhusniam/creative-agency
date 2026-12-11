<?php
// partials/order-files.php — daftar file hasil desain
// Variabel: $files (order_files()), $canDelete (bool, designer saat dikerjakan), $emptyText
$canDelete ??= false;
?>
<style>
.files{list-style:none;display:grid;gap:.5rem}
.files li{display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;padding:.65rem .8rem;border:1px solid var(--line);border-radius:8px}
.files a.name{font-weight:600;overflow-wrap:anywhere;flex:1 1 220px}
.files .meta{font-size:.78rem;color:var(--muted)}
.files form{margin:0}
</style>
<?php if (!$files): ?>
  <p class="meta"><?= e($emptyText ?? 'Belum ada file hasil.') ?></p>
<?php else: ?>
  <ul class="files">
    <?php foreach ($files as $f): $kb = (int) $f['size_bytes'] / 1024; ?>
      <li>
        <a class="name" href="<?= APP_URL ?>/files/<?= (int) $f['id'] ?>">⤓ <?= e($f['original_name']) ?></a>
        <span class="meta"><?= $kb >= 1024 ? number_format($kb / 1024, 1, ',', '.') . ' MB' : max(1, (int) round($kb)) . ' KB' ?>
          · <?= date('d M Y H:i', strtotime($f['created_at'])) ?><?= !empty($f['uploader_name']) ? ' · ' . e($f['uploader_name']) : '' ?></span>
        <?php if ($canDelete): ?>
          <form method="POST" action="<?= APP_URL ?>/designer/files/<?= (int) $f['id'] ?>/delete" onsubmit="return confirm('Hapus file ini?')">
            <?= csrfField() ?>
            <button type="submit" class="btn btn-sm btn-ghost">Hapus</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
