<?php
// app/views/admin/audit-logs.php — jejak perubahan data
$activeAdmin  = 'audit';
$pageTitle    = $title;
$pageSubtitle = 'Catatan siapa mengubah apa, dan kapan.';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>.log-card{padding:0;overflow:hidden}.log-card .table{min-width:760px}.tag{display:inline-flex;padding:.2rem .55rem;border-radius:6px;font-family:var(--fm);font-size:.62rem;font-weight:500;letter-spacing:.04em;text-transform:uppercase;background:var(--cream-2);color:var(--muted);border:1px solid var(--line)}.tag-create,.tag-approve,.tag-activate{background:#EEFBF3;color:#14532D;border-color:#B5E8CB}.tag-update,.tag-status_update,.tag-status_change{background:#EAF2FF;color:#1E3F7A;border-color:#B9D0F5}.tag-delete,.tag-deactivate{background:#FDF0EF;color:#7A1C14;border-color:#F3C0BC}.tag-reject{background:#FFF6E5;color:#7A4B0B;border-color:#EBCF9A}.tag-assign{background:#F1ECFF;color:#4B2A9A;border-color:#CDBEF5}.values-preview{font-family:var(--fm);font-size:.7rem;color:var(--muted);max-width:300px;overflow-x:auto;white-space:nowrap}.empty-state{text-align:center;padding:3rem;color:var(--muted)}</style>
<form class="filter-bar" method="GET">
    <div class="filter-group">
      <label for="entity_type">Tipe Entitas</label>
      <select name="entity_type" id="entity_type">
        <option value="">Semua</option>
        <?php foreach ($entityTypes as $t): ?>
          <option value="<?= e($t) ?>" <?= ($_GET['entity_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label for="from">Dari Tanggal</label>
      <input type="date" name="from" id="from" value="<?= e($_GET['from'] ?? '') ?>">
    </div>
    <div class="filter-group">
      <label for="to">Sampai Tanggal</label>
      <input type="date" name="to" id="to" value="<?= e($_GET['to'] ?? '') ?>">
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
  </form>

  <div class="card log-card"><div class="table-wrap" style="margin:0">
    <table class="table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>User</th>
          <th>Entitas</th>
          <th>Aksi</th>
          <th>Perubahan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td class="num"><?= date('d M Y, H:i', strtotime($log['created_at'])) ?></td>
            <td><?= e($log['user_name']) ?><br><span style="color:var(--muted);font-size:.75rem;"><?= e(ucfirst($log['user_role'])) ?></span></td>
            <td><?= e(ucfirst($log['entity_type'])) ?> #<?= (int) $log['entity_id'] ?></td>
            <td><span class="tag tag-<?= e($log['action']) ?>"><?= e($log['action']) ?></span></td>
            <td>
              <?php if ($log['new_values']): ?>
                <div class="values-preview"><?= e($log['new_values']) ?></div>
              <?php else: ?>
                —
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php if (empty($logs)): ?>
      <div class="empty-state">Tidak ada log untuk filter ini</div>
    <?php endif; ?>
  </div>
</div></main>

</body>
</html>
