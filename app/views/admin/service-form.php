<?php
// app/views/admin/service-form.php — tambah ($service null) atau edit paket layanan
$old    = Session::getFlash('old') ?? [];
$isEdit = $service !== null;
$p = $old ?: ($service ?? ['is_active' => 1]);
if (!$old && $isEdit) {
    $p['price'] = $service['price_type'] === 'custom' ? '' : (int) $service['price'];
}
$v = static fn(string $key): string => (string) ($p[$key] ?? '');

$activeAdmin  = 'services';
$pageTitle    = $isEdit ? $service['name'] : $title;
$pageSubtitle = $isEdit ? 'Perubahan langsung tampil di halaman publik. Pesanan yang sudah ada tidak berubah.' : 'Paket baru untuk halaman layanan publik.';
$pageActions  = '<a href="' . APP_URL . '/admin/services" class="btn btn-ghost">← Semua layanan</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<form method="POST" action="<?= APP_URL ?>/admin/services/<?= $isEdit ? (int) $service['id'] . '/update' : 'store' ?>" class="card" data-async>
  <?= csrfField() ?>
  <div class="form-grid">
    <div class="field">
      <label for="name">Nama paket <span class="req">*</span></label>
      <input id="name" name="name" maxlength="120" required value="<?= e($v('name')) ?>">
      <?php if ($isEdit): ?>
        <span class="hint">Alamat tetap: <a href="<?= APP_URL ?>/services/<?= e($service['slug']) ?>" target="_blank" rel="noopener">/services/<?= e($service['slug']) ?> ↗</a></span>
      <?php else: ?>
        <span class="hint">Alamat halaman dibuat dari nama ini dan tidak berubah lagi.</span>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="category_id">Kategori <span class="req">*</span></label>
      <select id="category_id" name="category_id" required>
        <option value="">Pilih kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $v('category_id') === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field full">
      <label for="short_desc">Deskripsi singkat <span class="req">*</span></label>
      <input id="short_desc" name="short_desc" maxlength="255" required value="<?= e($v('short_desc')) ?>">
    </div>
    <div class="field">
      <label for="price_type">Jenis harga <span class="req">*</span></label>
      <select id="price_type" name="price_type" required>
        <?php foreach (SERVICE_PRICE_TYPES as $key => $label): ?>
          <option value="<?= $key ?>" <?= $v('price_type') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="price">Harga (Rp)</label>
      <input id="price" name="price" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="10" title="Angka saja, tanpa titik atau koma" value="<?= e($v('price')) ?>" placeholder="750000">
      <span class="hint">Angka saja, tanpa titik. Diabaikan untuk jenis "Sesuai brief".</span>
    </div>
    <div class="field">
      <label for="delivery_days">Waktu pengerjaan (hari)</label>
      <input id="delivery_days" name="delivery_days" type="number" min="1" max="255" value="<?= e($v('delivery_days')) ?>">
      <span class="hint">Kosongkan bila mengikuti brief.</span>
    </div>
    <div class="field">
      <label for="sort_order">Urutan tampil</label>
      <input id="sort_order" name="sort_order" type="number" min="0" max="255" value="<?= e($v('sort_order')) ?>">
      <span class="hint">Angka kecil tampil lebih dulu.</span>
    </div>
    <div class="field full">
      <label for="features">Termasuk dalam paket <span class="req">*</span></label>
      <textarea id="features" name="features" rows="6" required placeholder="Logo (3 konsep awal)&#10;Revisi 2x"><?= e($v('features')) ?></textarea>
      <span class="hint">Satu baris satu hal. Katalog menampilkan 4 baris pertama, halaman detail menampilkan semuanya.</span>
    </div>
    <div style="grid-column:1/-1">
      <label class="check">
        <input type="checkbox" name="is_active" value="1" <?= $v('is_active') === '1' ? 'checked' : '' ?>>
        <span>Tampilkan di halaman publik<small>Paket nonaktif juga tidak bisa dipilih saat membuat pesanan baru.</small></span>
      </label>
    </div>
  </div>

  <div class="form-actions">
    <a href="<?= APP_URL ?>/admin/services" class="btn btn-ghost">Batal</a>
    <div class="right"><button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Layanan' ?></button></div>
  </div>
</form>

</div></main>
</body>
</html>
