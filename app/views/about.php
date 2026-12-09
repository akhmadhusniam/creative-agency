<?php
$publicStats  = site_stats();
$realProjects = max(0, (int) $publicStats['projects'] - (int) ($publicStats['sample_projects'] ?? 0));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tentang Kami — Creative Studio</title>
<meta name="description" content="Kami adalah studio desain profesional Indonesia yang membantu bisnis tumbuh lewat visual yang strategis dan berkarakter.">
<link rel="preload" as="image" href="<?= APP_URL ?>/assets/backgrounds/page-fabric-green.webp" media="(min-width:901px)" fetchpriority="high">
<link rel="preconnect" href="https://fonts.googleapis.com">
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── About-specific ─────────────────────────────────────── */

/* Background foto hanya desktop; mobile tetap CSS-only agar LCP ringan.
   Sumber: Pexels / Eva Bronzini — bebas komersial, atribusi opsional. */
@media(min-width:901px){
  .page-hero{
    background:
      linear-gradient(90deg, rgba(18,42,28,.93) 0%, rgba(18,42,28,.80) 58%, rgba(18,42,28,.66) 100%),
      image-set(url('<?= APP_URL ?>/assets/backgrounds/page-fabric-green.webp') type('image/webp'), url('<?= APP_URL ?>/assets/backgrounds/page-fabric-green.jpg') type('image/jpeg'));
    background-size:cover;
    background-position:center;
    background-repeat:no-repeat;
  }
}

/* Story section */
.story-grid{display:grid;grid-template-columns:1fr 1fr;gap:5rem;align-items:center}
.story-year{font-family:var(--fh);font-weight:800;font-size:6rem;line-height:1;color:#7E9185;margin-bottom:-.5rem}
.story-body{font-size:.95rem;color:var(--muted);line-height:1.9}
.story-body p+p{margin-top:1.1rem}
.story-visual{position:relative}
.story-ill{width:100%;height:auto;display:block;filter:drop-shadow(0 24px 42px rgba(18,42,28,.12))}

/* Values */
.values-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem;margin-top:3rem}
.value-card{background:var(--white);border:1px solid var(--line);border-radius:var(--radius-lg);padding:1.75rem;transition:border-color .2s,box-shadow .2s}
.value-card:hover{border-color:#CFD9D2;box-shadow:0 14px 32px rgba(18,42,28,.07)}
.value-icon{width:44px;height:44px;border-radius:12px;background:var(--cream-2);color:var(--ink);display:flex;align-items:center;justify-content:center;margin-bottom:1.1rem}
.value-name{font-family:var(--fh);font-weight:700;font-size:1rem;margin-bottom:.5rem}
.value-desc{font-size:.85rem;color:var(--muted);line-height:1.75}

/* Team */
.team-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem;margin-top:3rem}
.team-card{background:var(--white);border:1px solid var(--line);border-radius:var(--radius-lg);overflow:hidden;transition:transform .25s,box-shadow .25s}
.team-card:hover{transform:translateY(-5px);box-shadow:0 14px 36px rgba(0,0,0,.08)}
.team-photo{height:180px;background:linear-gradient(150deg,var(--ink) 0%,var(--ink-soft) 100%);display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
.team-initials{width:84px;height:84px;border-radius:50%;background:rgba(200,255,77,.12);border:1.5px solid rgba(200,255,77,.4);color:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-weight:800;font-size:1.6rem;letter-spacing:-.02em}
.team-photo img{width:100%;height:100%;object-fit:cover}
.team-dept{position:absolute;top:.85rem;left:.85rem;background:var(--accent);color:var(--ink);font-size:.7rem;font-weight:600;padding:.25rem .65rem;border-radius:999px}
.team-body{padding:1.25rem}
.team-name{font-family:var(--fh);font-weight:700;font-size:.95rem;margin-bottom:.15rem}
.team-role{font-size:.78rem;color:var(--muted)}

/* Stats bar */
.stats-bar{background:var(--ink);padding:4rem clamp(1rem,4vw,3rem)}
.stats-bar-inner{max-width:var(--container);margin:0 auto;display:grid;grid-auto-flow:column;grid-auto-columns:1fr;border:1px solid rgba(255,255,255,.1);border-radius:var(--radius-lg);overflow:hidden}
.sb-item{padding:2rem;text-align:center}
.sb-item + .sb-item{border-left:1px solid rgba(255,255,255,.1)}
.sb-num{font-family:var(--fh);font-weight:800;font-size:2.5rem;color:#fff;line-height:1}
.sb-num em{font-style:normal;color:var(--accent)}
.sb-lbl{font-size:.78rem;color:#A9B8AE;margin-top:.4rem}

/* Journey / timeline */
.timeline-grid{display:grid;grid-template-columns:1fr 1fr;gap:5rem;align-items:start}
.timeline{display:flex;flex-direction:column;gap:0;margin-top:2.5rem;position:relative}
.timeline::before{content:'';position:absolute;left:1.25rem;top:.5rem;bottom:.5rem;width:2px;background:var(--cream)}
.tl-item{display:flex;gap:2rem;padding-bottom:2.5rem;position:relative}
.tl-item:last-child{padding-bottom:0}
.tl-dot{width:2.5rem;height:2.5rem;border-radius:50%;background:var(--white);border:2px solid var(--cream);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-family:var(--fh);font-weight:800;font-size:.7rem;color:var(--muted);position:relative;z-index:1;transition:all .3s}
.tl-item:hover .tl-dot{background:var(--accent);border-color:var(--ink);color:var(--ink)}
.tl-year{font-family:var(--fh);font-weight:800;font-size:.85rem;color:#2F5D14;margin-bottom:.3rem}
.tl-title{font-family:var(--fh);font-weight:700;font-size:.95rem;margin-bottom:.3rem}
.tl-desc{font-size:.85rem;color:var(--muted);line-height:1.7}

/* Clients logo strip */
.clients-strip{background:var(--cream);padding:4rem clamp(1rem,4vw,3rem)}
.clients-inner{max-width:1200px;margin:0 auto}
.clients-label{font-family:var(--fh);font-size:.7rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);text-align:center;margin-bottom:2rem}
.clients-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:1rem}
.client-logo{background:var(--white);border-radius:10px;padding:1.25rem;display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-weight:700;font-size:.85rem;color:var(--muted);border:1px solid rgba(0,0,0,.05);transition:all .2s}
.client-logo:hover{border-color:var(--ink);color:var(--ink)}

@media(max-width:1024px){
  .team-grid{grid-template-columns:repeat(2,1fr)}
  .values-grid{grid-template-columns:repeat(2,1fr)}
  .story-grid{grid-template-columns:1fr;gap:3rem}
  .timeline-grid{grid-template-columns:1fr;gap:2.5rem}
  .clients-grid{grid-template-columns:repeat(3,1fr)}
}
@media(max-width:768px){
  .stats-bar-inner{grid-auto-flow:row;grid-template-columns:1fr 1fr}
  .sb-item + .sb-item{border-left:none}
  .sb-item:nth-child(even){border-left:1px solid rgba(255,255,255,.1)}
  .sb-item:nth-child(n+3){border-top:1px solid rgba(255,255,255,.1)}
  .sb-item:last-child:nth-child(odd){grid-column:1/-1}
  .clients-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
  .team-grid{grid-template-columns:1fr}
  .values-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>

<?php $activeNav = 'about'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- PAGE HERO -->
<section class="page-hero" id="main">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span>Tentang Kami</span>
    </div>
    <h1>Studio desain yang<br><em>punya tujuan</em></h1>
    <p>Kami bukan sekadar membuat tampilan yang bagus — kami merancang visual yang bekerja untuk bisnis Anda, setiap hari.</p>
  </div>
</section>

<!-- STORY -->
<section class="section">
  <div class="s-inner">
    <div class="story-grid reveal">
      <div>
        <div class="story-year" aria-hidden="true">2019</div>
        <div class="eyebrow" style="margin-top:.5rem"><span class="eyebrow-line"></span>Cerita Kami</div>
        <h2 class="stitle">Dari kamar kos<br>ke studio profesional</h2>
        <div class="story-body">
          <p>Creative Studio dimulai tahun 2019 dari sebuah kamar kos di Jakarta — satu laptop, satu monitor pinjaman, dan keinginan kuat untuk membuktikan bahwa desain berkualitas studio internasional bisa hadir untuk UMKM Indonesia.</p>
          <p>Kami percaya setiap bisnis, sebesar apa pun, berhak mendapatkan identitas visual yang kuat. Bukan template, bukan generik — tapi desain yang benar-benar mencerminkan siapa mereka dan apa yang mereka tawarkan.</p>
          <p>Hari ini portfolio kami mencakup branding, UI/UX, social media, motion, dan print — untuk bisnis dari berbagai industri, dari UMKM hingga brand yang sedang tumbuh.</p>
        </div>
      </div>
      <div class="story-visual">
        <img class="story-ill"
             src="<?= APP_URL ?>/assets/illustrations/about-studio.svg"
             alt="Ilustrasi isometrik studio kolaboratif dengan meja kerja, papan ide, dan panel antarmuka digital"
             width="900" height="640" loading="lazy" decoding="async">
      </div>
    </div>
  </div>
</section>

<!-- STATS BAR -->
<div class="stats-bar">
  <div class="stats-bar-inner reveal">
    <?php
    $stats = array_merge(
      $realProjects > 0 ? [[(string) $realProjects, 'Proyek klien terpublikasi']] : [],
      [
        [(string) $publicStats['categories'], 'Kategori layanan'],
        [(string) $publicStats['services'], 'Paket layanan'],
        ['Gratis', 'Konsultasi awal'],
      ]
    );
    foreach ($stats as [$n,$l]): ?>
      <div class="sb-item">
        <div class="sb-num"><?= preg_replace('/(\d+)/', '<em>$1</em>', e($n)) ?></div>
        <div class="sb-lbl"><?= e($l) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- VALUES -->
<section class="section">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow"><span class="eyebrow-line"></span>Nilai Kami</div>
      <h2 class="stitle">Prinsip yang menggerakkan<br>setiap karya</h2>
    </div>
    <div class="values-grid reveal" style="transition-delay:.1s">
      <?php
      $values = [
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/></svg>','Tujuan di Atas Estetika','Desain yang baik harus bekerja — menarik perhatian, menyampaikan pesan, dan mendorong aksi. Kecantikan visual hanyalah alat, bukan tujuan akhir.'],
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>','Kolaborasi Terbuka','Kami percaya hasil terbaik lahir dari kolaborasi, bukan instruksi satu arah. Klien adalah mitra — bukan sekadar pemberi tugas.'],
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>','Ketepatan Waktu','Deadline adalah komitmen. Kami menyusun timeline yang jelas dan mengomunikasikan perubahan sejak awal, tanpa mengorbankan kualitas.'],
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>','Detail Tanpa Kompromi','Piksel, spasi, ketebalan garis — semua diperhatikan. Karena dalam desain, hal-hal kecil adalah yang membuat perbedaan besar.'],
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/></svg>','Berorientasi Hasil','Kami mengukur kesuksesan dari dampak yang dihasilkan desain terhadap bisnis klien — bukan dari penghargaan atau pujian semata.'],
        ['<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/></svg>','Terus Berkembang','Dunia desain bergerak cepat. Kami selalu belajar, bereksperimen, dan memperbarui pendekatan agar selalu relevan dan kompetitif.'],
      ];
      foreach ($values as [$icon,$name,$desc]): ?>
        <div class="value-card">
          <div class="value-icon"><?= $icon ?></div>
          <div class="value-name"><?= $name ?></div>
          <div class="value-desc"><?= $desc ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TEAM -->
<section class="section" style="background:var(--cream);padding-top:5rem;padding-bottom:5rem">
  <div class="s-inner">
    <div class="reveal">
      <div class="eyebrow"><span class="eyebrow-line"></span>Tim Kami</div>
      <h2 class="stitle">Orang-orang di balik<br>setiap karya</h2>
      <p class="ssub">Tim kecil yang solid, masing-masing ahli di bidangnya dan berdedikasi penuh pada setiap proyek.</p>
    </div>
    <div class="team-grid reveal" style="transition-delay:.1s">
      <?php
      $team = [
        ['Ariel Pratama','Creative Director & Co-founder','Branding'],
        ['Sinta Maharani','Lead UI/UX Designer','UI/UX'],
        ['Budi Setiawan','Motion & Multimedia','Motion'],
        ['Reza Aulia','Brand Strategist','Strategy'],
      ];
      foreach ($team as [$name,$role,$dept]):
        $initials = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $name), 0, 2))); ?>
        <div class="team-card">
          <div class="team-photo">
            <span class="team-initials" aria-hidden="true"><?= e($initials) ?></span>
            <span class="team-dept"><?= $dept ?></span>
          </div>
          <div class="team-body">
            <div class="team-name"><?= $name ?></div>
            <div class="team-role"><?= $role ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TIMELINE -->
<section class="section">
  <div class="s-inner">
    <div class="timeline-grid reveal">
      <div>
        <div class="eyebrow"><span class="eyebrow-line"></span>Perjalanan</div>
        <h2 class="stitle">Perjalanan<br>yang membentuk kami</h2>
        <p class="ssub" style="margin-top:.5rem">Dari proyek pertama hingga hari ini — setiap langkah mengajarkan kami sesuatu yang baru.</p>
      </div>
      <div class="timeline">
        <?php
        $milestones = [
          ['2019','Studio Didirikan','Memulai dari proyek logo pertama untuk teman, selesai semalam, dibayar makan malam. Dari situ segalanya dimulai.'],
          ['2020','Klien Pertama','Mendapat kepercayaan dari klien berbayar pertama, termasuk brand kecantikan lokal yang membantu kami memahami pentingnya konsistensi visual.'],
          ['2021','Tim Bertambah','Merekrut desainer UI/UX pertama. Studio resmi beroperasi dari co-working space, bukan lagi kamar kos.'],
          ['2022','Fokus UI/UX','Memperluas layanan ke desain produk digital dan mulai membangun design system internal yang bisa dipakai ulang.'],
          ['2023','Sistem Proyek Internal','Membangun portal internal untuk mengelola brief, penugasan desainer, dan konfirmasi pembayaran — agar setiap proyek tercatat rapi.'],
          ['2024','Ekspansi Layanan','Menambahkan layanan Motion & Video serta Print Design, dengan spesialis baru di tiap bidang.'],
          ['2025+','Terus Berkembang','Fokus membangun ekosistem kreatif yang membantu lebih banyak bisnis Indonesia tampil profesional di dunia.'],
        ];
        foreach ($milestones as [$year,$title,$desc]): ?>
          <div class="tl-item">
            <div class="tl-dot"></div>
            <div>
              <div class="tl-year"><?= $year ?></div>
              <div class="tl-title"><?= $title ?></div>
              <div class="tl-desc"><?= $desc ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- INDUSTRIES -->
<div class="clients-strip">
  <div class="clients-inner reveal">
    <div class="clients-label">Layanan kami dirancang untuk berbagai industri</div>
    <div class="clients-grid">
      <?php
      $industries = ['F&B','Beauty & Skincare','Technology','Property','FMCG','Retail','Healthcare','Education','Professional Services','Hospitality','Fashion','Community'];
      foreach ($industries as $industry): ?>
        <div class="client-logo"><?= e($industry) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- CTA -->
<section class="cta-strip">
  <div class="cta-strip-inner reveal">
    <div>
      <h2>Siap jadi bagian dari<br><em>cerita selanjutnya</em>?</h2>
      <p>Ceritakan kebutuhan visual bisnis Anda — kami bantu petakan langkah, estimasi waktu, dan kisaran biayanya.</p>
    </div>
    <div class="cta-strip-btns">
      <a href="<?= e(site_start_project_url()) ?>" class="btn-cta-p" data-cta="about-cta-start">Mulai Proyek →</a>
      <a href="<?= APP_URL ?>/services" class="btn-cta-g" data-cta="about-cta-services">Lihat Layanan Kami</a>
    </div>
  </div>
</section>

<?php require VIEW_PATH . '/partials/footer.php'; ?>
<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
