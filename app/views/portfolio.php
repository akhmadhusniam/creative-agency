<?php
// ============================================================
//  app/views/portfolio.php — daftar studi kasus
// ============================================================

$portfolioCount = count($portfolio);
$portfolioSampleCount = count(array_filter($portfolio, fn($p) => !empty($p['is_sample'])));
$portfolioHasSample = $portfolioSampleCount > 0;
$usedCategories = array_values(array_unique(array_filter(array_column($portfolio, 'category_id'))));

$seo = [
    'title'       => 'Portfolio',
    'description' => $portfolioHasSample
        ? 'Portfolio desain BTMD dengan contoh studi kasus branding, UI/UX, social media, motion, dan print. Lihat proses, solusi, dan hasil setiap proyek.'
        : 'Studi kasus branding, UI/UX, social media, motion, dan print dari BTMD. Lihat proses, solusi, dan hasil setiap proyek.',
    'canonical'   => APP_URL . '/portfolio',
    'jsonLd'      => [
        [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => 'Portfolio — ' . site_setting('site_name', APP_NAME),
            'description' => $portfolioHasSample
                ? 'Kumpulan studi kasus dan contoh proyek desain BTMD.'
                : 'Kumpulan studi kasus proyek desain BTMD.',
            'url'         => APP_URL . '/portfolio',
        ],
        [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => APP_URL . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Portfolio', 'item' => APP_URL . '/portfolio'],
            ],
        ],
    ],
];
if ($portfolio) {
    $listItems = [];
    foreach ($portfolio as $i => $p) {
        $listItems[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'url'      => APP_URL . '/portfolio/' . rawurlencode($p['slug']),
            'name'     => $p['title'],
        ];
    }
    $seo['jsonLd'][] = [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => 'Studi kasus BTMD',
        'itemListElement' => $listItems,
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── Portfolio: indeks studi kasus editorial, sampul tipografis per kategori ── */
.pf-hero{padding-bottom:3.5rem}
.pf-hero h1{font-size:clamp(2.6rem,7vw,6rem);line-height:.98;letter-spacing:-.025em;max-width:13ch;margin:0 0 2rem}
.pf-hero p{max-width:52ch}
.pf-note{display:inline-flex;align-items:center;gap:.5rem;margin-top:1.1rem;font-family:var(--fm);font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:#A9B8AE}
.pf-note::before{content:'';width:7px;height:7px;border-radius:50%;border:1.5px dashed var(--accent)}

/* Filter: garis tab mono, sticky */
.filter-bar{position:sticky;top:var(--nav-h);z-index:90;background:rgba(244,242,234,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line);padding:0 clamp(1rem,4vw,3rem)}
.filter-inner{max-width:var(--container);margin:0 auto;display:flex;gap:2rem;overflow-x:auto;scrollbar-width:none}
.filter-inner::-webkit-scrollbar{display:none}
.fbtn{position:relative;flex-shrink:0;display:inline-flex;align-items:baseline;gap:.45rem;padding:1.1rem 0;border:0;background:none;cursor:pointer;font-family:var(--fm);font-size:.72rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);transition:color .2s}
.fbtn::after{content:'';position:absolute;left:0;right:0;bottom:-1px;height:2px;background:var(--ink);transform:scaleX(0);transform-origin:0 50%;transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.fbtn:hover,.fbtn.active{color:var(--ink)}
.fbtn.active::after{transform:none}
.fbtn-count{font-size:.62rem;color:var(--green)}

/* Daftar kasus: baris zig-zag */
.pf-list{max-width:var(--container);margin:0 auto;padding:4rem clamp(1rem,4vw,3rem) 6rem}
.pf-track{display:flex;flex-direction:column;gap:5rem}
.p-item{display:grid;grid-template-columns:1.25fr 1fr;gap:3.5rem;align-items:center;color:inherit}
.p-item:nth-child(even){grid-template-columns:1fr 1.25fr}
.p-item:nth-child(even) .p-thumb{order:2}
.p-item[hidden]{display:none}
.p-thumb{position:relative;aspect-ratio:4/3;border-radius:18px;overflow:hidden;background:var(--c-bg);color:var(--c-fg);isolation:isolate}
.p-thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .9s cubic-bezier(.2,.8,.2,1)}
.p-thumb::before{content:'';position:absolute;inset:0;z-index:-1;background:repeating-linear-gradient(90deg,currentColor 0 1px,transparent 1px 25%);opacity:.12}
.p-cover{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:space-between;padding:1.5rem 1.75rem;transition:transform .9s cubic-bezier(.2,.8,.2,1)}
.p-cover-top{display:flex;justify-content:space-between;font-family:var(--fm);font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;opacity:.75}
.p-cover-name{font-family:var(--fh);font-weight:700;font-size:clamp(2.4rem,5.5vw,4.6rem);line-height:.92;letter-spacing:-.03em;max-width:9ch}
.p-tags{position:absolute;left:1.25rem;bottom:1.25rem;display:flex;gap:.4rem;z-index:1}
.p-cover + .p-tags{left:auto;right:1.25rem}
.p-cat-tag,.p-sample{font-family:var(--fm);font-size:.62rem;letter-spacing:.05em;text-transform:uppercase;padding:.3rem .6rem;border-radius:6px}
.p-cat-tag{background:var(--paper);color:var(--ink)}
.p-sample{border:1px dashed currentColor;color:inherit;background:transparent}
.p-item:hover .p-thumb img,.p-item:hover .p-cover{transform:scale(1.04)}

.p-body{display:flex;flex-direction:column;gap:1rem}
.p-num{font-family:var(--fm);font-size:.72rem;color:var(--green)}
.p-body h2{font-family:var(--fh);font-weight:700;font-size:clamp(1.7rem,3vw,2.6rem);line-height:1.05;letter-spacing:-.02em;color:var(--ink);background:linear-gradient(var(--green),var(--green)) 0 100%/0 2px no-repeat;padding-bottom:4px;width:fit-content;transition:background-size .5s cubic-bezier(.2,.8,.2,1)}
.p-item:hover .p-body h2{background-size:100% 2px}
.p-desc{color:var(--muted);font-size:.95rem;line-height:1.8;max-width:46ch}
.p-facts{display:grid;grid-template-columns:repeat(3,auto);justify-content:start;gap:0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.p-facts div{padding:.85rem 1.5rem .85rem 0}
.p-facts div + div{padding-left:1.5rem;border-left:1px solid var(--line)}
.p-facts dt{font-family:var(--fm);font-size:.6rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
.p-facts dd{margin-top:.2rem;font-size:.88rem;color:var(--ink)}
.p-services{font-size:.82rem;color:var(--muted)}
.p-services b{font-family:var(--fm);font-size:.6rem;font-weight:500;letter-spacing:.05em;text-transform:uppercase;margin-right:.5rem}
.p-go{display:inline-flex;align-items:center;gap:.7rem;width:fit-content;margin-top:.25rem;font-weight:600;font-size:.92rem;color:var(--ink)}
.p-go i{font-style:normal;display:grid;place-items:center;width:38px;height:38px;border-radius:10px;background:var(--ink);color:var(--accent);transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.p-item:hover .p-go i{transform:rotate(-45deg)}

.p-empty{text-align:center;padding:4rem 1rem;max-width:520px;margin:0 auto}
.p-empty h2{font-family:var(--fh);font-weight:700;font-size:1.8rem;margin-bottom:.6rem}
.p-empty p{color:var(--muted);line-height:1.8;margin-bottom:1.5rem}

@media(max-width:900px){
  .p-item,.p-item:nth-child(even){grid-template-columns:1fr;gap:1.5rem}
  .p-item:nth-child(even) .p-thumb{order:0}
  .pf-list{padding-top:2.5rem}
  .pf-track{gap:3.5rem}
}
@media(max-width:480px){
  .p-facts{grid-template-columns:1fr 1fr}
  .p-facts div:nth-child(3){grid-column:1/-1;padding-left:0;border-left:0;border-top:1px solid var(--line)}
}
</style>
</head>
<body>

<?php $activeNav = 'portfolio'; require VIEW_PATH . '/partials/nav.php'; ?>

<?php
$years = array_filter(array_map('intval', array_column($portfolio, 'year')));
$yearRange = $years ? (min($years) === max($years) ? (string) min($years) : min($years) . '–' . max($years)) : '—';
?>
<!-- HERO -->
<section class="page-hero pf-hero" id="main">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span>Portfolio</span>
    </div>
    <div class="pg-meta">
      <span><?= e(site_project_label()) ?><b><?= $portfolioCount ?></b></span>
      <span>Kategori<b><?= count($usedCategories) ?> disiplin</b></span>
      <span>Periode<b><?= e($yearRange) ?></b></span>
      <span>Konsultasi awal<b>Gratis</b></span>
    </div>
    <h1>Karya dengan <span class="serif">cerita di baliknya.</span></h1>
    <p>Tiap studi kasus mencatat masalahnya, apa yang kami kerjakan, dan hasilnya.</p>
    <?php if ($portfolioSampleCount): ?>
      <div class="pf-note">Label “Sampel” = konten contoh, bukan proyek klien asli</div>
    <?php endif; ?>
  </div>
</section>

<?php if ($portfolio): ?>
<!-- FILTER -->
<div class="filter-bar">
  <div class="filter-inner" role="group" aria-label="Filter kategori portfolio">
    <button class="fbtn active" data-filter="all" aria-pressed="true" onclick="filterPortfolio(this,'all')">
      Semua <span class="fbtn-count"><?= sprintf('%02d', $portfolioCount) ?></span>
    </button>
    <?php foreach ($categories as $cat):
      $cnt = count(array_filter($portfolio, fn($p) => $p['category_id'] == $cat['id']));
      if ($cnt === 0) continue;
    ?>
      <button class="fbtn" data-filter="<?= $cat['id'] ?>" aria-pressed="false" onclick="filterPortfolio(this,'<?= $cat['id'] ?>')">
        <?= e($cat['name']) ?> <span class="fbtn-count"><?= sprintf('%02d', $cnt) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- DAFTAR STUDI KASUS -->
<section class="pf-list" id="portfolio-grid">
  <div>
  <div class="pf-track">
  <?php
  foreach ($portfolio as $i => $item):
    [$cBg, $cFg] = site_case_cover($item['category_slug'] ?? null);
    $href = APP_URL . '/portfolio/' . rawurlencode($item['slug']);
    $desc = trim((string) ($item['description'] ?? ''));
  ?>
    <a class="p-item reveal" href="<?= e($href) ?>" data-cat="<?= (int) $item['category_id'] ?>">
      <div class="p-thumb" style="--c-bg:<?= $cBg ?>;--c-fg:<?= $cFg ?>">
        <?php if ($item['cover_image']): ?>
          <img src="<?= APP_URL ?>/uploads/<?= e($item['cover_image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
        <?php else: ?>
          <div class="p-cover" aria-hidden="true">
            <div class="p-cover-top"><span>Studi kasus <?= sprintf('%02d', $i + 1) ?></span><span><?= e((string) ($item['year'] ?? '')) ?></span></div>
            <div class="p-cover-name"><?= e($item['client_name'] ?: $item['title']) ?></div>
          </div>
        <?php endif; ?>
        <div class="p-tags">
          <span class="p-cat-tag"><?= e($item['category_name'] ?? '') ?></span>
          <?php if (!empty($item['is_sample'])): ?>
            <span class="p-sample">Sampel</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="p-body">
        <span class="p-num"><?= sprintf('%02d / %02d', $i + 1, $portfolioCount) ?></span>
        <h2><?= e($item['title']) ?></h2>
        <?php if ($desc !== ''): ?><p class="p-desc"><?= e(mb_strimwidth($desc, 0, 170, '…')) ?></p><?php endif; ?>
        <dl class="p-facts">
          <div><dt>Klien</dt><dd><?= e($item['client_name'] ?: '—') ?></dd></div>
          <div><dt>Tahun</dt><dd><?= e((string) ($item['year'] ?: '—')) ?></dd></div>
          <div><dt>Durasi</dt><dd><?= e($item['duration'] ?: '—') ?></dd></div>
        </dl>
        <?php if (!empty($item['services_used'])): ?>
          <p class="p-services"><b>Lingkup</b><?= e($item['services_used']) ?></p>
        <?php endif; ?>
        <span class="p-go">Baca studi kasus <i aria-hidden="true">→</i></span>
      </div>
    </a>
  <?php endforeach; ?>
  </div>
  </div>

  <?php if (!$portfolio): ?>
    <div class="p-empty">
      <div class="eyebrow" style="justify-content:center">Portfolio</div>
      <h2>Portfolio segera hadir.</h2>
      <p>Studi kasus sedang kami siapkan. Sementara itu, ceritakan proyek Anda dan kami kirimkan contoh karya yang paling dekat.</p>
      <a href="<?= e(site_wa_url('Halo BTMD, saya ingin melihat karya yang relevan dengan proyek saya.')) ?>"
         class="btn btn-primary" target="_blank" rel="noopener">Minta contoh karya →</a>
    </div>
  <?php endif; ?>
</section>

<!-- CTA -->
<section class="cta-strip">
  <div class="cta-strip-inner reveal">
    <div>
      <h2>Proyek Anda bisa jadi<br>karya <em>selanjutnya</em>.</h2>
      <p>Konsultasi awalnya gratis dan tidak mengikat. Ceritakan kebutuhannya, kami siapkan langkah dan estimasinya.</p>
    </div>
    <div class="cta-strip-btns">
      <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="portfolio-cta-start">Mulai Proyek →</a>
      <a href="<?= APP_URL ?>/services" class="btn-cta-g" data-cta="portfolio-cta-services">Lihat Layanan</a>
    </div>
  </div>
</section>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>

<script>
// ── Filter ───────────────────────────────────────────────
function filterPortfolio(btn, filterId) {
  document.querySelectorAll('.fbtn').forEach(b => {
    b.classList.remove('active');
    b.setAttribute('aria-pressed', 'false');
  });
  btn.classList.add('active');
  btn.setAttribute('aria-pressed', 'true');
  document.querySelectorAll('.p-item').forEach(item => {
    item.hidden = !(filterId === 'all' || item.dataset.cat === filterId);
    if (!item.hidden) item.classList.add('visible');
  });
  document.dispatchEvent(new Event('portfolio:filter'));
}
</script>
<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
