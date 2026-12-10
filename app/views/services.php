<?php
// ============================================================
//  app/views/services.php — katalog layanan
//  Bentuknya buku katalog / spec sheet, bukan deret kartu harga:
//  tiap kategori bernomor sama dengan indeks di beranda, tiap paket satu
//  baris yang bisa dibuka untuk melihat lingkup tertulis (termasuk,
//  tidak termasuk, yang perlu disiapkan). Pemilih anggaran & waktu
//  menandai paket yang masuk — tanpa JS, semua tetap terbaca.
// ============================================================

// Kelompokkan paket per kategori, urut mengikuti indeks beranda.
$byCategory = [];
foreach ($services as $svc) {
    $byCategory[$svc['category_slug']][] = $svc;
}
$catNames = array_column($categories, 'name', 'slug');
$sections = [];
foreach (site_capabilities() as [$slug, $name, $desc]) {
    $sections[$slug] = ['name' => $name, 'desc' => $desc, 'packages' => $byCategory[$slug] ?? []];
}
foreach ($byCategory as $slug => $pkgs) { // kategori baru dari admin yang belum ada di indeks
    $sections[$slug] ??= ['name' => $catNames[$slug] ?? $slug, 'desc' => '', 'packages' => $pkgs];
}

$priced    = array_filter($services, fn($s) => $s['price_type'] !== 'custom' && (float) $s['price'] > 0);
$minPrice  = $priced ? min(array_map(fn($s) => (float) $s['price'], $priced)) : null;
$withDays  = array_filter(array_column($services, 'delivery_days'));
$minDays   = $withDays ? min($withDays) : null;
$withPkgs  = count(array_filter($sections, fn($s) => $s['packages']));
$popularIds = [1, 3]; // paket yang ditandai populer
$introPricing = site_setting('pricing_intro') === '1'; // label "harga perkenalan" cukup sekali di kepala kolom

// Data terstruktur untuk mesin pencari: katalog penawaran dengan harga nyata.
$catalogLd = [
    '@context' => 'https://schema.org',
    '@type' => 'OfferCatalog',
    'name' => 'Katalog layanan ' . APP_NAME,
    'url' => APP_URL . '/services',
    'itemListElement' => array_map(fn($s) => [
        '@type' => 'Offer',
        'url' => APP_URL . '/services/' . $s['slug'],
        'priceCurrency' => 'IDR',
        'price' => $s['price_type'] === 'custom' ? null : (float) $s['price'],
        'itemOffered' => ['@type' => 'Service', 'name' => $s['name'], 'description' => $s['short_desc'], 'category' => $s['category_name']],
    ], $services),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Layanan &amp; Harga — <?= e(APP_NAME) ?></title>
<meta name="description" content="Katalog paket branding, UI/UX, web development, dan social media dengan lingkup tertulis: apa yang termasuk, tidak termasuk, harga, dan waktu pengerjaan.">
<link rel="canonical" href="<?= APP_URL ?>/services">
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<script type="application/ld+json"><?= json_encode($catalogLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
.wrap{max-width:var(--container);margin:0 auto;padding:0 var(--gap)}
.mono{font-family:var(--fm);font-size:.68rem;font-weight:500;letter-spacing:.06em;text-transform:uppercase}

/* ── HERO ─────────────────────────────────────────────────── */
.sv-hero{position:relative;background:var(--ink);color:#fff;overflow:hidden}
.sv-hero::before{content:'';position:absolute;inset:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.07) 0 1px,transparent 1px 25%);background-size:min(var(--container),100%) 100%;background-position:center;pointer-events:none}
.sv-hero::after{content:'';position:absolute;left:-15%;top:-40%;width:60vw;max-width:820px;aspect-ratio:1;background:radial-gradient(circle,rgba(157,245,180,.13),transparent 62%);pointer-events:none}
.sv-hero .wrap{position:relative;z-index:1;padding-top:2.5rem}
.sv-meta{display:grid;grid-template-columns:repeat(4,1fr);padding-bottom:1.1rem;border-bottom:1px solid rgba(255,255,255,.14);color:#8FA396}
.sv-meta span{padding-left:1rem}
.sv-meta span:first-child{padding-left:0;color:#fff}
.sv-meta .live{display:inline-flex;align-items:center;gap:.5rem;color:var(--accent)}
.sv-meta .live::before{content:'';width:7px;height:7px;border-radius:50%;background:var(--accent);box-shadow:0 0 0 0 rgba(157,245,180,.6);animation:ping 2.4s ease-out infinite}
.sv-hero h1{padding:clamp(3rem,9vh,5.5rem) 0 clamp(2.5rem,7vh,4.5rem);max-width:14ch;font-weight:600;font-size:clamp(2.5rem,6.2vw,6rem);line-height:.98;letter-spacing:-.025em}
.sv-hero h1 em{font-style:normal;color:var(--accent);background:linear-gradient(var(--accent),var(--accent)) 0 96%/100% .06em no-repeat}
.sv-foot{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid rgba(255,255,255,.14)}
.sv-foot > *{padding:1.75rem 1rem 2.75rem}
.sv-foot > :first-child{padding-left:0}
.sv-lede{grid-column:span 2;max-width:46ch;padding-right:2.5rem!important;color:#C7D4CB;font-size:1.02rem;line-height:1.75}
.sv-actions{display:flex;flex-direction:column;align-items:flex-start;gap:.65rem}
.sv-stat b{display:block;font-family:var(--fh);font-weight:600;font-size:1.9rem;line-height:1.05;letter-spacing:-.02em}
.sv-stat b small{font-size:.55em;color:#8FA396;font-weight:500;margin-right:.25rem}
.sv-stat span{display:block;margin:.3rem 0 1.1rem;color:#8FA396}

/* ── INDEKS LENGKET (scrollspy) ───────────────────────────── */
.sv-index{position:sticky;top:var(--nav-h);z-index:90;background:rgba(244,242,234,.92);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.sv-index ol{display:flex;list-style:none;overflow-x:auto;scrollbar-width:none}
.sv-index ol::-webkit-scrollbar{display:none}
.sv-index a{display:flex;align-items:baseline;gap:.55rem;padding:1rem 1.1rem;white-space:nowrap;font-size:.86rem;font-weight:500;color:var(--muted);border-bottom:2px solid transparent;transition:color .2s,border-color .2s}
.sv-index li:first-child a{padding-left:0}
.sv-index a i{font-style:normal;font-family:var(--fm);font-size:.62rem}
.sv-index a sup{font-family:var(--fm);font-size:.6rem;color:var(--green)}
.sv-index a:hover,.sv-index a[aria-current="true"]{color:var(--ink);border-bottom-color:var(--ink)}
.sv-index a.is-empty sup{color:var(--muted)}

/* ── PEMILIH ANGGARAN & WAKTU ─────────────────────────────── */
.finder{margin:3.5rem 0 0;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.6fr);gap:2.5rem;padding:2rem 0;border-top:1.5px solid var(--ink);border-bottom:1px solid var(--line)}
.finder h2{font-weight:600;font-size:clamp(1.35rem,2.2vw,1.8rem);line-height:1.15;letter-spacing:-.015em;margin:.6rem 0 .5rem}
.finder p{font-size:.88rem;color:var(--muted);line-height:1.65;max-width:38ch}
.finder-controls{display:grid;gap:1.25rem;align-content:start}
.finder fieldset{border:0;min-width:0}
.finder legend{float:left;width:7.5rem;padding-top:.75rem;color:var(--muted)}
.chips{display:flex;flex-wrap:wrap;gap:.4rem;overflow:hidden}
.chip input{position:absolute;opacity:0;pointer-events:none}
.chip span{display:inline-flex;align-items:center;min-height:40px;padding:.45rem .95rem;border:1px solid var(--line);border-radius:999px;background:var(--white);font-size:.84rem;font-weight:500;cursor:pointer;transition:background .15s,color .15s,border-color .15s}
.chip span:hover{border-color:var(--ink)}
.chip input:checked + span{background:var(--ink);border-color:var(--ink);color:#fff}
.chip input:focus-visible + span{outline:3px solid var(--accent2);outline-offset:2px}
.finder-result{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding-top:1.25rem;border-top:1px dashed var(--line);font-size:.9rem}
.finder-result strong{font-family:var(--fh);font-weight:600;font-size:1.15rem}
.finder-result a{font-weight:600;text-decoration:underline;text-underline-offset:3px}

/* ── KATALOG ──────────────────────────────────────────────── */
.cat{padding:4.5rem 0 0;scroll-margin-top:calc(var(--nav-h) + 3.5rem)}
.cat-head{display:grid;grid-template-columns:4.5rem minmax(0,1.15fr) minmax(0,1.5fr);gap:1.5rem;align-items:end;padding-bottom:1.5rem}
.cat-num{font-family:var(--fh);font-weight:600;font-size:2.4rem;line-height:1;color:transparent;-webkit-text-stroke:1px var(--ink)}
.cat-name{font-weight:600;font-size:clamp(1.6rem,3vw,2.5rem);line-height:1.04;letter-spacing:-.02em}
.cat-desc{font-size:.92rem;color:var(--muted);line-height:1.65;max-width:48ch}
.cat-desc .mono{display:block;margin-top:.5rem;color:var(--green)}

.ledger{border-top:1.5px solid var(--ink)}
.ledger-head,.pkg summary{display:grid;grid-template-columns:4.5rem minmax(0,1.5fr) minmax(0,1.1fr) 7rem 10.5rem 2.75rem;gap:1.5rem;align-items:center}
.ledger-head{padding:.7rem 0;border-bottom:1px solid var(--line);color:var(--muted)}
.ledger-head span:first-child{grid-column:2}

.pkg{border-bottom:1px solid var(--line);transition:opacity .3s,background .25s}
.pkg summary{list-style:none;cursor:pointer;padding:1.5rem 0;position:relative}
.pkg summary::-webkit-details-marker{display:none}
.pkg summary:hover{background:rgba(12,59,43,.035)}
.pkg-code{font-family:var(--fm);font-size:.72rem;color:var(--muted);padding-left:1rem}
.pkg-name{font-family:var(--fh);font-weight:600;font-size:clamp(1.15rem,1.8vw,1.45rem);line-height:1.15;letter-spacing:-.01em}
.pkg-name .tag{display:inline-block;vertical-align:middle;margin-left:.5rem;padding:.2rem .5rem;border-radius:5px;background:var(--accent);color:var(--ink);font-family:var(--fm);font-size:.58rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase}
.pkg-name small{display:block;margin-top:.3rem;font-family:var(--fb);font-weight:400;font-size:.84rem;letter-spacing:0;color:var(--muted)}
.pkg-cell{font-size:.88rem;line-height:1.45}
.pkg-cell i{display:none;font-style:normal}
.pkg-price b{display:block;font-family:var(--fh);font-weight:600;font-size:1.2rem;letter-spacing:-.01em}
.pkg-price span{font-family:var(--fm);font-size:.62rem;letter-spacing:.04em;text-transform:uppercase;color:var(--muted)}
.pkg-toggle{width:2.75rem;height:2.75rem;border:1px solid var(--line);border-radius:50%;display:grid;place-items:center;font-size:1.1rem;transition:transform .3s cubic-bezier(.2,.8,.2,1),background .2s,color .2s,border-color .2s}
.pkg summary:hover .pkg-toggle{border-color:var(--ink)}
.pkg[open] .pkg-toggle{transform:rotate(45deg);background:var(--ink);border-color:var(--ink);color:#fff}
.pkg-miss{display:none;font-family:var(--fm);font-size:.62rem;letter-spacing:.04em;text-transform:uppercase;color:#9A3412;margin-top:.35rem}

/* Hasil pemilih: paket di luar anggaran/waktu tetap terlihat, hanya diredam */
.pkg.is-out > summary{opacity:.45}
.pkg.is-out .pkg-miss{display:block}
.pkg.is-fit .pkg-code::before{content:'●';color:var(--green);margin-right:.35rem}

.pkg-body{display:grid;grid-template-columns:4.5rem minmax(0,1fr);gap:1.5rem;padding:0 0 2.25rem}
.pkg-body > div{grid-column:2}
.spec{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--line);border-radius:var(--radius);background:var(--white);overflow:hidden}
.spec section{padding:1.25rem 1.25rem 1.4rem;border-left:1px solid var(--line)}
.spec section:first-child{border-left:0}
.spec h3{margin-bottom:.85rem;color:var(--muted)}
.spec ul{list-style:none;display:grid;gap:.6rem}
.spec li{position:relative;padding-left:1.15rem;font-size:.84rem;line-height:1.5}
.spec li::before{content:'—';position:absolute;left:0;color:var(--muted)}
.spec .yes li::before{content:'✓';color:var(--green);font-weight:700}
.spec .no{background:var(--cream-2)}
.spec .no li{color:var(--muted)}
.spec .no li::before{content:'×';color:#B91C1C;font-weight:700}
.pkg-foot{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-top:1.1rem}
.pkg-foot p{font-size:.84rem;color:var(--muted);max-width:60ch}
.pkg-foot div{display:flex;gap:.5rem;flex-wrap:wrap}
.pkg[open]{background:linear-gradient(rgba(12,59,43,.025),rgba(12,59,43,.025))}
.pkg[open] .pkg-body{animation:unfold .35s cubic-bezier(.2,.8,.2,1)}

.custom-row{display:grid;grid-template-columns:4.5rem minmax(0,1fr) auto;gap:1.5rem;align-items:center;padding:1.5rem 0;border-bottom:1px solid var(--line)}
.custom-row p{font-size:.92rem;color:var(--muted)}
.custom-row p b{display:block;font-family:var(--fh);font-weight:600;font-size:1.15rem;color:var(--ink);margin-bottom:.2rem}

/* ── PRINSIP ──────────────────────────────────────────────── */
.rules{margin-top:6rem;background:var(--ink);color:#fff}
.rules .wrap{padding-top:4.5rem;padding-bottom:4.5rem}
.rules h2{font-weight:600;font-size:clamp(1.8rem,3.6vw,3rem);line-height:1.05;letter-spacing:-.02em;max-width:18ch}
.rules h2 em{font-style:normal;color:var(--accent)}
.rules ol{list-style:none;display:grid;grid-template-columns:repeat(4,1fr);margin-top:3rem;border-top:1px solid rgba(255,255,255,.14)}
.rules li{padding:1.5rem 1.5rem 0 0}
.rules li .mono{color:var(--accent)}
.rules li b{display:block;margin:.8rem 0 .5rem;font-family:var(--fh);font-weight:600;font-size:1.1rem}
.rules li p{font-size:.86rem;color:#A9B8AE;line-height:1.65}

/* ── KUALIFIKASI ──────────────────────────────────────────── */
.qual{padding:5.5rem 0 1rem;scroll-margin-top:calc(var(--nav-h) + 3.5rem)}
.qual-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:3rem}
.qual h2{font-weight:600;font-size:clamp(1.7rem,3.2vw,2.6rem);line-height:1.06;letter-spacing:-.02em;margin:.6rem 0 1rem}
.qual-lede{font-size:.92rem;color:var(--muted);line-height:1.75;max-width:40ch}
.qual-cols{display:grid;grid-template-columns:repeat(3,1fr);border-top:1.5px solid var(--ink)}
.qual-cols section{padding:1.25rem 1.25rem 0 0}
.qual-cols h3{margin-bottom:1rem;color:var(--muted)}
.qual-cols ul{list-style:none;display:grid;gap:.8rem}
.qual-cols li{position:relative;padding-left:1.15rem;font-size:.86rem;line-height:1.55}
.qual-cols li::before{content:'✓';position:absolute;left:0;color:var(--green);font-weight:700}
.qual-cols .no li{color:var(--muted)}
.qual-cols .no li::before{content:'×';color:#B91C1C}

.empty{padding:4rem 0;text-align:center;color:var(--muted)}

@keyframes ping{0%{box-shadow:0 0 0 0 rgba(157,245,180,.55)}80%,100%{box-shadow:0 0 0 9px rgba(157,245,180,0)}}
@keyframes unfold{from{opacity:0;transform:translateY(-6px)}}

/* ── RESPONSIF ────────────────────────────────────────────── */
@media(max-width:1000px){
  .ledger-head{display:none}
  .pkg summary{grid-template-columns:3rem minmax(0,1fr) 2.75rem;row-gap:.6rem}
  .pkg-code{grid-row:1/3;align-self:start;padding:.35rem 0 0}
  .pkg-name{grid-column:2}
  .pkg-toggle{grid-column:3;grid-row:1}
  .pkg-cell{grid-column:2;display:flex;gap:.5rem;align-items:baseline}
  .pkg-cell i{display:inline;font-family:var(--fm);font-size:.6rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);min-width:4.5rem}
  .pkg-price b{display:inline;font-size:1.05rem}
  .pkg-price span{display:none}
  .pkg-body{grid-template-columns:3rem minmax(0,1fr)}
  .spec{grid-template-columns:repeat(2,minmax(0,1fr))}
  .spec section:nth-child(3){border-left:0}
  .spec section:nth-child(n+3){border-top:1px solid var(--line)}
  .rules ol{grid-template-columns:repeat(2,1fr)}
  .qual-grid{grid-template-columns:1fr;gap:1.5rem}
}
@media(max-width:760px){
  .sv-meta{grid-template-columns:1fr 1fr;row-gap:.5rem}
  .sv-meta span:nth-child(3){padding-left:0}
  .sv-foot{grid-template-columns:1fr 1fr}
  .sv-lede{grid-column:1/-1;padding-right:0!important}
  .sv-foot > *{padding-left:0}
  .sv-stat b{font-size:1.45rem}
  .finder{grid-template-columns:1fr;gap:1.25rem}
  .finder legend{float:none;width:auto;padding:0 0 .5rem}
  .cat-head{grid-template-columns:3rem minmax(0,1fr)}
  .cat-desc{grid-column:2}
  .cat-num{font-size:1.8rem}
  .custom-row{grid-template-columns:3rem minmax(0,1fr)}
  .custom-row .btn{grid-column:2;justify-self:start}
  .qual-cols{grid-template-columns:1fr}
}
@media(max-width:520px){
  .pkg summary{grid-template-columns:minmax(0,1fr) 2.75rem}
  .pkg-code{display:none}
  .pkg-name,.pkg-cell{grid-column:1}
  .pkg-toggle{grid-column:2}
  .pkg-body,.cat-head,.custom-row{grid-template-columns:minmax(0,1fr)}
  .pkg-body > div,.cat-desc,.custom-row p,.custom-row .btn{grid-column:1}
  .cat-num{display:none}
  .spec{grid-template-columns:1fr}
  .spec section{border-left:0!important;border-top:1px solid var(--line)}
  .spec section:first-child{border-top:0}
  .rules ol{grid-template-columns:1fr}
}
</style>
</head>
<body>

<?php $activeNav = 'services'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- HERO -->
<header class="sv-hero" id="main">
  <div class="wrap">
    <div class="sv-meta mono">
      <span>Katalog layanan</span>
      <span><?= count($services) ?> paket · <?= $withPkgs ?> disiplin</span>
      <span>Lingkup tertulis</span>
      <span class="live">Konsultasi gratis</span>
    </div>
    <h1>Paket dengan lingkup <em>tertulis</em>, bukan tebakan.</h1>
    <div class="sv-foot">
      <p class="sv-lede">Setiap paket menyebut apa yang termasuk, apa yang tidak, dan apa yang perlu Anda siapkan — supaya Anda tahu persis yang dibeli sebelum mengirim brief.</p>
      <div class="sv-actions">
        <a href="#pemilih" class="btn btn-accent" data-cta="services-hero-finder">Cari paket yang pas ↓</a>
        <a href="<?= e(site_start_project_url()) ?>" class="btn btn-ghost-light btn-sm" data-cta="services-hero-consult">Konsultasi dulu</a>
      </div>
      <dl class="sv-stat">
        <?php if ($minPrice !== null): ?>
          <dt class="sr-only">Harga terendah</dt>
          <dd><b><small>mulai</small><?= formatRupiah($minPrice) ?></b><span class="mono">Paket termurah</span></dd>
        <?php endif; ?>
        <?php if ($minDays !== null): ?>
          <dt class="sr-only">Pengerjaan tercepat</dt>
          <dd><b>±<?= (int) $minDays ?> hari</b><span class="mono">Pengerjaan tercepat</span></dd>
        <?php endif; ?>
      </dl>
    </div>
  </div>
</header>

<!-- INDEKS -->
<nav class="sv-index" aria-label="Kategori layanan">
  <div class="wrap">
    <ol>
      <?php $n = 0; foreach ($sections as $slug => $sec): $n++; ?>
        <li><a href="#<?= e($slug) ?>" class="<?= $sec['packages'] ? '' : 'is-empty' ?>"><i><?= sprintf('%02d', $n) ?></i><?= e($sec['name']) ?><sup><?= $sec['packages'] ? count($sec['packages']) : 'custom' ?></sup></a></li>
      <?php endforeach; ?>
      <li><a href="#kualifikasi-klien"><i>→</i>Kualifikasi klien</a></li>
    </ol>
  </div>
</nav>

<main class="wrap">

  <?php if (!$services): ?>
    <p class="empty">Paket sedang diperbarui. <a href="<?= e(site_start_project_url()) ?>">Ceritakan kebutuhan Anda</a> — kami kirim penawaran langsung.</p>
  <?php else: ?>

  <!-- PEMILIH (muncul hanya dengan JS; tanpa JS semua paket tetap terbaca) -->
  <section class="finder" id="pemilih" aria-labelledby="finder-title" hidden>
    <div>
      <div class="mono" style="color:var(--green)">// Pemilih paket</div>
      <h2 id="finder-title">Berapa anggaran dan kapan harus jadi?</h2>
      <p>Paket yang masuk ditandai ●. Yang tidak masuk tetap tampil — diredam, dengan alasannya.</p>
    </div>
    <div class="finder-controls">
      <fieldset>
        <legend class="mono">Anggaran</legend>
        <div class="chips">
          <?php foreach ([0 => 'Bebas', 1000000 => '≤ Rp1 jt', 2500000 => '≤ Rp2,5 jt', 5000000 => '≤ Rp5 jt'] as $v => $l): ?>
            <label class="chip"><input type="radio" name="budget" value="<?= $v ?>" <?= $v === 0 ? 'checked' : '' ?>><span><?= $l ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset>
        <legend class="mono">Waktu</legend>
        <div class="chips">
          <?php foreach ([0 => 'Tidak buru-buru', 7 => '≤ 1 minggu', 14 => '≤ 2 minggu'] as $v => $l): ?>
            <label class="chip"><input type="radio" name="days" value="<?= $v ?>" <?= $v === 0 ? 'checked' : '' ?>><span><?= $l ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    </div>
    <div class="finder-result">
      <span id="finder-count" aria-live="polite"><strong><?= count($services) ?></strong> dari <?= count($services) ?> paket masuk</span>
      <a href="<?= e(site_wa_url('Halo, saya belum menemukan paket yang pas. Anggaran dan timeline saya: ')) ?>" target="_blank" rel="noopener" data-cta="services-finder-wa">Tidak ada yang pas? Tanya via WhatsApp ↗</a>
    </div>
  </section>

  <!-- KATALOG -->
  <?php $n = 0; foreach ($sections as $slug => $sec): $n++; $num = sprintf('%02d', $n); ?>
    <section class="cat" id="<?= e($slug) ?>" aria-labelledby="cat-<?= e($slug) ?>">
      <header class="cat-head reveal">
        <span class="cat-num" aria-hidden="true"><?= $num ?></span>
        <h2 class="cat-name" id="cat-<?= e($slug) ?>"><?= e($sec['name']) ?></h2>
        <p class="cat-desc"><?= e($sec['desc']) ?><span class="mono"><?= $sec['packages'] ? count($sec['packages']) . ' paket tetap' : 'Dikerjakan sesuai brief' ?></span></p>
      </header>

      <div class="ledger">
        <?php if (!$sec['packages']): ?>
          <div class="custom-row">
            <span class="pkg-code"><?= $num ?>.—</span>
            <p><b>Belum ada paket tetap</b>Lingkup dan harga disusun dari brief Anda — penawaran tertulis dikirim sebelum pengerjaan.</p>
            <a href="<?= e(site_start_project_url()) ?>" class="btn btn-outline btn-sm" data-cta="services-custom-<?= e($slug) ?>">Minta penawaran →</a>
          </div>
        <?php else: ?>
          <div class="ledger-head mono" aria-hidden="true"><span>Paket</span><span>Untuk</span><span>Waktu</span><span>Harga<?= $introPricing ? ' perkenalan' : '' ?></span></div>
          <?php foreach ($sec['packages'] as $i => $svc):
            $profile  = site_service_profile($svc);
            $included = site_service_features($svc);
            $ptype    = $svc['price_type'];
            $days     = (int) ($svc['delivery_days'] ?? 0);
          ?>
            <details class="pkg" id="paket-<?= e($svc['slug']) ?>"
                     data-price="<?= $ptype === 'custom' ? '' : (float) $svc['price'] ?>"
                     data-days="<?= $days ?: '' ?>"
                     data-from="<?= $ptype === 'starting_from' ? '1' : '' ?>">
              <summary>
                <span class="pkg-code"><?= $num ?>.<?= $i + 1 ?></span>
                <span class="pkg-name">
                  <?= e($svc['name']) ?><?php if (in_array((int) $svc['id'], $popularIds, true)): ?><span class="tag">Populer</span><?php endif; ?>
                  <small><?= e($svc['short_desc']) ?></small>
                  <span class="pkg-miss"></span>
                </span>
                <span class="pkg-cell"><i>Untuk</i><?= e($profile['audience'] ?: '—') ?></span>
                <span class="pkg-cell"><i>Waktu</i><?= $days ? '±' . $days . ' hari' : 'Sesuai brief' ?></span>
                <span class="pkg-cell pkg-price"><i>Harga</i><b><?= $ptype === 'custom' ? 'Custom' : formatRupiah((float) $svc['price']) ?></b><span><?= $ptype === 'starting_from' ? 'Mulai dari' : ($ptype === 'custom' ? 'Sesuai brief' : 'Harga tetap') ?></span></span>
                <span class="pkg-toggle" aria-hidden="true">+</span>
              </summary>
              <div class="pkg-body">
                <div>
                  <div class="spec">
                    <section class="yes"><h3 class="mono">Termasuk</h3><ul><?php foreach ($included as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
                    <section><h3 class="mono">Cocok jika</h3><ul><?php foreach ($profile['ideal_for'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
                    <section><h3 class="mono">Anda siapkan</h3><ul><?php foreach ($profile['requirements'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
                    <section class="no"><h3 class="mono">Tidak termasuk</h3><ul><?php foreach ($profile['excludes'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
                  </div>
                  <div class="pkg-foot">
                    <p><?= e($profile['fit_note']) ?></p>
                    <div>
                      <a href="<?= APP_URL ?>/services/<?= e($svc['slug']) ?>" class="btn btn-outline btn-sm" data-cta="services-pkg-detail">Detail paket</a>
                      <a href="<?= e(site_start_project_url($svc['slug'])) ?>" class="btn btn-primary btn-sm" data-cta="services-pkg-start">Mulai dengan paket ini →</a>
                    </div>
                  </div>
                </div>
              </div>
            </details>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <?php endif; ?>

</main>

<!-- PRINSIP: berlaku di semua paket -->
<section class="rules" aria-labelledby="rules-title">
  <div class="wrap">
    <div class="mono" style="color:var(--accent)">// Berlaku di semua paket</div>
    <h2 id="rules-title" class="reveal" style="margin-top:.8rem">Aturan mainnya sama, <em>apa pun paketnya.</em></h2>
    <ol class="reveal">
      <li><span class="mono">01</span><b>Lingkup disepakati dulu</b><p>Yang termasuk dan tidak termasuk tertulis di penawaran. Tambahan di luar itu dibicarakan sebelum dikerjakan.</p></li>
      <li><span class="mono">02</span><b>Bayar di awal, dikonfirmasi</b><p>Pembayaran penuh sesuai penawaran, dikonfirmasi tim finance sebelum pengerjaan dimulai.</p></li>
      <li><span class="mono">03</span><b>Revisi sesuai paket</b><p>Jumlah putaran revisi tercantum di tiap paket, jadi tidak ada tebak-tebakan di akhir proyek.</p></li>
      <li><span class="mono">04</span><b>Penawaran ≤24 jam</b><p>Target kami membalas brief dengan penawaran tertulis dalam satu hari kerja.</p></li>
    </ol>
  </div>
</section>

<!-- KUALIFIKASI -->
<section class="qual wrap" id="kualifikasi-klien" aria-labelledby="qual-title">
  <div class="qual-grid">
    <div class="reveal">
      <div class="mono" style="color:var(--green)">// Kualifikasi klien</div>
      <h2 id="qual-title">Kami tidak menerima semua proyek.</h2>
      <p class="qual-lede">Kriteria ini membantu Anda menilai kecocokan sebelum mengirim brief — dan membantu kami menjanjikan hasil serta timeline yang realistis.</p>
    </div>
    <div class="qual-cols reveal">
      <section>
        <h3 class="mono">Cocok jika Anda</h3>
        <ul>
          <li>Sudah punya bisnis/produk dan target audiens yang jelas.</li>
          <li>Bisa mengambil keputusan atau mewakili pihak yang berwenang.</li>
          <li>Siap menyediakan brief, aset, dan feedback terstruktur.</li>
          <li>Siap pembayaran penuh di awal dan menyepakati lingkup sebelum pengerjaan.</li>
        </ul>
      </section>
      <section>
        <h3 class="mono">Yang kami butuhkan</h3>
        <ul>
          <li>Tujuan proyek dan ukuran keberhasilan.</li>
          <li>Referensi visual: yang disukai dan tidak disukai.</li>
          <li>Aset yang relevan: logo, foto, copy, atau data.</li>
          <li>Satu PIC dengan waktu review 2–3 hari kerja per putaran.</li>
        </ul>
      </section>
      <section class="no">
        <h3 class="mono">Belum cocok jika</h3>
        <ul>
          <li>Butuh hasil instan di bawah estimasi timeline paket.</li>
          <li>Belum punya arah bisnis atau brief yang bisa dijadikan dasar.</li>
          <li>Tidak bisa memberi feedback atau approval terpusat.</li>
          <li>Mengutamakan harga termurah tanpa kesepakatan lingkup.</li>
        </ul>
      </section>
    </div>
  </div>
</section>

<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
(() => {
  // ── Pemilih anggaran & waktu ──────────────────────────────
  const finder = document.getElementById('pemilih');
  const pkgs = [...document.querySelectorAll('.pkg')];
  const fmt = (n) => 'Rp' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' jt';

  function applyFinder() {
    const budget = +finder.querySelector('[name=budget]:checked').value;
    const days = +finder.querySelector('[name=days]:checked').value;
    const filtering = budget > 0 || days > 0;
    let fit = 0;
    pkgs.forEach((p) => {
      const price = +p.dataset.price || 0;
      const d = +p.dataset.days || 0;
      const reasons = [];
      if (budget && price > budget) reasons.push((p.dataset.from ? 'mulai ' : '') + fmt(price) + ' — di atas anggaran');
      if (days && (!d || d > days)) reasons.push(d ? `butuh ±${d} hari` : 'waktu sesuai brief');
      const ok = reasons.length === 0;
      fit += ok;
      p.classList.toggle('is-out', !ok);
      p.classList.toggle('is-fit', ok && filtering);
      p.querySelector('.pkg-miss').textContent = reasons.join(' · ');
    });
    document.getElementById('finder-count').innerHTML =
      `<strong>${fit}</strong> dari ${pkgs.length} paket masuk` + (filtering ? ' anggaran & waktu Anda' : '');
  }

  if (finder && pkgs.length) {
    finder.hidden = false;
    finder.addEventListener('change', applyFinder);
  }

  // ── Buka paket dari tautan (#paket-slug) ──────────────────
  const openFromHash = () => {
    const el = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (el instanceof HTMLDetailsElement) { el.open = true; el.scrollIntoView({ block: 'start' }); }
  };
  addEventListener('hashchange', openFromHash);
  openFromHash();

  // ── Indeks lengket: tandai kategori yang sedang dibaca ────
  const links = new Map([...document.querySelectorAll('.sv-index a')].map((a) => [a.hash.slice(1), a]));
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        links.forEach((a) => a.removeAttribute('aria-current'));
        const a = links.get(en.target.id);
        if (a) {
          a.setAttribute('aria-current', 'true');
          const ol = a.closest('ol'); // geser indeks horizontal saja, tanpa menggulir halaman
          ol.scrollTo({ left: a.parentElement.offsetLeft - ol.offsetLeft - 16, behavior: 'smooth' });
        }
      });
    }, { rootMargin: '-35% 0px -60% 0px' });
    document.querySelectorAll('.cat, #kualifikasi-klien').forEach((s) => io.observe(s));
  }
})();
</script>

<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
