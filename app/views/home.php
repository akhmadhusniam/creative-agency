<?php
// Konten sampel (is_sample = 1) tidak ditampilkan di beranda: section portfolio/testimoni
// baru muncul setelah ada karya & testimoni asli di /admin.
// shortcut: filter di view setelah LIMIT 6 controller, entri asli di luar 6 teratas tidak ikut; pindah ke SQL bila sampel banyak.
$publicStats      = site_stats();
$realProjects     = max(0, (int) $publicStats['projects'] - (int) ($publicStats['sample_projects'] ?? 0));
$homePortfolio    = array_slice(array_values(array_filter($portfolio, fn($p) => empty($p['is_sample']))), 0, 3);
$homeTestimonials = array_slice(array_values(array_filter($testimonials, fn($t) => empty($t['is_sample']))), 0, 3);

// Ilustrasi per kategori layanan (public/assets/illustrations/service-*.svg)
$serviceArt = ['branding' => 'branding', 'uiux' => 'uiux', 'socmed' => 'social', 'motion' => 'motion', 'print' => 'print'];
$artUrl = fn(?string $cat) => APP_URL . '/assets/illustrations/service-' . ($serviceArt[$cat ?? ''] ?? 'branding') . '.svg';

$disciplines = ['Branding', 'UI/UX Design', 'Social Media', 'Motion & Video', 'Print', 'Packaging'];
$capabilities = [
    ['branding', 'Branding & Identity', ['Logo', 'Brand guideline', 'Stationery']],
    ['uiux',     'UI/UX Design',        ['Landing page', 'Aplikasi mobile', 'Design system']],
    ['socmed',   'Social Media',        ['Template feed', 'Story', 'Highlight cover']],
    ['motion',   'Motion & Video',      ['Animasi logo', 'Motion infografis', 'Video pendek']],
    ['print',    'Print & Packaging',   ['Kemasan', 'Brosur', 'Merchandise']],
];

$hideFooterCta = true; // beranda sudah punya CTA penutup tepat sebelum footer
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Creative Studio — Identitas Visual yang Berbicara untuk Bisnis Anda</title>
<meta name="description" content="Studio desain profesional Indonesia. Branding, UI/UX, Social Media Design, Motion Graphic — dikerjakan dengan presisi dan tujuan.">
<meta property="og:title" content="Creative Studio — Identitas Visual yang Berbicara">
<meta property="og:description" content="Studio desain profesional Indonesia untuk bisnis yang ingin tampil lebih kuat dan berkesan.">
<link rel="preload" as="image" href="<?= APP_URL ?>/assets/backgrounds/hero-foil-dark.webp" media="(min-width:901px)" fetchpriority="high">
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── SHARED (beranda) ───────────────────────────────────── */
h2.stitle{font-size:clamp(2.2rem,4.6vw,3.8rem);letter-spacing:-.045em;line-height:1.02}
h2.stitle .serif{font-size:1.08em;letter-spacing:-.02em}
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
html.js .stagger > *{opacity:0;transform:translateY(18px);transition:opacity .55s ease,transform .55s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--i,0) * 80ms)}
html.js .stagger.visible > *{opacity:1;transform:none}

/* ── HERO ───────────────────────────────────────────────── */
.hero{
  min-height:calc(100svh - var(--header-offset));
  background:
    radial-gradient(ellipse 62% 78% at 82% 60%, rgba(200,255,77,.11), transparent 72%),
    radial-gradient(ellipse 58% 62% at 6% 12%, rgba(82,124,97,.22), transparent 74%),
    linear-gradient(158deg, #122A1C 0%, #10251A 56%, #0D2015 100%);
  display:flex;flex-direction:column;justify-content:center;
  padding:4.5rem clamp(1rem,4vw,3rem) 3rem;overflow:hidden;
}
/* Background foto hanya desktop; mobile tetap CSS-only agar LCP ringan.
   Sumber: Pexels / Tim Mossholder — bebas komersial, atribusi opsional. */
@media(min-width:901px){
  .hero{
    background:
      linear-gradient(90deg, rgba(18,42,28,.97) 0%, rgba(18,42,28,.9) 40%, rgba(18,42,28,.7) 75%, rgba(18,42,28,.55) 100%),
      radial-gradient(ellipse 62% 78% at 82% 60%, rgba(200,255,77,.11), transparent 72%),
      image-set(url('<?= APP_URL ?>/assets/backgrounds/hero-foil-dark.webp') type('image/webp'), url('<?= APP_URL ?>/assets/backgrounds/hero-foil-dark.jpg') type('image/jpeg'));
    background-size:cover;background-position:center;background-repeat:no-repeat;
  }
}
.hero-inner{display:grid;grid-template-columns:1.1fr .9fr;column-gap:3rem;max-width:var(--container);margin:0 auto;width:100%;align-items:end}
.hero-tag{
  grid-column:1/-1;justify-self:start;
  display:inline-flex;align-items:center;gap:.55rem;margin-bottom:1.75rem;
  padding:.4rem .85rem;border-radius:999px;background:rgba(200,255,77,.08);border:1px solid rgba(200,255,77,.28);
  font-size:.78rem;font-weight:600;color:var(--accent);
}
.hero-tag-dot{width:7px;height:7px;border-radius:50%;background:var(--accent);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.45;transform:scale(1.5)}}
.hero h1{
  grid-column:1/-1;max-width:17ch;
  font-family:var(--fh);font-weight:800;font-size:clamp(2.6rem,6.6vw,6rem);line-height:.98;letter-spacing:-.05em;color:#fff;margin-bottom:2rem;
}
.hero h1 .serif{color:var(--accent);font-size:1.1em;letter-spacing:-.025em;padding-right:.04em}
.hero-desc{color:#C7D4CB;font-size:1.08rem;line-height:1.75;max-width:46ch;margin-bottom:2rem}
.hero-actions{display:flex;gap:.85rem;flex-wrap:wrap}
.hero-visual{display:flex;justify-content:flex-end;margin-top:-6rem}
.hero-visual img{width:100%;max-width:520px;height:auto;filter:drop-shadow(0 30px 38px rgba(0,0,0,.3));animation:float 7s ease-in-out infinite}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
.hero-stats{
  max-width:var(--container);margin:3.25rem auto 0;width:100%;
  display:grid;grid-auto-flow:column;grid-auto-columns:1fr;
  border-top:1px solid rgba(255,255,255,.12);
}
.hero-stat{padding:1.5rem 1.6rem 0 0}
.hero-stat + .hero-stat{padding-left:1.6rem;border-left:1px solid rgba(255,255,255,.12)}
.stat-num{font-family:var(--fh);font-weight:800;font-size:clamp(1.6rem,2.4vw,2.2rem);color:#fff;line-height:1;letter-spacing:-.03em}
.stat-num em{font-style:normal;color:var(--accent)}
.stat-lbl{font-size:.82rem;color:#A9B8AE;margin-top:.45rem}

/* ── DISCIPLINE MARQUEE ─────────────────────────────────── */
.marquee{background:var(--accent);border-block:1.5px solid var(--ink);overflow:hidden;padding:1.15rem 0}
.marquee-track{display:flex;width:max-content;animation:marquee 34s linear infinite}
.marquee:hover .marquee-track{animation-play-state:paused}
.marquee ul{display:flex;align-items:center;list-style:none;margin:0;padding:0}
.marquee li{display:flex;align-items:center;gap:2.25rem;padding-right:2.25rem;font-family:var(--fh);font-weight:800;font-size:clamp(1.6rem,3.4vw,2.8rem);letter-spacing:-.04em;line-height:1;color:var(--ink);white-space:nowrap}
.marquee li:nth-child(even) span{color:transparent;-webkit-text-stroke:1.5px var(--ink)}
.marquee li svg{flex-shrink:0}

/* ── SERVICES (bento) ───────────────────────────────────── */
.bento{display:grid;grid-template-columns:repeat(4,1fr);grid-auto-rows:minmax(220px,auto);gap:1.25rem;margin-top:3rem}
.svc-card{
  position:relative;display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:24px;
  overflow:hidden;transition:transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s,border-color .3s;
}
.svc-card:hover{transform:translateY(-5px);box-shadow:0 24px 50px rgba(18,42,28,.12);border-color:#CFD9D2}
.svc-art{background:var(--cream-2);display:flex;align-items:center;justify-content:center;aspect-ratio:16/9}
.svc-art img{width:100%;height:100%;object-fit:contain;transition:transform .5s cubic-bezier(.2,.8,.2,1)}
.svc-card:hover .svc-art img{transform:scale(1.05)}
.svc-body{display:flex;flex-direction:column;flex:1;padding:1.35rem 1.4rem 1.5rem}
.svc-cat{font-size:.72rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:.45rem}
.svc-name{font-family:var(--fh);font-weight:800;font-size:1.15rem;letter-spacing:-.02em;margin-bottom:.4rem}
.svc-desc{font-size:.88rem;color:var(--muted);line-height:1.65;margin-bottom:1rem}
.svc-body .svc-meta{margin-top:auto}
.svc-link{font-size:.88rem;font-weight:600;display:inline-flex;align-items:center;gap:.35rem;transition:gap .18s}
.svc-card:hover .svc-link{gap:.65rem}
/* Kartu utama: gelap, besar */
.svc-card.is-feature{grid-column:span 2;grid-row:span 2;background:var(--ink);border-color:var(--ink);color:#fff}
.svc-card.is-feature .svc-art{background:radial-gradient(ellipse 70% 70% at 50% 55%,rgba(200,255,77,.16),transparent 70%);flex:1;aspect-ratio:auto;min-height:260px;padding:1rem 2rem 0}
.svc-card.is-feature .svc-body{flex:0 0 auto;padding:1.75rem 2rem 2rem}
.svc-card.is-feature .svc-cat{color:var(--accent)}
.svc-card.is-feature .svc-name{font-size:clamp(1.5rem,2.4vw,2.1rem);letter-spacing:-.035em}
.svc-card.is-feature .svc-desc{color:#B9C7BE;font-size:.95rem}
.svc-card.is-feature .svc-price{color:#fff}
.svc-card.is-feature .svc-days{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.14);color:#C7D4CB}
.svc-card.is-feature .svc-link{color:var(--accent)}
/* Kartu lebar: ilustrasi di samping */
.svc-card.is-wide{grid-column:span 2;flex-direction:row;background:var(--cream-2)}
.svc-card.is-wide .svc-art{flex:0 0 44%;aspect-ratio:auto;background:#fff}

/* ── CAPABILITY GALLERY ─────────────────────────────────── */
.gallery{padding:6rem 0;background:var(--cream-2);border-block:1px solid var(--line)}
.gallery-head{width:min(var(--container), calc(100% - 2 * clamp(1rem,4vw,3rem)));margin:0 auto}
.gal-nav{display:flex;gap:.6rem}
.gal-btn{width:48px;height:48px;border-radius:50%;border:1.5px solid var(--ink);background:#fff;color:var(--ink);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s,color .15s}
.gal-btn:hover{background:var(--ink);color:var(--accent)}
.gal-track{
  --pad:max(clamp(1rem,4vw,3rem), calc((100% - var(--container)) / 2));
  display:flex;gap:1.25rem;overflow-x:auto;scroll-snap-type:x mandatory;scroll-padding-inline:var(--pad);
  padding:3rem var(--pad) 1.25rem;scrollbar-width:thin;scrollbar-color:#B9C7BE transparent;
}
.gal-track:focus-visible{outline:2px solid var(--ink);outline-offset:-2px}
.gal-card{flex:0 0 clamp(270px,30vw,360px);scroll-snap-align:start;background:#fff;border:1px solid var(--line);border-radius:24px;overflow:hidden;display:flex;flex-direction:column;transition:transform .3s,box-shadow .3s}
.gal-card:hover{transform:translateY(-5px);box-shadow:0 24px 50px rgba(18,42,28,.1)}
.gal-card:nth-child(even){background:var(--ink);border-color:var(--ink);color:#fff}
.gal-art{aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:radial-gradient(ellipse 70% 70% at 50% 55%,rgba(200,255,77,.18),transparent 70%)}
.gal-art img{width:92%;height:auto}
.gal-body{padding:1.4rem 1.5rem 1.6rem}
.gal-num{font-family:var(--fs);font-style:italic;font-size:1.1rem;color:var(--muted)}
.gal-card:nth-child(even) .gal-num{color:var(--accent)}
.gal-body h3{font-family:var(--fh);font-weight:800;font-size:1.35rem;letter-spacing:-.03em;margin:.2rem 0 .9rem}
.gal-tags{display:flex;flex-wrap:wrap;gap:.4rem;list-style:none;padding:0;margin:0}
.gal-tags li{font-size:.78rem;font-weight:500;padding:.3rem .7rem;border-radius:999px;border:1px solid var(--line);color:var(--muted)}
.gal-card:nth-child(even) .gal-tags li{border-color:rgba(255,255,255,.16);color:#C7D4CB}

/* ── PORTFOLIO (hanya karya asli) ───────────────────────── */
.pf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.pf-card{display:block;border-radius:24px;overflow:hidden;background:#fff;border:1px solid var(--line);transition:transform .3s,box-shadow .3s}
.pf-card:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
.pf-media{aspect-ratio:4/3;background:var(--cream-2);overflow:hidden}
.pf-media img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.pf-card:hover .pf-media img{transform:scale(1.04)}
.pf-media img.pf-art{object-fit:contain;padding:1.5rem}
.pf-body{padding:1.15rem 1.3rem 1.3rem}
.pf-body h3{font-family:var(--fh);font-weight:800;font-size:1.1rem;letter-spacing:-.02em;margin:.4rem 0 .2rem}
.pf-body p{font-size:.85rem;color:var(--muted)}

/* ── WHY US (dark) ──────────────────────────────────────── */
.why{background:var(--ink);color:#fff;padding:7rem clamp(1rem,4vw,3rem)}
.why-grid{max-width:var(--container);margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:5rem;align-items:start}
.why .eyebrow{color:var(--accent)}
.why h2.stitle{color:#fff;font-size:clamp(2.4rem,5.4vw,4.6rem)}
.why h2.stitle .serif{color:var(--accent)}
.why-lead{color:#C7D4CB;font-size:1.02rem;line-height:1.8;margin-top:1rem;max-width:42ch}
.why-list{list-style:none;margin:0;padding:0}
.why-item{display:grid;grid-template-columns:4.5rem 1fr;gap:1rem;padding:1.9rem 0;border-top:1px solid rgba(255,255,255,.12)}
.why-item:last-child{border-bottom:1px solid rgba(255,255,255,.12)}
.why-num{font-family:var(--fs);font-style:italic;font-size:2.6rem;line-height:1;color:var(--accent)}
.why-item h3{font-family:var(--fh);font-weight:800;font-size:1.3rem;letter-spacing:-.025em;color:#fff;margin-bottom:.45rem}
.why-item p{font-size:.92rem;color:#A9B8AE;line-height:1.7;max-width:46ch}

/* ── PROCESS ────────────────────────────────────────────── */
.proc-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:1.5rem;margin-top:3.5rem;list-style:none;padding:0}
.proc-step{border-top:1.5px solid var(--ink);padding-top:1.4rem}
.proc-num{font-family:var(--fh);font-weight:800;font-size:clamp(2.6rem,4vw,3.6rem);line-height:1;letter-spacing:-.05em;color:transparent;-webkit-text-stroke:1.5px var(--ink);margin-bottom:1.1rem;transition:color .25s}
.proc-step:hover .proc-num{color:var(--accent)}
.proc-t{font-family:var(--fh);font-weight:800;font-size:1.08rem;letter-spacing:-.02em;margin-bottom:.4rem}
.proc-d{font-size:.86rem;color:var(--muted);line-height:1.65}

/* ── TESTIMONIALS (hanya testimoni asli) ────────────────── */
.testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.testi-card{background:#fff;border:1px solid var(--line);border-radius:24px;padding:1.9rem;display:flex;flex-direction:column;margin:0}
.testi-stars{color:#A16207;font-size:.85rem;letter-spacing:.1em;margin-bottom:.85rem}
.testi-body{font-family:var(--fs);font-style:italic;font-size:1.3rem;line-height:1.45;color:var(--ink);margin:0 0 1.5rem;flex:1}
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
.faq-item summary{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;padding:1.5rem 0;cursor:pointer;list-style:none;font-family:var(--fh);font-weight:700;font-size:1.08rem;letter-spacing:-.015em}
.faq-item summary::-webkit-details-marker{display:none}
.faq-item summary::after{content:'+';flex-shrink:0;width:36px;height:36px;border-radius:50%;border:1.5px solid var(--ink);display:flex;align-items:center;justify-content:center;font-family:var(--fb);font-weight:400;font-size:1.35rem;line-height:1;transition:transform .25s,background .2s}
.faq-item[open] summary::after{transform:rotate(45deg);background:var(--accent);border-color:var(--accent)}
.faq-item summary:hover::after{background:var(--accent);border-color:var(--accent)}
.faq-item summary:focus-visible{outline:2px solid var(--ink);outline-offset:4px;border-radius:4px}
.faq-a{padding:0 3.5rem 1.6rem 0;color:var(--muted);font-size:.95rem;line-height:1.8}

/* ── CTA ────────────────────────────────────────────────── */
.cta-big{background:var(--accent);padding:7rem clamp(1rem,4vw,3rem);border-top:1.5px solid var(--ink)}
.cta-big-inner{max-width:var(--container);margin:0 auto}
.cta-big h2{font-family:var(--fh);font-weight:800;font-size:clamp(2.6rem,7vw,6.2rem);line-height:.98;letter-spacing:-.05em;color:var(--ink);max-width:14ch}
.cta-big h2 .serif{font-size:1.08em;letter-spacing:-.02em}
.cta-big-row{display:flex;align-items:flex-end;justify-content:space-between;gap:2rem;flex-wrap:wrap;margin-top:2.5rem}
.cta-big p{color:#1B3A26;font-size:1.02rem;line-height:1.75;max-width:46ch}
.cta-big-btns{display:flex;gap:.85rem;flex-wrap:wrap}

/* ── FLASH ──────────────────────────────────────────────── */
.flash-success{position:fixed;top:calc(var(--nav-h) + .75rem);left:50%;transform:translateX(-50%);z-index:300;min-width:300px;text-align:center;background:#EAFBE0;color:#1F5C0F;border:1px solid #BFE6A8;padding:.85rem 1.25rem;border-radius:12px;font-size:.9rem;box-shadow:var(--shadow);transition:opacity .4s}

/* ── RESPONSIVE ─────────────────────────────────────────── */
@media(max-width:1024px){
  .bento{grid-template-columns:repeat(2,1fr)}
  .svc-card.is-feature{grid-row:span 1}
  .proc-grid{grid-template-columns:repeat(3,1fr);row-gap:2.5rem}
  .why-grid,.faq-grid{grid-template-columns:1fr;gap:3rem}
  .faq-side{position:static}
}
@media(max-width:900px){
  .hero-inner{grid-template-columns:1fr}
  .hero-visual{display:none}
}
@media(max-width:768px){
  .hero{padding-top:3rem}
  .hero-stats{grid-auto-flow:row;grid-template-columns:1fr 1fr}
  .hero-stat,.hero-stat + .hero-stat{padding:1.1rem 0 1.1rem 0;border-left:none}
  .hero-stat:nth-child(even){padding-left:1.25rem;border-left:1px solid rgba(255,255,255,.12)}
  .hero-stat:nth-child(n+3){border-top:1px solid rgba(255,255,255,.12)}
  .hero-stat:last-child:nth-child(odd){grid-column:1/-1}
  .bento{grid-template-columns:1fr}
  .svc-card.is-feature,.svc-card.is-wide{grid-column:auto}
  .svc-card.is-wide{flex-direction:column}
  .svc-card.is-wide .svc-art{flex:none;aspect-ratio:16/9}
  .gallery{padding:4.5rem 0}
  .why,.cta-big{padding-block:5rem}
  .faq-a{padding-right:0}
}
@media(max-width:600px){
  .hero-actions{display:grid;grid-template-columns:1fr}
  .proc-grid{grid-template-columns:1fr 1fr}
  .gal-nav{display:none}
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

<!-- ── HERO ──────────────────────────────────────────────── -->
<section class="hero grain" id="main">
  <div class="hero-inner">
    <div class="hero-tag"><span class="hero-tag-dot"></span>Studio desain profesional · Indonesia</div>
    <h1>Kami bangun brand yang <span class="serif">diingat</span> — bukan sekadar dilihat.</h1>
    <div>
      <p class="hero-desc">Kami membantu bisnis tumbuh lewat desain yang strategis — dari identitas merek hingga pengalaman digital, semua dikerjakan dengan presisi dan tujuan.</p>
      <div class="hero-actions">
        <a href="<?= e(site_start_project_url()) ?>" class="btn btn-accent btn-lg" data-cta="hero-start-project">Mulai Proyek →</a>
        <?php if ($homePortfolio): ?>
          <a href="<?= APP_URL ?>/portfolio" class="btn btn-ghost-light btn-lg" data-cta="hero-portfolio">Lihat Portfolio</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/services" class="btn btn-ghost-light btn-lg" data-cta="hero-services">Lihat Layanan</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <picture>
        <source media="(min-width: 901px)" srcset="<?= APP_URL ?>/assets/illustrations/hero-studio.svg">
        <img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="" width="520" height="439" decoding="async">
      </picture>
    </div>
  </div>

  <div class="hero-stats">
    <?php if ($realProjects > 0): ?>
      <div class="hero-stat"><div class="stat-num"><?= $realProjects ?></div><div class="stat-lbl">Proyek klien terpublikasi</div></div>
    <?php endif; ?>
    <div class="hero-stat"><div class="stat-num"><?= (int) $publicStats['categories'] ?></div><div class="stat-lbl">Kategori layanan</div></div>
    <div class="hero-stat"><div class="stat-num">Gratis</div><div class="stat-lbl">Konsultasi awal, tanpa komitmen</div></div>
    <div class="hero-stat"><div class="stat-num">≤24<em> jam</em></div><div class="stat-lbl">Target respons proposal</div></div>
  </div>
</section>

<!-- ── DISCIPLINE MARQUEE ─────────────────────────────────── -->
<div class="marquee">
  <div class="marquee-track">
    <?php for ($copy = 0; $copy < 2; $copy++): ?>
      <ul<?= $copy ? ' aria-hidden="true"' : ' aria-label="Bidang layanan"' ?>>
        <?php foreach ($disciplines as $d): ?>
          <li><span><?= e($d) ?></span><svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0c.6 6.6 5.4 11.4 12 12-6.6.6-11.4 5.4-12 12-.6-6.6-5.4-11.4-12-12C6.6 11.4 11.4 6.6 12 0z"/></svg></li>
        <?php endforeach; ?>
      </ul>
    <?php endfor; ?>
  </div>
</div>

<!-- ── SERVICES (bento) ───────────────────────────────────── -->
<section class="section">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Layanan</div>
        <h2 class="stitle">Apa yang bisa <span class="serif">kami kerjakan</span></h2>
        <p class="ssub">Pilih paket yang sesuai, atau ceritakan kebutuhan Anda — kami bantu dari brief pertama hingga file final.</p>
      </div>
      <a href="<?= APP_URL ?>/services" class="btn btn-outline">Semua Layanan →</a>
    </div>

    <div class="bento reveal stagger">
      <?php
      $cards = [];
      foreach (array_slice($services ?? [], 0, 4) as $svc) {
          $pty = $svc['price_type'] ?? 'fixed';
          $cards[] = [
              'url'   => APP_URL . '/services/' . $svc['slug'],
              'cat'   => $svc['category_slug'] ?? null,
              'label' => $svc['category_name'] ?? 'Layanan',
              'name'  => $svc['name'],
              'desc'  => $svc['short_desc'],
              'price' => $pty === 'custom' ? 'Hubungi kami' : (($pty === 'starting_from' ? 'Mulai ' : '') . formatRupiah((float) ($svc['price'] ?? 0))),
              'days'  => (int) ($svc['delivery_days'] ?? 0),
          ];
      }
      if (!$cards) {
          foreach ([
              ['branding', 'Branding & Identity', 'Logo, color system, tipografi, dan panduan merek yang konsisten dan berkarakter.'],
              ['uiux',     'UI/UX Design',        'Desain antarmuka web & aplikasi yang intuitif, estetis, dan siap handoff ke developer.'],
              ['socmed',   'Social Media Design', 'Template feed, story, dan highlight cover yang konsisten dan mudah diedit tim Anda.'],
              ['motion',   'Motion & Video',      'Animasi logo, motion infografis, dan video pendek untuk iklan maupun konten organik.'],
          ] as [$cat, $name, $desc]) {
              $cards[] = ['url' => APP_URL . '/services', 'cat' => $cat, 'label' => 'Layanan', 'name' => $name, 'desc' => $desc, 'price' => null, 'days' => 0];
          }
      }
      $variants = ['is-feature', '', '', 'is-wide'];
      foreach ($cards as $i => $c): ?>
        <a class="svc-card <?= $variants[$i] ?? '' ?>" href="<?= e($c['url']) ?>" style="--i:<?= $i ?>">
          <div class="svc-art"><img src="<?= e($artUrl($c['cat'])) ?>" alt="" width="320" height="180" loading="lazy"></div>
          <div class="svc-body">
            <div class="svc-cat"><?= e($c['label']) ?></div>
            <h3 class="svc-name"><?= e($c['name']) ?></h3>
            <p class="svc-desc"><?= e($c['desc']) ?></p>
            <?php if ($c['price']): ?>
              <div class="svc-meta">
                <span class="svc-price"><?= e($c['price']) ?></span>
                <?php if ($c['days']): ?><span class="svc-days">±<?= $c['days'] ?> hari</span><?php endif; ?>
              </div>
            <?php endif; ?>
            <span class="svc-link">Lihat paket →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── CAPABILITY GALLERY ─────────────────────────────────── -->
<section class="gallery" aria-labelledby="gallery-title">
  <div class="gallery-head">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Lingkup desain</div>
        <h2 class="stitle" id="gallery-title">Apa yang <span class="serif">kami desain</span></h2>
      </div>
      <div class="gal-nav">
        <button type="button" class="gal-btn" data-scroll="-1" aria-label="Geser ke kiri"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
        <button type="button" class="gal-btn" data-scroll="1" aria-label="Geser ke kanan"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
      </div>
    </div>
  </div>
  <div class="gal-track" id="gal-track" tabindex="0" role="region" aria-label="Galeri bidang desain, geser untuk melihat semua">
    <?php foreach ($capabilities as $i => [$cat, $name, $tags]): ?>
      <article class="gal-card">
        <div class="gal-art"><img src="<?= e($artUrl($cat)) ?>" alt="" width="320" height="180" loading="lazy"></div>
        <div class="gal-body">
          <div class="gal-num"><?= sprintf('%02d', $i + 1) ?> / <?= sprintf('%02d', count($capabilities)) ?></div>
          <h3><?= e($name) ?></h3>
          <ul class="gal-tags"><?php foreach ($tags as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($homePortfolio): ?>
<!-- ── PORTFOLIO ──────────────────────────────────────────── -->
<section class="section">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Portfolio</div>
        <h2 class="stitle">Karya <span class="serif">terbaru</span> kami</h2>
      </div>
      <a href="<?= APP_URL ?>/portfolio" class="btn btn-outline">Semua Portfolio →</a>
    </div>
    <div class="pf-grid reveal stagger">
      <?php foreach ($homePortfolio as $i => $p): ?>
        <a class="pf-card" href="<?= APP_URL ?>/portfolio/<?= e(rawurlencode($p['slug'])) ?>" style="--i:<?= $i ?>">
          <div class="pf-media">
            <?php if (!empty($p['cover_image'])): ?>
              <img src="<?= APP_URL ?>/uploads/<?= e($p['cover_image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
            <?php else: ?>
              <img class="pf-art" src="<?= e($artUrl($p['category_slug'] ?? null)) ?>" alt="" loading="lazy">
            <?php endif; ?>
          </div>
          <div class="pf-body">
            <span class="pill"><?= e($p['category_name'] ?? 'Portfolio') ?></span>
            <h3><?= e($p['title']) ?></h3>
            <?php if (!empty($p['client_name'])): ?><p><?= e($p['client_name']) ?></p><?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── WHY US ─────────────────────────────────────────────── -->
<section class="why grain">
  <div class="why-grid">
    <div class="reveal">
      <div class="eyebrow">Mengapa kami</div>
      <h2 class="stitle">Desain bukan sekadar <span class="serif">estetika.</span></h2>
      <p class="why-lead">Setiap keputusan visual punya alasan strategis. Kami merancang untuk membantu bisnis Anda tumbuh — dengan proses yang jelas dari awal sampai akhir.</p>
    </div>
    <ol class="why-list reveal stagger">
      <?php
      $whys = [
        ['Proses terstruktur', 'Brief, konsep, revisi, dan serah terima berjalan dengan tahapan dan timeline yang disepakati di awal.'],
        ['File final siap pakai', 'File final diserahkan sesuai paket — termasuk source file bila tercantum — siap dipakai tim Anda.'],
        ['Komunikasi responsif', 'Satu kontak utama, target respons proposal ≤24 jam, dan update progres berkala via WhatsApp atau email.'],
      ];
      foreach ($whys as $i => [$t, $d]): ?>
        <li class="why-item" style="--i:<?= $i ?>">
          <span class="why-num" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span>
          <div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- ── PROCESS ────────────────────────────────────────────── -->
<section class="section" id="proses">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow">Cara kerja</div>
      <h2 class="stitle">5 langkah sederhana, <span class="serif">hasil maksimal</span></h2>
    </div>
    <ol class="proc-grid reveal stagger">
      <?php
      $steps = [
        ['Konsultasi',   'Ceritakan kebutuhan dan tujuan Anda. Gratis, tanpa komitmen.'],
        ['Penawaran',    'Proposal lingkup, harga, dan timeline yang transparan — target ≤24 jam setelah brief.'],
        ['Pembayaran',   'Pembayaran di awal sesuai penawaran; dikonfirmasi tim kami sebelum pengerjaan.'],
        ['Pengerjaan',   'Tim kami mulai bekerja, dengan update progres berkala via WhatsApp atau email.'],
        ['Serah terima', 'File final diserahkan setelah hasil disetujui. Revisi mengikuti ketentuan paket.'],
      ];
      foreach ($steps as $i => [$t, $d]): ?>
        <li class="proc-step" style="--i:<?= $i ?>">
          <div class="proc-num" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></div>
          <div class="proc-t"><?= e($t) ?></div>
          <p class="proc-d"><?= e($d) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($homeTestimonials): ?>
<!-- ── TESTIMONIALS ───────────────────────────────────────── -->
<section class="section" style="background:var(--cream-2)">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow">Testimoni</div>
      <h2 class="stitle">Kata <span class="serif">klien</span> kami</h2>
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
<section class="section"<?= $homeTestimonials ? '' : ' style="background:var(--cream-2)"' ?>>
  <div class="s-inner faq-grid">
    <div class="faq-side reveal">
      <div class="eyebrow">FAQ</div>
      <h2 class="stitle">Pertanyaan yang <span class="serif">sering ditanya</span></h2>
      <p>Belum menemukan jawabannya? Ceritakan kebutuhan Anda — konsultasi awal gratis.</p>
      <a href="<?= e(site_start_project_url()) ?>" class="btn btn-primary" data-cta="home-faq-start">Tanya Langsung →</a>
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
<section class="cta-big grain">
  <div class="cta-big-inner reveal">
    <h2>Mari buat sesuatu yang <span class="serif">diingat.</span></h2>
    <div class="cta-big-row">
      <p>Konsultasi gratis, tanpa komitmen. Kami siap bantu dari brief pertama hingga file final diserahkan.</p>
      <div class="cta-big-btns">
        <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="home-cta-start">Mulai Proyek →</a>
        <a href="<?= e(site_wa_url('Halo Creative Studio, saya ingin memulai proyek desain.')) ?>" class="btn-cta-g" target="_blank" rel="noopener" data-cta="home-cta-wa">Chat via WhatsApp</a>
      </div>
    </div>
  </div>
</section>

<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
/* Bayangan nav saat halaman di-scroll */
const nav = document.getElementById('main-nav');
window.addEventListener('scroll', () => nav.classList.toggle('scrolled', window.scrollY > 24), { passive: true });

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

/* Galeri: tombol geser */
const galTrack = document.getElementById('gal-track');
document.querySelectorAll('.gal-btn').forEach(btn => btn.addEventListener('click', () => {
  const card = galTrack.querySelector('.gal-card');
  galTrack.scrollBy({ left: Number(btn.dataset.scroll) * (card.offsetWidth + 20), behavior: 'smooth' });
}));

/* Flash otomatis hilang */
const flash = document.querySelector('.flash-success');
if (flash) setTimeout(() => flash.style.opacity = '0', 3500);
</script>

<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
