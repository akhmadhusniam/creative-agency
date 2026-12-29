<?php
// app/views/admin/order-edit.php — assignment, jadwal, dan status pesanan
$order = $order ?? [];
$designers = $designers ?? [];
$managers = $managers ?? [];
$priorities = ['low', 'medium', 'high', 'urgent'];
$statuses = OrderState::formOptions(Session::userRole(), $order['status']);
$noResult = $order['status'] === 'in_progress' && missing_result_error((int) $order['id']) !== null;
if ($noResult) {
    $statuses = array_diff($statuses, ['client_review']);
}
$errors = Session::getFlash('errors') ?? [];
$activeAdmin  = 'orders';
$pageTitle    = $title;
$pageKicker   = 'Pesanan ' . ($order['order_code'] ?? '');
$pageActions  = '<a href="' . APP_URL . '/admin/orders" class="btn">← Semua Pesanan</a>';
require VIEW_PATH . '/partials/admin-nav.php'; // flash 'error' ditampilkan shell
$canEdit = RolePermission::can('manage_orders'); // tanpanya (mis. customer service) halaman hanya-baca
$deadline = !empty($order['deadline_date']) ? tgl('d M Y', $order['deadline_date']) : '—';
?>
<style>.order-card{max-width:900px}.order-card + .order-card{margin-top:1.25rem}.order-card .form-section:first-of-type{border-top:0;margin-top:0;padding-top:0}.order-card .form-grid{grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}.order-card .error-list{list-style:none}</style>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <ul class="error-list">
      <?php foreach ($errors as $messages): foreach ((array) $messages as $error): ?><li><?= e($error) ?></li><?php endforeach; endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card order-card">
    <div class="info-grid">
      <div class="info-item"><strong>Klien</strong><?= e($order['client_name']) ?></div>
      <div class="info-item"><strong>Layanan</strong><?= e($order['service_name']) ?></div>
      <div class="info-item"><strong>Total</strong><?= formatRupiah((float) $order['total']) ?></div>
      <div class="info-item"><strong>Revisi terpakai</strong><?= (int) $order['revision_count'] ?> dari <?= (int) $order['max_revisions'] ?></div>
      <div class="info-item"><strong>Dibuat</strong><?= tgl('d M Y', $order['created_at']) ?></div>
      <div class="info-item"><strong>Pembayaran</strong><?= $order['payment_status'] ? e(PAYMENT_STATUS_LABELS[$order['payment_status']] ?? $order['payment_status']) . ($order['paid_date'] ? ' · ' . tgl('d M Y', $order['paid_date']) : '') : '—' ?>
        <?php if ($order['payment_id'] && RolePermission::can('view_invoices')): ?><br><a href="<?= APP_URL ?>/finance/invoice/<?= (int) $order['payment_id'] ?>" target="_blank" rel="noopener"><?= $order['payment_status'] === 'paid' ? 'Invoice' : 'Tagihan' ?> ↗</a><?php endif; ?></div>
    </div>

    <?php if (!$canEdit): ?>
    <div class="form-section">
      <h3>Penugasan & Status</h3>
      <div class="info-grid">
        <div class="info-item"><strong>Designer</strong><?= e($order['designer_name'] ?? 'Belum ditugaskan') ?></div>
        <div class="info-item"><strong>Manager</strong><?= e($order['manager_name'] ?? '—') ?></div>
        <div class="info-item"><strong>Prioritas</strong><?= e(ORDER_PRIORITY_LABELS[$order['priority']] ?? $order['priority']) ?></div>
        <div class="info-item"><strong>Deadline</strong><?= $deadline ?></div>
        <div class="info-item"><strong>Status</strong><span class="badge badge-<?= e($order['status']) ?>"><?= e(ORDER_STATUS_LABELS[$order['status']] ?? $order['status']) ?></span></div>
      </div>
    </div>
    <div class="form-section">
      <h3>Brief Klien</h3>
      <div class="field"><textarea readonly aria-label="Brief klien"><?= e($order['brief'] ?? '') ?></textarea></div>
    </div>
    <?php else: ?>

    <form method="POST" action="<?= APP_URL ?>/admin/orders/<?= (int) $order['id'] ?>/update" data-async>
      <?= csrfField() ?>

      <div class="form-section">
        <h3>Penugasan & Jadwal</h3>
        <div class="form-grid">
          <div class="field">
            <label for="assigned_to">Designer</label>
            <select id="assigned_to" name="assigned_to">
              <option value="">-- Belum di-assign --</option>
              <?php foreach ($designers as $designer): ?>
                <option value="<?= $designer['id'] ?>" <?= $order['assigned_to'] == $designer['id'] ? 'selected' : '' ?>>
                  <?= e($designer['name']) ?> (<?= e($designer['department'] ?? 'Design') ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="manager_id">Manager</label>
            <select id="manager_id" name="manager_id">
              <option value="">-- Pilih Manager --</option>
              <?php foreach ($managers as $manager): ?>
                <option value="<?= $manager['id'] ?>" <?= $order['manager_id'] == $manager['id'] ? 'selected' : '' ?>>
                  <?= e($manager['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="priority">Prioritas</label>
            <select id="priority" name="priority">
              <?php foreach ($priorities as $priority): ?>
                <option value="<?= $priority ?>" <?= $order['priority'] === $priority ? 'selected' : '' ?>><?= e(ORDER_PRIORITY_LABELS[$priority] ?? $priority) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="deadline_date">Deadline</label>
            <input type="date" id="deadline_date" name="deadline_date" value="<?= e(substr($order['deadline_date'] ?? '', 0, 10)) ?>">
          </div>

          <div class="field">
            <label for="max_revisions">Jatah revisi</label>
            <input type="number" id="max_revisions" name="max_revisions" min="<?= (int) $order['revision_count'] ?>" max="<?= REVISIONS_MAX ?>" step="1" required value="<?= (int) $order['max_revisions'] ?>">
          </div>
        </div>
      </div>

      <div class="form-section">
        <h3>Status</h3>
        <div class="field">
          <label for="status">Status Pesanan</label>
          <select id="status" name="status">
            <?php foreach ($statuses as $status): ?>
              <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e(ORDER_STATUS_LABELS[$status] ?? ucfirst($status)) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if ($noResult): ?><span class="hint">Hasil bisa dikirim ke klien setelah designer mengunggah minimal satu file.</span><?php endif; ?>
        </div>
      </div>

      <div class="form-section">
        <h3>Brief Klien</h3>
        <div class="field">
          <textarea readonly aria-label="Brief klien"><?= e($order['brief'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="form-actions"><span></span><div class="right">
        <a href="<?= APP_URL ?>/admin/orders" class="btn">← Batal</a>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div></div>
    </form>
    <?php endif; ?>
  </div>

  <div class="order-card"><?php require VIEW_PATH . '/partials/client-files.php'; ?></div>

  <div class="card order-card">
    <div class="card-head"><h2>File hasil</h2><span class="num"><?= count($files) ?> file</span></div>
    <?php $emptyText = 'Designer belum mengunggah file hasil.'; require VIEW_PATH . '/partials/order-files.php'; ?>
  </div>

  <div class="order-card"><?php require VIEW_PATH . '/partials/order-comments.php'; ?></div>
</div></main>

</body>
</html>
