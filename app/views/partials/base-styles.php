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
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
<style>
:root {
  --ink:    #122A1C; --ink-2: #0D2015; --ink-soft:#1C3A28; --paper: #FFFFFF; --cream: #E4E9E5;
  --cream-2:#F3F6F4; --line:  #E2E8E4;
  --accent: #C8FF4D; --accent2:#2B6CC8;
  --muted:  #5C6862; --white:  #FFFFFF;
  --gap:    clamp(1rem,4vw,2.5rem);
  --fh:     'Plus Jakarta Sans', 'Inter', sans-serif;
  --fs:     'Instrument Serif', Georgia, serif; /* aksen editorial: 1–2 kata per judul */
  --fb:     'Inter', sans-serif;
  --fm:     'Inter', sans-serif; /* label kecil — sengaja satu keluarga dengan body */
  --nav-h:  68px;
  --header-offset: var(--nav-h);
  --bw:     2px;
  --radius-sm: 8px; --radius: 12px; --radius-lg: 20px;
  --shadow-sm: 0 1px 2px rgba(18,42,28,.06);
  --shadow:    0 10px 30px rgba(18,42,28,.08);
  --container: 1200px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:calc(var(--nav-h) + 1rem)}
body{font-family:var(--fb);background:var(--paper);color:var(--ink);overflow-x:hidden;line-height:1.6;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;text-rendering:optimizeLegibility}
h1,h2,h3,h4,h5,h6{font-family:var(--fh);font-weight:700;text-wrap:balance;overflow-wrap:break-word}
a{text-decoration:none;color:inherit}
img{max-width:100%;display:block}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}

/* ACCESSIBILITY */
.skip-link{position:fixed;top:-60px;left:1rem;z-index:999;background:var(--ink);color:#fff;padding:.7rem 1.1rem;border-radius:var(--radius-sm);font-family:var(--fm);font-size:.8rem;transition:top .18s}
.skip-link:focus{top:.75rem}
:where(a,button,input,select,textarea,[tabindex]):focus-visible{outline:3px solid var(--accent2);outline-offset:2px;border-radius:4px}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}}

/* NAV */
.nav{position:sticky;top:0;left:0;right:0;z-index:200;height:var(--nav-h);display:flex;align-items:center;padding:0 clamp(1rem,4vw,3rem);justify-content:space-between;background:rgba(255,255,255,.92);backdrop-filter:saturate(1.4) blur(12px);border-bottom:1px solid var(--line);transition:box-shadow .2s}
.nav.scrolled{box-shadow:0 6px 24px rgba(18,42,28,.08)}
.nav.dark-nav{background:var(--ink)}
.nav-logo{font-family:var(--fh);font-size:1.15rem;font-weight:800;letter-spacing:-.03em}
.nav-logo span{color:var(--accent);-webkit-text-stroke:1px var(--ink)}
.dark-nav .nav-logo{color:#fff}
.nav-links{display:flex;gap:2rem;list-style:none}
.nav-links a{font-family:var(--fb);font-size:.9rem;font-weight:500;color:var(--ink);position:relative}
.nav-links a::after{content:'';position:absolute;left:0;bottom:-4px;width:0;height:2px;background:var(--ink);transition:width .18s}
.nav-links a:hover::after,.nav-links a.active::after{width:100%}
.dark-nav .nav-links a{color:#fff}
.nav-right{display:flex;gap:.75rem;align-items:center}
.nav-right .btn-sm{font-size:.85rem;min-height:40px;padding:.55rem 1.1rem;border-radius:10px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.72rem 1.3rem;border-radius:10px;font-family:var(--fb);font-weight:600;font-size:.9rem;line-height:1.2;cursor:pointer;border:1.5px solid var(--ink);transition:background .15s,color .15s,box-shadow .15s,border-color .15s,transform .15s}
.btn:hover{transform:translateY(-1px)}
.btn-lg{padding:.95rem 1.6rem;font-size:.98rem;border-radius:12px}
.btn-sm{padding:.5rem 1rem;font-size:.82rem;border-radius:9px}
.btn-primary{background:var(--ink);color:#fff}
.btn-primary:hover{background:var(--accent);color:var(--ink);box-shadow:var(--shadow-sm)}
.btn-accent{background:var(--accent);color:var(--ink);border-color:var(--accent)}
.btn-accent:hover{background:#B5F02E;border-color:#B5F02E;box-shadow:0 10px 24px rgba(200,255,77,.22)}
.btn-ghost-light{background:transparent;color:#fff;border-color:rgba(255,255,255,.3)}
.btn-ghost-light:hover{border-color:var(--accent);color:var(--accent)}
.btn-outline{border-color:var(--ink);color:var(--ink);background:transparent}
.btn-outline:hover{background:var(--ink);color:#fff}
.btn-block{width:100%}
.nav-hamburger{display:none;flex-direction:column;align-items:center;justify-content:center;gap:5px;cursor:pointer;background:none;border:none;padding:0;width:44px;height:44px;margin-right:-10px;border-radius:8px}
.nav-hamburger:hover{background:var(--cream-2)}
.nav-hamburger span{width:22px;height:2px;background:var(--ink);display:block;transition:all .3s}
.dark-nav .nav-hamburger span{background:#fff}

/* SHARED SECTION */
.section{padding:6rem clamp(1rem,4vw,3rem)}
.s-inner{max-width:1200px;margin:0 auto}
.eyebrow{display:inline-flex;align-items:center;gap:.6rem;font-family:var(--fb);font-size:.74rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:1rem}
.eyebrow::before{content:'';width:1.25rem;height:2px;border-radius:2px;background:currentColor;opacity:.6}
.eyebrow-line{display:none}
h2.stitle{font-family:var(--fh);font-weight:800;font-size:clamp(1.9rem,3.6vw,2.8rem);letter-spacing:-.03em;line-height:1.1;margin-bottom:.75rem}
.ssub{color:var(--muted);font-size:.95rem;max-width:52ch;line-height:1.8}

/* PAGE HERO (inner pages) */
.page-hero{background:var(--ink);padding:calc(var(--nav-h) + 4rem) clamp(1rem,4vw,3rem) 4rem;position:relative;overflow:hidden;border-bottom:1px solid var(--line)}
.page-hero::before{content:'';position:absolute;inset:0;background:none;pointer-events:none}
.page-hero .s-inner{position:relative;z-index:1}
.breadcrumb{display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;font-family:var(--fm)}
.breadcrumb a{font-size:.78rem;color:#8FA697;transition:color .15s}
.breadcrumb a:hover{color:var(--accent)}
.breadcrumb-sep{color:#3E5747;font-size:.78rem}
.breadcrumb span{font-size:.78rem;color:#C7D4CB}
.page-hero h1{font-family:var(--fh);font-weight:800;font-size:clamp(2.1rem,5vw,3.4rem);line-height:1.08;letter-spacing:-.035em;color:#fff;margin-bottom:1rem}
.page-hero h1 em{font-style:normal;background:var(--accent);color:var(--ink);box-decoration-break:clone;-webkit-box-decoration-break:clone;padding:0 .14em;border-radius:6px}
.page-hero p{color:#C7D4CB;font-size:.95rem;line-height:1.8;max-width:52ch}

/* FOOTER */
.footer{background:var(--ink);padding:4rem clamp(1rem,4vw,3rem) 2rem;border-top:var(--bw) solid var(--ink)}
.footer-top{max-width:1200px;margin:0 auto;display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:3rem;padding-bottom:3rem;border-bottom:1px solid #26402F;margin-bottom:2rem}
.f-logo{font-family:var(--fh);font-size:1.3rem;font-weight:800;letter-spacing:-.03em;color:#fff;margin-bottom:.85rem}
.f-logo span{color:var(--accent);-webkit-text-stroke:1px #fff}
.f-tagline{font-size:.82rem;color:#A9B8AE;line-height:1.75;max-width:26ch}
.f-col h3{font-family:var(--fm);font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#A9B8AE;margin-bottom:1.1rem}
.f-col ul{list-style:none}
.f-col li{margin-bottom:.6rem}
.f-col a{font-size:.82rem;color:#C7D4CB;transition:color .15s}
.f-col a:hover{color:var(--accent)}
.footer-bottom{max-width:1200px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem}
.f-copy{font-size:.75rem;color:#A9B8AE;font-family:var(--fm)}
.f-social{display:flex;gap:.6rem}
.f-social a{width:38px;height:38px;border:1px solid #3E5747;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.7rem;color:#C7D4CB;transition:all .15s}
.f-social a:hover{border-color:var(--accent);color:var(--accent)}

/* ALERTS */
.alert{padding:.85rem 1.25rem;border-radius:10px;border:1px solid;margin-bottom:1.5rem;font-size:.875rem}
.alert-success{background:#EAFBE0;color:#1F5C0F;border-color:#1F5C0F}
.alert-error{background:#FEE2E2;color:#B91C1C;border-color:#B91C1C}
.field-error{color:#B91C1C;font-size:.73rem;margin-top:.3rem}

/* REVEAL */
/* Aksen editorial & tekstur */
.serif{font-family:var(--fs);font-style:italic;font-weight:400;letter-spacing:-.01em}
.grain{position:relative;isolation:isolate}
.grain::before{content:'';position:absolute;inset:0;z-index:0;pointer-events:none;opacity:.07;mix-blend-mode:overlay;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")}
.grain > *{position:relative;z-index:1}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}

.reveal{opacity:1;transform:none;transition:opacity .5s ease,transform .5s ease}
html.js .reveal{opacity:0;transform:translateY(22px)}
html.js .reveal.visible{opacity:1;transform:translateY(0)}

/* CTA STRIP (shared) */
.cta-strip{background:var(--accent);padding:5rem clamp(1rem,4vw,3rem);border-top:1px solid rgba(18,42,28,.18);border-bottom:1px solid rgba(18,42,28,.18)}
.cta-strip-inner{max-width:1200px;margin:0 auto;display:grid;grid-template-columns:1fr auto;gap:4rem;align-items:center}
.cta-strip h2{font-family:var(--fh);font-weight:800;font-size:clamp(1.8rem,3.2vw,2.6rem);letter-spacing:-.03em;line-height:1.1;color:var(--ink)}
.cta-strip h2 em{font-style:normal;text-decoration:underline;text-decoration-thickness:.08em;text-underline-offset:.14em}
.cta-strip p{color:#1B3A26;font-size:.9rem;line-height:1.8;margin-top:.75rem;max-width:48ch}
.cta-strip-btns{display:flex;flex-direction:column;gap:.85rem;flex-shrink:0}
.btn-cta-p{padding:.95rem 1.9rem;background:var(--ink);color:#fff;border:1.5px solid var(--ink);border-radius:12px;font-family:var(--fb);font-weight:600;font-size:.98rem;white-space:nowrap;transition:background .15s,color .15s,box-shadow .15s;display:block;text-align:center}
.btn-cta-p:hover{background:var(--ink-2);box-shadow:var(--shadow)}
.btn-cta-g{padding:.95rem 1.9rem;border:1.5px solid var(--ink);color:var(--ink);border-radius:12px;font-family:var(--fb);font-weight:600;font-size:.98rem;white-space:nowrap;transition:background .15s,color .15s;display:block;text-align:center;background:transparent}
.btn-cta-g:hover{background:var(--ink);color:var(--accent)}

/* FOOTER CTA */
.footer-cta{max-width:var(--container);margin:0 auto 2.5rem;padding-bottom:2.5rem;border-bottom:1px solid #26402F;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
.footer-cta .fc-title{font-family:var(--fh);font-size:1.25rem;font-weight:700;color:#fff;margin-bottom:.25rem;letter-spacing:-.01em}
.footer-cta p{font-size:.85rem;color:#A9B8AE;max-width:52ch;line-height:1.7}
.fc-link{font-family:var(--fb);font-size:.95rem;font-weight:600;color:var(--accent);text-decoration:none;border-bottom:1px solid currentColor;padding-bottom:.15rem;white-space:nowrap;transition:opacity .15s}
.fc-link:hover{opacity:.72}

/* MOBILE STICKY CTA */
.mobile-cta-bar{display:none;transition:transform .25s ease,opacity .25s ease}
body.hero-cta-inview .mobile-cta-bar{transform:translateY(110%);opacity:0;pointer-events:none}
.mcb{display:flex;align-items:center;justify-content:center;gap:.4rem;min-height:48px;border-radius:12px;font-family:var(--fb);font-size:.95rem;font-weight:600}
.mcb-consult{background:var(--ink);color:#fff;border:1.5px solid var(--ink)}
@media(prefers-reduced-motion:reduce){.mobile-cta-bar{transition:none}}

/* SMALL UTILITIES */
.container{max-width:var(--container);margin-inline:auto;padding-inline:clamp(1rem,4vw,3rem)}
.pill{display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .7rem;border-radius:999px;background:var(--cream-2);border:1px solid var(--line);font-family:var(--fm);font-size:.68rem;font-weight:600;letter-spacing:.03em;text-transform:uppercase;color:var(--muted)}
.price-value{font-family:var(--fh);font-weight:700;letter-spacing:-.01em}
.svc-meta{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin:.4rem 0 .9rem;font-family:var(--fm);font-size:.72rem;color:var(--muted)}
.svc-price{font-family:var(--fh);font-size:.95rem;font-weight:700;color:var(--ink);letter-spacing:-.01em}
.svc-days{padding:.2rem .5rem;border-radius:6px;background:var(--cream-2);border:1px solid var(--line)}
.mt-2{margin-top:2rem}

/* RESPONSIVE */
@media(max-width:1024px){.footer-top{grid-template-columns:1fr 1fr;gap:2rem}}
@media(max-width:768px){
  .nav-links,.nav-right{display:none}
  .nav-hamburger{display:flex}
  .nav.mobile-open .nav-links,.nav.mobile-open .nav-right{
    display:flex;flex-direction:column;position:fixed;top:var(--nav-h);left:0;right:0;
    background:var(--paper);padding:1.25rem 2rem;gap:.4rem;border-bottom:1px solid var(--line);z-index:190
  }
  .nav.mobile-open .nav-links{max-height:calc(100vh - var(--nav-h) - 140px);overflow:auto}
  .nav.mobile-open .nav-links a{display:flex;align-items:center;min-height:44px}
  .nav.mobile-open .nav-links a::after{display:none}
  .nav.mobile-open .nav-right{border-top:1px solid var(--line);padding-top:1rem;gap:.6rem}
  .nav.mobile-open .nav-right .btn{min-height:44px}
  .nav.dark-nav.mobile-open .nav-links,.nav.dark-nav.mobile-open .nav-right{background:var(--ink);border-color:var(--ink)}
  .cta-strip-inner{grid-template-columns:1fr}
  .footer-top{grid-template-columns:1fr 1fr}
  .f-col a{display:inline-flex;align-items:center;min-height:44px}
  .f-social a{width:44px;height:44px}
  body{padding-bottom:calc(66px + env(safe-area-inset-bottom))}
  .mobile-cta-bar{
    display:grid;grid-template-columns:1fr;gap:.5rem;position:fixed;left:0;right:0;bottom:0;z-index:400;
    padding:.5rem .75rem calc(.5rem + env(safe-area-inset-bottom));
    background:rgba(255,255,255,.97);backdrop-filter:blur(10px);border-top:1px solid var(--line)
  }
  .footer-cta{flex-direction:column;align-items:flex-start}
}
.nav-hamburger.active span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.nav-hamburger.active span:nth-child(2){opacity:0}
.nav-hamburger.active span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
@media(max-width:480px){.footer-top{grid-template-columns:1fr}}
</style>
