<?php
/** @var string $title */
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
.auth-wrap{width:100%;max-width:420px;position:relative;z-index:1;}
.auth-logo{font-weight:800;font-size:1.35rem;letter-spacing:-.01em;margin-bottom:1.5rem;text-align:center;color:var(--ink);text-decoration:none;display:block;}
.auth-logo span{color:var(--green);}
.auth-card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:2.4rem;box-shadow:0 10px 30px rgba(12,59,43,.08);text-align:center;}
.auth-card h1{font-family:'Bricolage Grotesque',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:.4rem;}
.auth-card .sub{color:var(--muted);font-size:.85rem;margin-bottom:1.6rem;line-height:1.5;}
.code-input{width:100%;padding:.9rem 1rem;border:1.5px solid var(--line);border-radius:8px;font-family:var(--ff-body);font-size:1.5rem;letter-spacing:.4em;text-align:center;background:#fff;color:var(--ink);text-transform:uppercase;}
.code-input:focus{border-color:var(--green);outline:3px solid var(--green);outline-offset:2px;}
.btn{display:block;width:100%;padding:.85rem;margin-top:1.1rem;border:none;border-radius:8px;font-family:var(--ff-body);font-weight:700;font-size:.9rem;cursor:pointer;background:var(--ink);color:#fff;transition:background .15s;}
.btn:hover{background:#072A1E;}
.alert{padding:.75rem 1rem;border-radius:8px;font-size:.82rem;margin-bottom:1.2rem;text-align:left;}
.alert-error{background:#FDF0EF;color:#7A1C14;border:1px solid #F3C0BC;}
.hint{font-size:.75rem;color:var(--muted);margin-top:1rem;line-height:1.5;}
.auth-footer{text-align:center;margin-top:1.4rem;font-size:.8rem;}
.auth-footer a{color:var(--muted);text-decoration:none;}
.auth-footer a:hover{color:var(--green);}
</style>
</head>
<body>
<div class="auth-wrap">
  <a href="<?= APP_URL ?>/" class="auth-logo">btmd<span>.</span></a>
  <div class="auth-card">
    <h1>Verifikasi Dua Faktor</h1>
    <p class="sub">Buka aplikasi authenticator Anda dan masukkan 6 digit kode.<br>Kode berganti setiap 30 detik.</p>

    <?php if ($err = Session::getFlash('error')): ?>
      <div class="alert alert-error"><?= e($err) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/admin/2fa">
      <?= csrfField() ?>
      <input class="code-input" type="text" name="code" inputmode="text"
             placeholder="000000" autocomplete="one-time-code" required autofocus
             maxlength="9" pattern="[A-Za-z0-9\- ]{6,9}">
      <button type="submit" class="btn">Verifikasi &amp; Masuk</button>
    </form>

    <p class="hint">
      Kehilangan akses ke authenticator?<br>
      Masukkan salah satu <strong>kode recovery</strong> di kolom yang sama (format XXXX-XXXX).
    </p>

    <p class="auth-footer"><a href="<?= APP_URL ?>/login">← Kembali ke login</a></p>
  </div>
</div>
</body>
</html>
