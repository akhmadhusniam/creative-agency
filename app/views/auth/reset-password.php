<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Instrument+Sans:wght@400..700&family=Geist+Mono:wght@400..600&display=swap" rel="stylesheet">
<style>
:root {--ink:#0C3B2B;--paper:#FFFFFF;--cream:#E4E9E5;--accent:#9DF5B4;--muted:#5C6862;--white:#FFFFFF;--ff-head:'Bricolage Grotesque','Instrument Sans',sans-serif;--ff-body:'Instrument Sans',sans-serif;}
*,*::before,*::after {box-sizing:border-box;margin:0;padding:0;}
html {scroll-behavior:smooth;}
body {font-family:var(--ff-body);background:var(--paper);color:var(--ink);display:flex;align-items:center;justify-content:center;min-height:100vh;padding:1rem;}
a {color:inherit;text-decoration:none;}
.container {max-width:420px;width:100%;}
.logo {font-family:var(--ff-head);font-weight:800;font-size:1.3rem;margin-bottom:2rem;text-align:center;}
.logo span {color:var(--accent);}
.card {background:var(--white);border:1px solid var(--cream);border-radius:10px;padding:2rem;}
.card-title {font-family:var(--ff-head);font-size:1.2rem;font-weight:800;margin-bottom:1rem;}
.card-desc {font-size:.9rem;color:var(--muted);margin-bottom:1.5rem;line-height:1.6;}
.form-group {margin-bottom:1.2rem;}
label {display:block;font-size:.85rem;font-weight:500;margin-bottom:.45rem;color:var(--muted);}
input[type="password"] {font-family:var(--ff-body);width:100%;padding:.6rem .75rem;border:1px solid var(--cream);border-radius:6px;font-size:.875rem;}
input[type="password"]:focus {outline:none;border-color:var(--accent);box-shadow:0 0 0 2px var(--accent)22;}
.btn-primary {width:100%;padding:.8rem;background:var(--accent);color:var(--ink);border:2px solid var(--ink);border-radius:0;font-family:var(--ff-head);font-weight:700;font-size:1rem;letter-spacing:.04em;cursor:pointer;transition:background .2s,color .2s;}
.btn-primary:hover {background:var(--ink);color:var(--accent);}
.alert {padding:.8rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.875rem;}
.alert-success {background:#dcfce7;color:#15803d;border:1px solid #86efac;}
.alert-error {background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
.field-error {color:#991b1b;font-size:.78rem;margin-top:.35rem;}
.link-group {display:flex;gap:1rem;justify-content:center;margin-top:1.5rem;font-size:.85rem;}
.link-group a {color:var(--muted);transition:color .15s;}
.link-group a:hover {color:var(--ink);}
</style>
</head>
<body>

<div class="container">
  <div class="logo">btmd<span>.</span></div>

  <div class="card">
    <h1 class="card-title">Buat Password Baru</h1>
    <p class="card-desc">Masukkan password baru untuk akun Anda.</p>

    <?php if ($error = Session::getFlash('error')): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php $errors = Session::getFlash('errors') ?: []; ?>

    <form action="<?= APP_URL ?>/reset-password" method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="token" value="<?= e($_GET['token'] ?? '') ?>">

      <div class="form-group">
        <label for="password">Password Baru *</label>
        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required>
        <?php if (!empty($errors['password'])): ?>
          <div class="field-error"><?= e($errors['password'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password_confirm">Konfirmasi Password *</label>
        <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi password baru" required>
      </div>

      <button type="submit" class="btn-primary">Simpan Password Baru</button>
    </form>

    <div class="link-group">
      <a href="<?= APP_URL ?>/login">← Kembali ke Login</a>
    </div>
  </div>
</div>

</body>
</html>
