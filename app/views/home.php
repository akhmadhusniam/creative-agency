<?php
// Konten sampel (is_sample = 1) tidak ditampilkan di beranda: section portfolio/testimoni
// baru muncul setelah ada karya & testimoni asli di /admin.
// shortcut: filter di view setelah LIMIT 6 controller, entri asli di luar 6 teratas tidak ikut; pindah ke SQL bila sampel banyak.
$publicStats      = site_stats();
$realProjects     = max(0, (int) $publicStats['projects'] - (int) ($publicStats['sample_projects'] ?? 0));
$homePortfolio    = array_slice(array_values(array_filter($portfolio, fn($p) => empty($p['is_sample']))), 0, 6);
$homeTestimonials = array_slice(array_values(array_filter($testimonials, fn($t) => empty($t['is_sample']))), 0, 3);

// Ilustrasi per kategori layanan (public/assets/illustrations/service-*.svg)
$serviceArt = ['branding' => 'branding', 'uiux' => 'uiux', 'socmed' => 'social', 'motion' => 'motion', 'print' => 'print', 'webdev' => 'uiux'];
$artUrl = fn(?string $cat) => APP_URL . '/assets/illustrations/service-' . ($serviceArt[$cat ?? ''] ?? 'branding') . '.svg';

$capabilities = site_capabilities();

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
:root{--edge:max(clamp(1rem,4vw,3rem), calc((100% - var(--container)) / 2))}

/* ── HERO: tipografi besar di atas grid 4 kolom ─────────── */
.hero{position:relative;display:flex;min-height:calc(100svh - var(--header-offset));background:var(--ink);color:#fff;padding:2.5rem clamp(1rem,4vw,3rem) 0;overflow:hidden}
.hero::before{content:'';position:absolute;inset:0 var(--edge);border-right:1px solid rgba(255,255,255,.07);background:repeating-linear-gradient(90deg,rgba(255,255,255,.07) 0 1px,transparent 1px 25%);pointer-events:none}
.hero::after{content:'';position:absolute;right:-12%;bottom:-35%;width:62vw;aspect-ratio:1;max-width:860px;background:radial-gradient(circle,rgba(157,245,180,.15),transparent 64%);pointer-events:none}
.hero-wrap{position:relative;z-index:1;flex:1;display:flex;flex-direction:column;max-width:var(--container);margin:0 auto;width:100%}
.hero-meta{display:grid;grid-template-columns:repeat(4,1fr);padding-bottom:1.1rem;border-bottom:1px solid rgba(255,255,255,.14);font-family:var(--fm);font-size:.7rem;letter-spacing:.05em;text-transform:uppercase;color:#8FA396}
.hero-meta span{padding-left:1rem}
.hero-meta span:first-child{padding-left:0;color:#fff}
.hero-meta .live{display:inline-flex;align-items:center;gap:.5rem;color:var(--accent)}
.live i{width:7px;height:7px;border-radius:50%;background:var(--accent);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(1.5)}}
.hero h1{margin:auto 0;padding:clamp(3rem,9vh,6rem) 0;max-width:15.5ch;font-family:var(--fh);font-weight:600;font-size:clamp(2.6rem,6.6vw,6.6rem);line-height:.97;letter-spacing:-.025em}
.hero h1 .serif{color:var(--accent);font-weight:600}
.hero-foot{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid rgba(255,255,255,.14)}
.hero-foot > *{padding:1.75rem 1rem 2.5rem}
.hero-foot > :first-child{padding-left:0}
.hero-desc{grid-column:span 2;max-width:46ch;padding-right:2.5rem !important;color:#C7D4CB;font-size:1.02rem;line-height:1.75}
.hero-actions{display:flex;flex-direction:column;align-items:flex-start;gap:.65rem}
.hero-stats{display:grid;gap:1.25rem;align-content:start;margin:0}
.stat-num{font-family:var(--fh);font-weight:600;font-size:clamp(1.6rem,2.4vw,2.2rem);line-height:1;letter-spacing:-.015em;color:#fff}
.stat-num em{font-style:normal;color:var(--accent)}
.stat-lbl{margin:.4rem 0 0;font-family:var(--fm);font-size:.7rem;color:#8FA396}

/* Masuk hero: garis kolom tergambar, lalu teks naik bertahap */
.hero::before{animation:drawDown 1.6s cubic-bezier(.2,.8,.2,1) both}
.hero::after{animation:glow 9s ease-in-out infinite alternate}
@keyframes glow{from{opacity:.75;transform:scale(1)}to{opacity:1;transform:scale(1.08) translate(-2%,-3%)}}
.hero-meta{animation:fadeIn .8s ease .2s both}
.hero h1{animation:rise 1s cubic-bezier(.2,.8,.2,1) .3s both}
.hero h1 .serif{background:linear-gradient(var(--accent),var(--accent)) 0 96%/0 .06em no-repeat;animation:underline .9s cubic-bezier(.2,.8,.2,1) 1.2s forwards}
@keyframes underline{to{background-size:100% .06em}}
.hero-foot{position:relative;border-top-color:transparent}
.hero-foot::before{content:'';position:absolute;left:0;right:0;top:-1px;height:1px;background:rgba(255,255,255,.14);transform-origin:0 50%;animation:growX 1.2s cubic-bezier(.2,.8,.2,1) .5s both}
.hero-foot > *{animation:rise .9s cubic-bezier(.2,.8,.2,1) both}
.hero-foot > :nth-child(1){animation-delay:.6s}
.hero-foot > :nth-child(2){animation-delay:.72s}
.hero-foot > :nth-child(3){animation-delay:.84s}

/* ── INDEKS DISIPLIN ────────────────────────────────────── */
.idx{list-style:none;margin:3.25rem 0 0;padding:0;border-top:1.5px solid var(--ink)}
.idx-row{display:grid;grid-template-columns:4.5rem minmax(0,1.15fr) minmax(0,1.5fr) 2.75rem;align-items:center;gap:1.5rem;padding:1.75rem 1.25rem;border-bottom:1px solid var(--line);transition:background .25s,color .25s}
.idx-num{font-family:var(--fm);font-size:.75rem;color:var(--muted)}
.idx-name{font-family:var(--fh);font-weight:600;font-size:clamp(1.35rem,2.5vw,2.1rem);line-height:1.08;letter-spacing:-.015em}
.idx-desc{font-size:.9rem;line-height:1.6;color:var(--muted)}
.idx-tags{display:block;margin-top:.55rem;font-family:var(--fm);font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:var(--green)}
.idx-arrow{display:flex;align-items:center;justify-content:center;width:2.75rem;height:2.75rem;border:1px solid var(--line);border-radius:50%;transition:transform .3s cubic-bezier(.2,.8,.2,1),background .2s,border-color .2s,color .2s}
.idx-row:hover,.idx-row:focus-visible{background:var(--ink);color:#fff}
.idx-name{transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.idx-row:hover .idx-name,.idx-row:focus-visible .idx-name{transform:translateX(.5rem)}
.idx-row:hover .idx-num,.idx-row:hover .idx-tags,.idx-row:focus-visible .idx-tags{color:var(--accent)}
.idx-row:hover .idx-desc,.idx-row:focus-visible .idx-desc{color:#A9B8AE}
.idx-row:hover .idx-arrow,.idx-row:focus-visible .idx-arrow{background:var(--accent);border-color:var(--accent);color:var(--ink);transform:rotate(-45deg)}

/* ── DESAIN + DEVELOPMENT (dark) ────────────────────────── */
.duo{background:var(--ink);color:#fff;padding:7rem clamp(1rem,4vw,3rem)}
.duo-inner{max-width:var(--container);margin:0 auto}
.duo-head{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:end}
.duo .eyebrow{color:var(--accent)}
.duo h2.stitle{color:#fff;margin:0}
.duo h2.stitle .serif{color:var(--accent)}
.duo-lead{color:#C7D4CB;font-size:1rem;line-height:1.8;max-width:48ch}
.duo-grid{display:grid;grid-template-columns:1fr 4.5rem 1fr;margin-top:3.5rem;border:1px solid rgba(255,255,255,.14);border-radius:18px}
.duo-col{padding:2.25rem 2.25rem 1.5rem}
.duo-label{margin-bottom:.9rem;font-family:var(--fm);font-size:.7rem;letter-spacing:.05em;text-transform:uppercase;color:var(--accent)}
.duo-col h3{margin-bottom:1.25rem;font-family:var(--fh);font-weight:600;font-size:clamp(1.4rem,2.2vw,1.9rem);letter-spacing:-.015em}
.duo-col ul{list-style:none;margin:0;padding:0}
.duo-col li{display:flex;justify-content:space-between;gap:1rem;padding:.85rem 0;border-top:1px solid rgba(255,255,255,.1);font-size:.92rem;color:#C7D4CB}
.duo-col li span{font-family:var(--fm);font-size:.68rem;color:#5E7A6A}
.duo-grid:hover .duo-plus{transform:rotate(90deg)}
.duo-plus{transition:transform .6s cubic-bezier(.2,.8,.2,1);display:flex;align-items:center;justify-content:center;border-inline:1px solid rgba(255,255,255,.14);font-family:var(--fh);font-size:2rem;color:var(--accent)}
.why-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:2rem;list-style:none;margin:4.5rem 0 0;padding:0}
.why-item{padding-top:1.25rem;border-top:1px solid rgba(255,255,255,.18)}
.why-num{font-family:var(--fm);font-size:.72rem;color:var(--accent)}
.why-item h3{margin:.65rem 0 .45rem;font-family:var(--fh);font-weight:600;font-size:1.15rem;letter-spacing:-.01em;color:#fff}
.why-item p{font-size:.88rem;line-height:1.7;color:#A9B8AE}

/* ── PORTFOLIO (hanya karya asli) ───────────────────────── */
.pf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.pf-card{display:block;border-radius:24px;overflow:hidden;background:#fff;border:1px solid var(--line);transition:transform .3s,box-shadow .3s}
.pf-card:hover{transform:translateY(-5px);box-shadow:var(--shadow)}
.pf-media{aspect-ratio:4/3;background:var(--cream-2);overflow:hidden}
.pf-media img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.pf-card:hover .pf-media img{transform:scale(1.04)}
.pf-media img.pf-art{object-fit:contain;padding:1.5rem}
.pf-body{padding:1.15rem 1.3rem 1.3rem}
.pf-body h3{font-family:var(--fh);font-weight:800;font-size:1.1rem;letter-spacing:-.005em;margin:.4rem 0 .2rem}
.pf-body p{font-size:.85rem;color:var(--muted)}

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
.cta-big{background:var(--cream-2);padding:7rem clamp(1rem,4vw,3rem);border-top:1px solid var(--line)}
.cta-big-inner{max-width:var(--container);margin:0 auto}
.cta-big h2{font-family:var(--fh);font-weight:600;font-size:clamp(2.6rem,6.4vw,5.8rem);line-height:.98;letter-spacing:-.02em;color:var(--ink);max-width:14ch}
.cta-big h2 .serif{font-weight:600}
.cta-big-row{display:flex;align-items:flex-end;justify-content:space-between;gap:2rem;flex-wrap:wrap;margin-top:2.5rem}
.cta-big p{color:var(--muted);font-size:1.02rem;line-height:1.75;max-width:46ch}
.cta-big-btns{display:flex;gap:.85rem;flex-wrap:wrap}

/* ── FLASH ──────────────────────────────────────────────── */
.flash-success{position:fixed;top:calc(var(--nav-h) + .75rem);left:50%;transform:translateX(-50%);z-index:300;min-width:300px;text-align:center;background:#EAFBE0;color:#1F5C0F;border:1px solid #BFE6A8;padding:.85rem 1.25rem;border-radius:12px;font-size:.9rem;box-shadow:var(--shadow);transition:opacity .4s}

/* ── RESPONSIVE ─────────────────────────────────────────── */
@media(max-width:1024px){
  .hero-foot{grid-template-columns:1fr 1fr}
  .hero-desc{grid-column:1/-1;padding-right:0 !important;padding-bottom:0 !important}
  .hero-foot > :nth-child(2){padding-left:0}
  .idx-row{grid-template-columns:3rem minmax(0,1fr) 2.75rem;row-gap:.6rem}
  .idx-desc{grid-column:2;grid-row:2}
  .duo-head{grid-template-columns:1fr;gap:1.25rem}
  .duo-grid{grid-template-columns:1fr}
  .duo-plus{height:3.5rem;border-inline:0;border-block:1px solid rgba(255,255,255,.14)}
  .proc-grid{grid-template-columns:repeat(3,1fr);row-gap:2.5rem}
  .faq-grid{grid-template-columns:1fr;gap:3rem}
  .faq-side{position:static}
}
@media(max-width:1000px){
  .pf-grid{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:1rem;scrollbar-width:thin}
  .pf-grid .pf-card{flex:0 0 min(82%,380px);scroll-snap-align:start}
}
@media(max-width:768px){
  .hero::before{background:none;border-left:1px solid rgba(255,255,255,.07)}
  .hero-desc{padding-bottom:1.5rem !important}
  .hero-meta{grid-template-columns:1fr 1fr;row-gap:.6rem}
  .hero-meta span:nth-child(3){padding-left:0}
  .hero-foot{grid-template-columns:1fr}
  .hero-foot > *{padding-left:0}
  .hero-foot > * + *{padding-top:0}
  .hero-stats{grid-template-columns:1fr 1fr}
  .idx-row{padding-inline:.25rem;gap:1rem}
  .duo,.cta-big{padding-block:5rem}
  .duo-col{padding:1.75rem 1.5rem 1rem}
  .faq-a{padding-right:0}
}
@media(max-width:600px){
  .hero-actions{align-items:stretch}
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

<!-- ── HERO ──────────────────────────────────────────────── -->
<section class="hero" id="main">
  <div class="hero-wrap">
    <div class="hero-meta">
      <span>BTMD Studio</span>
      <span>Design &amp; Development</span>
      <span>Indonesia</span>
      <span class="live"><i></i>Konsultasi gratis</span>
    </div>

    <h1>Kami merancang brand dan membangun website untuk bisnis yang <span class="serif">serius tumbuh.</span></h1>

    <div class="hero-foot">
      <p class="hero-desc">Desainer dan developer kami satu tim. Identitas merek, UI/UX, front end, dan back end dikerjakan di satu tempat, jadi Anda tidak perlu menjembatani dua vendor.</p>
      <div class="hero-actions">
        <a href="<?= e(site_start_project_url()) ?>" class="btn btn-accent btn-lg" data-cta="hero-start-project">Mulai Proyek →</a>
        <?php if ($homePortfolio): ?>
          <a href="<?= APP_URL ?>/portfolio" class="btn btn-ghost-light" data-cta="hero-portfolio">Lihat Portfolio</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/services" class="btn btn-ghost-light" data-cta="hero-services">Lihat Layanan</a>
        <?php endif; ?>
      </div>
      <dl class="hero-stats">
        <?php if ($realProjects > 0): ?>
          <div><dt class="stat-num"><?= $realProjects ?></dt><dd class="stat-lbl">Proyek terpublikasi</dd></div>
        <?php else: ?>
          <div><dt class="stat-num"><?= (int) $publicStats['categories'] ?></dt><dd class="stat-lbl">Kategori layanan</dd></div>
        <?php endif; ?>
        <div><dt class="stat-num">≤24<em> jam</em></dt><dd class="stat-lbl">Target respons proposal</dd></div>
      </dl>
    </div>
  </div>
</section>

<!-- ── INDEKS DISIPLIN ─────────────────────────────────────── -->
<section class="section" id="layanan">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Layanan</div>
        <h2 class="stitle">Satu tim untuk brand <span class="serif">dan</span> produk digital Anda.</h2>
      </div>
      <a href="<?= APP_URL ?>/services" class="btn btn-outline">Lihat paket & harga →</a>
    </div>
    <ol class="idx reveal stagger">
      <?php foreach ($capabilities as $i => [$cat, $name, $desc, $tags]): ?>
        <li style="--i:<?= $i ?>">
          <a class="idx-row" href="<?= APP_URL ?>/services#<?= e($cat) ?>" data-art="<?= e($artUrl($cat)) ?>">
            <span class="idx-num"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="idx-name"><?= e($name) ?></span>
            <span class="idx-desc"><?= e($desc) ?><span class="idx-tags"><?= e(implode(' · ', $tags)) ?></span></span>
            <span class="idx-arrow" aria-hidden="true">→</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ol>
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

<!-- ── DESAIN + DEVELOPMENT ───────────────────────────────── -->
<section class="duo">
  <div class="duo-inner">
    <div class="duo-head reveal">
      <div>
        <div class="eyebrow">Cara kami bekerja</div>
        <h2 class="stitle">Desainer dan developer di <span class="serif">satu meja.</span></h2>
      </div>
      <p class="duo-lead">Desain yang Anda setujui itulah yang tampil di layar. File tidak berpindah tangan antar vendor, sehingga detailnya tidak hilang saat dijadikan kode.</p>
    </div>
    <div class="duo-grid reveal">
      <div class="duo-col">
        <div class="duo-label">A — Desain</div>
        <h3>Strategi &amp; tampilan</h3>
        <ul>
          <li>Riset &amp; positioning merek <span>01</span></li>
          <li>Identitas visual &amp; guideline <span>02</span></li>
          <li>UI/UX &amp; prototipe interaktif <span>03</span></li>
          <li>Design system siap handoff <span>04</span></li>
        </ul>
      </div>
      <div class="duo-plus" aria-hidden="true">+</div>
      <div class="duo-col">
        <div class="duo-label">B — Development</div>
        <h3>Kode &amp; sistem</h3>
        <ul>
          <li>Front end responsif &amp; cepat <span>05</span></li>
          <li>Back end, database &amp; API <span>06</span></li>
          <li>Performa &amp; SEO dasar <span>07</span></li>
          <li>Deploy sampai website online <span>08</span></li>
        </ul>
      </div>
    </div>
    <ol class="why-list reveal stagger">
      <?php
      $whys = [
        ['Timeline disepakati di awal', 'Tahapan dan tanggalnya kami tulis sebelum mulai, dari brief sampai rilis.'],
        ['File dan source code diserahkan', 'Sesuai isi paket, lengkap dengan panduan supaya tim Anda bisa memakainya sendiri.'],
        ['Satu kontak, balasan cepat', 'Anda cukup berurusan dengan satu orang. Proposal kami targetkan ≤24 jam setelah brief, lalu progres dikabarkan berkala.'],
      ];
      foreach ($whys as $i => [$t, $d]): ?>
        <li class="why-item" style="--i:<?= $i ?>">
          <span class="why-num"><?= sprintf('%02d', $i + 1) ?></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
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
      <h2 class="stitle">Lima langkah, dari obrolan <span class="serif">sampai rilis</span></h2>
    </div>
    <div class="proc-lay">
    <ol class="proc-grid reveal stagger">
      <?php
      $steps = [
        ['Konsultasi',   'Ceritakan apa yang ingin Anda capai. Sesi ini gratis dan tidak mengikat.'],
        ['Penawaran',    'Anda menerima proposal berisi lingkup, harga, dan timeline. Targetnya ≤24 jam setelah brief masuk.'],
        ['Pembayaran',   'Pembayaran di awal sesuai penawaran. Pengerjaan dimulai setelah tim kami mengonfirmasinya.'],
        ['Desain & build', 'Desain dikerjakan lalu dibangun jadi kode, dengan update progres berkala via WhatsApp atau email.'],
        ['Rilis',        'File final diserahkan atau website di-online-kan setelah hasil disetujui. Revisi mengikuti ketentuan paket.'],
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
      <p>Kalau pertanyaan Anda tidak ada di daftar ini, tanyakan langsung. Konsultasi awal gratis.</p>
      <a href="<?= e(site_wa_url('Halo BTMD, saya punya pertanyaan yang belum ada di FAQ.')) ?>" class="btn btn-primary" target="_blank" rel="noopener" data-cta="home-faq-wa">Tanya via WhatsApp →</a>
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
<section class="cta-big">
  <div class="cta-big-inner reveal">
    <h2 data-words>Punya brief? <span class="serif">Kirim ke kami.</span></h2>
    <div class="cta-big-row">
      <p>Konsultasinya gratis dan tidak mengikat. Dari brief pertama, kami dampingi sampai desain final diserahkan atau website online.</p>
      <div class="cta-big-btns">
        <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="home-cta-start">Konsultasi Gratis →</a>
        <a href="<?= e(site_wa_url('Halo BTMD, saya ingin memulai proyek.')) ?>" class="btn-cta-g" target="_blank" rel="noopener" data-cta="home-cta-wa">Chat via WhatsApp</a>
      </div>
    </div>
  </div>
</section>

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

<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
