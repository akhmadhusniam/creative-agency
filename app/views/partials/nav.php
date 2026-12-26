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
  <a href="<?= APP_URL ?>/" class="nav-logo" aria-label="BTMD — beranda">btmd<span>.</span></a>
  <ul class="nav-links">
    <?php foreach ($navItems as $key => $label): ?>
      <li><a href="<?= APP_URL ?>/<?= $key ?>" <?= $activeNav === $key ? 'class="active" aria-current="page"' : '' ?>><span class="roll"><b data-t="<?= $label ?>"><?= $label ?></b></span></a></li>
    <?php endforeach; ?>
  </ul>
  <?php if (Session::isLoggedIn()): ?>
    <div class="nav-right">
      <a href="<?= APP_URL ?>/dashboard" class="btn btn-ghost-light btn-sm">Dashboard</a>
    </div>
  <?php endif; ?>
  <button class="nav-hamburger" id="hamburger" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="main-nav">
    <span></span><span></span><span></span>
  </button>
</nav>
