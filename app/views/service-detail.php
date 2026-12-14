<?php
// ============================================================
//  app/views/service-detail.php — lembar spesifikasi paket
//  Dibaca seperti dokumen penawaran: kode paket sama dengan katalog,
//  bab bernomor (isi, batas lingkup, kesiapan, alur, pembanding, FAQ),
//  bar menempel berisi harga & CTA. Semua isi dari data paket; tanpa
//  JS halaman tetap utuh (checklist & FAQ memakai elemen HTML bawaan).
// ============================================================
$profile   = site_service_profile($service);
$included  = site_service_features($service);
$ptype     = $service['price_type'];
$days      = (int) ($service['delivery_days'] ?? 0);
$catSlug   = $service['category_slug'];
$priceText = $ptype === 'custom' ? 'Custom' : formatRupiah((float) $service['price']);
$priceNote = ['starting_from' => 'Mulai dari — harga dasar; tambahan lingkup dihitung terpisah', 'custom' => 'Ditentukan setelah brief dan lingkup disepakati'][$ptype] ?? 'Harga tetap untuk lingkup di bawah';
$introPricing = site_setting('pricing_intro') === '1';

// Kode paket = nomor kategori di indeks + urutan paket di kategorinya (sama dengan katalog).
$catIndex = array_search($catSlug, array_column(site_capabilities(), 0), true);
$catNum   = sprintf('%02d', $catIndex === false ? 0 : $catIndex + 1);
$pkgCode  = $catNum . '.' . (array_search((int) $service['id'], array_map('intval', array_column($siblings, 'id')), true) + 1);
$compare  = array_slice($siblings, 0, 3);

$projectUrl      = site_start_project_url($service['slug']);
$projectCtaLabel = ['fixed' => 'Pesan paket ini', 'starting_from' => 'Minta penawaran'][$ptype] ?? 'Diskusikan proyek';
$waMessage = 'Halo BTMD, saya tertarik dengan paket "' . $service['name'] . '" (' . $pkgCode . '). Bisa dibantu langkah selanjutnya?';

// Alur pesanan — label status sama persis dengan yang klien lihat di dashboard.
$steps = [
    ['Brief & konsultasi', 'Anda', null, 'Anda mengisi brief dan menjelaskan kebutuhan. Kami menghubungi Anda dalam target ≤24 jam untuk klarifikasi dan penawaran tertulis.'],
    ['Pembayaran', 'Anda → finance', ['pending'], 'Pembayaran penuh di awal sesuai penawaran, lalu dikonfirmasi tim finance sebelum pengerjaan dimulai.'],
    ['Pengerjaan', 'Tim kami', ['confirmed', 'in_progress'], ($days ? "±{$days} hari kerja. " : '') . 'Status pesanan bisa Anda pantau di dashboard; update progres dikirim lewat WhatsApp.'],
    ['Presentasi & revisi', 'Bersama', ['client_review', 'revision'], 'Hasil dikirim ke dashboard Anda untuk disetujui atau diminta revisi, sesuai jumlah revisi paket. Perubahan di luar brief dihitung sebagai lingkup tambahan.'],
    ['Serah terima', 'Tim kami', ['completed'], 'Setelah hasil disetujui, file final diserahkan dalam format yang disepakati di penawaran.'],
];

// FAQ umum + FAQ spesifik per kategori layanan
$faqGeneral = [
  ['Berapa lama proses pengerjaan?', 'Estimasi waktu pengerjaan sudah tercantum di halaman ini. Waktu aktual dapat dipengaruhi kecepatan brief, jumlah revisi, dan kompleksitas proyek. Kami akan menginformasikan jika ada perubahan timeline.'],
  ['Berapa kali saya bisa revisi?', 'Jumlah revisi mengikuti paket yang dipilih. Rincian final dikonfirmasi sebelum pengerjaan. Revisi mencakup penyesuaian pada konsep yang disetujui, bukan perubahan arah atau penambahan lingkup baru.'],
  ['Bagaimana cara melakukan pembayaran?', 'Setelah lingkup dan harga disepakati, Anda menerima penawaran berisi instruksi pembayaran. Pembayaran penuh di awal sesuai penawaran, lalu dikonfirmasi tim kami sebelum pengerjaan dimulai.'],
  ['Apakah saya mendapat file source-nya?', 'File source diberikan jika termasuk dalam paket yang dipilih. Format final dan source mengikuti rincian paket; jika belum tercantum, tim akan mengonfirmasi sebelum pengerjaan.'],
  ['Bagaimana jika hasil belum sesuai brief?', 'Kami memberikan garansi kesesuaian brief. Jika hasil belum sesuai brief yang disetujui, kami revisi sesuai ketentuan paket. Perubahan di luar brief dihitung sebagai lingkup tambahan.'],
];

$faqByCategory = [
  'branding' => [
    ['Apakah logo yang dibuat 100% unik?', 'Ya, setiap logo dibuat dari nol berdasarkan brief dan karakter bisnis Anda — bukan menggunakan template atau aset yang sudah ada. Anda mendapat hak penuh atas desain yang dihasilkan.'],
    ['Format file apa saja yang saya terima?', 'Anda akan mendapatkan: PNG (transparan & putih), SVG (vector scalable), PDF, dan file source AI/EPS. Untuk paket Full Brand System, termasuk juga file presentasi brand guideline.'],
  ],
  'uiux' => [
    ['Tools apa yang digunakan untuk desain UI?', 'Kami menggunakan Figma sebagai tools utama. Semua file Figma akan diserahkan sehingga tim developer Anda bisa langsung menggunakannya untuk implementasi.'],
    ['Apakah sudah termasuk desain responsif mobile?', 'Untuk paket Landing Page, termasuk 1 breakpoint mobile. Untuk paket Mobile App UI, otomatis sudah mobile-first. Paket lain bisa ditambahkan dengan biaya tambahan.'],
  ],
  'socmed' => [
    ['Template diedit di mana?', 'Template diserahkan dalam format Canva (link template) dan/atau Figma. Anda bisa mengedit sendiri kapan saja untuk konten baru tanpa biaya tambahan.'],
    ['Apakah termasuk copywriting?', 'Paket ini mencakup template visual saja. Penulisan caption atau copywriting dapat ditambahkan sebagai layanan terpisah.'],
  ],
  'motion' => [
    ['Format video apa yang diserahkan?', 'File diserahkan dalam format MP4 (H.264) untuk upload sosmed/website, dan GIF untuk keperluan tertentu. File source After Effects juga disertakan pada paket tertentu.'],
    ['Apakah bisa menambah durasi video?', 'Ya, penambahan durasi dapat dilakukan dengan biaya tambahan yang dihitung per 15 detik. Hubungi kami untuk penawaran khusus.'],
  ],
  'print' => [
    ['Apakah file siap cetak?', 'Ya, semua file desain print diserahkan dalam format PDF siap cetak dengan spesifikasi CMYK, bleed 3mm, dan resolusi 300 dpi sesuai standar percetakan.'],
    ['Apakah termasuk biaya cetak?', 'Tidak. Layanan ini hanya mencakup desain digital. Namun kami bisa merekomendasikan vendor cetak terpercaya jika Anda membutuhkan.'],
  ],
  'webdev' => [
    ['Teknologi apa yang digunakan?', 'Front end memakai HTML, CSS, dan JavaScript modern (atau framework seperti React/Vue bila dibutuhkan). Back end menyesuaikan kebutuhan, umumnya PHP/Laravel atau Node.js dengan database MySQL/PostgreSQL. Pilihan final kami diskusikan di awal proyek.'],
    ['Apakah termasuk hosting dan domain?', 'Belum. Biaya hosting dan domain ditanggung klien, tetapi kami bantu rekomendasi dan proses deploy hingga website online.'],
    ['Apakah saya menerima source code?', 'Ya. Seluruh source code diserahkan setelah pelunasan, beserta panduan instalasi agar tim Anda bisa melanjutkan pengembangan.'],
  ],
];
$faqs = array_merge($faqGeneral, $faqByCategory[$catSlug] ?? []);

$seo = [
    'title'       => $service['name'] . ' — Paket ' . $service['category_name'],
    'description' => $service['short_desc'] . '. ' . ($profile['audience'] ? 'Untuk ' . $profile['audience'] . '. ' : '') . ($days ? "±{$days} hari kerja." : ''),
    'canonical'   => APP_URL . '/services/' . $service['slug'],
    'jsonLd'      => [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service['name'],
            'description' => $service['description'] ?: $service['short_desc'],
            'category' => $service['category_name'],
            'provider' => ['@type' => 'Organization', 'name' => site_setting('site_name', APP_NAME), 'url' => APP_URL . '/'],
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IDR', 'price' => $ptype === 'custom' ? null : (float) $service['price'], 'url' => APP_URL . '/services/' . $service['slug']],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => APP_URL . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Layanan', 'item' => APP_URL . '/services'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $service['name']],
            ],
        ],
    ],
];

$chapters = ['isi' => 'Isi paket', 'lingkup' => 'Batas lingkup', 'kesiapan' => 'Cek kesiapan', 'alur' => 'Alur'];
if (count($compare) > 1) $chapters['banding'] = 'Bandingkan';
$chapters['faq'] = 'FAQ';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
.wrap{max-width:var(--container);margin:0 auto;padding:0 var(--gap)}
.mono{font-family:var(--fm);font-size:.68rem;font-weight:500;letter-spacing:.06em;text-transform:uppercase}

/* ── HERO: kepala dokumen ─────────────────────────────────── */
.sd-hero{position:relative;background:var(--ink);color:#fff;overflow:hidden}
.sd-hero::before{content:'';position:absolute;inset:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.07) 0 1px,transparent 1px 25%);background-size:min(var(--container),100%) 100%;background-position:center;pointer-events:none}
.sd-code{position:absolute;right:-.04em;bottom:-.2em;font-family:var(--fh);font-weight:700;font-size:clamp(9rem,26vw,24rem);line-height:.8;letter-spacing:-.05em;color:transparent;-webkit-text-stroke:1px rgba(157,245,180,.16);pointer-events:none;user-select:none}
.sd-hero .wrap{position:relative;z-index:1;padding-top:2.5rem}
.sd-meta{display:grid;grid-template-columns:repeat(4,1fr);padding-bottom:1.1rem;border-bottom:1px solid rgba(255,255,255,.14);color:#8FA396}
.sd-meta > *{padding-left:1rem}
.sd-meta > :first-child{padding-left:0;color:#fff}
.sd-meta a{color:#8FA396;transition:color .2s}
.sd-meta a:hover{color:var(--accent)}
.sd-meta .live{display:inline-flex;align-items:center;gap:.5rem;color:var(--accent)}
.sd-meta .live::before{content:'';width:7px;height:7px;border-radius:50%;background:var(--accent)}
.sd-hero h1{padding:clamp(2.75rem,8vh,5rem) 0 1.25rem;max-width:13ch;font-weight:600;font-size:clamp(2.6rem,6.6vw,6.2rem);line-height:.96;letter-spacing:-.03em}
.sd-lede{max-width:52ch;padding-bottom:clamp(2.5rem,6vh,4rem);color:#C7D4CB;font-size:1.05rem;line-height:1.75}
.sd-facts{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid rgba(255,255,255,.14)}
.sd-facts > *{padding:1.5rem 1rem 2.5rem;border-left:1px solid rgba(255,255,255,.14)}
.sd-facts > :first-child{padding-left:0;border-left:0}
.sd-facts dt{color:#8FA396;margin-bottom:.55rem}
.sd-facts dd{font-family:var(--fh);font-weight:600;font-size:1.25rem;line-height:1.2}
.sd-facts .price dd{font-size:clamp(1.6rem,2.6vw,2.2rem);letter-spacing:-.02em;color:var(--accent)}
.sd-facts dd small{display:block;margin-top:.4rem;font-family:var(--fb);font-weight:400;font-size:.8rem;line-height:1.5;color:#A9B8AE}
.sd-cta{display:flex;flex-direction:column;align-items:flex-start;gap:.6rem;justify-content:center}

/* ── BAR MENEMPEL: bab + harga + CTA ──────────────────────── */
.sd-bar{position:sticky;top:var(--nav-h);z-index:90;background:rgba(244,242,234,.93);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.sd-bar .wrap{display:flex;align-items:center;gap:1.5rem}
.sd-bar ol{display:flex;list-style:none;overflow-x:auto;scrollbar-width:none;flex:1}
.sd-bar nav{flex:1;min-width:0}
.sd-bar ol::-webkit-scrollbar{display:none}
.sd-bar ol a{display:flex;gap:.45rem;align-items:baseline;padding:1rem .9rem;white-space:nowrap;font-size:.84rem;font-weight:500;color:var(--muted);border-bottom:2px solid transparent;transition:color .2s,border-color .2s}
.sd-bar li:first-child a{padding-left:0}
.sd-bar ol a i{font-style:normal;font-family:var(--fm);font-size:.6rem}
.sd-bar ol a:hover,.sd-bar ol a[aria-current="true"]{color:var(--ink);border-bottom-color:var(--ink)}
.sd-bar-buy{display:flex;align-items:center;gap:1rem;flex-shrink:0;opacity:0;transform:translateY(4px);pointer-events:none;transition:opacity .25s,transform .25s}
.sd-bar.is-stuck .sd-bar-buy{opacity:1;transform:none;pointer-events:auto}
.sd-bar-buy b{font-family:var(--fh);font-weight:600;font-size:1.05rem}
.sd-bar-buy span{display:block;color:var(--muted);font-size:.6rem}

/* ── BAB ──────────────────────────────────────────────────── */
.ch{padding:5rem 0 0;scroll-margin-top:calc(var(--nav-h) + 3.5rem)}
.ch-head{display:grid;grid-template-columns:4.5rem minmax(0,1fr) minmax(0,1fr);gap:1.5rem;align-items:end;padding-bottom:1.5rem;border-bottom:1.5px solid var(--ink)}
.ch-num{font-family:var(--fh);font-weight:600;font-size:2.4rem;line-height:1;color:transparent;-webkit-text-stroke:1px var(--ink)}
.ch-head h2{font-weight:600;font-size:clamp(1.6rem,3vw,2.4rem);line-height:1.05;letter-spacing:-.02em}
.ch-head p{font-size:.9rem;color:var(--muted);line-height:1.65;max-width:46ch}
.ch-body{padding-left:6rem}

/* 01 Isi paket: daftar deliverable bernomor besar */
.deliv{list-style:none;counter-reset:d}
.deliv li{counter-increment:d;display:grid;grid-template-columns:4.5rem minmax(0,1fr);gap:1.5rem;align-items:baseline;padding:1.3rem 0;border-bottom:1px solid var(--line);margin-left:-6rem}
.deliv li::before{content:'<?= $pkgCode ?>.' counter(d);font-family:var(--fm);font-size:.7rem;color:var(--muted)}
.deliv li span{font-family:var(--fh);font-weight:600;font-size:clamp(1.15rem,2vw,1.6rem);line-height:1.25;letter-spacing:-.01em}

/* 02 Batas lingkup: termasuk vs tidak, berdampingan */
.scope{display:grid;grid-template-columns:1fr 1fr;margin-left:-6rem;border-bottom:1px solid var(--line)}
.scope section{padding:1.75rem 2rem 2rem 0}
.scope section + section{padding-left:2rem;border-left:1px solid var(--line);background:linear-gradient(90deg,var(--cream-2),transparent 85%)}
.scope h3{margin-bottom:1.1rem;color:var(--muted)}
.scope ul{list-style:none;display:grid;gap:.8rem}
.scope li{position:relative;padding-left:1.5rem;font-size:.95rem;line-height:1.55}
.scope li::before{content:'✓';position:absolute;left:0;color:var(--green);font-weight:700}
.scope .no li{color:var(--muted)}
.scope .no li::before{content:'×';color:#B91C1C}
.note{display:flex;gap:.9rem;align-items:flex-start;margin:1.5rem 0 0 -6rem;padding:1rem 1.25rem;border:1px dashed var(--ink);border-radius:var(--radius-sm);font-size:.88rem;line-height:1.6}
.note b{flex-shrink:0}

/* 03 Kesiapan: checklist interaktif */
.ready{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:3rem;margin-left:-6rem;padding-top:1.75rem}
.ready h3{margin-bottom:1rem;color:var(--muted)}
.ready ul{list-style:none;display:grid;gap:.85rem}
.ready .fit li{position:relative;padding-left:1.5rem;font-size:.92rem;line-height:1.6}
.ready .fit li::before{content:'→';position:absolute;left:0;color:var(--green)}
.check label{display:grid;grid-template-columns:1.6rem 1fr;gap:.75rem;align-items:start;padding:.9rem 1rem;border:1px solid var(--line);border-radius:var(--radius-sm);background:var(--white);cursor:pointer;font-size:.92rem;line-height:1.55;transition:border-color .15s,background .15s}
.check label:hover{border-color:var(--ink)}
.check input{appearance:none;width:1.35rem;height:1.35rem;margin-top:.1rem;border:1.5px solid var(--ink);border-radius:5px;display:grid;place-items:center;cursor:pointer;transition:background .15s}
.check input::after{content:'✓';font-size:.85rem;font-weight:700;color:var(--ink);transform:scale(0);transition:transform .15s cubic-bezier(.2,.8,.2,1)}
.check input:checked{background:var(--accent);border-color:var(--ink)}
.check input:checked::after{transform:scale(1)}
.check label:has(input:checked){background:#F1FCF4;border-color:var(--green)}
.meter{margin-top:1.1rem;display:grid;gap:.6rem}
.meter-track{height:6px;border-radius:99px;background:var(--cream);overflow:hidden}
.meter-fill{height:100%;width:0;background:var(--green);border-radius:inherit;transition:width .35s cubic-bezier(.2,.8,.2,1)}
.meter p{font-size:.88rem;color:var(--muted)}
.meter p a{font-weight:600;color:var(--ink);text-decoration:underline;text-underline-offset:3px}

/* 04 Alur: garis waktu dengan status dashboard */
.flow{list-style:none;display:grid;grid-template-columns:repeat(5,1fr);margin-left:-6rem;position:relative}
.flow::before{content:'';position:absolute;left:0;right:0;top:2.1rem;height:1px;background:var(--line)}
.flow li{position:relative;padding:1.75rem 1.25rem 0 0}
.flow-dot{position:relative;z-index:1;display:grid;place-items:center;width:.75rem;height:.75rem;border-radius:50%;background:var(--paper);border:1.5px solid var(--ink);margin-bottom:1.25rem}
.flow li:nth-child(3) .flow-dot{background:var(--accent)}
.flow .who{color:var(--green)}
.flow b{display:block;margin:.45rem 0 .5rem;font-family:var(--fh);font-weight:600;font-size:1.1rem}
.flow p{font-size:.84rem;color:var(--muted);line-height:1.6}
.flow .status{display:inline-flex;flex-wrap:wrap;gap:.3rem;margin-top:.8rem}
.flow .status span{padding:.2rem .5rem;border-radius:5px;border:1px solid var(--line);background:var(--white);font-family:var(--fm);font-size:.58rem;letter-spacing:.04em;text-transform:uppercase;color:var(--ink)}
.flow-foot{margin:1.75rem 0 0 -6rem;font-size:.84rem;color:var(--muted)}

/* 05 Bandingkan */
.cmp-wrap{margin-left:-6rem;overflow-x:auto}
.cmp{width:100%;min-width:640px;border-collapse:collapse}
.cmp th,.cmp td{text-align:left;vertical-align:top;padding:1.1rem 1.25rem 1.1rem 0;border-bottom:1px solid var(--line);font-size:.88rem;line-height:1.55}
.cmp thead th{padding-top:1.5rem}
.cmp tbody th{width:9rem;color:var(--muted)}
.cmp .pkg-h{font-family:var(--fh);font-weight:600;font-size:1.15rem;letter-spacing:-.01em}
.cmp .pkg-h a{text-decoration:underline;text-decoration-color:var(--line);text-underline-offset:4px}
.cmp .pkg-h a:hover{text-decoration-color:var(--ink)}
.cmp .is-current{background:rgba(157,245,180,.18)}
.cmp .is-current:first-of-type{border-radius:0}
.cmp .here{display:block;margin-top:.35rem;color:var(--green)}
.cmp ul{list-style:none;display:grid;gap:.35rem}
.cmp ul li::before{content:'✓ ';color:var(--green);font-weight:700}
.cmp td,.cmp thead th:not(:first-child){padding-left:1.25rem}

/* 06 FAQ */
.faq{margin-left:-6rem}
.faq details{border-bottom:1px solid var(--line)}
.faq summary{list-style:none;display:grid;grid-template-columns:4.5rem minmax(0,1fr) 2.5rem;gap:1.5rem;align-items:center;padding:1.3rem 0;cursor:pointer;font-family:var(--fh);font-weight:600;font-size:1.08rem;line-height:1.35}
.faq summary::-webkit-details-marker{display:none}
.faq summary i{font-style:normal;font-family:var(--fm);font-size:.68rem;font-weight:500;color:var(--muted)}
.faq summary::after{content:'+';display:grid;place-items:center;width:2.5rem;height:2.5rem;border:1px solid var(--line);border-radius:50%;font-family:var(--fb);font-weight:400;transition:transform .3s cubic-bezier(.2,.8,.2,1),background .2s,color .2s}
.faq details[open] summary::after{transform:rotate(45deg);background:var(--ink);color:#fff;border-color:var(--ink)}
.faq details p{padding:0 4rem 1.5rem 6rem;font-size:.92rem;color:var(--muted);line-height:1.75;max-width:80ch}

/* ── PENUTUP ──────────────────────────────────────────────── */
.sd-close{margin-top:6rem;background:var(--ink);color:#fff}
.sd-close .wrap{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:3rem;align-items:end;padding-top:4.5rem;padding-bottom:4.5rem}
.sd-close h2{font-weight:600;font-size:clamp(2rem,4.4vw,3.6rem);line-height:1;letter-spacing:-.025em}
.sd-close h2 em{font-style:normal;color:var(--accent)}
.sd-close p{color:#A9B8AE;font-size:.92rem;line-height:1.7;margin-bottom:1.25rem}
.sd-close .acts{display:flex;gap:.6rem;flex-wrap:wrap}
.sd-close .back{display:inline-block;margin-top:1.5rem;color:#8FA396}
.sd-close .back:hover{color:var(--accent)}

/* ── RESPONSIF ────────────────────────────────────────────── */
@media(max-width:1000px){
  .ch-body{padding-left:0}
  .deliv li,.scope,.note,.ready,.flow,.flow-foot,.cmp-wrap,.faq{margin-left:0}
  .flow{grid-template-columns:1fr;gap:0}
  .flow::before{left:.37rem;right:auto;top:0;bottom:0;width:1px;height:auto}
  .flow li{display:grid;grid-template-columns:2rem 1fr;padding:0 0 1.75rem}
  .flow-dot{margin:.3rem 0 0}
  .sd-bar-buy{display:none}
}
@media(max-width:760px){
  .sd-meta,.sd-facts{grid-template-columns:1fr 1fr}
  .sd-meta{row-gap:.5rem}
  .sd-meta > :nth-child(3){padding-left:0}
  .sd-facts > :nth-child(3){padding-left:0;border-left:0}
  .sd-facts > *{padding-bottom:1.5rem}
  .sd-cta{grid-column:1/-1;flex-direction:row;flex-wrap:wrap;justify-content:flex-start;padding:0 0 2.25rem!important;border-left:0!important}
  .ch-head{grid-template-columns:3rem minmax(0,1fr)}
  .ch-head p{grid-column:2}
  .ch-num{font-size:1.8rem}
  .deliv li{grid-template-columns:3rem minmax(0,1fr)}
  .scope,.ready{grid-template-columns:1fr}
  .scope section + section{padding-left:0;border-left:0;border-top:1px solid var(--line);background:none}
  .ready{gap:2rem}
  .faq summary{grid-template-columns:2.5rem minmax(0,1fr) 2.5rem;gap:1rem}
  .faq details p{padding:0 0 1.5rem 3.5rem}
  .sd-close .wrap{grid-template-columns:1fr;gap:1.5rem}
}
@media(max-width:520px){
  .ch-head,.deliv li{grid-template-columns:minmax(0,1fr)}
  .ch-num{display:none}
  .ch-head p{grid-column:1}
  .deliv li::before{display:none}
  .faq summary{grid-template-columns:minmax(0,1fr) 2.5rem}
  .faq summary i{display:none}
  .faq details p{padding-left:0}
}
</style>
</head>
<body>

<?php $activeNav = 'services'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- KEPALA DOKUMEN -->
<header class="sd-hero" id="main">
  <span class="sd-code" aria-hidden="true"><?= $pkgCode ?></span>
  <div class="wrap">
    <nav class="sd-meta mono" aria-label="Breadcrumb">
      <span>Paket <?= $pkgCode ?></span>
      <a href="<?= APP_URL ?>/services#<?= e($catSlug) ?>">← <?= e($service['category_name']) ?></a>
      <span>Lingkup tertulis</span>
      <span class="live">Konsultasi gratis</span>
    </nav>
    <h1><?= e($service['name']) ?></h1>
    <p class="sd-lede"><?= e($service['description'] ?: $service['short_desc']) ?></p>
    <dl class="sd-facts">
      <div class="price">
        <dt class="mono"><?= $introPricing ? 'Harga perkenalan' : 'Harga' ?></dt>
        <dd><?= $priceText ?><small><?= e($priceNote) ?></small></dd>
      </div>
      <div>
        <dt class="mono">Waktu</dt>
        <dd><?= $days ? "±{$days} hari kerja" : 'Sesuai brief' ?><small>Dihitung setelah pembayaran dikonfirmasi</small></dd>
      </div>
      <div>
        <dt class="mono">Untuk</dt>
        <dd><?= e(ucfirst($profile['audience'] ?: 'Sesuai kebutuhan')) ?><small><?= count($included) ?> item termasuk · <?= count($profile['excludes']) ?> batas lingkup</small></dd>
      </div>
      <div class="sd-cta">
        <a href="<?= e($projectUrl) ?>" class="btn btn-accent" data-cta="service-detail-start-project"><?= e($projectCtaLabel) ?> →</a>
        <a href="<?= e(site_wa_url($waMessage)) ?>" class="btn btn-ghost-light btn-sm" target="_blank" rel="noopener" data-cta="service-detail-order-wa">Chat WhatsApp ↗</a>
      </div>
    </dl>
  </div>
</header>

<!-- BAR: bab + harga -->
<div class="sd-bar" id="sd-bar">
  <div class="wrap">
    <nav aria-label="Bab paket">
      <ol>
        <?php $n = 0; foreach ($chapters as $id => $label): $n++; ?>
          <li><a href="#<?= $id ?>"><i><?= sprintf('%02d', $n) ?></i><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </nav>
    <div class="sd-bar-buy" aria-hidden="true">
      <div><b><?= $priceText ?></b><span class="mono"><?= e($service['name']) ?></span></div>
      <a href="<?= e($projectUrl) ?>" class="btn btn-primary btn-sm" tabindex="-1" data-cta="service-detail-bar"><?= e($projectCtaLabel) ?> →</a>
    </div>
  </div>
</div>

<main class="wrap">
  <?php $chNum = fn(string $id) => sprintf('%02d', array_search($id, array_keys($chapters), true) + 1); ?>

  <!-- 01 ISI PAKET -->
  <section class="ch" id="isi" aria-labelledby="h-isi">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('isi') ?></span>
      <h2 id="h-isi">Isi paket</h2>
      <p>Yang Anda terima dari paket ini, bernomor supaya mudah dirujuk saat diskusi dan revisi.</p>
    </header>
    <div class="ch-body">
      <ol class="deliv">
        <?php foreach ($included as $item): ?><li><span><?= e($item) ?></span></li><?php endforeach; ?>
      </ol>
    </div>
  </section>

  <!-- 02 BATAS LINGKUP -->
  <section class="ch" id="lingkup" aria-labelledby="h-lingkup">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('lingkup') ?></span>
      <h2 id="h-lingkup">Batas lingkup</h2>
      <p>Garis yang jelas di awal mencegah tagihan kejutan di akhir. Yang di kolom kanan bisa ditambahkan — dengan penawaran terpisah.</p>
    </header>
    <div class="ch-body">
      <div class="scope">
        <section><h3 class="mono">Termasuk</h3><ul><?php foreach ($included as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
        <section class="no"><h3 class="mono">Tidak termasuk</h3><ul><?php foreach ($profile['excludes'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></section>
      </div>
      <?php if ($profile['fit_note']): ?><p class="note"><b class="mono">Catatan</b><span><?= e($profile['fit_note']) ?></span></p><?php endif; ?>
    </div>
  </section>

  <!-- 03 CEK KESIAPAN -->
  <section class="ch" id="kesiapan" aria-labelledby="h-kesiapan">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('kesiapan') ?></span>
      <h2 id="h-kesiapan">Cek kesiapan</h2>
      <p>Centang yang sudah Anda punya. Semakin lengkap, semakin cepat penawaran dan pengerjaan berjalan.</p>
    </header>
    <div class="ch-body">
      <div class="ready">
        <div class="fit">
          <h3 class="mono">Paket ini cocok jika</h3>
          <ul><?php foreach ($profile['ideal_for'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
        </div>
        <div class="check">
          <h3 class="mono" id="check-title">Yang perlu Anda siapkan</h3>
          <ul aria-labelledby="check-title">
            <?php foreach ($profile['requirements'] as $i => $x): ?>
              <li><label><input type="checkbox" name="siap[]" value="<?= $i ?>"><span><?= e($x) ?></span></label></li>
            <?php endforeach; ?>
          </ul>
          <div class="meter" id="meter" hidden>
            <div class="meter-track" aria-hidden="true"><div class="meter-fill" id="meter-fill"></div></div>
            <p id="meter-text" aria-live="polite"></p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 04 ALUR -->
  <section class="ch" id="alur" aria-labelledby="h-alur">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('alur') ?></span>
      <h2 id="h-alur">Alur dari brief sampai serah terima</h2>
      <p>Label status di tiap langkah sama dengan yang tampil di dashboard klien, jadi Anda selalu tahu pesanan sedang di tahap mana.</p>
    </header>
    <div class="ch-body">
      <ol class="flow">
        <?php foreach ($steps as $i => [$name, $who, $statuses, $desc]): ?>
          <li>
            <span class="flow-dot" aria-hidden="true"></span>
            <div>
              <span class="mono who"><?= sprintf('%02d', $i + 1) ?> · <?= e($who) ?></span>
              <b><?= e($name) ?></b>
              <p><?= e($desc) ?></p>
              <?php if ($statuses): ?>
                <span class="status" aria-label="Status di dashboard"><?php foreach ($statuses as $st): ?><span><?= e(ORDER_STATUS_LABELS[$st]) ?></span><?php endforeach; ?></span>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <?php if (isset($chapters['banding'])): ?>
  <!-- 05 BANDINGKAN -->
  <section class="ch" id="banding" aria-labelledby="h-banding">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('banding') ?></span>
      <h2 id="h-banding">Bandingkan di <?= e($service['category_name']) ?></h2>
      <p>Paket lain di kategori yang sama, berdampingan — supaya Anda memilih berdasarkan lingkup, bukan hanya harga.</p>
    </header>
    <div class="ch-body">
      <div class="cmp-wrap" tabindex="0" role="region" aria-label="Tabel perbandingan paket">
        <table class="cmp">
          <thead>
            <tr>
              <th scope="col"><span class="sr-only">Aspek</span></th>
              <?php foreach ($compare as $c): $cur = (int) $c['id'] === (int) $service['id']; ?>
                <th scope="col" class="pkg-h<?= $cur ? ' is-current' : '' ?>">
                  <?php if ($cur): ?><?= e($c['name']) ?><span class="mono here">Sedang dilihat</span>
                  <?php else: ?><a href="<?= APP_URL ?>/services/<?= e($c['slug']) ?>"><?= e($c['name']) ?></a><?php endif; ?>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $rows = [
                'Harga'     => fn($c) => e(($c['price_type'] === 'starting_from' ? 'Mulai ' : '') . ($c['price_type'] === 'custom' ? 'Custom' : formatRupiah((float) $c['price']))),
                'Waktu'     => fn($c) => $c['delivery_days'] ? '±' . (int) $c['delivery_days'] . ' hari kerja' : 'Sesuai brief',
                'Untuk'     => fn($c) => e(site_service_profile($c)['audience'] ?: '—'),
                'Termasuk'  => fn($c) => '<ul>' . implode('', array_map(fn($f) => '<li>' . e($f) . '</li>', site_service_features($c))) . '</ul>',
            ];
            foreach ($rows as $label => $cell): ?>
              <tr>
                <th scope="row" class="mono"><?= $label ?></th>
                <?php foreach ($compare as $c): ?><td class="<?= (int) $c['id'] === (int) $service['id'] ? 'is-current' : '' ?>"><?= $cell($c) ?></td><?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- FAQ -->
  <section class="ch" id="faq" aria-labelledby="h-faq">
    <header class="ch-head reveal">
      <span class="ch-num" aria-hidden="true"><?= $chNum('faq') ?></span>
      <h2 id="h-faq">Pertanyaan tentang paket ini</h2>
      <p>Belum terjawab? Tanyakan langsung — kami balas dengan jawaban tertulis.</p>
    </header>
    <div class="ch-body">
      <div class="faq">
        <?php foreach ($faqs as $i => [$q, $a]): ?>
          <details<?= $i === 0 ? ' open' : '' ?>>
            <summary><i>Q<?= sprintf('%02d', $i + 1) ?></i><?= e($q) ?></summary>
            <p><?= e($a) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>

<!-- PENUTUP -->
<section class="sd-close" aria-labelledby="close-title">
  <div class="wrap">
    <div>
      <div class="mono" style="color:var(--accent);margin-bottom:1rem">// Paket <?= $pkgCode ?> · <?= e($service['name']) ?></div>
      <h2 id="close-title">Lingkupnya sudah jelas. <em>Tinggal brief Anda.</em></h2>
    </div>
    <div>
      <p>Kirim brief, kami balas dengan penawaran tertulis — target ≤24 jam, tanpa komitmen.</p>
      <div class="acts">
        <a href="<?= e($projectUrl) ?>" class="btn btn-accent" data-cta="service-detail-close-start"><?= e($projectCtaLabel) ?> →</a>
        <a href="<?= e(site_wa_url($waMessage)) ?>" class="btn btn-ghost-light" target="_blank" rel="noopener" data-cta="service-detail-close-wa">Chat WhatsApp ↗</a>
      </div>
      <a href="<?= APP_URL ?>/services#paket-<?= e($service['slug']) ?>" class="back mono">← Kembali ke katalog</a>
    </div>
  </div>
</section>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>

<script>
(() => {
  // ── Cek kesiapan: hitung centang, simpan di perangkat ini ─
  const key = 'btmd-siap-<?= e($service['slug']) ?>';
  const boxes = [...document.querySelectorAll('.check input[type=checkbox]')];
  const meter = document.getElementById('meter');
  const fill = document.getElementById('meter-fill');
  const text = document.getElementById('meter-text');
  const projectUrl = <?= json_encode($projectUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;

  function update() {
    const done = boxes.filter((b) => b.checked).length;
    fill.style.width = (boxes.length ? (done / boxes.length) * 100 : 0) + '%';
    text.innerHTML = done === boxes.length
      ? `<strong>Anda siap.</strong> <a href="${projectUrl}" data-cta="service-detail-ready">Kirim brief sekarang →</a>`
      : done === 0
        ? 'Belum ada yang dicentang — tidak apa-apa, kekurangannya bisa dibahas saat konsultasi.'
        : `${done} dari ${boxes.length} siap. Sisanya bisa dilengkapi sambil konsultasi.`;
    try { localStorage.setItem(key, JSON.stringify(boxes.map((b) => b.checked))); } catch {}
  }
  if (boxes.length) {
    try { JSON.parse(localStorage.getItem(key) || '[]').forEach((v, i) => { if (boxes[i]) boxes[i].checked = !!v; }); } catch {}
    meter.hidden = false;
    boxes.forEach((b) => b.addEventListener('change', update));
    update();
  }

  // ── Bar menempel: tampilkan harga & CTA setelah hero lewat ─
  const bar = document.getElementById('sd-bar');
  const hero = document.querySelector('.sd-hero');
  const buy = bar.querySelector('.sd-bar-buy');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => {
      const stuck = !en.isIntersecting;
      bar.classList.toggle('is-stuck', stuck);
      buy.setAttribute('aria-hidden', String(!stuck));
      buy.querySelector('a').tabIndex = stuck ? 0 : -1;
    }, { rootMargin: '-120px 0px 0px 0px' }).observe(hero);

    // Tandai bab yang sedang dibaca
    const links = new Map([...bar.querySelectorAll('ol a')].map((a) => [a.hash.slice(1), a]));
    const io = new IntersectionObserver((entries) => entries.forEach((en) => {
      if (!en.isIntersecting) return;
      links.forEach((a) => a.removeAttribute('aria-current'));
      const a = links.get(en.target.id);
      if (a) {
        a.setAttribute('aria-current', 'true');
        const ol = a.closest('ol');
        ol.scrollTo({ left: a.parentElement.offsetLeft - ol.offsetLeft - 16, behavior: 'smooth' });
      }
    }), { rootMargin: '-35% 0px -60% 0px' });
    document.querySelectorAll('.ch').forEach((s) => io.observe(s));
  }
})();
</script>

<?php
$mobileCtaLabel = $projectCtaLabel;
$mobileCtaUrl   = $projectUrl;
require VIEW_PATH . '/partials/mobile-cta.php';
?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
