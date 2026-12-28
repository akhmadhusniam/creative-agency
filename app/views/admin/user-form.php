<?php
// app/views/admin/user-form.php — tambah staf ($user null) atau edit staf
$old    = Session::getFlash('old') ?? [];
$isEdit = $user !== null;
$v = static fn(string $key): string => (string) ($old[$key] ?? ($user[$key] ?? ''));

$activeAdmin  = 'users';
$pageTitle    = $isEdit ? $user['name'] : $title;
$pageSubtitle = $isEdit ? $user['email'] : 'Akun dibuat tanpa password — staf mengatur password sendiri lewat link yang muncul setelah disimpan.';
$pageActions  = '<a href="' . APP_URL . '/admin/users" class="btn btn-ghost">← Semua staf</a>';
require VIEW_PATH . '/partials/admin-nav.php';
?>

<form method="POST" action="<?= APP_URL ?>/admin/users/<?= $isEdit ? (int) $user['id'] . '/update' : 'store' ?>" class="card">
  <?= csrfField() ?>
  <div class="form-grid">
    <?php if (!$isEdit): ?>
      <div class="field">
        <label for="name">Nama <span class="req">*</span></label>
        <input id="name" name="name" maxlength="100" required value="<?= e($v('name')) ?>">
      </div>
      <div class="field">
        <label for="email">Email <span class="req">*</span></label>
        <input id="email" name="email" type="email" maxlength="150" required value="<?= e($v('email')) ?>">
      </div>
    <?php endif; ?>
    <div class="field">
      <label for="role">Role <span class="req">*</span></label>
      <select id="role" name="role" required>
        <?php foreach ($roles as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $v('role') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($isEdit && $user['active_orders']): ?>
        <span class="hint">Memegang <?= (int) $user['active_orders'] ?> pesanan aktif — role tidak bisa diganti sebelum pesanannya dialihkan.</span>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="department">Divisi</label>
      <input id="department" name="department" maxlength="50" placeholder="Mis. Design, Operations, Finance" value="<?= e($v('department')) ?>">
    </div>
    <div class="field">
      <label for="hire_date">Mulai kerja</label>
      <input id="hire_date" name="hire_date" type="date" value="<?= e($v('hire_date')) ?>">
    </div>
    <?php if ($isEdit && in_array($user['role'], ['admin', 'owner'], true)): ?>
      <div class="field">
        <label>Verifikasi dua faktor</label>
        <p><?= !empty($user['twofa_enabled']) && !empty($user['twofa_secret']) ? 'Aktif' : 'Belum diatur — diminta saat login berikutnya' ?></p>
      </div>
    <?php endif; ?>
  </div>

  <div class="form-actions">
    <span></span>
    <div class="right"><button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Akun & Link Password' ?></button></div>
  </div>
</form>

<?php if ($isEdit): ?>
  <form method="POST" action="<?= APP_URL ?>/admin/users/<?= (int) $user['id'] ?>/invite" class="card" onsubmit="return confirm('Buat link atur password baru? Link lama tidak berlaku lagi.')">
    <?= csrfField() ?>
    <div class="card-head"><h2>Password</h2></div>
    <p class="hint">Staf lupa password atau link undangannya kedaluwarsa? Buat link baru lalu kirimkan ke <?= e($user['name']) ?>.</p>
    <div class="form-actions"><span></span><div class="right"><button type="submit" class="btn btn-ghost">Buat link atur password</button></div></div>
  </form>
  <?php if (!empty($user['twofa_enabled']) && (int) $user['id'] !== (int) Session::userId()): ?>
    <form method="POST" action="<?= APP_URL ?>/admin/users/<?= (int) $user['id'] ?>/reset-2fa" class="card" onsubmit="return confirm('Reset 2FA? Password lama ikut dimatikan dan semua perangkatnya keluar.')">
      <?= csrfField() ?>
      <div class="card-head"><h2>Reset 2FA</h2></div>
      <p class="hint">Untuk staf yang kehilangan HP dan kode pemulihannya. Pastikan dulu permintaannya benar dari <?= e($user['name']) ?>. Password lama ikut dimatikan, lalu muncul link untuk membuat yang baru.</p>
      <div class="form-actions"><span></span><div class="right"><button type="submit" class="btn btn-danger">Reset 2FA</button></div></div>
    </form>
  <?php endif; ?>
<?php endif; ?>

</div></main>
</body>
</html>
