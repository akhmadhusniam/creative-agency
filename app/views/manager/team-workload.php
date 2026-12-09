<?php
// app/views/manager/team-workload.php — beban kerja per designer (hanya pesanan aktif)
$activeAdmin  = 'team';
$pageTitle    = $title;
$pageSubtitle = 'Pesanan aktif = siap dikerjakan, dikerjakan, atau revisi.';
require VIEW_PATH . '/manager/_shell.php';
?>
<style>
.team{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem}
.team .card{margin:0}
.team .card + .card{margin-top:0}
.team h3{font-family:var(--ff-head);font-size:1rem;font-weight:700}
.team .who{font-size:.78rem;color:var(--muted);margin:.15rem 0 1rem;overflow-wrap:anywhere}
.mini{display:grid;grid-template-columns:repeat(4,1fr);gap:.5rem;text-align:center}
.mini b{display:block;font-family:var(--ff-head);font-size:1.35rem;font-weight:800}
.mini span{font-size:.68rem;color:var(--muted)}
.mini .hot b{color:var(--danger)}
</style>

<?php if (!$designers): ?>
  <div class="card"><div class="empty"><h3>Belum ada designer aktif</h3></div></div>
<?php else: ?>
  <div class="team">
    <?php foreach ($designers as $d): ?>
      <div class="card">
        <h3><?= e($d['name']) ?></h3>
        <div class="who"><?= e($d['department'] ?: 'Design') ?> · <?= e($d['email']) ?></div>
        <div class="mini">
          <div><b><?= (int) $d['active_orders'] ?></b><span>Aktif</span></div>
          <div><b><?= (int) $d['in_progress'] ?></b><span>Dikerjakan</span></div>
          <div><b><?= (int) $d['revision'] ?></b><span>Revisi</span></div>
          <div class="<?= $d['urgent_orders'] ? 'hot' : '' ?>"><b><?= (int) $d['urgent_orders'] ?></b><span>Prioritas tinggi</span></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

</div></main>
</body>
</html>
