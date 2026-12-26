<?php // partials/motion.php — adegan scroll (public/js/motion.js). Semua kelas .m-* dipasang oleh JS; tanpa JS halaman tampil biasa. ?>
<style>
html.lenis,html.lenis body{height:auto}
.w{display:inline}

/* Tahap yang menempel (dipakai semua adegan pinned/horizontal) */
.m-pin{position:relative;overflow:clip;padding-block:0!important}
.m-stage{position:sticky;top:var(--m-top,var(--nav-h));height:calc(100svh - var(--m-top,var(--nav-h)));display:flex;flex-direction:column;justify-content:center}

/* Horizontal */
.m-hz .m-track{display:flex;width:max-content;max-width:none;will-change:transform}
.m-hz .m-track.reveal{filter:none}
.pf-grid.m-track{gap:1.5rem;margin-top:2rem}
.pf-grid.m-track .pf-card{width:min(560px,44vw,calc((100svh - 20rem) * 1.5));transition:box-shadow .3s}
.pf-grid.m-track .pf-media{aspect-ratio:16/10}

.pf-list.m-pin{max-width:none;padding-inline:clamp(1rem,4vw,3rem);background:var(--m-tint,var(--paper))}
.pf-list .m-stage{max-width:var(--container);width:100%;margin-inline:auto}
.pf-track.m-track{flex-direction:row;gap:7vw;align-items:center}
.pf-track.m-track .p-item{width:min(1080px,82vw);grid-template-columns:1.25fr 1fr}
.pf-track.m-track .p-item .p-thumb{order:0;max-height:calc(100svh - 14rem)}
.pf-track.m-track .p-thumb img{transition:none}
.m-bar{position:absolute;left:0;right:0;bottom:2rem;height:2px;background:rgba(12,59,43,.15)}
.m-bar i{display:block;height:100%;background:var(--ink);transform:scaleX(0);transform-origin:0 50%}

.ab-year-big{font-family:var(--fh);font-weight:800;font-size:min(22vw,38svh);line-height:.85;letter-spacing:-.04em;color:transparent;-webkit-text-stroke:1.5px var(--ink);margin:0 0 1.5rem;user-select:none}
.m-hz .ab-head{margin-bottom:1.5rem}
.m-hz .ab-hint{display:none}
.ab-track.m-track{overflow:visible;padding-bottom:0}
.ab-track.m-track li{width:380px;flex:none}
.ab-track.m-track li::before{transition:background .3s}
.ab-track.m-track li.is-on::before{background:var(--accent)}

/* Desain + development bertemu */
.m-duo .duo-grid{overflow:clip}
.m-duo .duo-plus{transition:none}

/* Aturan main bertumpuk */
.m-stack .wrap{display:grid;grid-template-rows:auto 1fr;grid-template-columns:1fr 1.1fr;column-gap:4rem}
.m-stack h2{grid-column:1;position:sticky;top:calc(var(--nav-h) + 5rem);align-self:start}
.m-stack ol{grid-column:2;grid-row:1/3;display:block;margin:0;border:0}
.m-stack li{position:sticky;top:calc(var(--nav-h) + 5rem + var(--n) * 1rem);min-height:260px;margin-bottom:22vh;padding:2rem;border:1px solid rgba(255,255,255,.16);border-radius:20px;background:var(--ink-2);transform-origin:50% 0}
.m-stack li:last-child{margin-bottom:0}
.m-stack li b{font-size:clamp(1.5rem,2.4vw,2.1rem);margin:3rem 0 .75rem}
.m-stack li p{font-size:.98rem;max-width:44ch}

/* Alur kerja pinned */
.m-flow .flow::after{content:'';position:absolute;left:0;right:0;top:2.1rem;height:2px;background:var(--green);transform:scaleX(var(--p,0));transform-origin:0 50%}
.m-flow .flow li{transition:opacity .4s}
.m-flow .flow li > div{transition:transform .5s cubic-bezier(.2,.8,.2,1)}
.m-flow .flow li:not(.is-on){opacity:.4}
.m-flow .flow li:not(.is-on) > div{transform:translateY(12px)}
.m-flow .flow li.is-on .flow-dot{background:var(--accent)}
.m-flow .flow li:not(.is-on) .flow-dot{background:var(--paper)}

/* Studi kasus: gambar tertahan, bab bergulir */
.cs-body.m-split{grid-template-columns:minmax(0,1.2fr) minmax(0,1fr)}
.m-split .cs-toc > p{display:none}
.m-split .cs-toc ol{display:flex;gap:1.5rem;border-left:0;border-bottom:1px solid var(--line)}
.m-split .cs-toc a{padding-left:0}
.m-split .cs-toc ol a::before{left:0;right:0;top:auto;bottom:-1px;width:auto;height:2px;transform:scaleX(0);transform-origin:0 50%}
.m-split .cs-toc ol a.is-active::before{transform:none}
.m-shots{position:relative;margin-top:1.5rem;aspect-ratio:16/10;max-height:calc(100svh - 15rem);border-radius:18px;overflow:hidden;border:1px solid var(--line);background:var(--white);box-shadow:var(--shadow)}
.m-shots img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:0 0;opacity:0;transform:scale(1.06);transition:opacity .7s,transform 1.4s cubic-bezier(.2,.8,.2,1)}
.m-shots img.is-on{opacity:1;transform:none}
.m-shots img.is-zoom{transform-origin:var(--zx,70%) var(--zy,30%)}
.m-shots img.is-zoom.is-on{transform:scale(1.55)}
.m-split .cs-chap:not(#galeri){min-height:72svh;display:flex;flex-direction:column;justify-content:center}

/* Proses beranda: layar dirakit dari brief sampai tayang */
.m-proc{background:var(--cream-2)}
.m-proc .proc-lay{display:grid;grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:4rem;align-items:center;margin-top:2rem}
html.js .m-proc .proc-grid{display:block;margin:0;filter:none}
html.js .m-proc .proc-grid .proc-step{display:grid;grid-template-columns:3rem 1fr;padding:.85rem 0;opacity:.45;transform:none;transition:opacity .35s;transition-delay:0s}
html.js .m-proc .proc-grid .proc-step.is-on{opacity:1}
.m-proc .proc-step::before{height:1px;transform:none!important;background:var(--cream)}
.m-proc .proc-num{margin:0;padding-top:.3rem}
.m-proc .proc-d{grid-column:2;display:grid;grid-template-rows:0fr;overflow:hidden;max-height:0;transition:max-height .5s cubic-bezier(.2,.8,.2,1)}
.m-proc .is-on .proc-d{max-height:8em}
.m-proc .proc-t{margin:0;font-size:1.35rem}
.scene{display:none}
.m-proc .scene{display:block;border-radius:18px;overflow:hidden;background:var(--white);border:1px solid var(--cream);box-shadow:0 40px 80px -40px rgba(12,59,43,.45)}
.sc-bar{display:flex;align-items:center;gap:.4rem;padding:.7rem 1rem;background:var(--ink)}
.sc-bar i{width:9px;height:9px;border-radius:50%;background:rgba(255,255,255,.22)}
.sc-bar span{margin-left:.8rem;flex:1;padding:.25rem .8rem;border-radius:6px;background:rgba(255,255,255,.08);font-family:var(--fm);font-size:.68rem;color:#C7D4CB}
.sc-bar b{font-family:var(--fm);font-size:.62rem;font-weight:500;padding:.25rem .55rem;border-radius:6px;background:var(--accent);color:var(--ink);opacity:0}
.sc-view{position:relative;height:min(26rem,calc(100svh - 24rem))}
.sc-l{position:absolute;inset:0;padding:clamp(1rem,3vw,2rem);opacity:0}
.sc-brief{display:flex;flex-direction:column;justify-content:center;gap:.8rem}
.sc-brief p{max-width:72%;padding:.8rem 1rem;border-radius:14px 14px 14px 4px;background:var(--cream-2);font-size:.92rem;line-height:1.5}
.sc-brief p.me{align-self:flex-end;border-radius:14px 14px 4px 14px;background:var(--ink);color:#fff}
.sc-doc,.sc-pay{display:grid;align-content:center;gap:0}
.sc-doc h3{margin-bottom:1rem;font-size:1.35rem}
.sc-doc p{display:flex;justify-content:space-between;padding:.75rem 0;border-top:1px solid var(--line);font-size:.92rem}
.sc-doc p b{color:var(--green);font-weight:600}
.sc-pay{justify-items:center;text-align:center;gap:1rem}
.sc-pay i{display:grid;place-items:center;width:84px;height:84px;border-radius:50%;background:var(--accent);font-style:normal;font-size:2.1rem;color:var(--ink)}
.sc-pay strong{font-family:var(--fh);font-size:1.35rem}
.sc-pay span{color:var(--muted);font-size:.9rem}
.sc-site{display:grid;grid-template-columns:1.1fr 1fr 1fr;grid-template-rows:1.6rem 1fr 32%;gap:.8rem}
.sc-site div{border:1.5px dashed #9FB0A6;border-radius:8px}
.sc-site div:nth-child(1){grid-column:1/-1}
.sc-site div:nth-child(2){grid-column:1/3;display:flex;flex-direction:column;justify-content:center;gap:.7rem;padding:1.2rem}
.sc-site div:nth-child(2)::before{content:'';width:80%;height:1.4rem;border-radius:4px;background:#C9D3CC}
.sc-site div:nth-child(2)::after{content:'';width:6rem;height:1.6rem;border-radius:6px;background:#C9D3CC}
.sc-color{background:var(--white)}
.sc-color div{border:0;background:var(--cream-2)}
.sc-color div:nth-child(1){background:var(--ink)}
.sc-color div:nth-child(2){background:var(--ink)}
.sc-color div:nth-child(2)::before{background:#fff}
.sc-color div:nth-child(2)::after{background:var(--accent)}
.sc-color div:nth-child(3){background:radial-gradient(circle at 60% 40%,#F2B84B 0 26%,#E2703A 27% 52%,#165A41 53%)}
.sc-color div:nth-child(4){background:var(--accent)}
.sc-color div:nth-child(5){background:#E2703A}
.sc-color div:nth-child(6){background:#F2B84B}
.sc-code{inset:auto 5% 6% auto;width:58%;padding:1rem 1.2rem;border-radius:12px;background:var(--ink-2);color:#C7D4CB;font-family:var(--fm);font-size:.72rem;line-height:1.9;box-shadow:0 20px 40px -15px rgba(0,0,0,.5);white-space:pre}
.sc-code em{font-style:normal;color:var(--accent)}

/* Pratinjau layanan mengikuti kursor */
.m-peek{position:fixed;left:0;top:0;z-index:150;width:230px;padding:1rem;border-radius:16px;background:var(--white);border:1px solid var(--line);box-shadow:var(--shadow);pointer-events:none;opacity:0}

@media(max-width:1000px){
  .m-proc .proc-lay{grid-template-columns:1fr;gap:1.25rem;margin-top:1rem}
  .m-proc .scene{order:-1}
  html.js .m-proc .proc-grid{position:relative;height:9.5rem}
  html.js .m-proc .proc-grid .proc-step{position:absolute;inset:0;opacity:0;align-content:start}
  .m-proc .proc-step::before{background:none}
  .m-proc .proc-d{max-height:none}
  .sc-view{height:min(20rem,calc(100svh - 29rem))}
  .sc-brief p{font-size:.82rem;max-width:88%}
  .sc-code{width:74%;font-size:.6rem}
}
</style>
<script>
// Library hanya diunduh bila pengunjung tidak meminta "kurangi gerakan".
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
  <?= json_encode(array_map(
      fn($f) => APP_URL . '/js/' . $f . '?v=' . filemtime(ROOT_PATH . '/public/js/' . $f),
      ['vendor/gsap.min.js', 'vendor/ScrollTrigger.min.js', 'vendor/lenis.min.js', 'motion.js']
  ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>.forEach(function (src) {
    var s = document.createElement('script');
    s.src = src; s.async = false; // dijalankan berurutan
    document.body.appendChild(s);
  });
}
</script>
