<?php
// ============================================================
//  app/views/portfolio-detail.php — studi kasus portfolio
// ============================================================

[$coverBg, $coverFg] = site_case_cover($portfolio['category_slug'] ?? null);

$paragraphs = static function (?string $text): array {
    $text = trim((string) $text);
    if ($text === '') {
        return [];
    }
    return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $text))));
};

// Bab studi kasus: hanya yang berisi yang ditampilkan & masuk navigasi bab
$chapters = [];
foreach ([['tantangan', 'Tantangan', $portfolio['challenge'] ?? ''], ['solusi', 'Solusi', $portfolio['solution'] ?? ''], ['hasil', 'Hasil', $portfolio['result'] ?? '']] as [$id, $label, $text]) {
    if ($paras = $paragraphs($text)) {
        $chapters[] = ['id' => $id, 'label' => $label, 'paras' => $paras];
    }
}
$hasGallery = $portfolio['gallery'] || !empty($portfolio['is_sample']);

$metaItems = array_filter([
    'Klien'    => $portfolio['client_name'] ?? '',
    'Tahun'    => $portfolio['year'] ?? '',
    'Durasi'   => $portfolio['duration'] ?? '',
    'Kategori' => $portfolio['category_name'] ?? '',
]);
$next = $related[0] ?? null;
$others = array_slice($related, 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── Detail studi kasus: hero gelap, sampul menjembatani, bab bernomor dengan navigasi menempel ── */
.cs-hero{padding-bottom:12rem}
.cs-hero h1{font-size:clamp(2.4rem,6.5vw,5.6rem);line-height:.98;letter-spacing:-.025em;max-width:16ch;margin:0 0 1.75rem}
.cs-hero p{max-width:56ch;font-size:1.02rem}
.cs-flags{display:flex;gap:.5rem;margin-bottom:1.25rem}
.cs-flag{font-family:var(--fm);font-size:.64rem;letter-spacing:.05em;text-transform:uppercase;padding:.3rem .6rem;border-radius:6px;background:var(--accent);color:var(--ink)}
.cs-flag.is-sample{background:transparent;color:var(--accent);border:1px dashed var(--accent)}

.cs-cover-wrap{max-width:var(--container);margin:-9rem auto 0;padding:0 clamp(1rem,4vw,3rem);position:relative;z-index:2;box-sizing:content-box}
.cs-cover{position:relative;aspect-ratio:16/8;border-radius:22px;overflow:hidden;background:var(--c-bg);color:var(--c-fg);box-shadow:0 0 0 1px rgba(157,245,180,.2),0 40px 80px -40px rgba(12,59,43,.45);isolation:isolate}
.cs-cover img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.cs-cover::before{content:'';position:absolute;inset:0;z-index:-1;background:repeating-linear-gradient(90deg,currentColor 0 1px,transparent 1px 25%);opacity:.12}
.cs-cover-in{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:space-between;padding:clamp(1.25rem,3vw,2.5rem)}
.cs-cover-top{display:flex;justify-content:space-between;font-family:var(--fm);font-size:.7rem;letter-spacing:.05em;text-transform:uppercase;opacity:.75}
.cs-cover-name{font-family:var(--fh);font-weight:700;font-size:clamp(3rem,11vw,10rem);line-height:.85;letter-spacing:-.035em}

/* Ringkasan: strip fakta + lingkup */
.cs-sum{max-width:var(--container);margin:0 auto;padding:3.5rem clamp(1rem,4vw,3rem) 0;box-sizing:content-box;display:grid;grid-template-columns:2fr 1fr;gap:3rem;align-items:start}
.cs-facts{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;border-top:1.5px solid var(--ink)}
.cs-facts > div{padding:1.1rem 1.25rem 0 0}
.cs-facts > div + div{padding-left:1.25rem;border-left:1px solid var(--line)}
.cs-facts dt,.cs-scope h2{font-family:var(--fm);font-size:.64rem;font-weight:500;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
.cs-facts dd{margin-top:.35rem;font-family:var(--fh);font-weight:600;font-size:1.15rem;letter-spacing:-.01em;color:var(--ink)}
.cs-scope{border-top:1.5px solid var(--ink);padding-top:1.1rem}
.cs-scope ol{list-style:none;margin-top:.6rem;counter-reset:sc}
.cs-scope li{counter-increment:sc;display:flex;gap:.75rem;padding:.45rem 0;border-bottom:1px solid var(--line);font-size:.9rem;color:var(--ink)}
.cs-scope li::before{content:counter(sc,decimal-leading-zero);font-family:var(--fm);font-size:.66rem;color:var(--green);padding-top:.2rem}

/* Bab */
.cs-body{max-width:var(--container);margin:0 auto;padding:5rem clamp(1rem,4vw,3rem) 4rem;box-sizing:content-box;display:grid;grid-template-columns:220px 1fr;gap:4rem;align-items:start}
.cs-toc{position:sticky;top:calc(var(--nav-h) + 2rem)}
.cs-toc p{font-family:var(--fm);font-size:.64rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);margin-bottom:.9rem}
.cs-toc ol{list-style:none;border-left:1px solid var(--line)}
.cs-toc a{position:relative;display:flex;gap:.7rem;padding:.55rem 0 .55rem 1rem;font-size:.92rem;color:var(--muted);transition:color .2s}
.cs-toc a i{font-style:normal;font-family:var(--fm);font-size:.66rem;padding-top:.15rem}
.cs-toc a::before{content:'';position:absolute;left:-1px;top:.4rem;bottom:.4rem;width:2px;background:var(--green);transform:scaleY(0);transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.cs-toc a:hover{color:var(--ink)}
.cs-toc a.is-active{color:var(--ink);font-weight:600}
.cs-toc a.is-active i{color:var(--green)}
.cs-toc a.is-active::before{transform:none}
.cs-toc .cs-back{display:inline-block;margin-top:1.5rem;font-family:var(--fm);font-size:.66rem;letter-spacing:.04em;text-transform:uppercase;color:var(--muted)}
.cs-toc .cs-back:hover{color:var(--ink)}

.cs-chap{padding-bottom:4rem;margin-bottom:4rem;border-bottom:1px solid var(--line);scroll-margin-top:calc(var(--nav-h) + 2rem)}
.cs-chap-head{display:flex;align-items:baseline;gap:1.25rem;margin-bottom:1.75rem}
.cs-chap-num{font-family:var(--fh);font-weight:700;font-size:clamp(3rem,6vw,5rem);line-height:.8;letter-spacing:-.03em;color:transparent;-webkit-text-stroke:1.5px var(--ink)}
.cs-chap h2{font-family:var(--fh);font-weight:700;font-size:clamp(1.6rem,3vw,2.4rem);letter-spacing:-.02em;color:var(--ink)}
.cs-chap p{max-width:62ch;color:var(--muted);font-size:1rem;line-height:1.9}
.cs-chap p:first-of-type{font-family:var(--fh);font-weight:500;font-size:clamp(1.2rem,1.9vw,1.5rem);line-height:1.5;letter-spacing:-.005em;color:var(--ink)}
.cs-chap p + p{margin-top:1.1rem}
/* Bab hasil: panel gelap */
.cs-chap.is-result{border:0;border-radius:22px;background:var(--ink);padding:clamp(1.75rem,4vw,3.5rem);color:#fff}
.cs-chap.is-result .cs-chap-num{-webkit-text-stroke-color:var(--accent)}
.cs-chap.is-result h2{color:#fff}
.cs-chap.is-result p{color:#C7D4CB}
.cs-chap.is-result p:first-of-type{color:#fff}
.cs-note{display:inline-flex;align-items:center;gap:.5rem;margin-top:1.5rem;font-family:var(--fm);font-size:.66rem;letter-spacing:.04em;text-transform:uppercase;color:var(--accent)}
.cs-note::before{content:'';width:7px;height:7px;border-radius:50%;border:1.5px dashed currentColor}
.cs-tags{display:flex;flex-wrap:wrap;gap:.5rem;margin:-1.5rem 0 4rem}
.cs-tags span{font-family:var(--fm);font-size:.68rem;letter-spacing:.04em;padding:.4rem .75rem;border:1px solid var(--line);border-radius:999px;color:var(--muted);background:var(--white)}

/* Galeri */
.cs-gallery{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
.cs-shot{margin:0;border-radius:16px;overflow:hidden;background:var(--white);border:1px solid var(--line);aspect-ratio:4/3}
.cs-shot:first-child{grid-column:1/-1;aspect-ratio:16/8}
.cs-shot img{width:100%;height:100%;object-fit:cover;display:block}
.cs-shot-ph{height:100%;display:flex;flex-direction:column;justify-content:space-between;padding:1.25rem 1.4rem;background:var(--c-bg);color:var(--c-fg);position:relative;isolation:isolate}
.cs-shot-ph::before{content:'';position:absolute;inset:0;z-index:-1;background:repeating-linear-gradient(0deg,currentColor 0 1px,transparent 1px 32px),repeating-linear-gradient(90deg,currentColor 0 1px,transparent 1px 32px);opacity:.08}
.cs-shot-ph span{font-family:var(--fm);font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;opacity:.75}
.cs-shot-ph b{font-family:var(--fh);font-weight:700;font-size:clamp(1.6rem,3vw,2.6rem);letter-spacing:-.02em}

/* Ajakan */
.cs-cta{max-width:var(--container);margin:0 auto 5rem;padding:0 clamp(1rem,4vw,3rem);box-sizing:content-box}
.cs-cta-in{display:grid;grid-template-columns:1.4fr 1fr;gap:2.5rem;align-items:end;padding:clamp(1.75rem,4vw,3.5rem);border-radius:22px;background:var(--accent);color:var(--ink)}
.cs-cta h2{font-family:var(--fh);font-weight:700;font-size:clamp(1.9rem,4vw,3.4rem);line-height:1;letter-spacing:-.025em}
.cs-cta p{margin-top:1rem;max-width:48ch;line-height:1.75;color:#1B3A26}
.cs-cta-btns{display:flex;flex-direction:column;gap:.6rem}
.cs-cta-btns .btn{justify-content:space-between;min-height:54px}
.cs-cta .btn-outline{border-color:var(--ink)}

/* Proyek berikutnya */
.cs-next{display:block;background:var(--ink);color:#fff;padding:4.5rem clamp(1rem,4vw,3rem);position:relative;overflow:hidden}
.cs-next-in{max-width:var(--container);margin:0 auto;display:flex;align-items:end;justify-content:space-between;gap:2rem}
.cs-next small{display:block;font-family:var(--fm);font-size:.68rem;letter-spacing:.05em;text-transform:uppercase;color:var(--accent);margin-bottom:1rem}
.cs-next b{display:block;font-family:var(--fh);font-weight:700;font-size:clamp(2.2rem,6vw,5rem);line-height:.95;letter-spacing:-.03em;max-width:16ch;transition:transform .6s cubic-bezier(.2,.8,.2,1)}
.cs-next span.cs-next-meta{display:block;margin-top:1rem;color:#A9B8AE;font-size:.92rem}
.cs-next i{font-style:normal;flex-shrink:0;display:grid;place-items:center;width:clamp(64px,8vw,104px);aspect-ratio:1;border-radius:50%;background:var(--accent);color:var(--ink);font-size:clamp(1.4rem,2.5vw,2.2rem);transition:transform .6s cubic-bezier(.2,.8,.2,1)}
.cs-next:hover b{transform:translateX(.75rem)}
.cs-next:hover i{transform:rotate(-45deg)}
.cs-others{background:var(--ink);border-top:1px solid rgba(255,255,255,.1);padding:0 clamp(1rem,4vw,3rem)}
.cs-others ul{list-style:none;max-width:var(--container);margin:0 auto}
.cs-others a{display:grid;grid-template-columns:1fr auto auto;gap:2rem;align-items:baseline;padding:1.2rem 0;border-bottom:1px solid rgba(255,255,255,.08);color:#C7D4CB;transition:color .2s}
.cs-others a:hover{color:#fff}
.cs-others a b{font-family:var(--fh);font-weight:600;font-size:1.15rem;color:#fff}
.cs-others a span{font-family:var(--fm);font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;color:#8FA396}

@media(max-width:960px){
  .cs-sum,.cs-cta-in{grid-template-columns:1fr}
  .cs-body{grid-template-columns:1fr;gap:2rem;padding-top:3rem}
  .cs-toc{position:static}
  .cs-toc ol{display:flex;flex-wrap:wrap;gap:0 1.25rem;border-left:0;border-bottom:1px solid var(--line)}
  .cs-toc a{padding-left:0}
  .cs-toc a::before{display:none}
}
@media(max-width:600px){
  .cs-hero{padding-bottom:8rem}
  .cs-cover-wrap{margin-top:-6rem}
  .cs-cover{aspect-ratio:4/3}
  .cs-facts{grid-auto-flow:row;grid-template-columns:1fr 1fr}
  .cs-facts > div:nth-child(odd){padding-left:0;border-left:0}
  .cs-facts > div:nth-child(n+3){margin-top:1rem;border-top:1px solid var(--line)}
  .cs-gallery{grid-template-columns:1fr}
  .cs-next-in{flex-direction:column;align-items:flex-start}
  .cs-others a{grid-template-columns:1fr;gap:.2rem}
}
</style>
</head>
<body>

<?php $activeNav = 'portfolio'; require VIEW_PATH . '/partials/nav.php'; ?>

<main id="main">
  <!-- HERO -->
  <header class="page-hero cs-hero">
    <div class="s-inner">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= APP_URL ?>/">Beranda</a>
        <span class="breadcrumb-sep">›</span>
        <a href="<?= APP_URL ?>/portfolio">Portfolio</a>
        <span class="breadcrumb-sep">›</span>
        <span aria-current="page"><?= e($portfolio['title']) ?></span>
      </nav>
      <div class="cs-flags">
        <?php if (!empty($portfolio['category_name'])): ?><span class="cs-flag"><?= e($portfolio['category_name']) ?></span><?php endif; ?>
        <?php if (!empty($portfolio['is_sample'])): ?><span class="cs-flag is-sample" title="Konten contoh, bukan proyek klien asli">Sampel · bukan proyek klien asli</span><?php endif; ?>
      </div>
      <h1><?= e($portfolio['title']) ?></h1>
      <?php if (!empty($portfolio['description'])): ?>
        <p><?= e($portfolio['description']) ?></p>
      <?php endif; ?>
    </div>
  </header>

  <!-- SAMPUL -->
  <div class="cs-cover-wrap">
    <div class="cs-cover" style="--c-bg:<?= $coverBg ?>;--c-fg:<?= $coverFg ?>">
      <?php if ($coverUrl !== ''): ?>
        <img src="<?= e($coverUrl) ?>" alt="<?= e($portfolio['title']) ?>" loading="eager">
      <?php else: ?>
        <div class="cs-cover-in" aria-hidden="true">
          <div class="cs-cover-top"><span><?= e($portfolio['category_name'] ?? 'Studi kasus') ?></span><span><?= e((string) ($portfolio['year'] ?? '')) ?></span></div>
          <div class="cs-cover-name"><?= e($portfolio['client_name'] ?: $portfolio['title']) ?></div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- RINGKASAN -->
  <div class="cs-sum">
    <?php if ($metaItems): ?>
      <dl class="cs-facts">
        <?php foreach ($metaItems as $label => $value): ?>
          <div><dt><?= e($label) ?></dt><dd><?= e((string) $value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    <?php endif; ?>
    <?php if ($portfolio['services_list']): ?>
      <div class="cs-scope">
        <h2>Lingkup pekerjaan</h2>
        <ol>
          <?php foreach ($portfolio['services_list'] as $svc): ?><li><?= e($svc) ?></li><?php endforeach; ?>
        </ol>
      </div>
    <?php endif; ?>
  </div>

  <!-- BAB -->
  <div class="cs-body">
    <aside class="cs-toc" aria-label="Isi studi kasus">
      <p>Isi studi kasus</p>
      <ol>
        <?php foreach ($chapters as $n => $ch): ?>
          <li><a href="#<?= $ch['id'] ?>"><i><?= sprintf('%02d', $n + 1) ?></i><?= e($ch['label']) ?></a></li>
        <?php endforeach; ?>
        <?php if ($hasGallery): ?>
          <li><a href="#galeri"><i><?= sprintf('%02d', count($chapters) + 1) ?></i>Galeri</a></li>
        <?php endif; ?>
      </ol>
      <a href="<?= APP_URL ?>/portfolio" class="cs-back">← Semua portfolio</a>
    </aside>

    <article>
      <?php foreach ($chapters as $n => $ch): $isResult = $ch['id'] === 'hasil'; ?>
        <section class="cs-chap reveal<?= $isResult ? ' is-result' : '' ?>" id="<?= $ch['id'] ?>">
          <div class="cs-chap-head">
            <span class="cs-chap-num" aria-hidden="true"><?= sprintf('%02d', $n + 1) ?></span>
            <h2><?= e($ch['label']) ?></h2>
          </div>
          <?php foreach ($ch['paras'] as $para): ?>
            <p><?= nl2br(e($para)) ?></p>
          <?php endforeach; ?>
          <?php if ($isResult && !empty($portfolio['is_sample'])): ?>
            <div class="cs-note">Contoh konten — angka dan hasil bersifat ilustratif</div>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>

      <?php if ($portfolio['tags']): ?>
        <div class="cs-tags" aria-label="Tag proyek">
          <?php foreach (array_filter(array_map('trim', explode(',', $portfolio['tags']))) as $tag): ?>
            <span>#<?= e($tag) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($hasGallery): ?>
        <section class="cs-chap reveal" id="galeri" style="border:0;margin-bottom:0;padding-bottom:0">
          <div class="cs-chap-head">
            <span class="cs-chap-num" aria-hidden="true"><?= sprintf('%02d', count($chapters) + 1) ?></span>
            <h2>Galeri</h2>
          </div>
          <div class="cs-gallery">
            <?php if ($portfolio['gallery']): ?>
              <?php foreach ($portfolio['gallery'] as $img): ?>
                <figure class="cs-shot">
                  <img src="<?= APP_URL ?>/uploads/<?= e(ltrim($img, '/')) ?>" alt="<?= e($portfolio['title']) ?> — visual" loading="lazy">
                </figure>
              <?php endforeach; ?>
            <?php else: ?>
              <?php foreach (['Identitas', 'Aplikasi', 'Detail'] as $i => $shot): ?>
                <div class="cs-shot" aria-hidden="true">
                  <div class="cs-shot-ph" style="--c-bg:<?= $coverBg ?>;--c-fg:<?= $coverFg ?>">
                    <span>Visual <?= sprintf('%02d', $i + 1) ?> · contoh tata letak</span>
                    <b><?= e($shot) ?></b>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>
    </article>
  </div>

  <!-- AJAKAN -->
  <section class="cs-cta reveal">
    <div class="cs-cta-in">
      <div>
        <h2>Punya proyek serupa?</h2>
        <p>Ceritakan kebutuhan Anda. Kami balas dengan langkah kerja, perkiraan waktu, dan kisaran biaya, tanpa ikatan.</p>
      </div>
      <div class="cs-cta-btns">
        <a href="<?= e(site_start_project_url()) ?>" class="btn btn-primary" data-cta="case-start-project">Diskusikan proyek serupa <span aria-hidden="true">→</span></a>
        <a href="<?= e(site_wa_url('Halo BTMD, saya ingin konsultasi proyek seperti "' . $portfolio['title'] . '".')) ?>"
           class="btn btn-outline" target="_blank" rel="noopener" data-cta="case-wa">Chat WhatsApp <span aria-hidden="true">↗</span></a>
      </div>
    </div>
  </section>

  <!-- BERIKUTNYA -->
  <?php if ($next): ?>
    <a class="cs-next" href="<?= APP_URL ?>/portfolio/<?= e(rawurlencode($next['slug'])) ?>">
      <div class="cs-next-in">
        <div>
          <small>Studi kasus berikutnya</small>
          <b><?= e($next['title']) ?></b>
          <span class="cs-next-meta"><?= e(trim(($next['client_name'] ?? '') . ' · ' . ($next['category_name'] ?? ''), ' ·')) ?></span>
        </div>
        <i aria-hidden="true">→</i>
      </div>
    </a>
    <?php if ($others): ?>
      <nav class="cs-others" aria-label="Karya lainnya">
        <ul>
          <?php foreach ($others as $rel): ?>
            <li><a href="<?= APP_URL ?>/portfolio/<?= e(rawurlencode($rel['slug'])) ?>"><b><?= e($rel['title']) ?></b><span><?= e($rel['category_name'] ?? '') ?></span><span>→</span></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>

<script>
// Sorot bab yang sedang dibaca di navigasi samping
(function () {
  var links = document.querySelectorAll('.cs-toc a[href^="#"]');
  if (!links.length || !('IntersectionObserver' in window)) return;
  var map = {};
  links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (!en.isIntersecting) return;
      links.forEach(function (a) { a.classList.remove('is-active'); });
      var a = map[en.target.id];
      if (a) a.classList.add('is-active');
    });
  }, { rootMargin: '-35% 0px -55% 0px' });
  Object.keys(map).forEach(function (id) { var el = document.getElementById(id); if (el) io.observe(el); });
})();
</script>
<?php
$mobileCtaLabel = 'Diskusikan Proyek';
$mobileCtaUrl = site_start_project_url();
require VIEW_PATH . '/partials/mobile-cta.php';
?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
