<?php $profile = site_service_profile($service); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($service['name']) ?> — BTMD</title>
<meta name="description" content="<?= e($service['short_desc'] . '. Cocok untuk ' . $profile['audience'] . '.') ?>">
<link rel="preload" as="image" href="<?= APP_URL ?>/assets/backgrounds/page-grid-dark.webp" media="(min-width:901px)" fetchpriority="high">
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── Token aliases — nama variabel di file ini beda dari base-styles.php,
   jadi di-alias di sini supaya nilainya tetap satu sumber (bukan didefinisikan ulang) ── */
:root { --ff-head: var(--fh); --ff-body: var(--fb); --radius: 6px; }

/* ── Container ───────────────────────────────────────────── */
.container { max-width: 1200px; margin: 0 auto; padding: 0 var(--gap); }

/* ── Breadcrumb ──────────────────────────────────────────── */
.breadcrumb-bar { padding: 1.25rem 0; border-bottom: 1px solid var(--cream); }
.breadcrumb { display: flex; align-items: center; gap: .5rem; }
.breadcrumb a { font-size: .8rem; color: var(--muted); transition: color .15s; }
.breadcrumb a:hover { color: var(--ink); }
.breadcrumb-sep { color: #3E5747; font-size: .8rem; }
.breadcrumb span { font-size: .8rem; color: var(--ink); font-weight: 500; }

/* ── Layout 2 kolom ──────────────────────────────────────── */
.detail-layout {
  display: grid;
  grid-template-columns: 1fr 360px;
  gap: 3rem;
  padding: 3rem 0 5rem;
  align-items: start;
}

/* ── LEFT — konten utama ──────────────────────────────────── */
.detail-main { min-width: 0; }

/* Hero layanan */
.service-hero {
  background: var(--ink);
  border-radius: 16px;
  padding: 3rem;
  margin-bottom: 2.5rem;
  position: relative; overflow: hidden;
}
<?php
$catColors = [
  'branding' => ['#C8412B', '✦'],
  'uiux'     => ['#2B6CC8', '◈'],
  'socmed'   => ['#15803D', '◉'],
  'motion'   => ['#854D0E', '◎'],
  'print'    => ['#5B21B6', '◆'],
  'webdev'   => ['#0F766E', '⌘'],
];
$catSlug   = $service['category_slug'] ?? 'default';
[$accentColor, $heroIcon] = $catColors[$catSlug] ?? ['#7A7570','★'];
?>
.service-hero::before {
  content: '<?= $heroIcon ?>';
  position: absolute; right: 2rem; top: 50%; transform: translateY(-50%);
  font-size: 9rem; color: rgba(255,255,255,.04); line-height: 1;
  pointer-events: none;
}
.service-hero::after {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse at 80% 50%, <?= $accentColor ?>22 0%, transparent 65%);
}
/* Background foto hanya desktop; mobile tetap CSS-only agar LCP ringan.
   Sumber: Pexels / Robert Grant — bebas komersial, atribusi opsional. */
@media(min-width:901px){
  .service-hero {
    background:
      linear-gradient(90deg, rgba(12,59,43,.92) 0%, rgba(12,59,43,.80) 60%, rgba(12,59,43,.68) 100%),
      image-set(url('<?= APP_URL ?>/assets/backgrounds/page-grid-dark.webp') type('image/webp'), url('<?= APP_URL ?>/assets/backgrounds/page-grid-dark.jpg') type('image/jpeg'));
    background-size:cover;
    background-position:center;
    background-repeat:no-repeat;
  }
}
.service-hero-inner { position: relative; z-index: 1; }
.service-category-tag {
  display: inline-block;
  font-family: var(--ff-head); font-size: .7rem; font-weight: 700;
  letter-spacing: .12em; text-transform: uppercase;
  color: <?= $accentColor ?>;
  background: <?= $accentColor ?>22;
  border: 1px solid <?= $accentColor ?>44;
  padding: .25rem .75rem; border-radius: 2rem;
  margin-bottom: 1rem;
}
.service-hero h1 {
  font-family: var(--ff-head); font-weight: 800;
  font-size: clamp(1.6rem, 3.5vw, 2.5rem);
  line-height: 1.15; letter-spacing: -.01em;
  color: var(--white);
  margin-bottom: .85rem;
}
.service-hero p {
  color: #C7D4CB; font-size: .95rem; line-height: 1.75;
  max-width: 54ch;
}
.service-hero-meta {
  display: flex; gap: 1.5rem; margin-top: 2rem; flex-wrap: wrap;
}
.hero-meta-pill {
  display: flex; align-items: center; gap: .4rem;
  background: rgba(255,255,255,.06);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 2rem; padding: .35rem .9rem;
  font-size: .8rem; color: #C7D4CB;
}
.hero-meta-pill strong { color: var(--white); font-weight: 600; }

/* Section umum */
.detail-section { margin-bottom: 2.5rem; }
.section-label {
  font-family: var(--ff-head); font-size: .72rem; font-weight: 700;
  letter-spacing: .12em; text-transform: uppercase;
  color: var(--muted); margin: 0 0 1.1rem;
  display: flex; align-items: center; gap: .6rem;
}
.section-label::after { content: ''; flex: 1; height: 1px; background: var(--cream); }

/* Deskripsi lengkap */
.detail-desc {
  font-size: .95rem; color: var(--ink); line-height: 1.8;
}
.detail-desc p + p { margin-top: 1rem; }

/* Fitur yang didapat */
.features-grid {
  display: grid; grid-template-columns: 1fr 1fr; gap: .6rem;
}
.feature-item {
  display: flex; align-items: flex-start; gap: .65rem;
  background: var(--white); border: 1px solid var(--cream);
  border-radius: var(--radius); padding: .85rem 1rem;
}
.feature-check {
  width: 20px; height: 20px; border-radius: 50%;
  background: <?= $accentColor ?>18;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; margin-top: .05rem;
  font-size: .7rem; color: <?= $accentColor ?>;
}
.feature-text { font-size: .875rem; color: var(--ink); line-height: 1.4; }

/* Kualifikasi klien per paket */
.fit-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.fit-card {
  background: var(--white); border: 1px solid var(--cream);
  border-radius: 10px; padding: 1.15rem;
}
.fit-card h3 {
  font-family: var(--ff-head); font-size: .9rem; font-weight: 800;
  margin-bottom: .7rem;
}
.fit-card ul { list-style: none; display: flex; flex-direction: column; gap: .5rem; }
.fit-card li {
  display: flex; align-items: flex-start; gap: .5rem;
  font-size: .82rem; color: var(--muted); line-height: 1.55;
}
.fit-card li::before {
  content: '✓'; color: <?= $accentColor ?>; font-weight: 800;
  flex-shrink: 0; margin-top: .02rem;
}
.fit-card.scope { background: var(--cream-2); border-style: dashed; margin-top: .75rem; }
.fit-card.scope li::before { content: '×'; color: #B91C1C; }
.fit-note {
  margin-top: .75rem; padding: .7rem .9rem;
  background: var(--paper); border-left: 3px solid <?= $accentColor ?>;
  border-radius: 0 6px 6px 0;
  font-size: .8rem; color: var(--muted); line-height: 1.6;
}

/* Proses pengerjaan */
.process-list { display: flex; flex-direction: column; gap: 0; }
.process-item {
  display: flex; gap: 1.25rem; padding: 1.25rem 0;
  border-bottom: 1px solid var(--cream);
}
.process-item:last-child { border-bottom: none; }
.process-num {
  width: 36px; height: 36px; border-radius: 50%;
  background: <?= $accentColor ?>15;
  border: 2px solid <?= $accentColor ?>30;
  display: flex; align-items: center; justify-content: center;
  font-family: var(--ff-head); font-weight: 800;
  font-size: .8rem; color: <?= $accentColor ?>;
  flex-shrink: 0;
}
.process-content h3 { font-family: var(--ff-head); font-weight: 700; font-size: .95rem; margin-bottom: .25rem; }
.process-content p { font-size: .85rem; color: var(--muted); line-height: 1.6; }

/* FAQ */
.faq-list { display: flex; flex-direction: column; gap: .6rem; }
.faq-item {
  background: var(--white); border: 1px solid var(--cream);
  border-radius: 10px; overflow: hidden;
  transition: border-color .2s;
}
.faq-item.open { border-color: <?= $accentColor ?>44; }
.faq-q {
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.1rem 1.25rem;
  cursor: pointer; user-select: none;
}
.faq-q-text {
  font-family: var(--ff-head); font-weight: 700;
  font-size: .95rem; color: var(--ink); flex: 1; padding-right: 1rem;
  line-height: 1.4;
}
.faq-icon {
  width: 28px; height: 28px; border-radius: 50%;
  background: var(--cream); display: flex; align-items: center;
  justify-content: center; font-size: 1rem; color: var(--muted);
  flex-shrink: 0; transition: background .2s, transform .3s;
}
.faq-item.open .faq-icon { background: <?= $accentColor ?>18; color: <?= $accentColor ?>; transform: rotate(45deg); }
.faq-a {
  max-height: 0; overflow: hidden;
  transition: max-height .35s cubic-bezier(.2,.8,.2,1), padding .3s;
}
.faq-a-inner { padding: 0 1.25rem 1.1rem; font-size: .875rem; color: var(--muted); line-height: 1.75; }
.faq-item.open .faq-a { max-height: 300px; }

/* ── RIGHT — sticky sidebar ──────────────────────────────── */
.detail-sidebar { position: sticky; top: calc(var(--nav-h) + 1.5rem); }

/* Kartu order */
.order-card {
  background: var(--white); border: 1px solid var(--cream);
  border-radius: 14px; overflow: hidden;
  box-shadow: 0 8px 32px rgba(0,0,0,.07);
}
.order-card-header {
  background: var(--ink); padding: 1.5rem;
  position: relative; overflow: hidden;
}
.order-card-header::after {
  content: '<?= $heroIcon ?>';
  position: absolute; right: 1rem; top: 50%; transform: translateY(-50%);
  font-size: 4rem; color: rgba(255,255,255,.06);
}
.order-price-label { font-size: .72rem; color: #A9B8AE; margin-bottom: .2rem; text-transform: uppercase; letter-spacing: .08em; font-family: var(--ff-head); }
.order-price-value { font-family: var(--ff-head); font-weight: 800; font-size: 2rem; color: var(--white); line-height: 1; }
.order-price-type { font-size: .8rem; color: #A9B8AE; margin-top: .2rem; }
.order-card-body { padding: 1.5rem; }

/* Meta info di sidebar */
.order-meta { display: flex; flex-direction: column; gap: .75rem; margin-bottom: 1.5rem; }
.order-meta-row {
  display: flex; align-items: center; justify-content: space-between;
  padding-bottom: .75rem; border-bottom: 1px solid var(--cream);
}
.order-meta-row:last-child { border-bottom: none; padding-bottom: 0; }
.meta-key { font-size: .8rem; color: var(--muted); display: flex; align-items: center; gap: .4rem; }
.meta-val { font-size: .875rem; font-weight: 600; color: var(--ink); }
.order-meta-row.fit { align-items: flex-start; gap: .75rem; }
.order-meta-row.fit .meta-val { max-width: 62%; text-align: right; line-height: 1.35; }

/* CTA utama */
.order-cta-main {
  display: flex; align-items: center; justify-content: center; gap: .5rem;
  width: 100%; padding: .95rem;
  background: var(--accent); color: var(--ink);
  border: 2px solid var(--ink); border-radius: 0;
  font-family: var(--fm); font-weight: 700; font-size: .88rem; text-transform: uppercase;
  letter-spacing: .03em; cursor: pointer;
  transition: transform .15s, box-shadow .15s;
  text-align: center;
}
.order-cta-main:hover { transform: translate(-2px,-2px); box-shadow: 2px 2px 0 var(--ink); }
.order-cta-main:focus-visible, .order-cta-secondary:focus-visible { outline: 3px solid var(--ink); outline-offset: 2px; }
.order-cta-secondary {
  display: block; text-align: center;
  padding: .75rem;
  border: 1.5px solid var(--cream); border-radius: var(--radius);
  font-family: var(--ff-head); font-weight: 700; font-size: .875rem;
  color: var(--muted); margin-top: .75rem;
  transition: all .18s;
}
.order-cta-secondary:hover { border-color: var(--ink); color: var(--ink); }
.order-cta-note {
  margin-top: .55rem; text-align: center;
  font-size: .72rem; color: var(--muted); line-height: 1.5;
}

/* Guarantee strip */
.guarantee-strip {
  display: flex; align-items: center; gap: .5rem;
  background: var(--paper); border-radius: var(--radius);
  padding: .75rem 1rem; margin-top: 1rem;
  font-size: .78rem; color: var(--muted);
}
.guarantee-icon { font-size: 1.1rem; }

/* Related services */
.related-section { margin-top: 1.5rem; }
.related-title { font-family: var(--ff-head); font-weight: 700; font-size: .8rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-bottom: .85rem; }
.related-list { display: flex; flex-direction: column; gap: .5rem; }
.related-item {
  display: flex; align-items: center; justify-content: space-between;
  padding: .75rem 1rem;
  background: var(--white); border: 1px solid var(--cream);
  border-radius: var(--radius);
  font-size: .875rem; transition: all .18s;
}
.related-item:hover { border-color: var(--ink); }
.related-item-name { font-weight: 500; }
.related-item-price { font-family: var(--ff-head); font-weight: 700; font-size: .8rem; color: var(--ink); }

/* ── Layanan lain section ─────────────────────────────────── */
.other-section { padding: 4rem 0 5rem; border-top: 1px solid var(--cream); }
.other-section h2 { font-family: var(--ff-head); font-weight: 800; font-size: 1.6rem; margin-bottom: 2rem; }
.other-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; }
.other-card {
  background: var(--white); border: 1px solid var(--cream); border-radius: 10px;
  padding: 1.25rem; display: flex; align-items: center; gap: 1rem;
  transition: all .18s;
}
.other-card:hover { border-color: var(--ink); transform: translateX(4px); }
.other-card-icon { font-size: 1.5rem; flex-shrink: 0; }
.other-card-name { font-family: var(--ff-head); font-weight: 700; font-size: .9rem; margin-bottom: .1rem; }
.other-card-price { font-size: .78rem; color: var(--ink); font-weight: 700; }

/* ── Responsive ──────────────────────────────────────────── */
@media (max-width: 960px) {
  .detail-layout { grid-template-columns: 1fr; }
  .detail-sidebar { position: static; }
  .order-card { max-width: 480px; }
  .features-grid { grid-template-columns: 1fr; }
  .fit-grid { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
  .service-hero { padding: 2rem; }
}
</style>
</head>
<body>

<!-- NAV -->
<?php $activeNav = 'services'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- BREADCRUMB -->
<div class="breadcrumb-bar" id="main">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <a href="<?= APP_URL ?>/services">Layanan</a>
      <span class="breadcrumb-sep">›</span>
      <span><?= e($service['name']) ?></span>
    </div>
  </div>
</div>

<!-- MAIN LAYOUT -->
<div class="container">
  <div class="detail-layout">

    <!-- LEFT COLUMN -->
    <main class="detail-main">

      <!-- Hero layanan -->
      <div class="service-hero">
        <div class="service-hero-inner">
          <span class="service-category-tag"><?= e($service['category_name']) ?></span>
          <h1><?= e($service['name']) ?></h1>
          <p><?= e($service['short_desc']) ?></p>
          <div class="service-hero-meta">
            <?php if (!empty($profile['audience'])): ?>
            <div class="hero-meta-pill">
              👥 Cocok untuk <strong>&nbsp;<?= e($profile['audience']) ?></strong>
            </div>
            <?php endif; ?>
            <?php if ($service['delivery_days']): ?>
            <div class="hero-meta-pill">
              ⏱ Selesai dalam <strong>&nbsp;<?= $service['delivery_days'] ?> hari kerja</strong>
            </div>
            <?php endif; ?>
            <div class="hero-meta-pill">
              💬 Revisi <strong>&nbsp;sesuai paket</strong>
            </div>
            <div class="hero-meta-pill">
              📁 File source <strong>&nbsp;sesuai paket</strong>
            </div>
          </div>
        </div>
      </div>

      <!-- Deskripsi lengkap -->
      <div class="detail-section">
        <h2 class="section-label">Tentang Layanan Ini</h2>
        <div class="detail-desc">
          <?php if ($service['description']): ?>
            <?= nl2br(e($service['description'])) ?>
          <?php else: ?>
            <p>Layanan <strong><?= e($service['name']) ?></strong> dirancang untuk membantu bisnis Anda tampil lebih profesional dan berkesan. Tim kami bekerja dengan pendekatan yang terstruktur — dimulai dari memahami visi dan target audiens Anda, hingga menghasilkan output yang sesuai ekspektasi.</p>
            <p>Setiap proyek dikerjakan secara personal, bukan menggunakan template generik. Kami percaya bahwa identitas visual yang kuat adalah investasi jangka panjang bagi pertumbuhan bisnis Anda.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Yang Anda Dapatkan -->
      <?php
      $serviceFeatures = site_service_features($service);
      if (empty($serviceFeatures)) {
          $serviceFeatures = [
              'Konsultasi awal gratis',
              'Revisi sesuai paket yang dipilih',
              'File final sesuai format paket',
              'Timeline pengerjaan yang jelas',
              'Komunikasi aktif selama pengerjaan',
              'Garansi kesesuaian brief',
          ];
      }
      ?>
      <div class="detail-section">
        <h2 class="section-label">Yang Anda Dapatkan</h2>
        <div class="features-grid">
          <?php foreach ($serviceFeatures as $feature): ?>
            <div class="feature-item">
              <div class="feature-check">✓</div>
              <span class="feature-text"><?= e($feature) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Kualifikasi klien -->
      <div class="detail-section">
        <h2 class="section-label">Kualifikasi Klien</h2>
        <div class="fit-grid">
          <div class="fit-card">
            <h3>Paket ini cocok untuk</h3>
            <ul>
              <?php foreach ($profile['ideal_for'] as $item): ?>
                <li><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="fit-card">
            <h3>Yang perlu Anda siapkan</h3>
            <ul>
              <?php foreach ($profile['requirements'] as $item): ?>
                <li><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <?php if (!empty($profile['excludes'])): ?>
          <div class="fit-card scope">
            <h3>Yang tidak termasuk</h3>
            <ul>
              <?php foreach ($profile['excludes'] as $item): ?>
                <li><?= e($item) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <?php if (!empty($profile['fit_note'])): ?>
          <p class="fit-note"><?= e($profile['fit_note']) ?></p>
        <?php endif; ?>
      </div>

      <!-- Proses Pengerjaan -->
      <div class="detail-section">
        <h2 class="section-label">Proses Pengerjaan</h2>
        <div class="process-list">
          <?php
          $processes = [
            ['Brief & Konsultasi',   'Anda mengisi form brief dan menjelaskan kebutuhan. Kami akan menghubungi Anda dalam target ≤24 jam untuk konfirmasi dan klarifikasi.'],
            ['Pembayaran',           'Lakukan pembayaran sesuai instruksi di penawaran. Pembayaran penuh di awal sesuai penawaran, lalu dikonfirmasi tim kami sebelum pengerjaan dimulai.'],
            ['Pengerjaan',           'Tim kami mulai mengerjakan proyek. Anda akan mendapat update progres secara berkala melalui dashboard atau WhatsApp.'],
            ['Presentasi & Revisi',  'Kami mempresentasikan hasil awal. Anda dapat meminta revisi sesuai jumlah dan ketentuan paket. Perubahan di luar brief dihitung sebagai lingkup tambahan.'],
            ['Selesai & Serah Terima','Setelah hasil disetujui, semua file final diserahkan melalui dashboard dalam format yang disepakati.'],
          ];
          foreach ($processes as $i => $p): ?>
            <div class="process-item">
              <div class="process-num"><?= str_pad($i+1, 2, '0', STR_PAD_LEFT) ?></div>
              <div class="process-content">
                <h3><?= $p[0] ?></h3>
                <p><?= $p[1] ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- FAQ -->
      <div class="detail-section">
        <h2 class="section-label">Pertanyaan yang Sering Ditanyakan</h2>
        <div class="faq-list" id="faq-list">
          <?php
          // FAQ umum + FAQ spesifik per kategori layanan
          $faqGeneral = [
            ['Berapa lama proses pengerjaan?', 'Estimasi waktu pengerjaan sudah tercantum di halaman ini. Waktu aktual dapat dipengaruhi kecepatan brief, jumlah revisi, dan kompleksitas proyek. Kami akan menginformasikan jika ada perubahan timeline.'],
            ['Berapa kali saya bisa revisi?', 'Jumlah revisi mengikuti paket yang dipilih. Rincian final dikonfirmasi sebelum pengerjaan. Revisi mencakup penyesuaian pada konsep yang disetujui, bukan perubahan arah atau penambahan lingkup baru.'],
            ['Bagaimana cara melakukan pembayaran?', 'Setelah lingkup dan harga disepakati, Anda menerima penawaran berisi instruksi pembayaran. Pembayaran penuh di awal sesuai penawaran, lalu dikonfirmasi tim kami sebelum pengerjaan dimulai.'],
            ['Apakah saya mendapat file source-nya?', 'File source diberikan jika termasuk dalam paket yang dipilih. Format final dan source mengikuti rincian paket; jika belum tercantum, tim akan mengonfirmasi sebelum pengerjaan.'],
            ['Bagaimana jika hasil belum sesuai brief?', 'Kami memberikan garansi kesesuaian brief. Jika hasil belum sesuai brief yang disetujui, kami revisi sesuai ketentuan paket. Perubahan di luar brief dihitung sebagai lingkup tambahan.'],
          ];

          $faqByCategory = [
            'branding' => [
              ['Apakah logo yang dibuat 100% unik?', 'Ya, setiap logo dibuat dari nol berdasarkan brief dan karakter bisnis Anda — bukan menggunakan template atau aset yang sudah ada. Anda mendapat hak penuh atas desain yang dihasilkan.'],
              ['Format file apa saja yang saya terima?', 'Anda akan mendapatkan: PNG (transparan & putih), SVG (vector scalable), PDF, dan file source AI/EPS. Untuk paket Full Brand System, termasuk juga file presentasi brand guideline.'],
            ],
            'uiux' => [
              ['Tools apa yang digunakan untuk desain UI?', 'Kami menggunakan Figma sebagai tools utama. Semua file Figma akan diserahkan sehingga tim developer Anda bisa langsung menggunakannya untuk implementasi.'],
              ['Apakah sudah termasuk desain responsif mobile?', 'Untuk paket Landing Page, termasuk 1 breakpoint mobile. Untuk paket Mobile App UI, otomatis sudah mobile-first. Paket lain bisa ditambahkan dengan biaya tambahan.'],
            ],
            'socmed' => [
              ['Template diedit di mana?', 'Template diserahkan dalam format Canva (link template) dan/atau Figma. Anda bisa mengedit sendiri kapan saja untuk konten baru tanpa biaya tambahan.'],
              ['Apakah termasuk copywriting?', 'Paket ini mencakup template visual saja. Penulisan caption atau copywriting dapat ditambahkan sebagai layanan terpisah.'],
            ],
            'motion' => [
              ['Format video apa yang diserahkan?', 'File diserahkan dalam format MP4 (H.264) untuk upload sosmed/website, dan GIF untuk keperluan tertentu. File source After Effects juga disertakan pada paket tertentu.'],
              ['Apakah bisa menambah durasi video?', 'Ya, penambahan durasi dapat dilakukan dengan biaya tambahan yang dihitung per 15 detik. Hubungi kami untuk penawaran khusus.'],
            ],
            'print' => [
              ['Apakah file siap cetak?', 'Ya, semua file desain print diserahkan dalam format PDF siap cetak dengan spesifikasi CMYK, bleed 3mm, dan resolusi 300 dpi sesuai standar percetakan.'],
              ['Apakah termasuk biaya cetak?', 'Tidak. Layanan ini hanya mencakup desain digital. Namun kami bisa merekomendasikan vendor cetak terpercaya jika Anda membutuhkan.'],
            ],
            'webdev' => [
              ['Teknologi apa yang digunakan?', 'Front end memakai HTML, CSS, dan JavaScript modern (atau framework seperti React/Vue bila dibutuhkan). Back end menyesuaikan kebutuhan, umumnya PHP/Laravel atau Node.js dengan database MySQL/PostgreSQL. Pilihan final kami diskusikan di awal proyek.'],
              ['Apakah termasuk hosting dan domain?', 'Belum. Biaya hosting dan domain ditanggung klien, tetapi kami bantu rekomendasi dan proses deploy hingga website online.'],
              ['Apakah saya menerima source code?', 'Ya. Seluruh source code diserahkan setelah pelunasan, beserta panduan instalasi agar tim Anda bisa melanjutkan pengembangan.'],
            ],
          ];

          $faqs = array_merge($faqGeneral, $faqByCategory[$catSlug] ?? []);
          foreach ($faqs as $i => $faq): ?>
            <div class="faq-item" id="faq-<?= $i ?>">
              <div class="faq-q" onclick="toggleFaq(<?= $i ?>)">
                <span class="faq-q-text"><?= e($faq[0]) ?></span>
                <span class="faq-icon">+</span>
              </div>
              <div class="faq-a">
                <div class="faq-a-inner"><?= e($faq[1]) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

    </main><!-- /.detail-main -->

    <!-- RIGHT SIDEBAR -->
    <aside class="detail-sidebar">

      <!-- Kartu order -->
      <?php
      $waIntent = $service['price_type'] === 'fixed'
          ? 'memesan'
          : ($service['price_type'] === 'starting_from' ? 'minta penawaran untuk' : 'berdiskusi tentang');
      $waMessage = 'Halo BTMD, saya ingin ' . $waIntent . ' paket "' . $service['name'] . '". Bisa dibantu info langkah selanjutnya?';
      $projectUrl = site_start_project_url($service['slug']);
      $projectCtaLabel = $service['price_type'] === 'fixed'
          ? 'Pesan Paket'
          : ($service['price_type'] === 'starting_from' ? 'Minta Penawaran' : 'Diskusikan Proyek');
      ?>
      <div class="order-card">
        <div class="order-card-header">
          <div class="order-price-label">
            <?= e(site_price_label($service['price_type'])) ?>
          </div>
          <div class="order-price-value">
            <?= $service['price_type'] === 'custom' ? 'Diskusi' : formatRupiah((float)$service['price']) ?>
          </div>
          <?php if ($service['price_type'] === 'starting_from'): ?>
            <div class="order-price-type">Harga dasar paket; penambahan lingkup dihitung terpisah</div>
          <?php elseif ($service['price_type'] === 'custom'): ?>
            <div class="order-price-type">Harga ditentukan setelah brief dan lingkup disepakati</div>
          <?php endif; ?>
        </div>

        <div class="order-card-body">
          <div class="order-meta">
            <?php if ($service['delivery_days']): ?>
            <div class="order-meta-row">
              <span class="meta-key">⏱ Estimasi selesai</span>
              <span class="meta-val"><?= $service['delivery_days'] ?> hari kerja</span>
            </div>
            <?php endif; ?>
            <?php if (!empty($profile['audience'])): ?>
            <div class="order-meta-row fit">
              <span class="meta-key">👥 Cocok untuk</span>
              <span class="meta-val"><?= e($profile['audience']) ?></span>
            </div>
            <?php endif; ?>
            <div class="order-meta-row">
              <span class="meta-key">🔁 Revisi</span>
              <span class="meta-val">Sesuai paket</span>
            </div>
            <div class="order-meta-row">
              <span class="meta-key">📁 Format file</span>
              <span class="meta-val">Sesuai paket</span>
            </div>
            <div class="order-meta-row">
              <span class="meta-key">💬 Konsultasi</span>
              <span class="meta-val">Gratis</span>
            </div>
          </div>

          <a href="<?= e($projectUrl) ?>" class="order-cta-main"
             data-cta="service-detail-start-project">
            <?= e($projectCtaLabel) ?> →
          </a>
          <div class="order-cta-note">Dibalas target ≤24 jam · tanpa komitmen</div>

          <a href="<?= e(site_wa_url($waMessage)) ?>" class="order-cta-secondary"
             target="_blank" rel="noopener" data-cta="service-detail-order-wa">
            atau chat WhatsApp
          </a>

          <div class="guarantee-strip" style="margin-top: .6rem;">
            <span class="guarantee-icon">💳</span>
            <span>Pembayaran penuh di awal setelah lingkup dan harga final disepakati, lalu dikonfirmasi tim kami sebelum pengerjaan dimulai.</span>
          </div>

          <div class="guarantee-strip">
            <span class="guarantee-icon">🛡</span>
            <span>Garansi kesesuaian brief — revisi sesuai ketentuan paket.</span>
          </div>
        </div>
      </div>

      <!-- Layanan terkait (dari kategori yang sama, maksimal 3) -->
      <?php
      // Ambil layanan lain di kategori yang sama
      $db_conn = db();
      $relStmt = $db_conn->prepare('
        SELECT id, name, slug, price, price_type
        FROM services
        WHERE category_id = ? AND id != ? AND is_active = 1
        LIMIT 3
      ');
      $relStmt->execute([$service['category_id'], $service['id']]);
      $relatedServices = $relStmt->fetchAll();
      ?>
      <?php if (!empty($relatedServices)): ?>
      <div class="related-section">
        <div class="related-title">Layanan Serupa</div>
        <div class="related-list">
          <?php foreach ($relatedServices as $rel): ?>
            <a href="<?= APP_URL ?>/services/<?= e($rel['slug']) ?>" class="related-item">
              <span class="related-item-name"><?= e($rel['name']) ?></span>
              <span class="related-item-price">
                <?= $rel['price_type'] === 'custom' ? 'Diskusi' : formatRupiah((float)$rel['price']) ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </aside>

  </div><!-- /.detail-layout -->
</div><!-- /.container -->

<!-- LAYANAN LAIN -->
<?php
$otherStmt = db()->prepare('
  SELECT s.id, s.name, s.slug, s.price, s.price_type, sc.slug AS cat_slug
  FROM services s
  JOIN service_categories sc ON s.category_id = sc.id
  WHERE s.category_id != ? AND s.is_active = 1
  ORDER BY RAND()
  LIMIT 4
');
$otherStmt->execute([$service['category_id']]);
$otherServices = $otherStmt->fetchAll();
?>
<?php if (!empty($otherServices)): ?>
<section class="other-section">
  <div class="container">
    <h2>Layanan Lainnya yang Mungkin Anda Butuhkan</h2>
    <div class="other-grid">
      <?php foreach ($otherServices as $other):
        [$oc, $oIcon] = $catColors[$other['cat_slug']] ?? ['#7A7570','★'];
      ?>
        <a href="<?= APP_URL ?>/services/<?= e($other['slug']) ?>" class="other-card">
          <span class="other-card-icon"><?= $oIcon ?></span>
          <div>
            <div class="other-card-name"><?= e($other['name']) ?></div>
            <div class="other-card-price">
              <?= $other['price_type'] === 'custom' ? 'Hubungi Kami' : formatRupiah((float)$other['price']) ?>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FOOTER -->
<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
// ── FAQ accordion ─────────────────────────────────────────
function toggleFaq(i) {
  const item = document.getElementById('faq-' + i);
  const isOpen = item.classList.contains('open');
  // Tutup semua
  document.querySelectorAll('.faq-item').forEach(el => el.classList.remove('open'));
  // Toggle yang diklik
  if (!isOpen) item.classList.add('open');
}

// Buka FAQ pertama secara default
document.querySelector('.faq-item')?.classList.add('open');

// ── Scroll reveal ─────────────────────────────────────────
if (typeof IntersectionObserver !== 'undefined') {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08 });

  document.querySelectorAll('.detail-section, .other-card').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(16px)';
    el.style.transition = `opacity .4s ease ${i * 0.05}s, transform .4s ease ${i * 0.05}s`;
    observer.observe(el);
  });
}
</script>

<?php
$mobileCtaLabel = $projectCtaLabel;
$mobileCtaUrl = $projectUrl;
require VIEW_PATH . '/partials/mobile-cta.php';
?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
