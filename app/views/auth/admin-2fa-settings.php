<?php
/** @var string $title */
/** @var bool   $enabled */
/** @var bool   $mandatory */
/** @var string $dashboardUrl */
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Instrument+Sans:wght@400..700&display=swap" rel="stylesheet">
<style>
:root{--ink:#0C3B2B;--paper:#FBFBF8;--line:#DFE3DE;--green:#17744F;--accent:#9DF5B4;--muted:#50605A;--ff-body:'Instrument Sans',sans-serif;}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:var(--ff-body);background:var(--paper);color:var(--ink);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem 1rem;}
.wrap{width:100%;max-width:480px;position:relative;z-index:1;}
.auth-logo{font-weight:800;font-size:1.35rem;letter-spacing:-.01em;margin-bottom:1.5rem;text-align:center;color:var(--ink);text-decoration:none;display:block;}
.auth-logo span{color:var(--green);}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:2.2rem;box-shadow:0 10px 30px rgba(12,59,43,.08);}
.card h1{font-family:'Bricolage Grotesque',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:.4rem;}
.card .sub{color:var(--muted);font-size:.85rem;margin-bottom:1.6rem;line-height:1.5;}
.status{display:flex;align-items:center;gap:.6rem;padding:.9rem 1rem;border-radius:10px;font-size:.88rem;margin-bottom:1.4rem;}
.status-on{background:#EEFBF3;border:1px solid #B5E8CB;}
.status-off{background:#FDF0EF;border:1px solid #F3C0BC;}
.dot{width:9px;height:9px;border-radius:50%;}
.dot-on{background:var(--green);} .dot-off{background:#B42318;}
.form-group{margin-bottom:1rem;}
label{display:block;font-size:.78rem;font-weight:500;margin-bottom:.4rem;color:var(--ink);}
input{width:100%;padding:.75rem 1rem;border:1.5px solid var(--line);border-radius:8px;font-family:var(--ff-body);font-size:.9rem;background:#fff;color:var(--ink);}
input:focus{border-color:var(--green);outline:3px solid var(--green);outline-offset:2px;}
.btn{display:block;width:100%;padding:.85rem;border:none;border-radius:8px;font-family:var(--ff-body);font-weight:700;font-size:.9rem;cursor:pointer;text-decoration:none;text-align:center;}
.btn-primary{background:var(--ink);color:#fff;}
.btn-primary:hover{background:#072A1E;}
.btn-danger{background:transparent;color:#B42318;border:1px solid #F3C0BC;}
.btn-danger:hover{background:#FDF0EF;}
.note{font-size:.75rem;color:var(--muted);margin-top:.9rem;line-height:1.5;}
.alert{padding:.75rem 1rem;border-radius:8px;font-size:.82rem;margin-bottom:1.2rem;}
.alert-error{background:#FDF0EF;color:#7A1C14;border:1px solid #F3C0BC;}
.alert-success{background:#EEFBF3;color:#14532D;border:1px solid #B5E8CB;}
.footer{text-align:center;margin-top:1.2rem;font-size:.78rem;}
.footer a{color:var(--muted);text-decoration:none;}
.footer a:hover{color:var(--green);}
</style>
</head>
<body>
<div class="wrap">
  <a href="<?= APP_URL ?>/" class="auth-logo">btmd<span>.</span></a>
  <div class="card">
    <h1>Keamanan Akun</h1>
    <p class="sub">Verifikasi dua faktor (2FA) menambah lapisan keamanan saat masuk panel.</p>

    <?php if ($err = Session::getFlash('error')): ?>
      <div class="alert alert-error"><?= e($err) ?></div>
    <?php endif; ?>
    <?php if ($ok = Session::getFlash('success')): ?>
      <div class="alert alert-success"><?= e($ok) ?></div>
    <?php endif; ?>

    <div class="status <?= $enabled ? 'status-on' : 'status-off' ?>">
      <span class="dot <?= $enabled ? 'dot-on' : 'dot-off' ?>"></span>
      <span>2FA saat ini: <strong><?= $enabled ? 'Aktif' : 'Nonaktif' ?></strong><?= $mandatory ? ' (wajib)' : '' ?></span>
    </div>

    <?php if (!$enabled): ?>
      <a class="btn btn-primary" href="<?= APP_URL ?>/admin/2fa/setup">Aktifkan 2FA</a>
      <?php if ($mandatory): ?>
        <p class="note">Role Anda <strong>wajib</strong> mengaktifkan 2FA sebelum dapat mengakses panel.</p>
      <?php else: ?>
        <p class="note">Disarankan mengaktifkan 2FA, terutama jika Anda sering mengelola data penting.</p>
      <?php endif; ?>
    <?php elseif ($mandatory): ?>
      <p class="note">2FA bersifat <strong>wajib</strong> untuk role Anda dan tidak dapat dinonaktifkan. Pastikan Anda menyimpan kode pemulihan.</p>
    <?php else: ?>
      <form method="POST" action="<?= APP_URL ?>/admin/2fa/disable">
        <?= csrfField() ?>
        <div class="form-group">
          <label for="current_password">Konfirmasi password untuk menonaktifkan 2FA</label>
          <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-danger">Nonaktifkan 2FA</button>
      </form>
    <?php endif; ?>

    <p class="footer"><a href="<?= $dashboardUrl ?>">← Kembali ke dashboard</a></p>
  </div>
</div>
</body>
</html>
