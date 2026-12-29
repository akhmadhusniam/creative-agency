<?php
// app/views/manager/order-edit.php — tinjau hasil, assign designer, jadwal & status
$activeAdmin  = 'orders';
$pageTitle    = $title;
$pageSubtitle = ORDER_STATUS_LABELS[$order['status']] ?? $order['status'];
$pageActions  = '<a href="' . APP_URL . '/manager/orders" class="btn btn-ghost">← Semua pesanan</a>';
require VIEW_PATH . '/manager/_shell.php';

$info = [
    'Klien'      => $order['client_name'],
    'Layanan'    => $order['service_name'],
    'Total'      => formatRupiah((float) $order['total']),
    'Pembayaran' => in_array($order['payment_status'] ?? '', ['paid', 'refunded'], true) ? PAYMENT_STATUS_LABELS[$order['payment_status']] : 'Belum dikonfirmasi finance',
    'Revisi terpakai' => (int) $order['revision_count'] . ' dari ' . (int) $order['max_revisions'],
];
$statusOptions = OrderState::formOptions('manager', $order['status']);
?>
<style>
.info{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem 1.5rem}
.info dt{font-size:.72rem;color:var(--muted);margin-bottom:.15rem}
.info dd{font-weight:600;font-size:.9rem}
.brief{white-space:pre-wrap;line-height:1.75;font-size:.9rem;background:var(--cream-2);border:1px solid var(--line);border-radius:8px;padding:1rem 1.1rem}
.review{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center}
.review p{font-size:.85rem;color:var(--muted);flex-basis:100%;margin-bottom:.25rem}
</style>

<div class="card">
  <dl class="info">
    <?php foreach ($info as $label => $value): ?>
      <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
    <?php endforeach; ?>
  </dl>
</div>

<?php require VIEW_PATH . '/partials/client-files.php'; ?>

<div class="card">
  <div class="card-head"><h2>File hasil</h2><span class="num"><?= count($files) ?> file</span></div>
  <?php $emptyText = 'Designer belum mengunggah file hasil.'; require VIEW_PATH . '/partials/order-files.php'; ?>
</div>

<?php require VIEW_PATH . '/partials/revision-note.php'; ?>

<?php require VIEW_PATH . '/partials/order-comments.php'; ?>

<?php if ($order['status'] === 'in_progress'): ?>
  <div class="card">
    <div class="card-head"><h2>Tinjau hasil</h2></div>
    <div class="review">
      <?php if ($files): ?>
      <p>Setujui bila hasil sudah sesuai brief — hasil dikirim ke klien untuk disetujui atau diminta revisi.</p>
      <form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/approve" data-async>
        <?= csrfField() ?><input type="hidden" name="action" value="approve">
        <button type="submit" class="btn btn-accent">Setujui — kirim ke klien</button>
      </form>
      <?php else: ?>
      <p>Hasil bisa dikirim ke klien setelah designer mengunggah minimal satu file.</p>
      <?php endif; ?>
      <form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/approve" data-async>
        <?= csrfField() ?><input type="hidden" name="action" value="reject">
        <button type="submit" class="btn btn-danger">Minta revisi</button>
      </form>
    </div>
  </div>
<?php elseif ($order['status'] === 'client_review'): ?>
  <div class="card">
    <div class="card-head"><h2>Menunggu persetujuan klien</h2></div>
    <div class="review">
      <p>Klien sedang meninjau hasil. Klien yang diam 14 hari diingatkan otomatis, dan pesanan selesai 7 hari kemudian. Bila klien sudah menyetujui lewat WhatsApp atau telepon, tandai selesai di sini.</p>
      <form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/approve" data-async>
        <?= csrfField() ?><input type="hidden" name="action" value="complete">
        <button type="submit" class="btn btn-primary">Tandai selesai</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/update" class="card" data-async>
  <?= csrfField() ?>
  <div class="card-head"><h2>Penugasan &amp; jadwal</h2></div>
  <div class="form-grid">
    <div class="field">
      <label for="assigned_to">Designer <span class="req">*</span></label>
      <select id="assigned_to" name="assigned_to" required>
        <option value="">Pilih designer</option>
        <?php foreach ($designers as $d): ?>
          <option value="<?= (int) $d['id'] ?>" <?= (int) $order['assigned_to'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="manager_id">Manager</label>
      <select id="manager_id" name="manager_id">
        <option value="">Belum ditentukan</option>
        <?php foreach ($managers as $m): ?>
          <option value="<?= (int) $m['id'] ?>" <?= (int) $order['manager_id'] === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="priority">Prioritas</label>
      <select id="priority" name="priority">
        <?php foreach (ORDER_PRIORITY_LABELS as $key => $label): ?>
          <option value="<?= $key ?>" <?= $order['priority'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="deadline_date">Deadline</label>
      <input type="date" id="deadline_date" name="deadline_date" value="<?= e($order['deadline_date'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach ($statusOptions as $st): ?>
          <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e(ORDER_STATUS_LABELS[$st]) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="hint">"Siap dikerjakan" diatur finance setelah pembayaran; "Selesai" lewat tombol Setujui.</span>
    </div>
  </div>

  <div class="form-section">
    <h3>Brief klien</h3>
    <div class="brief"><?= !empty($order['brief']) ? e($order['brief']) : '—' ?></div>
  </div>

  <div class="form-actions">
    <span></span>
    <div class="right"><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div>
  </div>
</form>

</div></main>
</body>
</html>
