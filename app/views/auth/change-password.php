<?php
// app/views/auth/change-password.php — staf mengganti password sendiri, memakai shell sesuai peran
$roleShell = in_array(Session::userRole(), ['designer', 'manager', 'finance'], true) ? Session::userRole() : null;
$activeAdmin  = 'password';
$pageTitle    = $title;
$pageSubtitle = 'Perangkat lain yang masih masuk akan keluar otomatis.';
require VIEW_PATH . ($roleShell ? "/$roleShell/_shell.php" : '/partials/admin-nav.php');
?>

<div class="card" style="max-width:520px">
  <form action="<?= APP_URL ?>/account/password" method="POST">
    <?= csrfField() ?>
    <div class="field">
      <label for="current_password">Password saat ini</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    </div>
    <div class="field" style="margin-top:1rem">
      <label for="password">Password baru (minimal 8 karakter)</label>
      <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
    </div>
    <div class="field" style="margin-top:1rem">
      <label for="password_confirm">Ulangi password baru</label>
      <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Simpan password</button>
    </div>
  </form>
</div>

</div></main>
</body>
</html>
