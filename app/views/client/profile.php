<?php
// app/views/client/profile.php — data akun klien
$activeAdmin  = 'profile';
$pageTitle    = 'Profil Saya';
$pageKicker   = 'Dashboard klien';
$pageSubtitle = 'Perbarui foto, nama, nomor telepon, dan password akun Anda.';
require VIEW_PATH . '/client/_shell.php';
?>

<style>
.avatar-row{display:flex;gap:1.2rem;align-items:center;margin-bottom:1.2rem}
.avatar-lg{width:72px;height:72px;border-radius:14px;object-fit:cover;flex-shrink:0;background:var(--accent);display:grid;place-items:center;font-weight:700;font-size:1.6rem}
.avatar-row small{display:block;color:var(--muted);font-size:.78rem;margin-top:.3rem}
.avatar-row .inline{display:flex;gap:.4rem;align-items:center;font-weight:400;margin-top:.4rem}
</style>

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

    <form action="<?= APP_URL ?>/dashboard/profile" method="post" enctype="multipart/form-data">
      <?= csrfField() ?>
      <div class="avatar-row">
        <?php if (!empty($user['avatar'])): ?>
          <img src="<?= APP_URL ?>/uploads/<?= e($user['avatar']) ?>" alt="Foto profil" class="avatar-lg" width="72" height="72">
        <?php else: ?>
          <div class="avatar-lg" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['name'] ?? '?', 0, 1))) ?></div>
        <?php endif; ?>
        <div class="field">
          <label for="avatar">Foto profil</label>
          <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
          <small>JPG, PNG, atau WEBP, maks. <?= AVATAR_MAX_MB ?> MB.</small>
          <?php if (!empty($user['avatar'])): ?>
            <label class="inline"><input type="checkbox" name="remove_avatar" value="1"> Hapus foto</label>
          <?php endif; ?>
        </div>
      </div>

      <div class="form-grid">
        <div class="field">
          <label for="name">Nama</label>
          <input id="name" name="name" maxlength="100" value="<?= e($user['name'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($user['email'] ?? '') ?>" readonly>
        </div>
      </div>

      <div class="form-grid" style="margin-top:1rem">
        <div class="field">
          <label for="phone">Telepon</label>
          <input id="phone" name="phone" maxlength="20" value="<?= e($user['phone'] ?? '') ?>">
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
