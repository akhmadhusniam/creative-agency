<script>
// partials/nav-script.php — toggle menu mobile, dipakai di semua halaman publik.
(function () {
  var hamburger = document.getElementById('hamburger');
  var nav = document.getElementById('main-nav');
  if (!hamburger || !nav) return;

  function setOpen(open) {
    nav.classList.toggle('mobile-open', open);
    hamburger.classList.toggle('active', open);
    hamburger.setAttribute('aria-expanded', open ? 'true' : 'false');
    hamburger.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    document.body.style.overflow = open ? 'hidden' : '';
  }

  window.addEventListener('scroll', function () { nav.classList.toggle('scrolled', window.scrollY > 24); }, { passive: true });

  hamburger.addEventListener('click', function () {
    setOpen(!nav.classList.contains('mobile-open'));
  });

  nav.querySelectorAll('a').forEach(function (link) {
    link.addEventListener('click', function () { setOpen(false); });
  });

  // Tutup dengan Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && nav.classList.contains('mobile-open')) {
      setOpen(false);
      hamburger.focus();
    }
  });

  // Klik di luar menu menutup drawer
  document.addEventListener('click', function (e) {
    if (!nav.classList.contains('mobile-open')) return;
    if (nav.contains(e.target) || hamburger.contains(e.target)) return;
    setOpen(false);
  });

  // Reset saat layar dibesarkan
  window.addEventListener('resize', function () {
    if (window.innerWidth > 768 && nav.classList.contains('mobile-open')) setOpen(false);
  });
})();

// ── Tandai CTA yang diklik (siap dihubungkan ke analytics) ──
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-cta]');
  if (!el) return;
  document.dispatchEvent(new CustomEvent('cta:click', {
    detail: { name: el.getAttribute('data-cta'), href: el.getAttribute('href') || '' }
  }));
});

// Sampul karya yang diklik "berubah" menjadi sampul di halaman studi kasus.
document.addEventListener('click', function (e) {
  var card = e.target.closest('.p-item, .pf-card');
  var thumb = card && card.querySelector('.p-thumb, .pf-media');
  if (!thumb) return;
  document.querySelectorAll('.is-morph').forEach(function (el) { el.classList.remove('is-morph'); });
  thumb.classList.add('is-morph');
});

// Sticky CTA mobile muncul setelah CTA utama di hero tidak lagi terlihat.
(function () {
  var heroCta = document.querySelector('.hero-actions [data-cta="hero-start-project"]');
  if (!heroCta) return;

  function sync(inView) {
    document.body.classList.toggle('hero-cta-inview', !!inView);
  }

  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      sync(entries[0].isIntersecting);
    }, { threshold: 0 });
    observer.observe(heroCta);
  } else {
    function onScroll() {
      var r = heroCta.getBoundingClientRect();
      sync(r.bottom > 0 && r.top < window.innerHeight);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    onScroll();
  }
})();
</script>
<?php require __DIR__ . '/count-up.php'; ?>
<?php require __DIR__ . '/motion.php'; ?>
