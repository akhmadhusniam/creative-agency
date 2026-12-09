<?php
/**
 * partials/nav.php — navigasi global
 * Variabel yang dibutuhkan: $activeNav (string: 'services'|'portfolio'|'about'|'contact')
 */
$activeNav = $activeNav ?? '';
$navItems = ['services' => 'Layanan', 'portfolio' => 'Portfolio', 'about' => 'Tentang', 'contact' => 'Kontak'];
?>
<a href="#main" class="skip-link">Lewati ke konten utama</a>
<nav class="nav" id="main-nav" aria-label="Navigasi utama">
  <a href="<?= APP_URL ?>/" class="nav-logo" aria-label="BTMD — beranda">btmd<span>.</span><small aria-hidden="true">Design &amp; Dev Studio</small></a>
  <ul class="nav-links">
    <?php $n = 0; foreach ($navItems as $key => $label): $n++; ?>
      <li><a href="<?= APP_URL ?>/<?= $key ?>" <?= $activeNav === $key ? 'class="active" aria-current="page"' : '' ?>><i aria-hidden="true"><?= sprintf('%02d', $n) ?></i><span class="roll"><b data-t="<?= $label ?>"><?= $label ?></b></span></a></li>
    <?php endforeach; ?>
  </ul>
  <div class="nav-right">
    <span class="nav-status"><i></i>Konsultasi gratis</span>
    <?php if (Session::isLoggedIn()): ?>
      <a href="<?= APP_URL ?>/dashboard" class="btn btn-ghost-light btn-sm">Dashboard</a>
    <?php endif; ?>
    <?php if ($activeNav !== 'contact'): ?>
      <a href="<?= e(site_start_project_url()) ?>" class="nav-cta" data-cta="nav-start-project">Mulai Proyek <b aria-hidden="true">↗</b></a>
    <?php endif; ?>
  </div>
  <button class="nav-hamburger" id="hamburger" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="main-nav">
    <span></span><span></span><span></span>
  </button>
</nav>
