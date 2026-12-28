<!-- partials/base-styles.php — include di <head> setiap halaman -->
<script>
/* Tandai JS aktif lebih awal supaya animasi reveal tidak menyembunyikan konten
   ketika JavaScript gagal dimuat. */
document.documentElement.classList.add('js');
if (!('IntersectionObserver' in window)) {
  document.documentElement.classList.remove('js');
}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Instrument+Sans:wght@400..700&display=swap" rel="stylesheet">
<style>
:root {
  --ink:    #0C3B2B; --ink-2: #072A1E; --ink-soft:#165A41; --paper: #FBFBF8; --cream: #D5DCD6;
  --cream-2:#F0F4F0; --line:  #DFE3DE; /* galeri terang: karya jadi sumber warna; --cream-2 untuk bidang yang dibedakan */
  --mint:   #E2F7E8; /* bidang ajakan penutup */
  --accent: #9DF5B4; --accent2:#17744F; --green: #17744F; /* --green: hijau brand yang terbaca di latar putih (kontras ≥4.5) */
  --muted:  #50605A; --white:  #FFFFFF;
  --gap:    clamp(1rem,4vw,2.5rem);
  --fh:     'Bricolage Grotesque', 'Instrument Sans', sans-serif;
  --fs:     'Bricolage Grotesque', 'Instrument Sans', sans-serif; /* kata aksen di judul (.serif) */
  --fb:     'Instrument Sans', sans-serif;
  --fm:     'Instrument Sans', sans-serif; /* label kecil */
  --nav-h:  68px;
  --header-offset: var(--nav-h);
  --bw:     2px;
  --radius-sm: 8px; --radius: 12px; --radius-lg: 20px;
  --shadow-sm: 0 1px 2px rgba(12,59,43,.06);
  --shadow:    0 10px 30px rgba(12,59,43,.08);
  --container: 1200px;
  --edge:max(clamp(1rem,4vw,3rem), calc((100% - var(--container)) / 2));
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:calc(var(--nav-h) + 1rem)}
body{font-family:var(--fb);background-color:var(--paper);color:var(--ink);overflow-x:hidden;line-height:1.6;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;text-rendering:optimizeLegibility}
h1,h2,h3,h4,h5,h6{font-family:var(--fh);font-weight:700;text-wrap:balance;overflow-wrap:break-word}
a{text-decoration:none;color:inherit}
img{max-width:100%;display:block}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}

/* ACCESSIBILITY */
.skip-link{position:fixed;top:-60px;left:1rem;z-index:999;background:var(--ink);color:#fff;padding:.7rem 1.1rem;border-radius:var(--radius-sm);font-family:var(--fm);font-size:.82rem;transition:top .18s}
.skip-link:focus{top:.75rem}
:where(a,button,input,select,textarea,[tabindex]):focus-visible{outline:3px solid var(--accent2);outline-offset:2px;border-radius:4px}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-delay:0s!important;animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}}

/* NAV — terang, tautan polos, satu tombol */
.nav{position:sticky;top:0;z-index:200;height:var(--nav-h);display:flex;align-items:center;gap:2rem;padding:0 var(--edge);background:var(--paper);color:var(--ink);border-bottom:1px solid transparent;transition:border-color .3s}
.nav.scrolled{border-bottom-color:var(--line)}
.nav-logo{margin-right:auto;display:inline-flex;align-items:center;min-height:44px;font-family:var(--fh);font-size:1.45rem;font-weight:700;letter-spacing:-.02em;color:var(--ink)}
.nav-logo span{color:var(--green);transition:transform .4s cubic-bezier(.2,.8,.2,1);display:inline-block}
.nav-logo:hover span{transform:translateY(-.25em)}
.nav-links{display:flex;gap:.25rem;list-style:none}
@media(min-width:769px){.nav-links:has(+ .nav-hamburger){margin-right:-.9rem}}
.nav-links a{display:flex;align-items:center;min-height:44px;padding:0 .9rem;font-size:1rem;font-weight:500;color:var(--ink)}
.nav-links a.active{color:var(--green);font-weight:600}
.roll{display:inline-block;height:1.4em;line-height:1.4em;overflow:hidden}
.roll b{display:block;font-weight:inherit;transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.roll b::after{content:attr(data-t);content:attr(data-t) / "";display:block;color:var(--green)}
.nav-links a:hover .roll b,.nav-links a:focus-visible .roll b{transform:translateY(-50%)}
.nav-right{display:flex;gap:.75rem;align-items:center}
.nav-right .btn-sm{font-size:.85rem;min-height:40px;padding:.55rem 1.1rem;border-radius:10px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.8rem 1.3rem;border-radius:10px;font-family:var(--fb);font-weight:600;font-size:.9rem;line-height:1.2;cursor:pointer;border:1.5px solid var(--ink);transition:background .15s,color .15s,box-shadow .15s,border-color .15s,transform .15s}
.btn:hover{transform:translateY(-1px)}
.btn-lg{padding:.95rem 1.6rem;font-size:.98rem;border-radius:12px}
.btn-sm{padding:.5rem 1rem;font-size:.82rem;border-radius:9px}
.btn-primary{background:var(--ink);color:#fff}
.btn-primary:hover{background:var(--accent);color:var(--ink);box-shadow:var(--shadow-sm)}
.btn-accent{background:var(--ink);color:#fff}
.btn-accent:hover{background:var(--ink-soft);border-color:var(--ink-soft)}
.btn-ghost-light{background:transparent;color:var(--ink);border-color:var(--cream)}
.btn-ghost-light:hover{border-color:var(--ink)}
.btn-outline{border-color:var(--ink);color:var(--ink);background:transparent}
.btn-outline:hover{background:var(--ink);color:#fff}
.btn-block{width:100%}
.nav-hamburger{display:none;justify-self:end;flex-direction:column;align-items:center;justify-content:center;gap:5px;cursor:pointer;background:none;border:1px solid var(--line);padding:0;width:44px;height:44px;border-radius:10px}
.nav-hamburger:hover{background:var(--cream-2)}
.nav-hamburger span{width:20px;height:2px;background:var(--ink);display:block;transition:transform .35s cubic-bezier(.2,.8,.2,1),opacity .2s}

/* SHARED SECTION */
.section{padding:6rem clamp(1rem,4vw,3rem)}
.s-inner{max-width:1200px;margin:0 auto}
.eyebrow{display:inline-flex;align-items:center;gap:.5rem;font-family:var(--fm);font-size:.88rem;font-weight:600;color:var(--tone,var(--green));margin-bottom:1rem}
/* Warna label dan kata kunci judul, bergantian per bagian; versi gelap dari oranye & kuning di ilustrasi hero. */
.tone-coral{--tone:#B8401C}
.tone-amber{--tone:#8A5A00}
h2 em{font-style:normal;color:var(--tone,var(--green))}
.eyebrow-line{display:none}
h2.stitle{font-family:var(--fh);font-weight:800;font-size:clamp(1.9rem,3.6vw,2.8rem);letter-spacing:-.01em;line-height:1.1;margin-bottom:.75rem}
.ssub{color:var(--muted);font-size:.95rem;max-width:52ch;line-height:1.8}

/* PAGE HERO (inner pages) */
.page-hero{padding:3rem clamp(1rem,4vw,3rem) 4rem;position:relative}
.page-hero .s-inner{position:relative;z-index:1}
.breadcrumb{display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;font-family:var(--fm)}
.breadcrumb a{font-size:.78rem;color:var(--muted);transition:color .15s}
.breadcrumb a:hover{color:var(--green)}
.breadcrumb-sep{color:var(--muted);font-size:.78rem}
.breadcrumb span{font-size:.78rem;color:var(--muted)}
.page-hero h1{font-family:var(--fh);font-weight:800;font-size:clamp(2.1rem,5vw,3.4rem);line-height:1.08;letter-spacing:-.015em;color:var(--ink);margin-bottom:1rem}
.page-hero h1 em{font-style:normal;color:var(--green)}
.page-hero p{color:var(--muted);font-size:.95rem;line-height:1.8;max-width:52ch}

/* FOOTER — grid 4 kolom selaras hero, wordmark besar di dasar */
.footer{position:relative;overflow:hidden;background:var(--ink);color:#fff;padding:0 clamp(1rem,4vw,3rem)}
.ft-wrap{position:relative;max-width:var(--container);margin:0 auto}
.ft-cta{padding:5.5rem 0 4.5rem;border-bottom:1px solid rgba(255,255,255,.12)}
.ft-kicker,.ft-col h3{font-family:var(--fm);font-size:.82rem;font-weight:500;color:var(--accent)}
.ft-kicker{margin-bottom:1.25rem}
.ft-big{display:inline-flex;align-items:baseline;flex-wrap:wrap;column-gap:.3em;font-family:var(--fh);font-weight:600;font-size:clamp(2.2rem,6vw,5.4rem);line-height:1;letter-spacing:-.02em;color:#fff}
.ft-big span{color:var(--accent);background:linear-gradient(var(--accent),var(--accent)) 0 0/0 100% no-repeat;-webkit-background-clip:text;background-clip:text;transition:background-size .7s cubic-bezier(.2,.8,.2,1),-webkit-text-stroke-color .4s}
.ft-big:hover span,.ft-big:focus-visible span{background-size:100% 100%;-webkit-text-stroke-color:var(--accent)}
.ft-big b{font-weight:inherit;white-space:nowrap}
.ft-big i{font-style:normal;display:inline-flex;align-items:center;justify-content:center;vertical-align:.12em;width:1.45em;height:1.45em;margin-left:.3em;border-radius:50%;background:var(--accent);color:var(--ink);font-family:var(--fb,'Instrument Sans'),sans-serif;font-size:.45em;line-height:1;letter-spacing:0;transition:transform .5s cubic-bezier(.2,.8,.2,1)}
.ft-big:hover i{transform:rotate(-45deg)}
.ft-cta p{margin-top:1.5rem;max-width:52ch;color:#A9B8AE;font-size:.95rem;line-height:1.75}
.ft-grid{display:grid;grid-template-columns:repeat(4,1fr);padding:3.5rem 0 4rem}
.ft-col{padding:0 1.5rem 0 1rem;display:flex;flex-direction:column;gap:.6rem;font-size:.88rem;color:#C7D4CB}
.ft-col:first-child{padding-left:0}
.ft-col h3{margin-bottom:.9rem}
.ft-col address{font-style:normal;color:#8FA396;line-height:1.7;margin-top:.4rem;max-width:28ch}
.ft-col p{line-height:1.7}
.ft-col p span{color:#8FA396}
.ft-list{list-style:none;display:flex;flex-direction:column;gap:.6rem}
.ft-link{width:fit-content;color:#C7D4CB;background:linear-gradient(currentColor,currentColor) 0 100%/0 1px no-repeat;padding-bottom:2px;transition:color .2s,background-size .35s cubic-bezier(.2,.8,.2,1)}
.ft-link:hover{color:#fff;background-size:100% 1px}
.ft-mail{font-family:var(--fh);font-size:1.15rem;font-weight:600;letter-spacing:-.005em;color:#fff}
.ft-clock{display:flex;align-items:baseline;gap:.5rem;margin-top:.6rem;font-family:var(--fm);font-size:.82rem;color:#8FA396}
.ft-clock b{font-family:var(--fh);font-size:1.6rem;font-weight:600;letter-spacing:-.01em;color:#fff;text-transform:none}
.ft-live{display:inline-flex;align-items:center;gap:.5rem;font-family:var(--fm);font-size:.82rem;color:var(--accent)}
.ft-live i{width:7px;height:7px;border-radius:50%;background:var(--accent);animation:ftPulse 2s infinite}
@keyframes ftPulse{0%,100%{opacity:1}50%{opacity:.35}}
.ft-mark{font-family:var(--fh);font-weight:700;font-size:clamp(5.5rem,24vw,21rem);line-height:.78;letter-spacing:-.03em;margin:0 0 -.04em -.04em;color:transparent;background:linear-gradient(180deg,rgba(255,255,255,.16),rgba(255,255,255,.02) 85%);-webkit-background-clip:text;background-clip:text;user-select:none;white-space:nowrap}
.ft-mark span{color:var(--accent);-webkit-text-fill-color:var(--accent)}
html.js .ft-mark.reveal{transform:translateY(18%);filter:none}
html.js .ft-mark.reveal.visible{transform:none}
.ft-bottom{display:flex;align-items:center;justify-content:space-between;gap:1rem 2rem;flex-wrap:wrap;padding:1.4rem 0 1.75rem;border-top:1px solid rgba(255,255,255,.12);font-family:var(--fm);font-size:.82rem;color:#8FA396}
.ft-social{display:flex;gap:1.5rem;flex-wrap:wrap}
.ft-bottom .ft-link{color:#A9B8AE}
.ft-top{color:#fff;border:1px solid rgba(255,255,255,.18);border-radius:8px;padding:.45rem .75rem;transition:border-color .2s,color .2s,background .2s}
.ft-top:hover{border-color:var(--accent);background:var(--accent);color:var(--ink)}

/* ALERTS */
.alert{padding:.85rem 1.25rem;border-radius:10px;border:1px solid;margin-bottom:1.5rem;font-size:.875rem}
.alert-success{background:#EAFBE0;color:#1F5C0F;border-color:#1F5C0F}
.alert-error{background:#FEE2E2;color:#B91C1C;border-color:#B91C1C}
.field-error{color:#B91C1C;font-size:.73rem;margin-top:.3rem}

/* REVEAL */
/* Kata aksen di judul (nama class lama dipertahankan) & tekstur */
.serif{font-family:var(--fs);font-style:normal;font-weight:700;color:var(--green)}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}

.reveal{opacity:1;transform:none;transition:opacity .8s cubic-bezier(.2,.8,.2,1),transform .8s cubic-bezier(.2,.8,.2,1),filter .8s ease}
html.js .reveal{opacity:0;transform:translateY(26px);filter:blur(4px)}
html.js .reveal.visible{filter:none}
html.js .reveal.visible{opacity:1;transform:translateY(0)}

/* Baris info 4 kolom di hero halaman dalam (About, Kontak) */
.pg-meta{display:grid;grid-template-columns:repeat(4,1fr);margin:3rem 0 0;border-top:1px solid var(--line);font-family:var(--fm);font-size:.82rem;color:var(--muted);animation:fadeIn .8s ease .2s both}
.pg-meta span{padding:1rem 1rem 1rem 0}
.pg-meta span + span{padding-left:1rem}
.pg-meta b{display:block;margin-top:.3rem;font-family:var(--fb);font-size:.9rem;font-weight:500;letter-spacing:0;text-transform:none;color:var(--ink)}
@media(max-width:768px){.pg-meta{grid-template-columns:1fr 1fr}.pg-meta span:nth-child(3){padding-left:0}.pg-meta span:nth-child(n+3){border-top:1px solid rgba(12,59,43,.1)}}
/* MOTION — halus, satu kurva untuk semua: cubic-bezier(.2,.8,.2,1) */
@keyframes rise{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes drawDown{from{clip-path:inset(0 0 100% 0)}to{clip-path:inset(0 0 0 0)}}
@keyframes growX{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.page-hero .breadcrumb{animation:fadeIn .6s ease .1s both}
.page-hero h1{animation:rise .9s cubic-bezier(.2,.8,.2,1) .15s both}
.page-hero h1 + p,.page-hero p{animation:rise .9s cubic-bezier(.2,.8,.2,1) .3s both}
/* Progress baca: garis hijau tipis di bawah nav (hanya browser yang mendukung scroll-timeline) */
@supports (animation-timeline: scroll()){
  .nav::after{content:'';position:absolute;left:0;right:0;bottom:-1px;height:2px;background:var(--green);transform-origin:0 50%;animation:growX linear both;animation-timeline:scroll(root)}
}
/* Transisi antarhalaman (browser tanpa dukungan berpindah seperti biasa) */
@media(prefers-reduced-motion:no-preference){
  @view-transition{navigation:auto}
  .nav{view-transition-name:site-nav}
  .cs-cover,.is-morph{view-transition-name:case-cover}
  ::view-transition-old(root){animation:.25s ease both vtOut}
  ::view-transition-new(root){animation:.45s cubic-bezier(.2,.8,.2,1) both vtIn}
  ::view-transition-group(case-cover){animation-duration:.55s;animation-timing-function:cubic-bezier(.2,.8,.2,1)}
}
@keyframes vtOut{to{opacity:0;transform:translateY(-16px)}}
@keyframes vtIn{from{opacity:0;transform:translateY(24px)}}
/* Tombol: kilap tipis melintas saat hover */
.btn-accent,.btn-primary{position:relative;overflow:hidden;isolation:isolate}
.btn-accent::after,.btn-primary::after{content:'';position:absolute;inset:0;z-index:-1;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.28) 50%,transparent 70%);transform:translateX(-120%);transition:transform .7s cubic-bezier(.2,.8,.2,1)}
.btn-accent:hover::after,.btn-primary:hover::after{transform:translateX(120%)}

/* CTA STRIP (shared) */
.cta-strip{background:var(--mint);padding:5rem clamp(1rem,4vw,3rem);border-top:1px solid rgba(12,59,43,.18);border-bottom:1px solid rgba(12,59,43,.18)}
.cta-strip-inner{max-width:1200px;margin:0 auto;display:grid;grid-template-columns:1fr auto;gap:4rem;align-items:center}
.cta-strip h2{font-family:var(--fh);font-weight:800;font-size:clamp(1.8rem,3.2vw,2.6rem);letter-spacing:-.01em;line-height:1.1;color:var(--ink)}
.cta-strip h2 em{font-style:normal;text-decoration:underline;text-decoration-thickness:.08em;text-underline-offset:.14em}
.cta-strip p{color:#1B3A26;font-size:.9rem;line-height:1.8;margin-top:.75rem;max-width:48ch}
.cta-strip-btns{display:flex;flex-direction:column;gap:.85rem;flex-shrink:0}
.btn-cta-p{padding:.95rem 1.9rem;background:var(--ink);color:#fff;border:1.5px solid var(--ink);border-radius:12px;font-family:var(--fb);font-weight:600;font-size:.98rem;white-space:nowrap;transition:background .15s,color .15s,box-shadow .15s;display:block;text-align:center}
.btn-cta-p:hover{background:var(--ink-2);box-shadow:var(--shadow)}
.btn-cta-g{padding:.95rem 1.9rem;border:1.5px solid var(--ink);color:var(--ink);border-radius:12px;font-family:var(--fb);font-weight:600;font-size:.98rem;white-space:nowrap;transition:background .15s,color .15s;display:block;text-align:center;background:transparent}
.btn-cta-g:hover{background:var(--ink);color:var(--accent)}

/* MOBILE STICKY CTA */
.mobile-cta-bar{display:none;transition:transform .25s ease,opacity .25s ease}
body.cta-inview .mobile-cta-bar{transform:translateY(110%);opacity:0;pointer-events:none}
.mcb{display:flex;align-items:center;justify-content:center;gap:.4rem;min-height:48px;border-radius:12px;font-family:var(--fb);font-size:.95rem;font-weight:600}
.mcb-consult{background:var(--ink);color:#fff;border:1.5px solid var(--ink)}
@media(prefers-reduced-motion:reduce){.mobile-cta-bar{transition:none}}

/* SMALL UTILITIES */
.container{max-width:var(--container);margin-inline:auto;padding-inline:clamp(1rem,4vw,3rem)}
.pill{display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .7rem;border-radius:6px;background:var(--cream-2);border:1px solid var(--line);font-family:var(--fm);font-size:.82rem;font-weight:600;color:var(--muted)}
.price-value{font-family:var(--fh);font-weight:700;letter-spacing:0}
.svc-meta{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin:.4rem 0 .9rem;font-family:var(--fm);font-size:.82rem;color:var(--muted)}
.svc-price{font-family:var(--fh);font-size:.95rem;font-weight:700;color:var(--ink);letter-spacing:0}
.svc-days{padding:.2rem .5rem;border-radius:6px;background:var(--cream-2);border:1px solid var(--line)}
.mt-2{margin-top:2rem}

/* RESPONSIVE */
@media(max-width:1024px){.ft-grid{grid-template-columns:1fr 1fr;row-gap:2.75rem}.ft-col:nth-child(3){padding-left:0}}
@media(max-width:768px){
  .nav-links,.nav-right{display:none}
  .nav-hamburger{display:flex}
  /* Menu mobile: layar penuh, tautan besar bernomor masuk bertahap */
  .nav.mobile-open .nav-links{display:flex;flex-direction:column;position:fixed;top:var(--nav-h);left:0;right:0;bottom:0;z-index:190;gap:0;padding:1.5rem clamp(1rem,4vw,3rem) 11rem;background:var(--paper);border:0;border-radius:0;overflow:auto}
  .nav.mobile-open .nav-links li{border-bottom:1px solid rgba(12,59,43,.08);animation:rise .55s cubic-bezier(.2,.8,.2,1) both}
  .nav.mobile-open .nav-links li:nth-child(2){animation-delay:.05s}.nav.mobile-open .nav-links li:nth-child(3){animation-delay:.1s}.nav.mobile-open .nav-links li:nth-child(4){animation-delay:.15s}
  .nav.mobile-open .nav-links a{align-items:baseline;gap:1rem;padding:1.1rem 0;border-radius:0;background:none;box-shadow:none;font-family:var(--fh);font-size:2.1rem;font-weight:600;letter-spacing:-.015em;color:var(--ink)}
  .nav.mobile-open .nav-links a.active{color:var(--green)}
  .nav.mobile-open .roll{height:auto;overflow:visible}
  .nav.mobile-open .roll b::after{display:none}
  .nav.mobile-open .nav-right{justify-self:stretch;display:flex;flex-wrap:wrap;position:fixed;left:0;right:0;bottom:0;z-index:191;gap:.75rem;padding:1.1rem clamp(1rem,4vw,3rem) calc(1.1rem + env(safe-area-inset-bottom));background:var(--paper);border-top:1px solid rgba(12,59,43,.08);animation:fadeIn .5s ease .2s both}
  .nav.mobile-open .nav-right .btn{flex:1;min-height:48px;justify-content:center}
  body:has(.nav.mobile-open) .mobile-cta-bar{display:none}
  .cta-strip-inner{grid-template-columns:1fr}
  .ft-list a,.ft-social a{display:inline-flex;align-items:center;min-height:44px}
  .ft-list{gap:0}
  .ft-cta{padding:4rem 0 3rem}
  body{padding-bottom:calc(66px + env(safe-area-inset-bottom))}
  html{scroll-padding-bottom:calc(82px + env(safe-area-inset-bottom))} /* fokus keyboard tidak tertutup bilah CTA */
  .mobile-cta-bar{
    display:grid;grid-template-columns:1fr;gap:.5rem;position:fixed;left:0;right:0;bottom:0;z-index:400;
    padding:.5rem .75rem calc(.5rem + env(safe-area-inset-bottom));
    background:rgba(255,255,255,.97);backdrop-filter:blur(10px);border-top:1px solid var(--line)
  }
}
.nav-hamburger.active span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.nav-hamburger.active span:nth-child(2){opacity:0}
.nav-hamburger.active span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
@media(max-width:560px){.ft-grid{grid-template-columns:1fr}.ft-col{padding-left:0}.ft-bottom{flex-direction:column;align-items:flex-start}}
</style>
