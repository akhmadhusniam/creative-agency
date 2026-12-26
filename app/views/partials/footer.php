<?php
/**
 * partials/footer.php — footer global
 * Variabel opsional: $hideFooterCta (bool) untuk menyembunyikan ajakan di halaman konversi.
 */
$hideFooterCta = $hideFooterCta ?? false;
$ftServices = ['Branding & Identity', 'UI/UX Design', 'Web Development', 'Social Media Design', 'Motion & Video', 'Print & Packaging'];
$ftEmail = site_setting('site_email');
?>
<footer class="footer">
  <div class="ft-wrap">
    <?php if (!$hideFooterCta): ?>
    <div class="ft-cta reveal">
      <div class="ft-kicker">// Punya proyek?</div>
      <a href="<?= e(site_start_project_url()) ?>" class="ft-big" data-cta="footer-start-project">
        Mari bangun <b><span>sesuatu bersama.</span><i aria-hidden="true">→</i></b>
      </a>
      <p>Ceritakan kebutuhan Anda — kami bantu petakan lingkup, waktu, dan kisaran biayanya. Konsultasi awal gratis.</p>
    </div>
    <?php endif; ?>

    <div class="ft-grid">
      <div class="ft-col">
        <h3>Kontak</h3>
        <?php if ($ftEmail): ?><a class="ft-mail ft-link" href="mailto:<?= e($ftEmail) ?>"><?= e($ftEmail) ?></a><?php endif; ?>
        <a class="ft-link" href="<?= e(site_wa_url()) ?>" target="_blank" rel="noopener" data-cta="footer-wa">WhatsApp <?= e(site_setting('site_phone')) ?> ↗</a>
        <?php if (site_setting('site_address')): ?><address><?= e(site_setting('site_address')) ?></address><?php endif; ?>
      </div>
      <div class="ft-col">
        <h3>Layanan</h3>
        <ol class="ft-list">
          <?php foreach ($ftServices as $i => $name): ?>
            <li><a class="ft-link" href="<?= APP_URL ?>/services"><span><?= sprintf('%02d', $i + 1) ?></span><?= e($name) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <div class="ft-col">
        <h3>Studio</h3>
        <ul class="ft-list">
          <li><a class="ft-link" href="<?= APP_URL ?>/about">Tentang Kami</a></li>
          <li><a class="ft-link" href="<?= APP_URL ?>/portfolio">Portfolio</a></li>
          <li><a class="ft-link" href="<?= APP_URL ?>/services">Paket &amp; Harga</a></li>
          <li><a class="ft-link" href="<?= APP_URL ?>/contact">Kontak</a></li>
          <li><a class="ft-link" href="<?= APP_URL ?>/terms">Syarat Layanan</a></li>
          <li><a class="ft-link" href="<?= APP_URL ?>/privacy">Kebijakan Privasi</a></li>
          <?php if (Session::isLoggedIn()): ?>
            <li><a class="ft-link" href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
            <li><a class="ft-link" href="<?= APP_URL ?>/logout">Keluar</a></li>
          <?php else: ?>
            <li><a class="ft-link" href="<?= APP_URL ?>/login">Portal Klien ↗</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="ft-col">
        <h3>Jam kerja</h3>
        <p><?= e(site_setting('site_hours_office')) ?><br><span>WhatsApp: <?= e(site_setting('site_hours_wa')) ?></span></p>
        <div class="ft-clock"><span><?= e(site_setting('about_city', '') ?: 'Sekarang') ?></span><b id="ft-clock"><?= date('H:i') ?></b><span>WIB</span></div>
        <div class="ft-live"><i></i>Konsultasi gratis · respons ≤24 jam</div>
      </div>
    </div>

    <div class="ft-mark reveal" aria-hidden="true">btmd<span>.</span></div>

    <div class="ft-bottom">
      <span>© <?= date('Y') ?> BTMD — Design &amp; Development Studio</span>
      <span class="ft-social">
        <?php if (site_setting('site_instagram')): ?><a class="ft-link" href="<?= e(site_setting('site_instagram')) ?>" target="_blank" rel="noopener">Instagram ↗</a><?php endif; ?>
        <?php if (site_setting('site_linkedin')): ?><a class="ft-link" href="<?= e(site_setting('site_linkedin')) ?>" target="_blank" rel="noopener">LinkedIn ↗</a><?php endif; ?>
        <a class="ft-link" href="<?= e(site_wa_url()) ?>" target="_blank" rel="noopener" data-cta="footer-bottom-wa">WhatsApp ↗</a>
      </span>
      <a class="ft-top" href="#">Kembali ke atas ↑</a>
    </div>
  </div>
</footer>

<script>
/* ── Scroll reveal ──────────────────────────────────────── */
if (typeof IntersectionObserver !== 'undefined') {
  const _obs = new IntersectionObserver(entries => {
    entries.forEach((e, i) => {
      if (e.isIntersecting) {
        setTimeout(() => e.target.classList.add('visible'), i * 80);
        _obs.unobserve(e.target);
      }
    });
  }, { threshold: 0.07 });
  document.querySelectorAll('.reveal').forEach(el => _obs.observe(el));
}
/* ── Jam WIB di footer ─────────────────────────────── */
(function () {
  var el = document.getElementById('ft-clock');
  if (!el || !window.Intl) return;
  var fmt = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' });
  var tick = function () { el.textContent = fmt.format(new Date()).replace('.', ':'); };
  tick(); setInterval(tick, 15000);
})();
</script>
