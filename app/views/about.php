<?php
// Tahun, kota, cerita, dan tim diubah dari /admin/settings (bagian Halaman Tentang).
$founded = site_setting('about_founded');
$city    = site_setting('about_city');
$team    = site_team(site_setting('about_team'));
$origin  = ($city !== '' ? ' di ' . $city : '') . ($founded !== '' ? ', berdiri sejak ' . $founded : '');
$seo = [
    'title'       => 'Tentang Kami',
    'description' => 'BTMD adalah studio desain dan web development' . $origin . '. Kenali layanan dan prinsip kerja kami.',
    'canonical'   => APP_URL . '/about',
];
$publicStats  = site_stats();
$realProjects = max(0, (int) $publicStats['projects'] - (int) ($publicStats['sample_projects'] ?? 0));
$values = [
  ['Fungsi dulu, baru gaya','Setiap keputusan visual harus membantu pesan sampai ke orang yang tepat dan mengajak mereka bertindak. Ornamen yang tidak membantu kami buang.'],
  ['Klien ikut memutuskan','Kami berdiskusi dengan klien di setiap tahap, jadi hasil akhirnya tidak datang sebagai kejutan.'],
  ['Tenggat ditepati','Timeline kami susun di awal. Kalau ada yang bergeser, Anda kami kabari begitu kami tahu.'],
  ['Detail dicek ulang','Spasi, ketebalan garis, dan perataan kami periksa lagi sebelum file sampai ke tangan Anda.'],
  ['Diukur dari bisnis klien','Proyek yang berhasil menurut kami adalah proyek yang berdampak pada bisnis klien. Penghargaan desain tidak masuk hitungan.'],
  ['Terus belajar','Alat kerja dan kebiasaan pengguna berubah tiap tahun, jadi cara kerja kami ikut kami perbarui.'],
];
$meta = array_slice(array_merge(
  $founded !== '' ? [['Didirikan', $founded]] : [],
  $city !== '' ? [['Basis', $city]] : [],
  [
    ['Disiplin', 'Desain + Development'],
    ['Layanan', (int) $publicStats['services'] . ' paket, ' . (int) $publicStats['categories'] . ' kategori'],
    ['Konsultasi awal', 'Gratis'],
    ['Respons', '≤24 jam'],
  ]
), 0, 4);
$industries = ['F&B','Beauty & Skincare','Technology','Property','FMCG','Retail','Healthcare','Education','Professional Services','Hospitality','Fashion','Community'];
$stats = array_merge(
  $realProjects > 0 ? [[(string) $realProjects, 'Proyek terpublikasi']] : [],
  [
    [(string) $publicStats['categories'], 'Kategori layanan'],
    [(string) $publicStats['services'], 'Paket layanan'],
    ['Gratis', 'Konsultasi awal'],
  ]
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── About: editorial, selaras grid 4 kolom beranda ── */
.ab-hero{padding-bottom:0}
.ab-hero h1{font-size:clamp(2.6rem,7.2vw,6.2rem);line-height:.98;letter-spacing:-.025em;max-width:13ch;margin-bottom:0}
.ab-hero-foot{display:grid;grid-template-columns:2fr 1fr 1fr;align-items:end;margin-top:3.5rem;padding:2rem 0 2.5rem;border-top:1px solid rgba(255,255,255,.1)}
.ab-hero-foot p{max-width:46ch}
.ab-down{grid-column:3;justify-self:start;display:inline-flex;align-items:center;gap:.6rem;padding-left:1rem;font-family:var(--fm);font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--accent)}
.ab-down i{font-style:normal;display:grid;place-items:center;width:34px;height:34px;border:1px solid rgba(157,245,180,.4);border-radius:50%;transition:transform .4s cubic-bezier(.2,.8,.2,1),background .2s}
.ab-down:hover i{transform:translateY(4px);background:var(--accent);color:var(--ink)}

/* Cerita: tahun raksasa menempel, teks mengalir di kanan */
.ab-story-grid{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:start}
.ab-year{position:sticky;top:calc(var(--nav-h) + 2rem);font-family:var(--fh);font-weight:800;font-size:clamp(6rem,17vw,15rem);line-height:.8;letter-spacing:-.03em;color:transparent;-webkit-text-stroke:1.5px var(--ink);user-select:none}
.ab-year-name{font-size:clamp(4.5rem,12vw,11rem)}
.ab-year small{display:block;margin-top:1.5rem;font-family:var(--fm);font-size:.7rem;font-weight:500;letter-spacing:.05em;text-transform:uppercase;-webkit-text-stroke:0;color:var(--muted)}
.ab-lead{font-family:var(--fh);font-size:clamp(1.25rem,2vw,1.6rem);font-weight:500;line-height:1.45;letter-spacing:-.005em;color:var(--ink);margin:1.75rem 0 2rem}
.ab-cols{display:grid;grid-template-columns:1fr 1fr;gap:2rem;color:var(--muted);font-size:.92rem;line-height:1.85}
.ab-stats{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;margin-top:5rem;border-top:1.5px solid var(--ink)}
.ab-stats > div{padding:1.5rem 1.5rem 0 0}
.ab-stats > div + div{padding-left:1.5rem;border-left:1px solid var(--line)}
.ab-stats dt{font-family:var(--fm);font-size:.68rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
.ab-stats dd{margin-top:.6rem;font-family:var(--fh);font-weight:700;font-size:clamp(2.4rem,4.5vw,3.6rem);line-height:1;letter-spacing:-.02em;color:var(--ink)}

/* Prinsip: manifesto bernomor */
.ab-head{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:end;margin-bottom:3rem}
.ab-head .ssub{justify-self:end}
.ab-manifest{list-style:none;border-top:1.5px solid var(--ink)}
.ab-manifest li{position:relative;display:grid;grid-template-columns:5rem 1fr 1.15fr;gap:2rem;align-items:baseline;padding:2rem 0;border-bottom:1px solid var(--line)}
.ab-manifest li::before{content:'';position:absolute;left:0;top:-1px;height:2px;width:100%;background:var(--green);transform:scaleX(0);transform-origin:0 50%;transition:transform .6s cubic-bezier(.2,.8,.2,1)}
.ab-manifest li:hover::before{transform:none}
.ab-mn{font-family:var(--fm);font-size:.75rem;color:var(--muted);transition:color .2s}
.ab-manifest h3{font-family:var(--fh);font-weight:600;font-size:clamp(1.3rem,2.3vw,1.9rem);letter-spacing:-.015em;line-height:1.15;transition:transform .4s cubic-bezier(.2,.8,.2,1)}
.ab-manifest p{color:var(--muted);font-size:.92rem;line-height:1.8;max-width:50ch}
.ab-manifest li:hover .ab-mn{color:var(--green)}
.ab-manifest li:hover h3{transform:translateX(.4rem)}

/* Tim: panel gelap, inisial bergaris yang terisi saat hover */
.ab-team{background:var(--ink);color:#fff}
.ab-team .stitle{color:#fff}
.ab-team .ssub{color:#A9B8AE}
.ab-team .eyebrow{color:var(--accent)}
.ab-team-grid{list-style:none;display:grid;grid-template-columns:repeat(4,1fr);gap:1.25rem}
.ab-ph{position:relative;aspect-ratio:4/5;border:1px solid rgba(255,255,255,.12);border-radius:14px;overflow:hidden;display:grid;place-items:center;background:var(--ink-2) repeating-linear-gradient(0deg,rgba(255,255,255,.035) 0 1px,transparent 1px 28px),var(--ink-2) repeating-linear-gradient(90deg,rgba(255,255,255,.035) 0 1px,transparent 1px 28px);transition:border-color .3s}
.ab-ini{font-family:var(--fh);font-weight:800;font-size:clamp(4rem,8vw,6.5rem);letter-spacing:-.03em;color:transparent;-webkit-text-stroke:1.5px rgba(157,245,180,.55);transition:color .45s,-webkit-text-stroke-color .45s,transform .6s cubic-bezier(.2,.8,.2,1)}
.ab-dept,.ab-idx{position:absolute;top:.9rem;font-family:var(--fm);font-size:.62rem;letter-spacing:.05em;text-transform:uppercase}
.ab-dept{left:.9rem;padding:.25rem .55rem;border-radius:6px;background:var(--accent);color:var(--ink)}
.ab-idx{right:.9rem;color:#6F8878}
.ab-member:hover .ab-ph{border-color:rgba(157,245,180,.5)}
.ab-member:hover .ab-ini{color:var(--accent);-webkit-text-stroke-color:var(--accent);transform:scale(1.05)}
.ab-member h3{margin-top:1rem;font-family:var(--fh);font-weight:600;font-size:1.1rem;letter-spacing:-.01em}
.ab-member p{margin-top:.2rem;font-size:.84rem;color:#A9B8AE}

/* Industri: daftar tipografis */
.ab-ind{background:var(--cream-2);border-top:1px solid var(--line)}
.ab-ind-list{font-family:var(--fh);font-weight:600;font-size:clamp(1.6rem,3.8vw,3.1rem);line-height:1.25;letter-spacing:-.015em;color:#9FB0A6}
.ab-ind-list span{white-space:nowrap;transition:color .2s}
.ab-ind-list span:hover{color:var(--ink)}
.ab-ind-list i{font-style:normal;font-weight:400;color:var(--green)}

@media(max-width:1024px){
  .ab-team-grid{grid-template-columns:repeat(2,1fr)}
  .ab-story-grid{grid-template-columns:1fr;gap:2rem}
  .ab-year{position:static}
  .ab-manifest li{grid-template-columns:3.5rem 1fr;row-gap:.75rem}
  .ab-manifest p{grid-column:2}
}
@media(max-width:768px){
  .ab-hero-foot{grid-template-columns:1fr;gap:1.5rem}
  .ab-down{grid-column:1;padding-left:0}
  .ab-cols,.ab-head{grid-template-columns:1fr}
  .ab-head .ssub{justify-self:start}
  .ab-stats{grid-auto-flow:row;grid-template-columns:1fr 1fr}
  .ab-stats > div:nth-child(odd){padding-left:0;border-left:0}
  .ab-stats > div:nth-child(n+3){border-top:1px solid var(--line);margin-top:1.5rem}
}
@media(max-width:480px){.ab-team-grid{grid-template-columns:1fr 1fr;gap:.85rem}.ab-manifest li{grid-template-columns:1fr}.ab-manifest p{grid-column:1}}
</style>
</head>
<body>

<?php $activeNav = 'about'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- HERO -->
<section class="page-hero ab-hero" id="main">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span>Tentang Kami</span>
    </div>
    <div class="pg-meta">
      <?php foreach ($meta as [$label, $value]): ?>
        <span><?= e($label) ?><b><?= e($value) ?></b></span>
      <?php endforeach; ?>
    </div>
    <h1>Desainer dan developer, <span class="serif">satu studio.</span></h1>
    <div class="ab-hero-foot">
      <p>Kami merancang brand dan antarmuka, lalu membangun websitenya sampai online.<?php if ($origin !== ''): ?> Studio kecil<?= e($origin) ?>.<?php endif; ?></p>
      <a href="#cerita" class="ab-down">Kenali kami <i aria-hidden="true">↓</i></a>
    </div>
  </div>
</section>

<!-- CERITA + ANGKA -->
<section class="section" id="cerita">
  <div class="s-inner">
    <div class="ab-story-grid">
      <?php if ($founded !== ''): ?>
        <div class="ab-year" aria-hidden="true"><?= e($founded) ?><small>Tahun berdiri</small></div>
      <?php else: ?>
        <div class="ab-year ab-year-name" aria-hidden="true">btmd.<small>Design &amp; dev studio</small></div>
      <?php endif; ?>
      <div class="reveal">
        <div class="eyebrow">Tentang Studio</div>
        <h2 class="stitle"><?= e(site_setting('about_heading')) ?></h2>
        <p class="ab-lead" data-words><?= e(site_setting('about_lead')) ?></p>
        <div class="ab-cols">
          <p>Sekecil apa pun bisnisnya, identitas visual klien kami rancang dari apa yang mereka jual dan siapa pembelinya.</p>
          <p>Layanannya mencakup branding, UI/UX, social media, motion, print, serta front end dan back end development. Terbuka untuk UMKM sampai brand yang sedang tumbuh.</p>
        </div>
      </div>
    </div>
    <dl class="ab-stats reveal">
      <?php foreach ($stats as [$n, $l]): ?>
        <div><dt><?= e($l) ?></dt><dd class="stat-num"><?= e($n) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>

<!-- PRINSIP -->
<section class="section" style="padding-top:2rem">
  <div class="s-inner">
    <div class="ab-head reveal">
      <div>
        <div class="eyebrow">Nilai Kami</div>
        <h2 class="stitle">Cara kami mengambil keputusan.</h2>
      </div>
      <p class="ssub">Enam hal yang kami pegang dari brief pertama sampai file terakhir diserahkan.</p>
    </div>
    <ol class="ab-manifest">
      <?php foreach ($values as $i => [$name, $desc]): ?>
        <li class="reveal"><span class="ab-mn"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($name) ?></h3><p><?= e($desc) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($team): ?>
<!-- TIM -->
<section class="section ab-team">
  <div class="s-inner">
    <div class="ab-head reveal">
      <div>
        <div class="eyebrow">Tim Kami</div>
        <h2 class="stitle">Yang mengerjakan proyek Anda.</h2>
      </div>
      <p class="ssub">Orang yang akan Anda temui selama proyek berjalan.</p>
    </div>
    <ul class="ab-team-grid">
      <?php foreach ($team as $i => [$name, $role, $dept]):
        $initials = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $name), 0, 2))); ?>
        <li class="ab-member reveal">
          <div class="ab-ph">
            <span class="ab-ini" aria-hidden="true"><?= e($initials) ?></span>
            <?php if ($dept !== ''): ?><span class="ab-dept"><?= e($dept) ?></span><?php endif; ?>
            <span class="ab-idx" aria-hidden="true"><?= sprintf('%02d/%02d', $i + 1, count($team)) ?></span>
          </div>
          <h3><?= e($name) ?></h3>
          <p><?= e($role) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php endif; ?>

<!-- INDUSTRI -->
<section class="section ab-ind">
  <div class="s-inner reveal">
    <div class="eyebrow">Industri yang bisa kami tangani</div>
    <p class="ab-ind-list"><?= implode(' <i aria-hidden="true">/</i> ', array_map(fn($x) => '<span>' . e($x) . '</span>', $industries)) ?></p>
  </div>
</section>

<!-- CTA -->
<section class="cta-strip">
  <div class="cta-strip-inner reveal">
    <div>
      <h2>Siap jadi bagian dari<br><em>cerita selanjutnya</em>?</h2>
      <p>Ceritakan kebutuhan desain atau website bisnis Anda. Kami balas dengan langkah kerja, perkiraan waktu, dan kisaran biayanya.</p>
    </div>
    <div class="cta-strip-btns">
      <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="about-cta-start">Mulai Proyek →</a>
      <a href="<?= APP_URL ?>/services" class="btn-cta-g" data-cta="about-cta-services">Lihat Layanan</a>
    </div>
  </div>
</section>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>
<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
