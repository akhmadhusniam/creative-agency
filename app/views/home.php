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
/* ── HERO ───────────────────────────────────────────────── */
.hero{
  min-height:calc(100svh - var(--header-offset));
  background:
    radial-gradient(ellipse 62% 78% at 80% 46%, rgba(200,255,77,.10), transparent 72%),
    radial-gradient(ellipse 58% 62% at 6% 12%, rgba(82,124,97,.22), transparent 74%),
    linear-gradient(158deg, #122A1C 0%, #10251A 56%, #0D2015 100%);
  display:flex;flex-direction:column;justify-content:center;
  padding:4rem clamp(1rem,4vw,3rem) 3rem;position:relative;overflow:hidden;
}
/* Background foto hanya desktop; mobile tetap CSS-only agar LCP ringan.
   Sumber: Pexels / Tim Mossholder — bebas komersial, atribusi opsional. */
@media(min-width:901px){
  .hero{
    background:
      linear-gradient(90deg, rgba(18,42,28,.96) 0%, rgba(18,42,28,.88) 34%, rgba(18,42,28,.64) 68%, rgba(18,42,28,.44) 100%),
      radial-gradient(ellipse 62% 78% at 80% 46%, rgba(200,255,77,.10), transparent 72%),
      image-set(url('<?= APP_URL ?>/assets/backgrounds/hero-foil-dark.webp') type('image/webp'), url('<?= APP_URL ?>/assets/backgrounds/hero-foil-dark.jpg') type('image/jpeg'));
    background-size:cover;background-position:center;background-repeat:no-repeat;
  }
}
.hero::after{content:'';position:absolute;left:0;right:0;bottom:0;height:40%;background:linear-gradient(to bottom,transparent,rgba(13,32,21,.94));pointer-events:none}
.hero-inner{display:grid;grid-template-columns:1.05fr .95fr;gap:4rem;max-width:var(--container);margin:0 auto;width:100%;align-items:center;position:relative;z-index:1}
.hero-tag{
  display:inline-flex;align-items:center;gap:.55rem;margin-bottom:1.5rem;
  padding:.4rem .85rem;border-radius:999px;background:rgba(200,255,77,.08);border:1px solid rgba(200,255,77,.28);
  font-size:.78rem;font-weight:600;color:var(--accent);
}
.hero-tag-dot{width:7px;height:7px;border-radius:50%;background:var(--accent);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.45;transform:scale(1.5)}}
.hero h1{font-family:var(--fh);font-weight:800;font-size:clamp(2.3rem,4.6vw,3.9rem);line-height:1.08;letter-spacing:-.04em;color:#fff;margin-bottom:1.4rem}
.h1-mark{background:var(--accent);color:var(--ink);padding:0 .14em;border-radius:8px;box-decoration-break:clone;-webkit-box-decoration-break:clone}
.hero-desc{color:#C7D4CB;font-size:1.06rem;line-height:1.75;max-width:46ch;margin-bottom:2.25rem}
.hero-actions{display:flex;gap:.85rem;flex-wrap:wrap}
.hero-visual{display:flex;align-items:center;justify-content:center}
.hero-visual img{width:100%;max-width:600px;height:auto;filter:drop-shadow(0 30px 38px rgba(0,0,0,.28))}
.hero-stats{
  max-width:var(--container);margin:3.5rem auto 0;width:100%;position:relative;z-index:1;
  display:grid;grid-auto-flow:column;grid-auto-columns:1fr;
  border:1px solid rgba(255,255,255,.1);border-radius:var(--radius-lg);background:rgba(13,32,21,.55);backdrop-filter:blur(6px);
}
.hero-stat{padding:1.35rem 1.6rem}
.hero-stat + .hero-stat{border-left:1px solid rgba(255,255,255,.1)}
.stat-num{font-family:var(--fh);font-weight:800;font-size:1.75rem;color:#fff;line-height:1;letter-spacing:-.02em}
.stat-num em{font-style:normal;color:var(--accent)}
.stat-lbl{font-size:.82rem;color:#A9B8AE;margin-top:.4rem}

/* ── SERVICES ───────────────────────────────────────────── */
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
.svc-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.25rem;margin-top:3rem}
.svc-card{
  display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:var(--radius-lg);
  overflow:hidden;transition:transform .25s cubic-bezier(.2,.8,.2,1),box-shadow .25s,border-color .25s;
}
.svc-card:hover{transform:translateY(-4px);box-shadow:0 20px 44px rgba(18,42,28,.10);border-color:#CFD9D2}
.svc-art{background:var(--cream-2);border-bottom:1px solid var(--line);aspect-ratio:16/9;display:flex;align-items:center;justify-content:center}
.svc-art img{width:100%;height:100%;object-fit:contain}
.svc-body{display:flex;flex-direction:column;flex:1;padding:1.35rem 1.35rem 1.5rem}
.svc-cat{font-size:.72rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:.45rem}
.svc-name{font-family:var(--fh);font-weight:700;font-size:1.08rem;letter-spacing:-.01em;margin-bottom:.4rem}
.svc-desc{font-size:.88rem;color:var(--muted);line-height:1.65;margin-bottom:1rem}
.svc-body .svc-meta{margin-top:auto}
.svc-link{font-size:.88rem;font-weight:600;color:var(--ink);display:inline-flex;align-items:center;gap:.35rem;transition:gap .18s}
.svc-card:hover .svc-link{gap:.6rem}

/* ── PORTFOLIO (hanya karya asli) ───────────────────────── */
.pf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.pf-card{display:block;border-radius:var(--radius-lg);overflow:hidden;background:#fff;border:1px solid var(--line);transition:transform .25s,box-shadow .25s}
.pf-card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
.pf-media{aspect-ratio:4/3;background:var(--cream-2);overflow:hidden}
.pf-media img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.pf-card:hover .pf-media img{transform:scale(1.03)}
.pf-media img.pf-art{object-fit:contain;padding:1.5rem}
.pf-body{padding:1.15rem 1.3rem 1.3rem}
.pf-body h3{font-family:var(--fh);font-weight:700;font-size:1.05rem;letter-spacing:-.01em;margin:.35rem 0 .2rem}
.pf-body p{font-size:.85rem;color:var(--muted)}

/* ── WHY US (dark) ──────────────────────────────────────── */
.why{background:var(--ink);padding:6rem clamp(1rem,4vw,3rem)}
.why-grid{max-width:var(--container);margin:0 auto;display:grid;grid-template-columns:.9fr 1.1fr;gap:4.5rem;align-items:center}
.why .eyebrow{color:var(--accent)}
.why h2.stitle{color:#fff}
.why-lead{color:#C7D4CB;font-size:1rem;line-height:1.8;margin-top:.75rem;max-width:44ch}
.why-cards{display:grid;gap:1rem}
.why-card{display:grid;grid-template-columns:auto 1fr;gap:1rem;align-items:start;background:var(--ink-soft);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-lg);padding:1.4rem 1.5rem}
.why-ic{width:40px;height:40px;border-radius:12px;background:rgba(200,255,77,.12);display:flex;align-items:center;justify-content:center;color:var(--accent)}
.why-card h3{font-family:var(--fh);font-size:1.02rem;font-weight:700;color:#fff;margin-bottom:.3rem}
.why-card p{font-size:.88rem;color:#A9B8AE;line-height:1.65}

/* ── PROCESS ────────────────────────────────────────────── */
.proc-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:1.25rem;margin-top:3.25rem;position:relative}
.proc-grid::before{content:'';position:absolute;top:24px;left:10%;right:10%;height:1px;background:var(--line)}
.proc-step{text-align:center;position:relative;z-index:1}
.proc-ring{width:48px;height:48px;border-radius:50%;background:#fff;border:1.5px solid var(--ink);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-family:var(--fh);font-weight:700;font-size:.85rem;transition:background .2s}
.proc-step:hover .proc-ring{background:var(--accent)}
.proc-t{font-family:var(--fh);font-weight:700;font-size:.98rem;margin-bottom:.35rem}
.proc-d{font-size:.84rem;color:var(--muted);line-height:1.6;max-width:24ch;margin:0 auto}

/* ── TESTIMONIALS (hanya testimoni asli) ────────────────── */
.testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;margin-top:3rem}
.testi-card{background:#fff;border:1px solid var(--line);border-radius:var(--radius-lg);padding:1.75rem;display:flex;flex-direction:column}
.testi-stars{color:#A16207;font-size:.85rem;letter-spacing:.1em;margin-bottom:.85rem}
.testi-body{font-size:.95rem;line-height:1.75;color:var(--ink);margin-bottom:1.5rem;flex:1}
.testi-author{display:flex;align-items:center;gap:.75rem}
.testi-av{width:42px;height:42px;border-radius:50%;background:var(--cream);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-weight:700;font-size:.82rem;color:var(--ink)}
.testi-nm{font-weight:600;font-size:.9rem}
.testi-role{font-size:.8rem;color:var(--muted)}

/* ── FLASH ──────────────────────────────────────────────── */
.flash-success{position:fixed;top:calc(var(--nav-h) + .75rem);left:50%;transform:translateX(-50%);z-index:300;min-width:300px;text-align:center;background:#EAFBE0;color:#1F5C0F;border:1px solid #BFE6A8;padding:.85rem 1.25rem;border-radius:12px;font-size:.9rem;box-shadow:var(--shadow);transition:opacity .4s}

/* ── RESPONSIVE ─────────────────────────────────────────── */
@media(max-width:1024px){
  .svc-grid{grid-template-columns:repeat(2,1fr)}
  .proc-grid{grid-template-columns:repeat(3,1fr);row-gap:2.25rem}
  .proc-grid::before{display:none}
  .why-grid{grid-template-columns:1fr;gap:2.5rem}
}
@media(max-width:900px){
  .hero-inner{grid-template-columns:1fr}
  .hero-visual{display:none}
}
@media(max-width:768px){
  .hero{padding-top:3rem}
  .hero-stats{grid-auto-flow:row;grid-template-columns:1fr 1fr}
  .hero-stat + .hero-stat{border-left:none}
  .hero-stat:nth-child(even){border-left:1px solid rgba(255,255,255,.1)}
  .hero-stat:nth-child(n+3){border-top:1px solid rgba(255,255,255,.1)}
  .hero-stat:last-child:nth-child(odd){grid-column:1/-1}
}
@media(max-width:600px){
  .hero-actions{display:grid;grid-template-columns:1fr}
  .hero-stat{padding:1.1rem 1.2rem}
  .svc-grid{grid-template-columns:1fr}
  .proc-grid{grid-template-columns:1fr 1fr}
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
  <div class="hero-inner">
    <div>
      <div class="hero-tag"><span class="hero-tag-dot"></span>Studio desain profesional · Indonesia</div>
      <h1>Kami bangun brand yang <span class="h1-mark">diingat</span> — bukan sekadar dilihat.</h1>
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
        <img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="" width="600" height="507" decoding="async">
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

<!-- ── SERVICES ───────────────────────────────────────────── -->
<section class="section">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Layanan</div>
        <h2 class="stitle">Apa yang bisa kami kerjakan</h2>
        <p class="ssub">Pilih paket yang sesuai, atau ceritakan kebutuhan Anda — kami bantu dari brief pertama hingga file final.</p>
      </div>
      <a href="<?= APP_URL ?>/services" class="btn btn-outline">Semua Layanan →</a>
    </div>

    <div class="svc-grid reveal">
      <?php if (!empty($services)):
        foreach (array_slice($services, 0, 4) as $svc):
          $pty = $svc['price_type'] ?? 'fixed';
          $priceLabel = $pty === 'custom' ? 'Hubungi kami' : (($pty === 'starting_from' ? 'Mulai ' : '') . formatRupiah((float) ($svc['price'] ?? 0)));
      ?>
        <a class="svc-card" href="<?= APP_URL ?>/services/<?= e($svc['slug']) ?>">
          <div class="svc-art"><img src="<?= e($artUrl($svc['category_slug'] ?? null)) ?>" alt="" width="320" height="180" loading="lazy"></div>
          <div class="svc-body">
            <div class="svc-cat"><?= e($svc['category_name'] ?? 'Layanan') ?></div>
            <h3 class="svc-name"><?= e($svc['name']) ?></h3>
            <p class="svc-desc"><?= e($svc['short_desc']) ?></p>
            <div class="svc-meta">
              <span class="svc-price"><?= e($priceLabel) ?></span>
              <?php if (!empty($svc['delivery_days'])): ?><span class="svc-days">±<?= (int) $svc['delivery_days'] ?> hari</span><?php endif; ?>
            </div>
            <span class="svc-link">Lihat paket →</span>
          </div>
        </a>
      <?php endforeach;
      else:
        $defaults = [
          ['branding', 'Branding & Identity', 'Logo, color system, tipografi, dan panduan merek yang konsisten dan berkarakter.'],
          ['uiux',     'UI/UX Design',        'Desain antarmuka web & aplikasi yang intuitif, estetis, dan siap handoff ke developer.'],
          ['socmed',   'Social Media Design', 'Template feed, story, dan highlight cover yang konsisten dan mudah diedit tim Anda.'],
          ['motion',   'Motion & Video',      'Animasi logo, motion infografis, dan video pendek untuk iklan maupun konten organik.'],
        ];
        foreach ($defaults as [$cat, $name, $desc]): ?>
          <a class="svc-card" href="<?= APP_URL ?>/services">
            <div class="svc-art"><img src="<?= e($artUrl($cat)) ?>" alt="" width="320" height="180" loading="lazy"></div>
            <div class="svc-body">
              <h3 class="svc-name"><?= e($name) ?></h3>
              <p class="svc-desc"><?= e($desc) ?></p>
              <span class="svc-link">Lihat paket →</span>
            </div>
          </a>
      <?php endforeach; endif; ?>
    </div>
  </div>
</section>

<?php if ($homePortfolio): ?>
<!-- ── PORTFOLIO ──────────────────────────────────────────── -->
<section class="section" style="background:var(--cream-2)">
  <div class="s-inner">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">Portfolio</div>
        <h2 class="stitle">Karya terbaru kami</h2>
      </div>
      <a href="<?= APP_URL ?>/portfolio" class="btn btn-outline">Semua Portfolio →</a>
    </div>
    <div class="pf-grid reveal">
      <?php foreach ($homePortfolio as $p): ?>
        <a class="pf-card" href="<?= APP_URL ?>/portfolio/<?= e(rawurlencode($p['slug'])) ?>">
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
<section class="why">
  <div class="why-grid">
    <div class="reveal">
      <div class="eyebrow">Mengapa kami</div>
      <h2 class="stitle">Desain bukan sekadar estetika</h2>
      <p class="why-lead">Setiap keputusan visual punya alasan strategis. Kami merancang untuk membantu bisnis Anda tumbuh — dengan proses yang jelas dari awal sampai akhir.</p>
    </div>
    <div class="why-cards reveal">
      <?php
      $check = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
      $whys = [
        ['Proses terstruktur', 'Brief, konsep, revisi, dan serah terima berjalan dengan tahapan dan timeline yang disepakati di awal.'],
        ['File final siap pakai', 'File final diserahkan sesuai paket — termasuk source file bila tercantum — siap dipakai tim Anda.'],
        ['Komunikasi responsif', 'Satu kontak utama, target respons proposal ≤24 jam, dan update progres berkala via WhatsApp atau email.'],
      ];
      foreach ($whys as [$t, $d]): ?>
        <div class="why-card">
          <div class="why-ic"><?= $check ?></div>
          <div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── PROCESS ────────────────────────────────────────────── -->
<section class="section" id="proses">
  <div class="s-inner">
    <div class="reveal" style="text-align:center">
      <div class="eyebrow">Cara kerja</div>
      <h2 class="stitle">5 langkah sederhana, hasil maksimal</h2>
    </div>
    <div class="proc-grid reveal">
      <?php
      $steps = [
        ['01', 'Konsultasi',   'Ceritakan kebutuhan dan tujuan Anda. Gratis, tanpa komitmen.'],
        ['02', 'Penawaran',    'Proposal lingkup, harga, dan timeline yang transparan — target ≤24 jam setelah brief.'],
        ['03', 'Pembayaran',   'Pembayaran di awal sesuai penawaran; dikonfirmasi tim kami sebelum pengerjaan.'],
        ['04', 'Pengerjaan',   'Tim kami mulai bekerja, dengan update progres berkala via WhatsApp atau email.'],
        ['05', 'Serah terima', 'File final diserahkan setelah hasil disetujui. Revisi mengikuti ketentuan paket.'],
      ];
      foreach ($steps as [$n, $t, $d]): ?>
        <div class="proc-step">
          <div class="proc-ring"><?= $n ?></div>
          <div class="proc-t"><?= e($t) ?></div>
          <p class="proc-d"><?= e($d) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($homeTestimonials): ?>
<!-- ── TESTIMONIALS ───────────────────────────────────────── -->
<section class="section" style="background:var(--cream-2)">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow">Testimoni</div>
      <h2 class="stitle">Yang klien katakan tentang kami</h2>
    </div>
    <div class="testi-grid reveal">
      <?php foreach ($homeTestimonials as $t): ?>
        <figure class="testi-card">
          <div class="testi-stars" aria-label="Rating <?= (int) $t['rating'] ?> dari 5"><?= str_repeat('★', max(1, min(5, (int) $t['rating']))) ?></div>
          <blockquote class="testi-body"><?= e($t['content']) ?></blockquote>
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

<!-- ── CTA ────────────────────────────────────────────────── -->
<section class="cta-strip">
  <div class="cta-strip-inner reveal">
    <div>
      <h2>Siap wujudkan identitas visual <em>bisnis Anda</em>?</h2>
      <p>Konsultasi gratis, tanpa komitmen. Kami siap bantu dari brief pertama hingga file final diserahkan.</p>
    </div>
    <div class="cta-strip-btns">
      <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="home-cta-start">Mulai Proyek →</a>
      <a href="<?= e(site_wa_url('Halo Creative Studio, saya ingin memulai proyek desain.')) ?>" class="btn-cta-g" target="_blank" rel="noopener" data-cta="home-cta-wa">Chat via WhatsApp</a>
    </div>
  </div>
</section>

<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
/* Bayangan nav saat halaman di-scroll */
const nav = document.getElementById('main-nav');
window.addEventListener('scroll', () => nav.classList.toggle('scrolled', window.scrollY > 24), { passive: true });

/* Scroll reveal */
if (typeof IntersectionObserver !== 'undefined') {
  const observer = new IntersectionObserver(entries => {
    entries.forEach((entry, i) => {
      if (entry.isIntersecting) {
        setTimeout(() => entry.target.classList.add('visible'), i * 80);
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
