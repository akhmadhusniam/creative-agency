<?php
// app/views/admin/order-form.php — buat pesanan baru (setelah konsultasi)
$old = Session::getFlash('old') ?? [];
$v = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $prefill[$key] ?? $default);

$activeAdmin  = 'orders';
$pageTitle    = 'Buat Pesanan';
$pageSubtitle = 'Catat pesanan klien setelah lingkup dan harga disepakati. Tagihan otomatis masuk ke finance.';
$pageActions  = '<a href="' . APP_URL . '/admin/orders" class="btn btn-ghost">← Kembali</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<form method="POST" action="<?= APP_URL ?>/admin/orders/store" class="card">
  <?= csrfField() ?>

  <div class="card-head"><h2>Klien</h2></div>
  <div class="form-grid">
    <div class="field">
      <label for="client_name">Nama <span class="req">*</span></label>
      <input id="client_name" name="client_name" maxlength="100" required value="<?= e($v('client_name')) ?>">
    </div>
    <div class="field">
      <label for="client_email">Email <span class="req">*</span></label>
      <input id="client_email" name="client_email" type="email" maxlength="150" required value="<?= e($v('client_email')) ?>">
      <span class="hint">Email yang sudah terdaftar sebagai klien akan dipakai ulang.</span>
    </div>
    <div class="field">
      <label for="client_phone">WhatsApp</label>
      <input id="client_phone" name="client_phone" maxlength="20" value="<?= e($v('client_phone')) ?>">
    </div>
  </div>

  <div class="form-section">
    <h3>Pesanan</h3>
    <div class="form-grid">
      <div class="field">
        <label for="service_id">Layanan <span class="req">*</span></label>
        <select id="service_id" name="service_id" required>
          <option value="">Pilih layanan</option>
          <?php foreach ($services as $s): ?>
            <option value="<?= (int) $s['id'] ?>" data-price="<?= (float) $s['price'] ?>" <?= $v('service_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="total">Total harga (Rp) <span class="req">*</span></label>
        <input id="total" name="total" type="number" min="1" step="1" required value="<?= e($v('total')) ?>">
        <span class="hint">Terisi dari harga paket; ubah sesuai penawaran final.</span>
      </div>
      <div class="field">
        <label for="deadline_date">Deadline</label>
        <input id="deadline_date" name="deadline_date" type="date" value="<?= e($v('deadline_date')) ?>">
      </div>
      <div class="field">
        <label for="priority">Prioritas</label>
        <select id="priority" name="priority">
          <?php foreach (ORDER_PRIORITY_LABELS as $key => $label): ?>
            <option value="<?= $key ?>" <?= $v('priority', 'medium') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="max_revisions">Jatah revisi <span class="req">*</span></label>
        <input id="max_revisions" name="max_revisions" type="number" min="0" max="<?= REVISIONS_MAX ?>" step="1" required value="<?= e($v('max_revisions', '2')) ?>">
        <span class="hint">Samakan dengan penawaran; klien melihat angka ini.</span>
      </div>
      <div class="field full">
        <label for="brief">Brief</label>
        <textarea id="brief" name="brief" rows="5" placeholder="Tujuan, deliverable, referensi, catatan dari konsultasi…"><?= e($v('brief')) ?></textarea>
      </div>
    </div>
  </div>

  <div class="form-section">
    <h3>Tim (opsional)</h3>
    <div class="form-grid">
      <div class="field">
        <label for="assigned_to">Designer</label>
        <select id="assigned_to" name="assigned_to">
          <option value="">Belum ditentukan</option>
          <?php foreach ($designers as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $v('assigned_to') === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="manager_id">Manager</label>
        <select id="manager_id" name="manager_id">
          <option value="">Belum ditentukan</option>
          <?php foreach ($managers as $m): ?>
            <option value="<?= (int) $m['id'] ?>" <?= $v('manager_id') === (string) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="form-actions">
    <small style="color:var(--muted);font-size:.78rem">Status awal: Menunggu pembayaran.</small>
    <div class="right"><button type="submit" class="btn btn-primary">Simpan Pesanan</button></div>
  </div>
</form>

<script>
// Isi total dari harga paket, kecuali admin sudah mengubahnya sendiri.
(function () {
  var svc = document.getElementById('service_id'), total = document.getElementById('total'), auto = !total.value;
  total.addEventListener('input', function () { auto = false; });
  svc.addEventListener('change', function () {
    var price = svc.selectedOptions[0] && svc.selectedOptions[0].dataset.price;
    if (auto && price && Number(price) > 0) total.value = Math.round(Number(price));
  });
})();
</script>

</div></main>
</body>
</html>
