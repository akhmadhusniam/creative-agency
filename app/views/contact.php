<?php
$isProjectIntent = $isProjectIntent ?? false;
$requestedService = $requestedService ?? null;
$isSent = $isSent ?? false;
$isSentProject = $isSentProject ?? false;
$isProjectContext = $isProjectIntent || $requestedService;
$hideFooterCta = true;
$hideMobileCta = true;
$sEmail = site_setting('site_email');
$sPhone = site_setting('site_phone');
$sAddr  = site_setting('site_address');
$sHours = site_setting('site_hours_office');
$sWaHrs = site_setting('site_hours_wa');
$sMeet  = site_setting('site_meeting_url');

$seo = [
    'title'       => $isSent ? ($isSentProject ? 'Brief Terkirim' : 'Pesan Terkirim') : ($isProjectContext ? 'Mulai Proyek' : 'Kontak'),
    'description' => 'Hubungi BTMD untuk konsultasi gratis soal branding, UI/UX, social media, motion, atau web development. Balasan kami targetkan ≤24 jam.',
    'canonical'   => APP_URL . '/contact',
    'noindex'     => $isSent,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
/* ── Kontak: kanal langsung di kiri, form "dokumen brief" bernomor di kanan ── */
.ct-hero{padding-bottom:3.5rem}
.ct-hero h1{font-size:clamp(2.6rem,7vw,6rem);line-height:.98;letter-spacing:-.025em;max-width:14ch;margin:0 0 2rem}
.ct-hero p{max-width:50ch}

.contact-layout{display:grid;grid-template-columns:.85fr 1.15fr;gap:4rem;align-items:start;max-width:var(--container);margin:0 auto;padding:5rem clamp(1rem,4vw,3rem)}

/* Kiri: kanal kontak */
.ct-side{position:sticky;top:calc(var(--nav-h) + 2rem);display:flex;flex-direction:column;gap:2rem}
.ct-mail{display:inline-block;font-family:var(--fh);font-weight:600;font-size:clamp(1.5rem,2.6vw,2.1rem);letter-spacing:-.015em;line-height:1.15;color:var(--ink);word-break:break-word;background:linear-gradient(var(--green),var(--green)) 0 100%/0 2px no-repeat;padding-bottom:4px;transition:background-size .45s cubic-bezier(.2,.8,.2,1)}
.ct-mail:hover{background-size:100% 2px}
.ct-list{border-top:1.5px solid var(--ink)}
.ct-list > div{display:grid;grid-template-columns:7.5rem 1fr;gap:1rem;padding:1.1rem 0;border-bottom:1px solid var(--line)}
.ct-list dt{font-family:var(--fm);font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);padding-top:.2rem}
.ct-list dd{font-size:.92rem;line-height:1.6;color:var(--ink)}
.ct-list dd span{display:block;font-size:.8rem;color:var(--muted)}
.ct-list a{color:var(--ink);text-decoration:underline;text-decoration-color:var(--cream);text-underline-offset:3px;transition:text-decoration-color .2s}
.ct-list a:hover{text-decoration-color:var(--green)}
.ct-promise{list-style:none;display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem}
.ct-promise li{padding:.9rem;border:1px solid var(--line);border-radius:10px;background:var(--white);font-size:.8rem;line-height:1.4;color:var(--muted)}
.ct-promise b{display:block;margin-bottom:.15rem;font-family:var(--fh);font-size:1.15rem;font-weight:700;color:var(--ink)}
.wa-card{display:flex;align-items:center;gap:1rem;padding:1.4rem 1.5rem;border-radius:14px;background:var(--ink);color:#fff;transition:transform .3s cubic-bezier(.2,.8,.2,1)}
.wa-card:hover{transform:translateY(-2px)}
.wa-title{font-family:var(--fh);font-weight:600;font-size:1.05rem}
.wa-sub{font-size:.8rem;color:#A9B8AE;margin-top:.1rem}
.wa-arrow{margin-left:auto;display:grid;place-items:center;width:40px;height:40px;flex-shrink:0;border-radius:10px;background:var(--accent);color:var(--ink);transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.wa-card:hover .wa-arrow{transform:rotate(-45deg)}

/* Ringkasan yang tersusun saat formulir diisi */
.ct-recap{margin:0 0 1.5rem;padding:1.1rem 1.25rem;border-radius:12px;background:var(--ink);color:#fff}
.ct-recap-k{font-family:var(--fm);font-size:.64rem;letter-spacing:.05em;text-transform:uppercase;color:var(--accent)}
.ct-recap p{margin:.5rem 0 .9rem;font-family:var(--fh);font-size:1.08rem;font-weight:500;line-height:1.5}
.ct-recap mark{background:none;color:var(--accent)}
.ct-recap mark.is-empty{color:#8FA396}
.ct-recap-bar{height:3px;border-radius:3px;background:rgba(255,255,255,.14);overflow:hidden}
.ct-recap-bar i{display:block;height:100%;background:var(--accent);transform:scaleX(0);transform-origin:0 50%;transition:transform .5s cubic-bezier(.2,.8,.2,1)}

/* Kanan: form sebagai dokumen */
.contact-form-card{background:var(--white);border:1px solid var(--line);border-radius:18px;overflow:hidden;scroll-margin-top:calc(var(--nav-h) + 1rem);box-shadow:0 30px 60px -30px rgba(12,59,43,.25)}
.ct-doc-bar{display:flex;justify-content:space-between;gap:1rem;padding:.85rem 2.25rem;background:var(--ink);color:#8FA396;font-family:var(--fm);font-size:.64rem;letter-spacing:.05em;text-transform:uppercase}
.ct-doc-bar b{color:var(--accent);font-weight:500}
.ct-doc{padding:2.25rem}
.cf-title{font-family:var(--fh);font-weight:700;font-size:clamp(1.6rem,2.6vw,2.1rem);letter-spacing:-.015em;line-height:1.1;margin-bottom:.5rem}
.cf-sub{font-size:.9rem;color:var(--muted);line-height:1.7;margin-bottom:2rem;max-width:52ch}
.ct-step{border:0;margin:0 0 2rem;padding:0;min-width:0}
.ct-step legend{display:flex;align-items:baseline;gap:.75rem;width:100%;padding:0 0 .9rem;margin-bottom:1.25rem;border-bottom:1px solid var(--line);font-family:var(--fh);font-weight:600;font-size:1.1rem;letter-spacing:-.005em;color:var(--ink)}
.ct-step legend span{font-family:var(--fm);font-size:.7rem;font-weight:500;color:var(--green)}
.ct-types{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
.ct-type{position:relative;display:block;cursor:pointer;margin:0}
.ct-type input{position:absolute;opacity:0;width:1px;height:1px;min-height:0}
.ct-type > span{display:block;height:100%;padding:.95rem 1rem;border:1.5px solid var(--line);border-radius:10px;background:var(--paper);transition:border-color .2s,background .2s,color .2s}
.ct-type b{display:block;font-family:var(--fh);font-weight:600;font-size:.98rem;color:var(--ink)}
.ct-type small{display:block;margin-top:.15rem;font-size:.78rem;color:var(--muted)}
.ct-type:hover > span{border-color:var(--ink)}
.ct-type input:checked + span{background:var(--ink);border-color:var(--ink)}
.ct-type input:checked + span b{color:#fff}
.ct-type input:checked + span small{color:var(--accent)}
.ct-type input:focus-visible + span{outline:3px solid var(--accent2);outline-offset:2px}

.quote-context{border:1px dashed var(--green);border-radius:10px;padding:1rem 1.15rem;margin-bottom:2rem;background:rgba(157,245,180,.12)}
.qc-kicker{font-family:var(--fm);font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;color:var(--green);margin-bottom:.25rem}
.qc-title{font-family:var(--fh);font-weight:700;font-size:1.1rem;color:var(--ink)}
.qc-meta{font-size:.82rem;color:var(--muted);margin-top:.15rem}
.qc-note{font-size:.78rem;color:var(--muted);line-height:1.6;margin-top:.5rem}
.brief-guide{margin-top:1rem;padding:.85rem 1rem;border-left:2px solid var(--green);background:var(--cream-2);border-radius:0 8px 8px 0}
.bg-kicker{font-family:var(--fm);font-size:.62rem;letter-spacing:.05em;text-transform:uppercase;color:var(--green);margin-bottom:.25rem}
.brief-guide p{font-size:.8rem;color:var(--muted);line-height:1.6;margin-bottom:.35rem}
.brief-guide a{font-family:var(--fm);font-size:.66rem;letter-spacing:.03em;text-transform:uppercase;color:var(--ink);text-decoration:underline;text-underline-offset:2px}

.form-row{display:grid;grid-template-columns:1fr 1fr;gap:0 1.5rem}
.form-group{margin-bottom:1.25rem}
.ct-doc label:not(.ct-type){display:block;font-family:var(--fm);font-size:.66rem;font-weight:500;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);margin-bottom:.15rem}
.ct-doc label .opt{text-transform:none;letter-spacing:0}
.ct-doc input:not([type=radio]),.ct-doc select{width:100%;min-height:46px;padding:.55rem 0;border:0;border-bottom:1.5px solid var(--cream);border-radius:0;background:transparent;font-family:var(--fb);font-size:1rem;color:var(--ink);outline:none;transition:border-color .2s}
.ct-doc textarea{width:100%;min-height:150px;margin-top:.4rem;padding:.9rem 1rem;border:1.5px solid var(--cream);border-radius:10px;background:var(--paper);font-family:var(--fb);font-size:.95rem;line-height:1.7;color:var(--ink);outline:none;resize:vertical;transition:border-color .2s}
.ct-doc input:not([type=radio]):focus,.ct-doc select:focus,.ct-doc textarea:focus{border-color:var(--ink)}
.ct-doc ::placeholder{color:#A4A99F}
.ct-doc .err{border-color:#B91C1C!important}
.ct-doc select{cursor:pointer;appearance:none;padding-right:1.5rem;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%230C3B2B' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right .2rem center}

.btn-submit{width:100%;display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.5rem .5rem .5rem 1.4rem;min-height:58px;border:0;border-radius:12px;background:var(--ink);color:#fff;font-family:var(--fh);font-size:1.05rem;font-weight:600;cursor:pointer;text-decoration:none;transition:background .2s}
.btn-submit::after{content:'→';display:grid;place-items:center;width:44px;height:44px;border-radius:9px;background:var(--accent);color:var(--ink);font-family:var(--fb);transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.btn-submit:hover{background:#114634}
.btn-submit:hover::after{transform:rotate(-45deg)}
.btn-submit:disabled{opacity:.8;cursor:wait}
.form-privacy{font-size:.75rem;color:var(--muted);margin-top:.9rem;line-height:1.6}

/* Konfirmasi terkirim */
.sent-state{padding:.25rem 0}
.sent-icon{width:56px;height:56px;border-radius:14px;background:var(--accent);display:grid;place-items:center;font-size:1.5rem;font-weight:800;color:var(--ink);margin-bottom:1.25rem}
.sent-title{font-family:var(--fh);font-weight:700;font-size:clamp(1.6rem,2.6vw,2.1rem);letter-spacing:-.015em;margin:0 0 .45rem}
.sent-lead{font-size:.92rem;color:var(--muted);line-height:1.75;max-width:50ch;margin:0 0 1.75rem}
.sent-summary{display:grid;grid-template-columns:repeat(3,1fr);border-top:1.5px solid var(--ink);border-bottom:1px solid var(--line);margin-bottom:1.75rem}
.sent-summary > div{padding:1rem 1rem 1rem 0}
.sent-summary > div + div{padding-left:1rem;border-left:1px solid var(--line)}
.sent-summary span{display:block;font-family:var(--fm);font-size:.62rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);margin-bottom:.25rem}
.sent-summary strong{display:block;font-size:.88rem;color:var(--ink);line-height:1.4}
.sent-steps{list-style:none;margin:0 0 1.75rem;padding:0;display:flex;flex-direction:column;gap:1rem}
.sent-steps li{display:flex;gap:.85rem;align-items:flex-start}
.sent-step-num{font-family:var(--fm);font-size:.7rem;color:var(--green);padding-top:.15rem;min-width:1.5rem}
.sent-step-num::before{content:'0'}
.sent-steps b{display:block;font-size:.9rem;color:var(--ink);margin-bottom:.1rem}
.sent-steps span{display:block;font-size:.8rem;color:var(--muted);line-height:1.55}
.sent-actions{display:flex;flex-direction:column;gap:.65rem}
.sent-secondary{font-family:var(--fm);font-size:.7rem;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);padding:.55rem 0;transition:color .15s}
.sent-secondary:hover{color:var(--ink)}
.sent-note{font-size:.78rem;color:var(--muted);margin-top:1rem;line-height:1.6}
.sent-note a{color:var(--ink);text-decoration:underline;text-underline-offset:2px}

/* FAQ bernomor (accordion native) */
.ct-faq{border-top:1px solid var(--line)}
.ct-faq-grid{display:grid;grid-template-columns:.85fr 1.15fr;gap:4rem;align-items:start}
.ct-faq-list{border-top:1.5px solid var(--ink)}
.ct-faq-list details{border-bottom:1px solid var(--line)}
.ct-faq-list summary{display:grid;grid-template-columns:2.5rem 1fr auto;gap:1rem;align-items:baseline;padding:1.3rem 0;cursor:pointer;list-style:none;font-family:var(--fh);font-weight:600;font-size:1.08rem;letter-spacing:-.005em;color:var(--ink)}
.ct-faq-list summary::-webkit-details-marker{display:none}
.ct-faq-list summary span{font-family:var(--fm);font-size:.7rem;font-weight:500;color:var(--muted)}
.ct-faq-list summary i{font-style:normal;font-family:var(--fb);font-size:1.3rem;line-height:1;color:var(--green);transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.ct-faq-list details[open] summary i{transform:rotate(45deg)}
.ct-faq-list details p{padding:0 2rem 1.4rem 3.5rem;color:var(--muted);font-size:.92rem;line-height:1.8;max-width:62ch}

@media(max-width:960px){
  .contact-layout,.ct-faq-grid{grid-template-columns:1fr;gap:2.5rem}
  .ct-side{position:static}
  .contact-form-card{order:-1}
}
@media(max-width:600px){
  .contact-layout{padding-top:1.5rem;padding-bottom:3.5rem}
  .ct-doc{padding:1.5rem}
  .ct-doc-bar{padding:.8rem 1.5rem}
  .form-row,.ct-types{grid-template-columns:1fr}
  .ct-promise{grid-template-columns:1fr}
  .ct-list > div{grid-template-columns:1fr;gap:.25rem}
  .sent-summary{grid-template-columns:1fr}
  .sent-summary > div + div{padding-left:0;border-left:0;border-top:1px solid var(--line)}
  .ct-faq-list details p{padding-left:0;padding-right:0}
}
</style>
</head>
<body>

<?php $activeNav = 'contact'; require VIEW_PATH . '/partials/nav.php'; ?>

<!-- HERO -->
<section class="page-hero ct-hero" id="main">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span><?= $isSent ? 'Kontak' : ($isProjectContext ? 'Mulai Proyek' : 'Kontak') ?></span>
    </div>
    <div class="pg-meta">
      <span>Respons<b>≤24 jam</b></span>
      <span>Konsultasi awal<b>Gratis</b></span>
      <span>Jam kerja<b><?= e($sHours) ?></b></span>
      <span>WhatsApp<b><?= e($sWaHrs) ?></b></span>
    </div>
    <h1><?= $isSent ? 'Terima kasih, <span class="serif">sudah kami terima.</span>' : 'Mari bicara tentang <span class="serif">proyek Anda.</span>' ?></h1>
    <p><?= $isSent
        ? 'Tim kami akan meninjau kebutuhan Anda dan menghubungi dalam ≤24 jam. Tidak perlu mengirim ulang.'
        : 'Konsultasi pertama gratis. Isi formulir di bawah atau chat lewat WhatsApp, lalu kami bantu memilih paket atau menyusun penawaran khusus.' ?></p>
  </div>
</section>

<!-- KANAL + FORM -->
<div class="contact-layout" id="konsultasi">

  <aside class="ct-side reveal">
    <div>
      <div class="eyebrow">Hubungi langsung</div>
      <a class="ct-mail" href="mailto:<?= e($sEmail) ?>"><?= e($sEmail) ?></a>
    </div>

    <dl class="ct-list">
      <div>
        <dt>Telepon / WA</dt>
        <dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $sPhone)) ?>"><?= e($sPhone) ?></a><span>WA aktif <?= e($sWaHrs) ?></span></dd>
      </div>
      <?php if ($sAddr): ?>
      <div>
        <dt>Studio</dt>
        <dd><?= nl2br(e($sAddr)) ?><span><a href="https://maps.google.com/?q=<?= urlencode(site_setting('site_maps_query') ?: $sAddr) ?>" target="_blank" rel="noopener">Buka di Google Maps ↗</a></span></dd>
      </div>
      <?php endif; ?>
      <div>
        <dt>Jam kerja</dt>
        <dd><?= e($sHours) ?></dd>
      </div>
      <?php if ($sMeet): ?>
      <div>
        <dt>Meeting</dt>
        <dd><a href="<?= e($sMeet) ?>" target="_blank" rel="noopener">Pilih waktu konsultasi ↗</a></dd>
      </div>
      <?php endif; ?>
    </dl>

    <ul class="ct-promise">
      <li><b>≤24 jam</b>target respons</li>
      <li><b>Gratis</b>konsultasi awal</li>
      <li><b>Privat</b>data tidak dijual</li>
    </ul>

    <?php if (!$isSent): ?>
    <a href="<?= e(site_wa_url('Halo BTMD, saya ingin konsultasi proyek')) ?>" class="wa-card" target="_blank" rel="noopener" data-cta="contact-wa">
      <div>
        <div class="wa-title">Lebih suka chat?</div>
        <div class="wa-sub">Tanya dulu lewat WhatsApp, biasanya lebih cepat</div>
      </div>
      <span class="wa-arrow" aria-hidden="true">→</span>
    </a>
    <?php endif; ?>
  </aside>

  <div class="contact-form-card reveal" id="form-konsultasi" style="transition-delay:.12s">
    <div class="ct-doc-bar" aria-hidden="true"><span>Formulir <b><?= $isProjectContext ? 'Brief proyek' : 'Pesan' ?></b></span><span>BTMD · <?= date('d.m.Y') ?></span></div>
    <div class="ct-doc">
    <?php
    $sent = Session::getFlash('contact_sent');
    $sent = is_array($sent) ? $sent : null;

    // On refresh the flash is gone; keep the confirmation state readable
    // instead of showing an empty form that invites a duplicate submission.
    if ($sent === null && $isSent) {
        $sent = [
            'name'         => '',
            'service'      => $requestedService['name'] ?? '',
            'inquiry_type' => '',
            'is_project'   => $isSentProject,
        ];
    }
    ?>
    <?php if ($sent): ?>
      <?php
      $sentName = trim((string) ($sent['name'] ?? ''));
      $sentService = trim((string) ($sent['service'] ?? ''));
      $sentType = trim((string) ($sent['inquiry_type'] ?? ''));
      $sentIsProject = !empty($sent['is_project']);
      $sentWaText = $sentIsProject
          ? 'Halo BTMD, saya sudah mengirim brief' . ($sentService !== '' ? ' untuk paket "' . $sentService . '"' : ' proyek') . '. Saya ingin menambahkan info.'
          : 'Halo BTMD, saya sudah mengirim pesan melalui website. Saya ingin menambahkan info.';
      ?>
      <div class="sent-state" role="status" aria-live="polite">
        <div class="sent-icon" aria-hidden="true">✓</div>
        <h2 class="sent-title"><?= $sentIsProject ? 'Brief terkirim' : 'Pesan terkirim' ?></h2>
        <p class="sent-lead">
          <?= $sentName !== '' ? 'Terima kasih, ' . e($sentName) . '.' : 'Terima kasih.' ?>
          <?= $sentIsProject ? 'Brief proyek Anda sudah masuk ke tim kami.' : 'Pesan Anda sudah masuk ke tim kami.' ?>
          Kami akan menghubungi Anda dalam ≤24 jam.
        </p>

        <div class="sent-summary">
          <div>
            <span>Layanan</span>
            <strong><?= e($sentService !== '' ? $sentService : ($sentIsProject ? 'Sesuai brief' : 'Tidak spesifik')) ?></strong>
          </div>
          <div>
            <span>Jenis</span>
            <strong><?= e($sentType !== '' ? $sentType : 'Sesuai pesan') ?></strong>
          </div>
          <div>
            <span>Respons</span>
            <strong>≤24 jam</strong>
          </div>
        </div>

        <ol class="sent-steps">
          <?php if ($sentIsProject): ?>
            <li>
              <span class="sent-step-num" aria-hidden="true">1</span>
              <div><b>Review brief</b><span>Tim memeriksa kebutuhan, lingkup, dan estimasi awal.</span></div>
            </li>
            <li>
              <span class="sent-step-num" aria-hidden="true">2</span>
              <div><b>Konfirmasi</b><span>Kami hubungi via email atau WhatsApp bila ada yang perlu diklarifikasi.</span></div>
            </li>
            <li>
              <span class="sent-step-num" aria-hidden="true">3</span>
              <div><b>Penawaran</b><span>Anda menerima langkah kerja, timeline, dan biaya final.</span></div>
            </li>
          <?php else: ?>
            <li>
              <span class="sent-step-num" aria-hidden="true">1</span>
              <div><b>Review pesan</b><span>Tim membaca kebutuhan dan konteks yang Anda kirim.</span></div>
            </li>
            <li>
              <span class="sent-step-num" aria-hidden="true">2</span>
              <div><b>Konfirmasi</b><span>Kami hubungi via email atau WhatsApp bila perlu klarifikasi.</span></div>
            </li>
            <li>
              <span class="sent-step-num" aria-hidden="true">3</span>
              <div><b>Tindak lanjut</b><span>Anda menerima langkah berikutnya sesuai jenis kebutuhan.</span></div>
            </li>
          <?php endif; ?>
        </ol>

        <div class="sent-actions">
          <a href="<?= e(site_wa_url($sentWaText)) ?>" class="btn-submit" target="_blank" rel="noopener" data-cta="contact-sent-wa">
            Chat WhatsApp →
          </a>
          <a href="<?= APP_URL ?>/services" class="sent-secondary" data-cta="contact-sent-services">Lihat layanan</a>
        </div>
        <p class="sent-note">
          <?= $sentIsProject ? 'Untuk proyek lain,' : 'Untuk pesan lain,' ?>
          <a href="<?= APP_URL ?>/contact">kirim <?= $sentIsProject ? 'brief' : 'pesan' ?> baru</a>.
        </p>
      </div>
    <?php else: ?>
    <div class="cf-title"><?= $isProjectContext ? 'Mulai proyek' : 'Kirim pesan' ?></div>
    <div class="cf-sub">
      <?= $isProjectContext
          ? 'Isi brief singkat. Tim akan mengonfirmasi lingkup, timeline, dan biaya, dengan target balasan ≤24 jam.'
          : 'Tiga bagian singkat. Balasan kami targetkan ≤24 jam.' ?>
    </div>

    <?php
    $isQuoteRequest = $requestedService && in_array($requestedService['price_type'], ['starting_from', 'custom'], true);
    ?>
    <?php if ($requestedService): ?>
      <div class="quote-context">
        <div class="qc-kicker"><?= $isQuoteRequest ? 'Permintaan Penawaran' : 'Tanya Paket' ?></div>
        <div class="qc-title"><?= e($requestedService['name']) ?></div>
        <div class="qc-meta">
          <?= e($requestedService['category_name'] ?? 'Layanan') ?>
          <?php if ($requestedService['price_type'] === 'starting_from'): ?>
            · Mulai <?= formatRupiah((float) $requestedService['price']) ?>
          <?php elseif ($requestedService['price_type'] === 'custom'): ?>
            · Harga sesuai kebutuhan
          <?php else: ?>
            · <?= formatRupiah((float) $requestedService['price']) ?>
          <?php endif; ?>
        </div>
        <p class="qc-note">
          <?= $isQuoteRequest
              ? 'Kirim brief singkat. Tim akan konfirmasi lingkup dan harga final sebelum pengerjaan.'
              : 'Kirim pertanyaan atau brief singkat. Tim akan membantu langkah berikutnya.' ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if ($err = Session::getFlash('error')): ?>
      <div class="alert alert-error" role="alert" style="margin-bottom:1.5rem"><?= e($err) ?></div>
    <?php endif; ?>

    <?php
    $errors = Session::getFlash('errors', []);
    $old = Session::getFlash('old', []);
    // Kategori dari tautan "Minta penawaran" (?category=); nilai di luar peta diabaikan.
    $subjectMap = [
        'branding' => 'Branding & Identity',
        'uiux'     => 'UI/UX Design',
        'socmed'   => 'Social Media Design',
        'motion'   => 'Motion & Video',
        'print'    => 'Print Design',
        'webdev'   => 'Web Development',
    ];
    $requestedCategory = $_GET['category'] ?? '';
    $requestedSubject = is_string($requestedCategory) ? ($subjectMap[$requestedCategory] ?? '') : '';
    $prefillBody = '';

    if ($requestedService) {
        $requestedSubject = $subjectMap[$requestedService['category_slug'] ?? ''] ?? 'Lainnya';

        if (empty($old)) {
            $quoteIntent = $requestedService['price_type'] === 'fixed'
                ? 'memesan'
                : ($requestedService['price_type'] === 'starting_from' ? 'minta penawaran untuk' : 'berdiskusi tentang');
            $prefillBody = 'Halo BTMD, saya ingin ' . $quoteIntent . ' paket "' . $requestedService['name'] . '".';
            if ($requestedService['price_type'] === 'starting_from') {
                $prefillBody .= ' Harga mulai dari ' . formatRupiah((float) $requestedService['price']) . '.';
            } elseif ($requestedService['price_type'] === 'custom') {
                $prefillBody .= ' Saya ingin mendiskusikan kebutuhan dan estimasi biayanya.';
            }
            $prefillBody .= "\n\nBrief kebutuhan saya: ";
        }
    } elseif ($isProjectIntent && empty($old)) {
        $prefillBody = "Halo BTMD, saya ingin memulai proyek.\n\nBrief kebutuhan saya: ";
    }

    $selectedSubject = $old['subject'] ?? $requestedSubject;
    ?>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">Periksa kembali field yang ditandai di bawah.</div>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/contact" id="contact-form" data-async="#form-konsultasi">
      <?= csrfField() ?>
      <!-- Honeypot anti-spam: tersembunyi dari pengunjung & pembaca layar; bot biasanya mengisinya. -->
      <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
        <label for="website">Jangan isi kolom ini</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
      </div>
      <input type="hidden" name="service" value="<?= e($requestedService['slug'] ?? '') ?>">
      <input type="hidden" name="intent" value="<?= $isProjectIntent ? 'project' : '' ?>">

      <?php
      $inquiryValue = $old['inquiry_type'] ?? 'Klien Baru';
      $inquiryTypes = [
        'Klien Baru' => ['Proyek baru', 'Saya ingin pesan layanan'],
        'Kerja Sama' => ['Kerja sama', 'Partnership & kolaborasi'],
        'Karir'      => ['Karir', 'Ingin bergabung dengan tim'],
        'Lainnya'    => ['Lainnya', 'Pertanyaan umum'],
      ];
      ?>
      <fieldset class="ct-step">
        <legend><span>01</span>Apa yang Anda butuhkan?</legend>
        <div class="ct-types">
          <?php foreach ($inquiryTypes as $val => [$label, $hint]): ?>
            <label class="ct-type">
              <input type="radio" name="inquiry_type" value="<?= e($val) ?>" <?= $inquiryValue === $val ? 'checked' : '' ?>>
              <span><b><?= e($label) ?></b><small><?= e($hint) ?></small></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="brief-guide" id="brief-guide"<?= $inquiryValue !== 'Klien Baru' ? ' style="display:none"' : '' ?>>
          <div class="bg-kicker">Agar brief cepat diproses</div>
          <p>Sertakan tujuan, target audiens, referensi visual, aset, timeline, budget, dan pengambil keputusan.</p>
          <a href="<?= APP_URL ?>/services#kualifikasi-klien" target="_blank" rel="noopener" aria-label="Lihat kualifikasi klien (buka tab baru)" data-cta="contact-qualification-services">Lihat kualifikasi klien ↗</a>
        </div>
      </fieldset>

      <fieldset class="ct-step">
        <legend><span>02</span>Tentang Anda</legend>
        <div class="form-row">
          <div class="form-group">
            <label for="name">Nama lengkap</label>
            <input type="text" id="name" name="name"
                   value="<?= e($old['name'] ?? (Session::isLoggedIn() ? Session::get('user_name') : '')) ?>"
                   class="<?= isset($errors['name']) ? 'err' : '' ?>"
                   autocomplete="name" maxlength="100"
                   placeholder="Nama Anda" required>
            <?php if (!empty($errors['name'])): ?>
              <div class="field-error"><?= e($errors['name'][0]) ?></div>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= e($old['email'] ?? (Session::isLoggedIn() ? Session::get('user_email') : '')) ?>"
                   class="<?= isset($errors['email']) ? 'err' : '' ?>"
                   autocomplete="email" maxlength="150"
                   placeholder="nama@email.com" required>
            <?php if (!empty($errors['email'])): ?>
              <div class="field-error"><?= e($errors['email'][0]) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="phone">No. WhatsApp <span class="opt">(opsional)</span></label>
            <input type="tel" id="phone" name="phone"
                   value="<?= e($old['phone'] ?? '') ?>"
                   inputmode="tel" autocomplete="tel" maxlength="30"
                   placeholder="+62 812...">
            <?php if (!empty($errors['phone'])): ?>
              <div class="field-error"><?= e($errors['phone'][0]) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </fieldset>

      <fieldset class="ct-step">
        <legend><span>03</span><em id="step3-title" style="font-style:normal">Proyek Anda</em></legend>
        <div class="form-row">
          <div class="form-group" id="subject-group">
            <label for="subject">Layanan yang dibutuhkan</label>
            <select id="subject" name="subject">
              <option value="" disabled <?= $selectedSubject === '' ? 'selected' : '' ?>>Pilih layanan</option>
              <option value="Branding & Identity" <?= $selectedSubject === 'Branding & Identity' ? 'selected' : '' ?>>Branding &amp; Identity</option>
              <option value="UI/UX Design" <?= $selectedSubject === 'UI/UX Design' ? 'selected' : '' ?>>UI/UX Design</option>
              <option value="Social Media Design" <?= $selectedSubject === 'Social Media Design' ? 'selected' : '' ?>>Social Media Design</option>
              <option value="Motion & Video" <?= $selectedSubject === 'Motion & Video' ? 'selected' : '' ?>>Motion &amp; Video</option>
              <option value="Print Design" <?= $selectedSubject === 'Print Design' ? 'selected' : '' ?>>Print Design</option>
              <option value="Web Development" <?= $selectedSubject === 'Web Development' ? 'selected' : '' ?>>Web Development</option>
              <option value="Lainnya" <?= $selectedSubject === 'Lainnya' ? 'selected' : '' ?>>Lainnya / Belum Tahu</option>
            </select>
            <?php if (!empty($errors['subject'])): ?>
              <div class="field-error"><?= e($errors['subject'][0]) ?></div>
            <?php endif; ?>
          </div>
          <div class="form-group" id="budget-group">
            <label for="budget">Estimasi budget</label>
            <select id="budget" name="budget">
              <option value="" disabled selected>Pilih range budget</option>
              <option value="<1jt" <?= ($old['budget']??'')==='<1jt' ? 'selected' : '' ?>>Di bawah Rp 1.000.000</option>
              <option value="1-3jt" <?= ($old['budget']??'')==='1-3jt' ? 'selected' : '' ?>>Rp 1.000.000 – 3.000.000</option>
              <option value="3-5jt" <?= ($old['budget']??'')==='3-5jt' ? 'selected' : '' ?>>Rp 3.000.000 – 5.000.000</option>
              <option value="5-10jt" <?= ($old['budget']??'')==='5-10jt' ? 'selected' : '' ?>>Rp 5.000.000 – 10.000.000</option>
              <option value=">10jt" <?= ($old['budget']??'')=='>10jt' ? 'selected' : '' ?>>Di atas Rp 10.000.000</option>
              <option value="diskusi" <?= ($old['budget']??'')==='diskusi' ? 'selected' : '' ?>>Ingin diskusi dulu</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="body" id="body-label">Ceritakan proyek Anda</label>
          <textarea id="body" name="body"
                    class="<?= isset($errors['body']) ? 'err' : '' ?>"
                    placeholder="Ceritakan tentang bisnis Anda, kebutuhan desain, target audiens, timeline, dan hal lain yang relevan..."
                    required><?= e($old['body'] ?? $prefillBody) ?></textarea>
          <?php if (!empty($errors['body'])): ?>
            <div class="field-error"><?= e($errors['body'][0]) ?></div>
          <?php endif; ?>
        </div>
      </fieldset>

      <div class="ct-recap" id="ct-recap" hidden>
        <span class="ct-recap-k">Ringkasan brief</span>
        <p></p>
        <div class="ct-recap-bar"><i></i></div>
      </div>

      <button type="submit" class="btn-submit" id="btn-submit" data-cta="contact-submit">
        <span id="btn-text" data-busy-hide><?= $isProjectContext ? 'Kirim brief' : 'Kirim pesan' ?></span>
        <span id="btn-loader" data-busy-show hidden>Mengirim...</span>
      </button>
      <p class="form-privacy">Dengan mengirim pesan, Anda setuju data ini kami pakai untuk membalas Anda. Kami tidak menjual data Anda. Selengkapnya di <a href="<?= APP_URL ?>/privacy">Kebijakan Privasi</a>.</p>
    </form>
    <?php endif; ?>
    </div>
  </div>

</div><!-- /.contact-layout -->

<!-- FAQ -->
<section class="section ct-faq">
  <div class="s-inner ct-faq-grid">
    <div class="reveal">
      <div class="eyebrow">Pertanyaan Umum</div>
      <h2 class="stitle">Sebelum menghubungi kami.</h2>
      <p class="ssub">Pertanyaan lain bisa langsung ditulis di formulir di atas, sekecil apa pun.</p>
    </div>
    <div class="ct-faq-list reveal">
      <?php foreach (site_faqs() as $i => [$q, $a]): ?>
        <details<?= $i === 0 ? ' open' : '' ?>>
          <summary><span><?= sprintf('%02d', $i + 1) ?></span><?= e($q) ?><i aria-hidden="true">+</i></summary>
          <p><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require VIEW_PATH . '/partials/footer.php'; ?>

<script>
// ── Sesuaikan field yang tampil berdasarkan jenis kebutuhan ──
const inquiryRadios = document.querySelectorAll('input[name="inquiry_type"]');
const subjectGroup  = document.getElementById('subject-group');
const budgetGroup   = document.getElementById('budget-group');
const subjectField  = document.getElementById('subject');
const bodyLabel     = document.getElementById('body-label');
const bodyField     = document.getElementById('body');
const briefGuide    = document.getElementById('brief-guide');
const step3Title    = document.getElementById('step3-title');

const bodyPlaceholders = {
  'Klien Baru': 'Ceritakan tentang bisnis Anda, kebutuhan desain, target audiens, timeline, dan hal lain yang relevan...',
  'Kerja Sama': 'Ceritakan bentuk kerja sama yang Anda tawarkan dan bagaimana kita bisa saling menguntungkan...',
  'Karir':      'Ceritakan posisi yang Anda minati, pengalaman, dan lampirkan link portofolio/CV jika ada...',
  'Lainnya':    'Ceritakan apa yang bisa kami bantu...',
};
const bodyLabels = {
  'Klien Baru': 'Ceritakan proyek Anda',
  'Kerja Sama': 'Ceritakan rencana kerja sama',
  'Karir':      'Ceritakan diri Anda',
  'Lainnya':    'Pesan Anda',
};

if (inquiryRadios.length && subjectGroup && budgetGroup && subjectField && bodyLabel && bodyField) {
  function applyInquiryType() {
    const checked = document.querySelector('input[name="inquiry_type"]:checked');
    const val = checked ? checked.value : 'Klien Baru';
    const needsService = (val === 'Klien Baru');
    subjectGroup.style.display = needsService ? '' : 'none';
    budgetGroup.style.display  = needsService ? '' : 'none';
    if (briefGuide) briefGuide.style.display = needsService ? '' : 'none';
    if (step3Title) step3Title.textContent = needsService ? 'Proyek Anda' : 'Pesan Anda';
    subjectField.required = needsService;
    bodyLabel.textContent = bodyLabels[val] || bodyLabels['Lainnya'];
    bodyField.placeholder = bodyPlaceholders[val] || bodyPlaceholders['Lainnya'];
  }
  inquiryRadios.forEach(r => r.addEventListener('change', applyInquiryType));
  applyInquiryType();
}

// ── Ringkasan brief: kalimat tersusun saat formulir diisi ──
// Elemen dicari ulang tiap kali karena app.js mengganti isi kartu setelah kirim.
function updateRecap() {
  const form = document.getElementById('contact-form');
  const box = document.getElementById('ct-recap');
  if (!form || !box) return;
  const type = form.querySelector('[name="inquiry_type"]:checked')?.value;
  const picked = (name) => { const s = form.elements[name]; return s.value ? s.selectedOptions[0].text : ''; };
  const p = box.querySelector('p');
  const part = (text, empty) => { const m = document.createElement('mark'); m.textContent = text || empty; m.className = text ? '' : 'is-empty'; return m; };
  const name = form.elements.name.value.trim();
  const email = form.elements.email.validity.valid ? form.elements.email.value.trim() : '';
  const filled = [name, email, form.elements.body.value.trim()];
  p.textContent = '';
  if (type === 'Klien Baru') {
    const service = picked('subject'), budget = picked('budget');
    filled.push(service, budget);
    p.append(part(name, 'Nama Anda'), ' butuh ', part(service, 'layanan …'), ' dengan budget ', part(budget, '…'), '. Balasan dikirim ke ', part(email, 'email Anda'), '.');
  } else {
    p.append('Pesan dari ', part(name, 'nama Anda'), '. Balasan dikirim ke ', part(email, 'email Anda'), '.');
  }
  box.querySelector('i').style.transform = `scaleX(${filled.filter(Boolean).length / filled.length})`;
  box.hidden = false;
}
document.addEventListener('input', updateRecap);
document.addEventListener('change', updateRecap);
updateRecap();
</script>
<?php require VIEW_PATH . '/partials/mobile-cta.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
<script src="<?= APP_URL ?>/js/app.js" defer></script>
</body>
</html>
