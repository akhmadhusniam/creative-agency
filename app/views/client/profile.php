<?php
// app/views/client/profile.php — data akun klien
$activeAdmin  = 'profile';
$pageTitle    = 'Profil Saya';
$pageKicker   = 'Dashboard klien';
$pageSubtitle = 'Perbarui nama, nomor telepon, dan password akun Anda.';
require VIEW_PATH . '/client/_shell.php';
?>

<div class="card" style="max-width:820px">
  <div class="card-head"><h2>Data akun</h2></div>
    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
    <?php
      $messages = [];
      foreach ((array) Session::getFlash('errors', []) as $fieldMessages) {
          $messages = array_merge($messages, (array) $fieldMessages);
      }
      if ($error = Session::getFlash('error')) {
          $messages[] = $error;
      }
    ?>
    <?php if ($messages): ?>
      <div class="alert alert-error"><?= e(implode(' ', $messages)) ?></div>
    <?php endif; ?>

    <form action="<?= APP_URL ?>/dashboard/profile" method="post">
      <?= csrfField() ?>
      <div class="form-grid">
        <div class="field">
          <label for="name">Nama</label>
          <input id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($user['email'] ?? '') ?>" readonly>
        </div>
      </div>

      <div class="form-grid" style="margin-top:1rem">
        <div class="field">
          <label for="phone">Telepon</label>
          <input id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="password">Ganti Password (kosongkan jika tidak diubah)</label>
          <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
        </div>
      </div>

      <div class="form-grid" style="margin-top:1rem">
        <div class="field">
          <label for="current_password">Password Saat Ini (wajib jika ganti password)</label>
          <input id="current_password" name="current_password" type="password" autocomplete="current-password">
        </div>
      </div>

      <div class="form-actions">
        <a href="<?= APP_URL ?>/dashboard" class="btn btn-ghost">← Kembali ke Dashboard</a>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
</div>

</div></main>

</body>
</html>
