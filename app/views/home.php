<?php
// Konten sampel (is_sample = 1) tidak ditampilkan di beranda: section portfolio/testimoni
// baru muncul setelah ada karya & testimoni asli di /admin.
$publicStats      = site_stats();
$realProjects     = max(0, (int) $publicStats['projects'] - (int) ($publicStats['sample_projects'] ?? 0));
$homePortfolio    = $portfolio;
$homeTestimonials = array_slice($testimonials, 0, 3);

// Ilustrasi per kategori layanan (public/assets/illustrations/service-*.svg)
$serviceArt = ['branding' => 'branding', 'uiux' => 'uiux', 'socmed' => 'social', 'motion' => 'motion', 'print' => 'print', 'webdev' => 'uiux'];
$artUrl = fn(?string $cat) => APP_URL . '/assets/illustrations/service-' . ($serviceArt[$cat ?? ''] ?? 'branding') . '.svg';

$capabilities = site_capabilities();

$caseWorks = array_slice($homePortfolio, 0, 4);

// Harga terendah per kategori; kategori tanpa paket berharga ditulis "Sesuai brief".
$priceFrom = [];
foreach ($services as $s) {
    if ($s['price_type'] !== 'custom' && (float) $s['price'] > 0) {
        $priceFrom[$s['category_slug']] = min($priceFrom[$s['category_slug']] ?? INF, (float) $s['price']);
    }
}

$hideFooterCta = true; // beranda sudah punya CTA penutup tepat sebelum footer

$seo = [
    'title'       => 'Desain & Web Development untuk Bisnis yang Ingin Tumbuh',
    'description' => 'Studio desain dan web development di Indonesia. Kami mengerjakan branding, UI/UX, social media, motion, serta front end dan back end sampai website online.',
    'canonical'   => APP_URL . '/',
    'jsonLd'      => [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => site_setting('site_name', APP_NAME),
        'url'      => APP_URL . '/',
        'logo'     => APP_URL . '/apple-touch-icon.png',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── SHARED (beranda) ───────────────────────────────────── */
h2.stitle{font-size:clamp(2.1rem,4.2vw,3.5rem);font-weight:600;letter-spacing:-.02em;line-height:1.04}
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
html.js .stagger > *{opacity:0;transform:translateY(18px);transition:opacity .55s ease,transform .55s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--i,0) * 80ms)}
html.js .stagger.visible > *{opacity:1;transform:none}

/* ── HERO: teks, lalu ilustrasi sketsa ke hasil jadi ─────────── */
.hero{padding:clamp(1.5rem,5vh,3rem) var(--edge) 5rem;position:relative;overflow:clip}
.hero-shader{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;-webkit-mask-image:linear-gradient(transparent,#000 14%,#000 72%,transparent);mask-image:linear-gradient(transparent,#000 14%,#000 72%,transparent)}
.hero-float{position:absolute;inset:0;pointer-events:none;color:var(--green)}
.hero-float svg{position:absolute;left:var(--x);top:var(--y);width:var(--s);height:var(--s);fill:none;stroke:currentColor;stroke-width:1.25;stroke-linejoin:round;opacity:.35}
@media(max-width:1000px){.hero-float{display:none}}
.hero-in{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);gap:3.5rem;align-items:center}
.hero h1{max-width:14ch;font-weight:600;font-size:clamp(2.7rem,5vw,4.4rem);line-height:1.02;letter-spacing:-.03em}
/* Tiap kata naik dari balik garisnya; padding menjaga ekor huruf g/p tidak terpotong */
.hw{display:inline-block;overflow:clip;padding-bottom:.16em;margin-bottom:-.16em;vertical-align:top}
.hw span{display:inline-block;animation:wordUp .9s cubic-bezier(.2,.8,.2,1) calc(var(--i) * 55ms) both}
@keyframes wordUp{from{transform:translateY(115%)}to{transform:none}}
.hero-desc{margin-top:1.5rem;max-width:42ch;font-size:1.18rem;line-height:1.6;color:var(--muted);animation:rise .9s cubic-bezier(.2,.8,.2,1) .25s both}
.hero-actions{display:flex;flex-wrap:wrap;align-items:center;gap:1rem 1.75rem;margin-top:2rem;animation:rise .9s cubic-bezier(.2,.8,.2,1) .33s both}
.hero-facts{display:flex;flex-wrap:wrap;gap:1rem 2.5rem;margin-top:2.5rem;padding-top:1.5rem;border-top:1px solid var(--line);animation:rise .9s cubic-bezier(.2,.8,.2,1) .4s both}
.hero-facts dt{font-size:.92rem;color:var(--muted)}
.hero-facts dd{margin-top:.15rem;font-weight:600;font-size:1.12rem;white-space:nowrap}
/* Ilustrasi: logo digambar, diberi warna, lalu dipakai di tas, aplikasi, dan kartu. Tanpa animasi yang terlihat adalah adegan akhirnya. */
.cmp{display:block;width:100%;height:auto;border:1px solid var(--cream);border-radius:16px;background:var(--white)}
.cmp > [class]{transform-box:fill-box;transform-origin:50% 50%}
.cm-bantu,.cm-garis,.cm-logo{opacity:0}
.cm-bantu{fill:none;stroke:var(--cream)}
.cm-garis{fill:none;stroke:var(--ink);stroke-width:2.5}
.cm-garis > *{stroke-dasharray:1;animation:cmGaris 12s cubic-bezier(.4,0,.2,1) infinite}
.cm-latar{fill:#F4B740}
.cm-bantu{animation:cmBantu 12s linear infinite}
.cm-garis{animation:cmTampil 12s linear infinite}
.cm-latar{animation:cmLatar 12s cubic-bezier(.4,0,.2,1) infinite}
.cm-logo{animation:cmLogo 12s cubic-bezier(.4,0,.2,1) infinite}
.cm-benda{animation:cmBenda 12s cubic-bezier(.2,.8,.2,1) calc(var(--d) * .18s) infinite backwards}
@keyframes cmBantu{0%{opacity:0}4%,20%{opacity:1}26%,100%{opacity:0}}
@keyframes cmGaris{0%,3%{stroke-dashoffset:1}15%,100%{stroke-dashoffset:0}}
@keyframes cmTampil{0%,17%{opacity:1}21%,100%{opacity:0}}
@keyframes cmLogo{0%,14%{opacity:0;transform:none}19%,26%{opacity:1;transform:none}33%,100%{opacity:0;transform:scale(.4)}}
@keyframes cmLatar{0%,25%{opacity:1;transform:scale(0)}35%,93%{opacity:1;transform:none}98%,100%{opacity:0;transform:none}}
@keyframes cmBenda{0%,30%{opacity:0;transform:translateY(70px)}38%,92%{opacity:1;transform:none}96%,100%{opacity:0;transform:none}}
@media(prefers-reduced-motion:reduce){.cmp *{animation:none!important}}
.work-by{margin-top:.6rem;font-size:.92rem;color:var(--muted)}
.work-link{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem 0 .2rem;border-bottom:1.5px solid currentColor;font-weight:600;transition:gap .3s cubic-bezier(.2,.8,.2,1)}
.work-link:hover,.case:hover .work-link{gap:.9rem}
.pf-media{display:block;aspect-ratio:16/10;background:var(--cream-2);overflow:hidden}
.pf-media img{width:100%;height:100%;object-fit:cover;object-position:0 0}
.pf-media img.pf-art{object-fit:contain;padding:1.5rem}

/* ── KARYA: kartu bertumpuk ────────────────────────── */
.cases{display:grid;gap:2rem;margin-top:3rem}
.case{display:grid;grid-template-columns:1.45fr 1fr;overflow:hidden;border-radius:20px;background:var(--white);border:1px solid var(--line);transform-origin:50% 0}
.case .pf-media{margin:1.25rem 0 1.25rem 1.25rem;border-radius:10px;border:1px solid var(--line);align-self:center}
.case-body{display:flex;flex-direction:column;align-items:flex-start;padding:2.5rem}
.case h3{font-weight:600;font-size:clamp(1.5rem,2.5vw,2.2rem);line-height:1.1;letter-spacing:-.015em}
.case p{margin-top:1rem;line-height:1.7}
.case .work-by{margin-top:.6rem}
.case .work-link{margin-top:auto}

/* ── INDEKS DISIPLIN ────────────────────────────────────── */
.idx{list-style:none;margin:3.25rem 0 0;padding:0;border-top:1.5px solid var(--ink)}
.idx-row{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1.5fr) 10.5rem 2.75rem;align-items:center;gap:2rem;padding:1.6rem 1.25rem;border-bottom:1px solid var(--line);transition:background .25s,color .25s}
.idx-price{font-family:var(--fh);font-weight:600;font-size:1.1rem;font-variant-numeric:tabular-nums}
.idx-price small{display:block;font-family:var(--fb);font-weight:400;font-size:.82rem;color:var(--muted)}
.idx-name{font-family:var(--fh);font-weight:600;font-size:clamp(1.35rem,2.5vw,2.1rem);line-height:1.08;letter-spacing:-.015em}
.idx-desc{font-size:.9rem;line-height:1.6;color:var(--muted)}
.idx-arrow{display:flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;border:1px solid var(--line);border-radius:50%;transition:transform .3s cubic-bezier(.2,.8,.2,1),background .2s,border-color .2s,color .2s}
.idx-row:hover,.idx-row:focus-visible{background:var(--ink);color:#fff}
.idx-name{transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.idx-row:hover .idx-name,.idx-row:focus-visible .idx-name{transform:translateX(.5rem)}
.idx-row:hover .idx-desc,.idx-row:focus-visible .idx-desc,.idx-row:hover .idx-price small,.idx-row:focus-visible .idx-price small{color:#A9B8AE}
.idx-row:hover .idx-arrow,.idx-row:focus-visible .idx-arrow{background:var(--accent);border-color:var(--accent);color:var(--ink);transform:rotate(-45deg)}

/* ── JANJI KERJA ────────────────────────────────── */
.duo{background:var(--paper);color:var(--ink);padding:6rem clamp(1rem,4vw,3rem)}
.duo-inner{display:grid;grid-template-columns:1fr 1.4fr;gap:4rem;max-width:var(--container);margin:0 auto}
.duo h2.stitle{color:var(--ink)}
.why-list{list-style:none}
.why-item{padding:1.75rem 0;border-top:1px solid rgba(12,59,43,.18)}
.why-item:first-child{padding-top:0;border-top:0}
.why-item h3{margin-bottom:.45rem;font-weight:600;font-size:1.35rem;letter-spacing:-.01em}
.why-item p{max-width:56ch;line-height:1.7;color:var(--muted)}

/* ── PROCESS ────────────────────────────────────────────── */
.proc-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:1.5rem;margin-top:3.5rem;list-style:none;padding:0}
.proc-step{position:relative;padding-top:1.4rem}
.proc-step::before{content:'';position:absolute;left:0;right:0;top:0;height:1.5px;background:var(--ink);transform-origin:0 50%;transform:scaleX(0);transition:transform .9s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--i,0) * 120ms + .1s)}
html:not(.js) .proc-step::before,.stagger.visible .proc-step::before{transform:none}
.proc-num{font-family:var(--fm);font-size:.75rem;color:var(--green);margin-bottom:2.25rem}
.proc-t{font-family:var(--fh);font-weight:600;font-size:1.2rem;letter-spacing:-.005em;margin-bottom:.4rem}
.proc-d{font-size:.86rem;color:var(--muted);line-height:1.65}

/* ── TESTIMONIALS (hanya testimoni asli) ────────────────── */
.testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.testi-card{background:#fff;border:1px solid var(--line);border-radius:24px;padding:1.9rem;display:flex;flex-direction:column;margin:0}
.testi-stars{color:#A16207;font-size:.85rem;letter-spacing:.1em;margin-bottom:.85rem}
.testi-body{font-family:var(--fh);font-weight:500;font-size:1.15rem;line-height:1.45;color:var(--ink);margin:0 0 1.5rem;flex:1}
.testi-author{display:flex;align-items:center;gap:.75rem}
.testi-av{width:42px;height:42px;border-radius:50%;background:var(--ink);color:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-weight:800;font-size:.8rem}
.testi-nm{font-weight:600;font-size:.9rem}
.testi-role{font-size:.8rem;color:var(--muted)}

/* ── FAQ ────────────────────────────────────────────────── */
.faq-grid{display:grid;grid-template-columns:.85fr 1.15fr;gap:5rem;align-items:start}
.faq-side{position:sticky;top:calc(var(--nav-h) + 2rem)}
.faq-side p{color:var(--muted);line-height:1.8;margin-top:1rem;max-width:36ch}
.faq-side .btn{margin-top:1.75rem}
.faq-list{border-top:1px solid var(--line)}
.faq-item{border-bottom:1px solid var(--line)}
.faq-item summary{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;padding:1.5rem 0;cursor:pointer;list-style:none;font-family:var(--fh);font-weight:700;font-size:1.08rem;letter-spacing:0}
.faq-item summary::-webkit-details-marker{display:none}
.faq-item summary::after{content:'+';flex-shrink:0;width:36px;height:36px;border-radius:50%;border:1.5px solid var(--ink);display:flex;align-items:center;justify-content:center;font-family:var(--fb);font-weight:400;font-size:1.35rem;line-height:1;transition:transform .25s,background .2s}
.faq-item[open] summary::after{transform:rotate(45deg);background:var(--accent);border-color:var(--accent)}
.faq-item summary:hover::after{background:var(--accent);border-color:var(--accent)}
.faq-item summary:focus-visible{outline:2px solid var(--ink);outline-offset:4px;border-radius:4px}
.faq-a{padding:0 3.5rem 1.6rem 0;color:var(--muted);font-size:.95rem;line-height:1.8}

/* ── CTA ────────────────────────────────────────────────── */
.cta-big{background:var(--mint);padding:7rem clamp(1rem,4vw,3rem)}
.cta-big-inner{max-width:var(--container);margin:0 auto}
.cta-big h2{font-family:var(--fh);font-weight:600;font-size:clamp(2.6rem,6.4vw,5.8rem);line-height:.98;letter-spacing:-.02em;color:var(--ink);max-width:14ch}
.cta-big-row{display:flex;align-items:flex-end;justify-content:space-between;gap:2rem;flex-wrap:wrap;margin-top:2.5rem}
.cta-big p{color:var(--ink);font-size:1.02rem;line-height:1.75;max-width:46ch}
.cta-big-btns{display:flex;gap:.85rem;flex-wrap:wrap}

/* ── FLASH ──────────────────────────────────────────────── */
.flash-success{position:fixed;top:calc(var(--nav-h) + .75rem);left:50%;transform:translateX(-50%);z-index:300;min-width:300px;text-align:center;background:#EAFBE0;color:#1F5C0F;border:1px solid #BFE6A8;padding:.85rem 1.25rem;border-radius:12px;font-size:.9rem;box-shadow:var(--shadow);transition:opacity .4s}

/* ── RESPONSIVE ─────────────────────────────────────────── */
@media(max-width:1024px){
  .idx-row{grid-template-columns:minmax(0,1fr) auto;gap:.5rem 1.5rem}
  .idx-desc{grid-column:1/-1;grid-row:2}
  .idx-arrow{display:none}
  .duo-inner{grid-template-columns:1fr;gap:2.5rem}
  .proc-grid{grid-template-columns:repeat(3,1fr);row-gap:2.5rem}
  .faq-grid{grid-template-columns:1fr;gap:3rem}
  .faq-side{position:static}
}
@media(max-width:900px){
  .hero{padding-bottom:3.5rem}
  .hero-in{grid-template-columns:1fr;gap:2.5rem}
  .hero-facts{gap:1rem 1.75rem;margin-top:2rem}
}
@media(max-width:768px){
  .case{grid-template-columns:1fr}
  .case .pf-media{margin:.75rem .75rem 0}
  .case-body{padding:1.5rem 1.25rem 1.75rem}
  .case .work-link{margin-top:1.25rem}
  .idx-row{padding-inline:.25rem}
  .duo,.cta-big{padding-block:4.5rem}
  .faq-a{padding-right:0}
}
@media(max-width:600px){
  .proc-grid{grid-template-columns:1fr 1fr}
  .cta-big-btns{width:100%;flex-direction:column}
  .cta-big-btns a{text-align:center}
}
</style>
</head>
<body>

<?php $activeNav = ''; require VIEW_PATH . '/partials/nav.php'; ?>

<?php if ($flash = Session::getFlash('success')): ?>
  <div class="flash-success" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php
// Baris "untuk siapa": nama klien dan tahun apa adanya dari data karya.
$workBy = fn(array $p): string => implode(', ', array_filter([$p['client_name'] ?? '', $p['year'] ?? '']));
$workUrl = fn(array $p): string => APP_URL . '/portfolio/' . rawurlencode($p['slug']);
?>
<!-- ── HERO ──────────────────────────────────────────────── -->
<main id="main">
<section class="hero">
  <canvas class="hero-shader" aria-hidden="true"></canvas>
  <?php // Hiasan: tiap simbol bergeser mengikuti kursor dengan kedalaman berbeda (public/js/motion.js). [bentuk, kiri, atas, ukuran, kedalaman]
  $floaters = [
      ['<path d="M12 2 22 12 12 22 2 12Z"/><path d="M12 8l4 4-4 4-4-4Z" fill="currentColor"/>', '3%', '93%', '1.5rem', 0.5],
      ['<path d="M12 2 21 7v10l-9 5-9-5V7Z"/>', '46%', '8%', '1.4rem', 1],
      ['<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4.5"/>', '62%', '4%', '1.6rem', 1.5],
      ['<path d="M12 2 22 12 12 22 2 12Z"/>', '72%', '93%', '1.2rem', 1.5],
      ['<path d="M12 3 22 21H2Z"/>', '88%', '88%', '1.6rem', 1.2],
      ['<path d="M3 3h18v18H3Z"/>', '56%', '90%', '1rem', 2],
      ['<path d="M12 2 22 9.5 18 21H6L2 9.5Z"/>', '90%', '5%', '1.4rem', 1],
  ]; ?>
  <div class="hero-float" aria-hidden="true">
    <?php foreach ($floaters as [$shape, $x, $y, $size, $depth]): ?>
      <svg viewBox="0 0 24 24" data-depth="<?= $depth ?>" style="--x:<?= $x ?>;--y:<?= $y ?>;--s:<?= $size ?>"><?= $shape ?></svg>
    <?php endforeach; ?>
  </div>
  <div class="hero-in">
    <div class="hero-txt">
      <h1><?php foreach (explode(' ', 'Dari logo sampai website bisnis Anda, cukup satu tim') as $i => $w): ?><?= $i ? ' ' : '' ?><span class="hw"><span style="--i:<?= $i ?>"><?= e($w) ?></span></span><?php endforeach; ?></h1>
      <p class="hero-desc">Desainer dan developer kami bekerja bersama, jadi Anda tidak perlu mencari dan mengatur keduanya sendiri. Lingkup dan harga tertulis sebelum pengerjaan dimulai.</p>
      <div class="hero-actions">
        <a href="<?= e(site_start_project_url()) ?>" class="btn btn-accent btn-lg" data-cta="hero-start-project">Mulai Proyek</a>
        <?php if ($homePortfolio): ?>
          <a href="<?= APP_URL ?>/portfolio" class="work-link" data-cta="hero-portfolio">Lihat Portfolio</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/services" class="work-link" data-cta="hero-services">Lihat Layanan</a>
        <?php endif; ?>
      </div>
      <dl class="hero-facts">
        <div><dt>Konsultasi</dt><dd>Gratis</dd></div>
        <?php foreach (['branding' => 'Brand mulai', 'webdev' => 'Website mulai'] as $k => $label): if (isset($priceFrom[$k])): ?>
          <div><dt><?= $label ?></dt><dd><?= e(formatRupiah($priceFrom[$k])) ?></dd></div>
        <?php endif; endforeach; ?>
      </dl>
    </div>
    <div class="hero-art">
      <svg class="cmp" viewBox="0 0 500 400" aria-hidden="true">
        <defs>
          <symbol id="lg" viewBox="0 0 100 100"><path d="M0 50A50 50 0 0 1 50 0V50Z"/><circle cx="75" cy="25" r="25"/><circle cx="25" cy="75" r="25"/><path d="M50 50H100A50 50 0 0 1 50 100Z"/></symbol>
        </defs>
        <g class="cm-bantu"><path d="M150 0V400M250 0V400M350 0V400M0 100H500M0 200H500M0 300H500M50 0L450 400M450 0L50 400"/><circle cx="250" cy="200" r="100"/></g>
        <g class="cm-garis"><path pathLength="1" d="M150 200A100 100 0 0 1 250 100V200Z"/><circle pathLength="1" cx="300" cy="150" r="50"/><circle pathLength="1" cx="200" cy="250" r="50"/><path pathLength="1" d="M250 200H350A100 100 0 0 1 250 300Z"/></g>
        <circle class="cm-latar" cx="250" cy="200" r="330"/>
        <g class="cm-logo"><path d="M150 200A100 100 0 0 1 250 100V200Z" fill="#0C3B2B"/><circle cx="300" cy="150" r="50" fill="#E4572E"/><circle cx="200" cy="250" r="50" fill="#17744F"/><path d="M250 200H350A100 100 0 0 1 250 300Z" fill="#0C3B2B"/></g>
        <g class="cm-benda" style="--d:0"><path d="M108 128V104a37 37 0 0 1 74 0v24" fill="none" stroke="#072A1E" stroke-width="7"/><path d="M58 124H232L244 330H46Z" fill="#0C3B2B"/><path d="M200 124H232L244 330H212Z" fill="#072A1E"/><use href="#lg" x="88" y="182" width="84" height="84" fill="#FBFBF8"/></g>
        <g class="cm-benda" style="--d:1"><rect x="304" y="42" width="148" height="296" rx="22" fill="#072A1E"/><rect x="311" y="49" width="134" height="282" rx="16" fill="#FBFBF8"/><use href="#lg" x="364" y="64" width="28" height="28" fill="#0C3B2B"/><g><rect x="321" y="106" width="54" height="66" rx="8" fill="#9DF5B4"/><circle cx="348" cy="139" r="16" fill="#0C3B2B"/><rect x="381" y="106" width="54" height="66" rx="8" fill="#E4572E"/><path d="M392 152a16 16 0 0 1 32 0Z" fill="#FBFBF8"/><rect x="321" y="178" width="54" height="66" rx="8" fill="#F4B740"/><path d="M334 225V197h28Z" fill="#0C3B2B"/><rect x="381" y="178" width="54" height="66" rx="8" fill="#17744F"/><rect x="396" y="199" width="24" height="24" rx="4" fill="#F4B740"/></g><rect x="321" y="250" width="114" height="42" rx="8" fill="#F0F4F0"/><circle cx="340" cy="271" r="10" fill="#E4572E"/><path d="M358 266h52M358 277h32" stroke="#9FADA5" stroke-width="4" stroke-linecap="round"/><path d="M356 315h44" stroke="#072A1E" stroke-width="4" stroke-linecap="round"/></g>
        <g class="cm-benda" style="--d:2"><g transform="rotate(-7 250 304)"><rect x="172" y="260" width="164" height="96" rx="8" fill="#072A1E" opacity=".18" transform="translate(4 7)"/><rect x="172" y="260" width="164" height="96" rx="8" fill="#FBFBF8"/><use href="#lg" x="188" y="284" width="48" height="48" fill="#E4572E"/><path d="M254 298h62M254 310h44M254 322h52" stroke="#9FADA5" stroke-width="4" stroke-linecap="round"/></g></g>
      </svg>
    </div>
  </div>
</section>

<?php if ($caseWorks): ?>
<!-- ── KARYA ──────────────────────────────────────────────── -->
<section class="section tone-coral" id="karya">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Karya pilihan</div>
        <h2 class="stitle">Yang sudah <em>kami kerjakan</em></h2>
      </div>
      <a href="<?= APP_URL ?>/portfolio" class="btn btn-outline">Semua Portfolio →</a>
    </div>
    <div class="cases">
      <?php foreach ($caseWorks as $p): $img = (string) ($p['cover_image'] ?? ''); ?>
        <a class="case" href="<?= e($workUrl($p)) ?>">
          <span class="pf-media">
            <?php if ($img !== ''): ?>
              <img src="<?= APP_URL ?>/uploads/<?= e($img) ?>" alt="Tampilan <?= e($p['title']) ?>" loading="lazy">
            <?php else: ?>
              <img class="pf-art" src="<?= e($artUrl($p['category_slug'] ?? null)) ?>" alt="" loading="lazy">
            <?php endif; ?>
          </span>
          <div class="case-body">
            <h3><?= e($p['title']) ?></h3>
            <p class="work-by"><?= e($workBy($p)) ?></p>
            <p><?= e($p['description']) ?></p>
            <span class="work-link">Baca studi kasus <span aria-hidden="true">→</span></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── INDEKS DISIPLIN ─────────────────────────────────────── -->
<section class="section" id="layanan">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Desain dan development</div>
        <h2 class="stitle">Layanan dan <em>harga mulainya</em></h2>
        <p class="ssub">Harga akhir tertulis di penawaran sebelum pengerjaan dimulai.<?php if (site_setting('pricing_intro') === '1'): ?> Yang tampil di sini harga perkenalan.<?php endif; ?></p>
      </div>
      <a href="<?= APP_URL ?>/services" class="btn btn-outline">Lihat paket & harga →</a>
    </div>
    <ol class="idx reveal stagger">
      <?php foreach ($capabilities as $i => [$cat, $name, $desc]): ?>
        <li style="--i:<?= $i ?>">
          <a class="idx-row" href="<?= APP_URL ?>/services#<?= e($cat) ?>" data-art="<?= e($artUrl($cat)) ?>">
            <span class="idx-name"><?= e($name) ?></span>
            <span class="idx-desc"><?= e($desc) ?></span>
            <span class="idx-price"><?php if (isset($priceFrom[$cat])): ?><small>Mulai dari</small><?= e(formatRupiah($priceFrom[$cat])) ?><?php else: ?>Sesuai brief<?php endif; ?></span>
            <span class="idx-arrow" aria-hidden="true">→</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- ── PROCESS ────────────────────────────────────────────── -->
<section class="section tone-amber" id="proses">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow">Cara kerja</div>
      <h2 class="stitle">Dari obrolan pertama <em>sampai online</em></h2>
    </div>
    <div class="proc-lay">
    <ol class="proc-grid reveal stagger">
      <?php
      $steps = [
        ['Konsultasi',   'Ceritakan apa yang ingin Anda capai. Sesi ini gratis dan tidak mengikat.'],
        ['Penawaran',    'Anda menerima proposal berisi lingkup, harga, dan timeline. Kami targetkan paling lama 24 jam setelah brief masuk.'],
        ['Pembayaran',   'Anda membayar di awal sesuai penawaran. Kami mulai bekerja setelah pembayarannya kami konfirmasi.'],
        ['Desain & build', 'Kami mengerjakan desainnya, lalu membangunnya jadi kode. Progresnya kami kabarkan berkala lewat WhatsApp atau email.'],
        ['Rilis',        'Setelah Anda menyetujui hasilnya, kami menyerahkan file final atau meng-online-kan website. Revisi mengikuti ketentuan paket.'],
      ];
      foreach ($steps as $i => [$t, $d]): ?>
        <li class="proc-step" style="--i:<?= $i ?>">
          <div class="proc-num" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></div>
          <div class="proc-t"><?= e($t) ?></div>
          <p class="proc-d"><?= e($d) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
      <?php // Adegan dirakit oleh public/js/motion.js; tersembunyi bila animasi tidak aktif. ?>
      <div class="scene" aria-hidden="true">
        <div class="sc-bar"><i></i><i></i><i></i><span></span><b>Online</b></div>
        <div class="sc-view">
          <div class="sc-l sc-brief"><p>Kami butuh website untuk kedai kopi.</p><p class="me">Siapa pelanggannya, dan apa yang harus mereka lakukan di sana?</p><p>Anak kantoran. Lihat menu, lalu pesan.</p></div>
          <div class="sc-l sc-doc"><h3>Penawaran</h3><p>Lingkup <b>tertulis</b></p><p>Harga <b>disepakati</b></p><p>Timeline <b>bertanggal</b></p></div>
          <div class="sc-l sc-pay"><i>✓</i><strong>Pembayaran dikonfirmasi</strong><span>Pengerjaan dimulai</span></div>
          <div class="sc-l sc-site sc-wire"><?= str_repeat('<div></div>', 6) ?></div>
          <div class="sc-l sc-site sc-color"><?= str_repeat('<div></div>', 6) ?></div>
          <div class="sc-l sc-code">&lt;<em>section</em> class="hero"&gt;
  &lt;<em>h1</em>&gt;Kopi untuk jam sibuk&lt;/<em>h1</em>&gt;
  &lt;<em>a</em> href="/pesan"&gt;Pesan&lt;/<em>a</em>&gt;
&lt;/<em>section</em>&gt;</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── JANJI KERJA ────────────────────────────────────────── -->
<section class="duo tone-coral">
  <div class="duo-inner">
    <div class="reveal">
      <div class="eyebrow">Janji kerja</div>
      <h2 class="stitle">Yang Anda dapat di <em>setiap proyek</em></h2>
    </div>
    <ul class="why-list reveal stagger">
      <?php
      $whys = [
        ['Timeline disepakati di awal', 'Tahapan dan tanggalnya kami tulis sebelum mulai, dari brief sampai rilis.'],
        ['File dan source code diserahkan', 'Isinya sesuai paket, lengkap dengan panduan supaya tim Anda bisa memakainya sendiri.'],
        ['Satu kontak untuk semuanya', 'Urusan desain dan development lewat kontak yang sama, karena desain yang Anda setujui juga kami yang membangun.'],
      ];
      foreach ($whys as $i => [$t, $d]): ?>
        <li class="why-item" style="--i:<?= $i ?>">
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php if ($homeTestimonials): ?>
<!-- ── TESTIMONIALS ───────────────────────────────────────── -->
<section class="section" style="background:var(--cream-2)">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow">Testimoni</div>
      <h2 class="stitle">Kata <em>klien kami</em></h2>
    </div>
    <div class="testi-grid reveal stagger">
      <?php foreach ($homeTestimonials as $i => $t): ?>
        <figure class="testi-card" style="--i:<?= $i ?>">
          <div class="testi-stars" aria-label="Rating <?= (int) $t['rating'] ?> dari 5"><?= str_repeat('★', max(1, min(5, (int) $t['rating']))) ?></div>
          <blockquote class="testi-body">“<?= e($t['content']) ?>”</blockquote>
          <figcaption class="testi-author">
            <div class="testi-av" aria-hidden="true"><?= e(strtoupper(mb_substr($t['client_name'], 0, 2))) ?></div>
            <div>
              <div class="testi-nm"><?= e($t['client_name']) ?></div>
              <div class="testi-role"><?= e($t['client_title'] ?? '') ?></div>
            </div>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── FAQ ────────────────────────────────────────────────── -->
<section class="section tone-amber"<?= $homeTestimonials ? '' : ' style="background:var(--cream-2)"' ?>>
  <div class="s-inner faq-grid">
    <div class="faq-side reveal">
      <div class="eyebrow">Tanya jawab</div>
      <h2 class="stitle">Pertanyaan yang <em>sering ditanya</em></h2>
      <p>Kalau pertanyaan Anda tidak ada di daftar ini, tanyakan langsung ke kami.</p>
      <a href="<?= e(site_wa_url('Halo BTMD, saya punya pertanyaan yang belum ada di FAQ.')) ?>" class="btn btn-outline" target="_blank" rel="noopener" data-cta="home-faq-wa">Tanya via WhatsApp →</a>
    </div>
    <div class="faq-list reveal">
      <?php foreach (site_faqs() as $i => [$q, $a]): ?>
        <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
          <summary><?= e($q) ?></summary>
          <p class="faq-a"><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CTA ────────────────────────────────────────────────── -->
<section class="cta-big tone-coral">
  <div class="cta-big-inner reveal">
    <div class="eyebrow">Mulai proyek</div>
    <h2 data-words>Punya brief? <em>Kirim ke kami</em></h2>
    <div class="cta-big-row">
      <p>Konsultasinya gratis dan tidak mengikat. Kami dampingi dari brief pertama sampai Anda menerima desain final atau website Anda online.</p>
      <div class="cta-big-btns">
        <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="home-cta-start">Konsultasi Gratis →</a>
        <a href="<?= e(site_wa_url('Halo BTMD, saya ingin memulai proyek.')) ?>" class="btn-cta-g" target="_blank" rel="noopener" data-cta="home-cta-wa">Chat WhatsApp</a>
      </div>
    </div>
  </div>
</section>

</main>

<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
/* Scroll reveal (anak .stagger ikut muncul bertahap lewat --i) */
if (typeof IntersectionObserver !== 'undefined') {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.07 });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
}

/* Flash otomatis hilang */
const flash = document.querySelector('.flash-success');
if (flash) setTimeout(() => flash.style.opacity = '0', 3500);
</script>

<script src="<?= APP_URL ?>/js/hero-shader.js?v=<?= filemtime(ROOT_PATH . '/public/js/hero-shader.js') ?>"></script>
<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
