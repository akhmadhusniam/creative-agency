<?php
// Satu tampilan untuk semua status error. Dipanggil lewat abort(); variabel:
// $status, $heading, $message, $detail (hanya terisi saat APP_DEBUG).
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $status ?> — <?= e($heading) ?> | <?= e(APP_NAME) ?></title>
<meta name="robots" content="noindex">
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
body{background:var(--ink);color:#fff;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:2rem;overflow:hidden}
.bg-num{position:fixed;font-family:var(--fh);font-weight:800;font-size:40vw;color:rgba(255,255,255,.03);line-height:1;pointer-events:none;user-select:none;z-index:0}
.content{position:relative;z-index:1;max-width:560px}
.icon{font-size:3.5rem;margin-bottom:1.5rem;animation:float 3s ease-in-out infinite}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
.label{font-family:var(--fm);font-size:.7rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--accent);margin-bottom:1rem;display:flex;align-items:center;justify-content:center;gap:.5rem}
.label-line{width:2rem;height:2px;background:var(--accent)}
h1{font-family:var(--fh);font-weight:800;font-size:clamp(2rem,5vw,3.4rem);letter-spacing:-.005em;line-height:1.08;margin-bottom:1rem}
p{font-size:.95rem;color:#B7C7BC;line-height:1.8;margin-bottom:2.25rem;max-width:42ch;margin-left:auto;margin-right:auto}
.actions{display:flex;gap:.85rem;justify-content:center;flex-wrap:wrap}
.btn-light{padding:.8rem 1.6rem;border:1.5px solid rgba(255,255,255,.35);color:#fff;border-radius:10px;font-family:var(--fm);font-weight:700;font-size:.8rem;letter-spacing:.03em;text-transform:uppercase;background:none;cursor:pointer;transition:background .15s,border-color .15s}
.btn-light:hover{background:rgba(255,255,255,.08);border-color:#fff}
.quick-links{margin-top:3rem;display:flex;gap:1.5rem;justify-content:center;flex-wrap:wrap}
.quick-links a{font-family:var(--fm);font-size:.78rem;color:#8FA697;text-decoration:none;transition:color .15s}
.quick-links a:hover{color:var(--accent)}
.ref{font-size:.8rem;color:#8FA697;margin-top:-1.25rem}
.ref code{font-family:var(--fm);color:var(--accent);letter-spacing:.08em}
.debug{text-align:left;font-family:var(--fm);font-size:.72rem;color:#FCD9D6;background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:1rem;margin:0 0 2rem;white-space:pre-wrap;word-break:break-word}
</style>
</head>
<body>
<div class="bg-num" aria-hidden="true"><?= $status ?></div>
<div class="content">
  <div class="icon" aria-hidden="true">◈</div>
  <div class="label"><span class="label-line"></span>Error <?= $status ?><span class="label-line"></span></div>
  <h1><?= e($heading) ?></h1>
  <p><?= e($message) ?></p>
  <?php if ($status >= 500 || $status === 419): ?>
    <p class="ref">Kode referensi <code><?= e(request_id()) ?></code> — sebutkan kode ini saat menghubungi kami.</p>
  <?php endif; ?>
  <?php if ($detail !== ''): ?>
    <pre class="debug"><?= e($detail) ?></pre>
  <?php endif; ?>
  <div class="actions">
    <?php if ($status === 419): ?>
      <a href="javascript:history.back()" class="btn btn-accent">← Kembali ke Formulir</a>
    <?php else: ?>
      <a href="<?= APP_URL ?>/" class="btn btn-accent">← Kembali ke Beranda</a>
    <?php endif; ?>
    <a href="<?= e(function_exists('site_wa_url') ? site_wa_url('Halo, saya mengalami error ' . $status . ' di website (kode ' . request_id() . ').') : APP_URL . '/contact') ?>" class="btn-light" target="_blank" rel="noopener">💬 Tanya via WhatsApp</a>
  </div>
  <div class="quick-links">
    <a href="<?= APP_URL ?>/services">Layanan</a>
    <a href="<?= APP_URL ?>/portfolio">Portfolio</a>
    <a href="<?= APP_URL ?>/contact">Kontak</a>
  </div>
</div>
</body>
</html>
