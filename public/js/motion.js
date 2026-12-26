// Adegan scroll situs publik. Desain: docs/superpowers/specs/2026-12-26-situs-sinematik-design.md
// Bagian pinned memakai position:sticky; GSAP hanya menggerakkan isinya.
(() => {
  if (!window.gsap || !window.ScrollTrigger) return;
  gsap.registerPlugin(ScrollTrigger);
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const navH = () => $('#main-nav').offsetHeight;
  const mm = gsap.matchMedia();
  const DESK = '(min-width: 1001px) and (min-height: 640px)';
  const setOn = (els, i, upTo) => els.forEach((el, n) => el.classList.toggle('is-on', upTo ? n <= i : n === i));

  // Pasang kelas/gaya selama ukuran layar cocok; kembalikan semuanya saat tidak.
  function stage(section, inner, height, top = navH()) {
    section.classList.add('m-pin');
    inner.classList.add('m-stage');
    section.style.setProperty('--m-top', top + 'px');
    const undo = () => {
      section.classList.remove('m-pin');
      inner.classList.remove('m-stage');
      section.style.removeProperty('--m-top');
      section.style.height = '';
    };
    const apply = () => { section.style.height = inner.offsetHeight + height() + 'px'; };
    apply();
    ScrollTrigger.addEventListener('refreshInit', apply);
    return {
      fits: () => inner.scrollHeight <= inner.clientHeight + 2,
      trigger: { trigger: section, start: () => 'top ' + top, end: () => '+=' + height(), scrub: true, invalidateOnRefresh: true },
      undo: () => { ScrollTrigger.removeEventListener('refreshInit', apply); undo(); },
    };
  }

  function horizontal(section, inner, track, { top, onUpdate } = {}) {
    section.classList.add('m-hz');
    track.classList.add('m-track');
    const dist = () => Math.max(0, track.offsetWidth - inner.clientWidth);
    const st = stage(section, inner, dist, top);
    const undo = () => { st.undo(); section.classList.remove('m-hz'); track.classList.remove('m-track'); };
    if (!dist() || !st.fits()) { undo(); return null; }
    const tween = gsap.to(track, { x: () => -dist(), ease: 'none', scrollTrigger: { ...st.trigger, onUpdate: (s) => onUpdate?.(s.progress), onRefresh: (s) => onUpdate?.(s.progress) } });
    // Keyboard: gulir sampai kartu yang difokus terlihat.
    const focus = (e) => {
      const el = e.target.closest('.m-track > *');
      if (!el || !el.matches(':focus-visible')) return;
      const x = el.getBoundingClientRect().left - track.getBoundingClientRect().left;
      scrollTo({ top: tween.scrollTrigger.start + Math.min(dist(), x), behavior: 'instant' });
    };
    track.addEventListener('focusin', focus);
    return () => { track.removeEventListener('focusin', focus); undo(); };
  }

  // ── Smooth scroll (desktop; sentuhan memakai scroll asli) ──
  mm.add(DESK, () => {
    if (!window.Lenis) return;
    const lenis = new Lenis({ lerp: 0.12, allowNestedScroll: true });
    lenis.on('scroll', ScrollTrigger.update);
    const tick = (t) => lenis.raf(t * 1000);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);
    return () => { gsap.ticker.remove(tick); lenis.destroy(); };
  });

  // ── Semua halaman: isi hero tertinggal dan memudar ──
  mm.add(DESK, () => {
    const hero = $('.hero, .page-hero, .sv-hero, .sd-hero');
    const inner = hero && $('.hero-wrap, .s-inner, .wrap', hero);
    if (!inner) return;
    gsap.to(inner, { y: 90, opacity: 0.25, ease: 'none', scrollTrigger: {
      trigger: hero, scrub: true, end: 'bottom top',
      start: () => Math.max(0, hero.offsetTop + hero.offsetHeight - innerHeight),
    } });
  });

  // ── Judul menyala kata demi kata ──
  $$('[data-words]').forEach((el) => {
    const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walk.nextNode()) nodes.push(walk.currentNode);
    nodes.forEach((n) => {
      const frag = document.createDocumentFragment();
      n.nodeValue.split(/(\s+)/).forEach((t) => {
        if (!t.trim()) return frag.append(t);
        const s = document.createElement('span');
        s.className = 'w';
        s.textContent = t;
        frag.append(s);
      });
      n.replaceWith(frag);
    });
    gsap.fromTo($$('.w', el), { opacity: 0.18 }, { opacity: 1, stagger: 0.1, ease: 'none',
      scrollTrigger: { trigger: el, start: 'top 85%', end: 'clamp(top 40%)', scrub: true } });
  });

  // ── Beranda: pratinjau layanan ──
  mm.add(DESK + ' and (hover: hover)', () => {
    const list = $('.idx');
    if (!list) return;
    const img = document.createElement('img');
    img.className = 'm-peek';
    img.alt = '';
    document.body.append(img);
    const x = gsap.quickTo(img, 'x', { duration: 0.5, ease: 'power3' });
    const y = gsap.quickTo(img, 'y', { duration: 0.5, ease: 'power3' });
    const over = (e) => { const r = e.target.closest('[data-art]'); if (r) img.src = r.dataset.art; };
    const move = (e) => { x(Math.min(e.clientX + 28, innerWidth - 260)); y(Math.min(e.clientY - 200, innerHeight - 220)); };
    const enter = (e) => { gsap.set(img, { x: e.clientX, y: e.clientY - 200 }); gsap.to(img, { opacity: 1, scale: 1, rotation: -3, duration: 0.3 }); };
    const leave = () => gsap.to(img, { opacity: 0, scale: 0.85, duration: 0.25 });
    const on = { mouseover: over, mousemove: move, mouseenter: enter, mouseleave: leave };
    Object.entries(on).forEach(([k, f]) => list.addEventListener(k, f));
    return () => { Object.entries(on).forEach(([k, f]) => list.removeEventListener(k, f)); img.remove(); };
  });

  // ── Beranda: karya horizontal ──
  mm.add(DESK, () => {
    const track = $('.pf-grid');
    return track && horizontal(track.closest('section'), track.parentElement, track);
  });

  // ── Beranda: desain dan development bertemu ──
  mm.add(DESK, () => {
    const duo = $('.duo');
    if (!duo) return;
    duo.classList.add('m-duo');
    const [a, b] = $$('.duo-col', duo);
    gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: '.duo-grid', start: 'top 90%', end: 'top 40%', scrub: true } })
      .from(a, { xPercent: -30, opacity: 0.2 }, 0)
      .from(b, { xPercent: 30, opacity: 0.2 }, 0)
      .from('.duo-plus', { opacity: 0 }, 0.2);
    return () => duo.classList.remove('m-duo');
  });

  // ── Beranda: dari brief sampai tayang ──
  mm.add({ desk: DESK, small: '(max-width: 1000px) and (min-height: 600px)' }, (ctx) => {
    const sec = $('#proses');
    if (!sec) return;
    const steps = $$('.proc-step', sec);
    const url = $('.sc-bar span', sec);
    const urls = ['obrolan', 'penawaran.pdf', 'pembayaran', 'pratinjau', 'https://bisnis-anda.id'];
    sec.classList.add('m-proc');
    const st = stage(sec, $('.s-inner', sec), () => innerHeight * (ctx.conditions.desk ? 3.4 : 2.4));
    const undo = () => { st.undo(); sec.classList.remove('m-proc'); steps.forEach((s) => s.classList.remove('is-on')); };
    if (!st.fits()) { undo(); return; }
    const show = (p) => { const i = Math.min(4, Math.floor(p * 5)); setOn(steps, i); url.textContent = urls[i]; };
    const q = gsap.utils.selector(sec);
    const tl = gsap.timeline({ defaults: { duration: 0.25, ease: 'none' }, scrollTrigger: { ...st.trigger, onUpdate: (s) => show(s.progress), onRefresh: (s) => show(s.progress) } });
    tl.set(q('.sc-brief'), { opacity: 1 }, 0)
      .from(q('.sc-brief p:not(:first-child)'), { opacity: 0, y: 24, stagger: 0.22 }, 0.1)
      .to(q('.sc-brief'), { opacity: 0, y: -30, duration: 0.15 }, 0.88)
      .fromTo(q('.sc-doc'), { opacity: 0, y: 40 }, { opacity: 1, y: 0, duration: 0.15 }, 1)
      .from(q('.sc-doc p'), { opacity: 0, x: -24, stagger: 0.15 }, 1.1)
      .to(q('.sc-doc'), { opacity: 0, scale: 0.9, duration: 0.15 }, 1.88)
      .to(q('.sc-pay'), { opacity: 1, duration: 0.15 }, 2)
      .from(q('.sc-pay i'), { scale: 0, rotation: -90, duration: 0.4, ease: 'back.out(2)' }, 2)
      .to(q('.sc-pay'), { opacity: 0, duration: 0.15 }, 2.88)
      .set(q('.sc-wire'), { opacity: 1 }, 3)
      .from(q('.sc-wire div'), { opacity: 0, scale: 0.7, stagger: 0.05, duration: 0.2 }, 3)
      .fromTo(q('.sc-code'), { opacity: 0, y: 60 }, { opacity: 1, y: 0 }, 3.3)
      .set(q('.sc-color'), { opacity: 1 }, 3.4)
      .fromTo(q('.sc-color'), { clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0% 0 0)', duration: 0.5 }, 3.4)
      .to(q('.sc-code'), { opacity: 0, y: 40, duration: 0.2 }, 3.95)
      .to(q('.sc-bar b'), { opacity: 1 }, 4.05)
      .to(q('.sc-color div:nth-child(n+4)'), { y: -10, yoyo: true, repeat: 1, duration: 0.12, stagger: 0.08 }, 4.1)
      .to({}, { duration: 0.4 }, 4.6);
    return undo;
  });

  // ── Portfolio: galeri horizontal, latar mengikuti warna sampul ──
  mm.add(DESK, () => {
    const track = $('.pf-track');
    if (!track) return;
    const sec = track.closest('section');
    const bar = document.createElement('div');
    bar.className = 'm-bar';
    bar.innerHTML = '<i></i>';
    track.parentElement.append(bar);
    const tint = new WeakMap();
    let last = 0;
    const paint = (p) => {
      last = p;
      gsap.set(bar.firstChild, { scaleX: p });
      const cs = $$('.p-item:not([hidden])', track).map((el) => tint.get(el) || '#F4F2EA');
      if (cs.length) sec.style.setProperty('--m-tint', cs.length > 1 ? gsap.utils.interpolate(cs, p) : cs[0]);
    };
    $$('.p-item', track).forEach((el) => {
      el.classList.add('visible');
      const img = $('img', el);
      if (!img) return;
      img.loading = 'eager';
      img.decode().then(() => { tint.set(el, tintOf(img)); paint(last); }).catch(() => {});
    });
    const top = navH() + ($('.filter-bar')?.offsetHeight || 0);
    let undo = horizontal(sec, track.parentElement, track, { top, onUpdate: paint });
    // Filter mengubah jumlah kartu: hitung ulang dan kembali ke kartu pertama.
    const onFilter = () => { if (undo) { ScrollTrigger.refresh(); scrollTo({ top: sec.offsetTop - top, behavior: 'instant' }); } };
    document.addEventListener('portfolio:filter', onFilter);
    return () => { document.removeEventListener('portfolio:filter', onFilter); undo?.(); bar.remove(); sec.style.removeProperty('--m-tint'); };
  });

  // Rona dominan sampul, diterangkan supaya teks tetap terbaca di atasnya.
  function tintOf(img) {
    const c = document.createElement('canvas');
    c.width = c.height = 24;
    const g = c.getContext('2d', { willReadFrequently: true });
    g.drawImage(img, 0, 0, 24, 24);
    const d = g.getImageData(0, 0, 24, 24).data;
    let r = 0, gr = 0, b = 0, w = 0;
    for (let i = 0; i < d.length; i += 4) {
      const s = (Math.max(d[i], d[i + 1], d[i + 2]) - Math.min(d[i], d[i + 1], d[i + 2])) / 255;
      r += d[i] * s; gr += d[i + 1] * s; b += d[i + 2] * s; w += s;
    }
    if (w < 1) return '#F4F2EA';
    const [h] = gsap.utils.splitColor(`rgb(${r / w | 0},${gr / w | 0},${b / w | 0})`, true);
    return `rgb(${gsap.utils.splitColor(`hsl(${h},50%,91%)`).join(',')})`;
  }

  // ── Studi kasus ──
  $$('.cs-cover img').forEach((img) => gsap.fromTo(img, { yPercent: -5, scale: 1.12 }, { yPercent: 5, scale: 1.12, ease: 'none',
    scrollTrigger: { trigger: img.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } }));
  mm.add(DESK, () => {
    const body = $('.cs-body');
    const cover = $('.cs-cover img');
    const chaps = body ? $$('.cs-chap:not(#galeri)', body) : [];
    if (!cover || !chaps.length) return;
    const srcs = [cover, ...$$('.cs-shot img', body)].map((i) => i.src);
    const box = document.createElement('div');
    box.className = 'm-shots';
    box.setAttribute('aria-hidden', 'true');
    const shots = chaps.map((_, i) => {
      const im = new Image();
      im.src = srcs[i % srcs.length];
      im.alt = '';
      if (i >= srcs.length) im.className = 'is-zoom'; // gambar habis: dekati detail gambar yang sama
      box.append(im);
      return im;
    });
    $('.cs-toc ol', body).after(box);
    body.classList.add('m-split');
    setOn(shots, 0);
    chaps.forEach((c, i) => ScrollTrigger.create({ trigger: c, start: 'top 55%', end: 'bottom 55%', onToggle: (s) => s.isActive && setOn(shots, i) }));
    return () => { body.classList.remove('m-split'); box.remove(); };
  });

  // ── Layanan: aturan main bertumpuk ──
  mm.add(DESK, () => {
    const sec = $('.rules');
    if (!sec) return;
    const cards = $$('li', sec);
    sec.classList.add('m-stack');
    cards.forEach((c, i) => c.style.setProperty('--n', i));
    gsap.timeline({ defaults: { ease: 'none' }, scrollTrigger: { trigger: $('ol', sec), start: 'top 30%', end: 'bottom 80%', scrub: true } })
      .to(cards.slice(0, -1), { scale: (i) => 1 - (cards.length - 1 - i) * 0.03, stagger: 0.3 });
    return () => sec.classList.remove('m-stack');
  });

  // ── Detail layanan: alur kerja ──
  mm.add(DESK, () => {
    const sec = $('#alur');
    const flow = sec && $('.flow', sec);
    if (!flow) return;
    const inner = document.createElement('div');
    inner.append(...sec.childNodes);
    sec.append(inner);
    sec.classList.add('m-flow');
    const items = $$('li', flow);
    const st = stage(sec, inner, () => innerHeight * 1.6, navH() + ($('#sd-bar')?.offsetHeight || 0));
    const undo = () => { st.undo(); sec.classList.remove('m-flow'); items.forEach((l) => l.classList.remove('is-on')); inner.replaceWith(...inner.childNodes); };
    if (!st.fits()) { undo(); return; }
    const show = (p) => { flow.style.setProperty('--p', Math.min(1, p * 1.08)); setOn(items, Math.floor(p * 1.08 * items.length), true); };
    ScrollTrigger.create({ ...st.trigger, scrub: false, onUpdate: (s) => show(s.progress), onRefresh: (s) => show(s.progress) });
    return undo;
  });

  // ── Tentang: linimasa ──
  mm.add(DESK, () => {
    const track = $('.ab-track');
    if (!track) return;
    const items = $$('li', track);
    const year = document.createElement('div');
    year.className = 'ab-year-big';
    year.setAttribute('aria-hidden', 'true');
    track.before(year);
    track.removeAttribute('tabindex'); // tidak lagi bergulir sendiri
    const undo = horizontal(track.closest('section'), track.parentElement, track, { onUpdate: (p) => {
      const i = Math.round(p * (items.length - 1));
      const y = $('.ab-ty', items[i]).textContent;
      if (year.textContent !== y) year.textContent = y;
      setOn(items, i, true);
    } });
    const clean = () => { undo?.(); year.remove(); track.tabIndex = 0; };
    if (!undo) { clean(); return; }
    return clean;
  });

  // ── Tinggi halaman berubah (accordion, font, formulir): hitung ulang ──
  let h = 0, timer;
  new ResizeObserver(() => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      if (Math.abs(document.body.offsetHeight - h) < 2) return;
      ScrollTrigger.refresh();
      h = document.body.offsetHeight;
    }, 150);
  }).observe(document.body);

  // ── Adegan mengubah tinggi halaman setelah dimuat: kembalikan posisi ──
  const key = 'btmd-y:' + location.pathname;
  const store = { get: () => { try { return sessionStorage.getItem(key); } catch { return null; } }, set: (v) => { try { sessionStorage.setItem(key, v); } catch {} } };
  addEventListener('pagehide', () => store.set(scrollY));
  const nav = performance.getEntriesByType('navigation')[0];
  const y = store.get();
  const back = y !== null && nav && nav.type !== 'navigate';
  const target = !back && location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
  const land = () => {
    if (back) scrollTo({ top: +y, behavior: 'instant' });
    else if (target) target.scrollIntoView({ behavior: 'instant' });
  };
  let touched = false;
  ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach((e) => addEventListener(e, () => { touched = true; }, { once: true, passive: true }));
  land();
  // Font yang datang belakangan menggeser tata letak: mendarat sekali lagi, kecuali pengunjung sudah bergerak.
  document.fonts?.ready.then(() => { ScrollTrigger.refresh(); if (!touched) land(); });
})();
