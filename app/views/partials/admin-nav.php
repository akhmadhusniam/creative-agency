<?php
// ============================================================
//  partials/admin-nav.php — shell admin (sidebar + style dasar)
//  Variabel: $activeAdmin (dashboard|orders|services|portfolio|messages|settings|audit)
//            $pageTitle (opsional, default $title)
// ============================================================
$activeAdmin = $activeAdmin ?? '';
$pageTitle   = $pageTitle ?? ($title ?? 'Admin');
if (Session::userRole() === 'cs') { // customer service memakai halaman admin dengan menu terbatas
    $shellLabel = 'Customer Service';
    $adminNav ??= [
        'messages' => ['Pesan Masuk',  APP_URL . '/admin/messages',      '✉'],
        'orders'   => ['Pesanan',      APP_URL . '/admin/orders',        '▤'],
        'notif'    => ['Notifikasi',   APP_URL . '/notifications',       '●'],
    ];
}
$adminNav = $adminNav ?? [ // view role lain (mis. designer) bisa mengirim menu sendiri
    'dashboard' => ['Dashboard',  APP_URL . '/admin',           '▦'],
    'orders'    => ['Pesanan',    APP_URL . '/admin/orders',    '▤'],
    'services'  => ['Layanan',    APP_URL . '/admin/services',  '◈'],
    'portfolio' => ['Portfolio',  APP_URL . '/admin/portfolio', '✦'],
    'testimonials' => ['Testimoni', APP_URL . '/admin/testimonials', '❝'],
    'messages'  => ['Pesan Masuk', APP_URL . '/admin/messages', '✉'],
    'clients'   => ['Klien',      APP_URL . '/admin/clients',   '◍'],
    'users'     => ['Staf',       APP_URL . '/admin/users',     '◉'],
    'settings'  => ['Pengaturan', APP_URL . '/admin/settings',  '⚙'],
    'audit'     => ['Audit Log',  APP_URL . '/admin/audit-logs','◎'],
];
if (Session::userRole() !== 'client') { // klien menggantinya di Profil Saya
    $adminNav['password'] = ['Ganti Password', APP_URL . '/account/password', '✱'];
}
$navBadges = $navBadges ?? []; // mis. ['messages' => 3]
$userName  = Session::get('user_name') ?: 'Pengguna';
$initials  = strtoupper(implode('', array_map(static fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($userName)), 0, 2))));
// Lonceng notifikasi tampil di semua halaman portal (data bisa sudah disiapkan controller).
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';
$unreadCount         ??= NotificationHelper::unreadCount(Session::userId());
$recentNotifications ??= NotificationHelper::recent(Session::userId());
$successMsg = Session::getFlash('success');
$errorMsg   = Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — <?= e($shellLabel ?? 'Admin') ?></title>
<script src="<?= APP_URL ?>/js/app.js" defer></script>
<?php require VIEW_PATH . '/partials/fonts.php'; ?>
<style>
/* Shell panel BTMD — satu layout untuk admin, klien, designer, manager, finance */
:root{
  --ink:#0C3B2B;--ink-2:#114634;--paper:#FFFFFF;--bg:#FBFBF8;--cream:#D5DCD6;--cream-2:#F0F4F0;
  --accent:#9DF5B4;--green:#17744F;--muted:#50605A;--line:#DFE3DE;--danger:#B42318;
  --ff-head:'Bricolage Grotesque','Instrument Sans',sans-serif;--ff-body:'Instrument Sans',sans-serif;--fm:'Instrument Sans',sans-serif;
  --sidebar:264px;--radius:14px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--ff-body);background:var(--bg);color:var(--ink);display:flex;min-height:100vh;line-height:1.5;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
img{max-width:100%;display:block}

.skip-link{position:fixed;top:-60px;left:1rem;z-index:999;background:var(--ink);color:#fff;padding:.7rem 1.1rem;border-radius:9px;font-size:.82rem}
.skip-link:focus{top:.75rem}

/* ── Sidebar ─────────────────────────────────────────── */
.sidebar{width:var(--sidebar);background:var(--ink);color:#fff;display:flex;flex-direction:column;position:fixed;inset:0 auto 0 0;z-index:50;border-right:1px solid rgba(255,255,255,.06)}
.sb-brand{display:flex;align-items:baseline;justify-content:space-between;gap:.75rem;padding:1.5rem 1.5rem 1.25rem;border-bottom:1px solid rgba(255,255,255,.08)}
.sidebar-logo{font-family:var(--ff-head);font-weight:700;font-size:1.35rem;letter-spacing:-.015em}
.sidebar-logo span{color:var(--accent)}
.sb-logout{display:none}
.sb-role{font-family:var(--fm);font-size:.76rem;color:var(--accent)}
.sb-label{padding:1.5rem 1.5rem .6rem;font-family:var(--fm);font-size:.76rem;color:#8FA396}
.sidebar-nav{list-style:none;flex:1;overflow-y:auto;padding:0 .75rem}
.sidebar-nav a{position:relative;display:grid;grid-template-columns:2rem 1fr auto;align-items:center;padding:.7rem .75rem;border-radius:10px;font-size:.88rem;font-weight:500;color:#A9B8AE;transition:background .15s,color .15s}
.sidebar-nav .nav-num{font-family:var(--fm);font-size:.76rem;color:#8FA396;transition:color .15s}
.sidebar-nav a:hover{color:#fff;background:rgba(255,255,255,.04)}
.sidebar-nav a.active{color:#fff;background:rgba(157,245,180,.09)}
.sidebar-nav a.active::before{content:'';position:absolute;left:-.75rem;top:.6rem;bottom:.6rem;width:3px;border-radius:0 3px 3px 0;background:var(--accent)}
.sidebar-nav a.active .nav-num,.sidebar-nav a:hover .nav-num{color:var(--accent)}
.nav-badge{min-width:1.4rem;padding:.05rem .4rem;border-radius:6px;background:var(--accent);color:var(--ink);font-family:var(--fm);font-size:.76rem;font-weight:600;text-align:center}
.sidebar-footer{margin:1rem .75rem .75rem;padding:.85rem;border:1px solid rgba(255,255,255,.08);border-radius:12px;display:grid;grid-template-columns:2.4rem 1fr auto;gap:.75rem;align-items:center}
.sb-avatar{width:2.4rem;height:2.4rem;border-radius:9px;object-fit:cover;flex-shrink:0;background:var(--accent);color:var(--ink);display:flex;align-items:center;justify-content:center;font-family:var(--ff-head);font-weight:700;font-size:.85rem}
.sidebar-user{min-width:0;font-family:var(--fm);font-size:.76rem;color:#8FA396}
.sidebar-user b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:var(--ff-body);font-size:.84rem;font-weight:600;letter-spacing:0;text-transform:none;color:#fff}
.sidebar-logout{display:flex;align-items:center;justify-content:center;width:2rem;height:2rem;border-radius:8px;color:#8FA396;font-size:.95rem;transition:background .15s,color .15s}
.sidebar-logout:hover{background:rgba(255,255,255,.07);color:var(--accent)}

/* ── Main ────────────────────────────────────────────── */
.main{margin-left:var(--sidebar);flex:1;min-width:0;display:flex;flex-direction:column}
.appbar{position:sticky;top:0;z-index:40;display:flex;align-items:center;justify-content:space-between;gap:1rem;height:56px;padding:0 clamp(1rem,3vw,2.5rem);background:rgba(251,251,248,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.crumb{display:flex;align-items:center;gap:.5rem;font-family:var(--fm);font-size:.76rem;color:var(--muted);white-space:nowrap;overflow:hidden}
.crumb b{font-weight:500;color:var(--ink)}
.crumb i{font-style:normal;opacity:.4}
.appbar-right{display:flex;align-items:center;gap:1rem}
.appbar-date{font-family:var(--fm);font-size:.76rem;color:var(--muted);white-space:nowrap}
.appbar-site{white-space:nowrap;font-family:var(--fm);font-size:.76rem;color:var(--muted);border:1px solid var(--line);border-radius:7px;padding:.3rem .55rem;background:#fff}
.appbar-site:hover{color:var(--ink);border-color:var(--ink)}
.content{width:100%;max-width:1320px;padding:2.25rem clamp(1rem,3vw,2.5rem) 4rem}
.topbar{display:flex;align-items:flex-end;justify-content:space-between;gap:1.25rem;flex-wrap:wrap;margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid var(--line)}
.topbar-kicker{font-family:var(--fm);font-size:.76rem;color:var(--green);margin-bottom:.5rem}
.topbar h1{font-family:var(--ff-head);font-size:clamp(1.6rem,3vw,2.3rem);font-weight:600;letter-spacing:-.015em;line-height:1.05}
.topbar .sub{font-size:.88rem;color:var(--muted);margin-top:.45rem;max-width:62ch}
.page-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}

/* ── Alerts ──────────────────────────────────────────── */
.alert{padding:.85rem 1rem;border-radius:10px;font-size:.86rem;margin-bottom:1.25rem;border:1px solid;border-left-width:3px}
.alert-success{background:#EEFBF3;border-color:#B5E8CB;border-left-color:var(--green);color:#14532D}
.alert-error{background:#FDF0EF;border-color:#F3C0BC;border-left-color:var(--danger);color:#7A1C14}
.alert ul{margin:.35rem 0 0 1.1rem}

/* ── Cards & table ───────────────────────────────────── */
.card{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:1.5rem}
.card + .card,.stats + .card,.card + form,form + .card{margin-top:1.25rem}
.card-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin:-.25rem 0 1.25rem;padding-bottom:1rem;border-bottom:1px solid var(--line)}
.card h2{font-family:var(--ff-head);font-weight:600;font-size:1.08rem;letter-spacing:-.005em}
.card-head h2{display:flex;align-items:center;gap:.6rem}
.card-head h2::before{content:'';width:8px;height:8px;border-radius:2px;background:var(--accent)}
.table-wrap{overflow-x:auto;margin:0 -1.5rem;padding:0}
.card-head + .table-wrap{margin-top:-1.25rem}
.table{width:100%;border-collapse:collapse;min-width:720px}
.table th{font-family:var(--fm);font-size:.76rem;font-weight:500;color:var(--muted);padding:.7rem .75rem;background:var(--cream-2);border-block:1px solid var(--line);text-align:left;white-space:nowrap}
.table td{padding:.85rem .75rem;border-bottom:1px solid var(--line);font-size:.86rem;vertical-align:middle}
.table th:first-child,.table td:first-child{padding-left:1.5rem}
.table th:last-child,.table td:last-child{padding-right:1.5rem}
.table tbody tr{transition:background .12s}
.table tbody tr:hover{background:#FAFCFB}
.table tr:last-child td{border-bottom:0}
.table .num,.mono{font-variant-numeric:tabular-nums;font-family:var(--fm);font-size:.76rem;color:var(--muted)}
.cell-title{display:flex;align-items:center;gap:.75rem;min-width:220px}
.thumb{width:52px;height:40px;border-radius:8px;overflow:hidden;background:var(--cream);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:var(--ink)}
.thumb img{width:100%;height:100%;object-fit:cover}
.cell-title b{font-weight:600;display:block;line-height:1.25}
.cell-title small{color:var(--muted);font-size:.74rem}
.actions{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}

/* ── Badges ──────────────────────────────────────────── */
.badge{display:inline-flex;align-items:center;gap:.4rem;font-family:var(--fm);font-size:.76rem;font-weight:500;padding:.25rem .55rem;border-radius:6px;border:1px solid;white-space:nowrap}
.badge::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.badge-live,.badge-completed,.badge-paid{background:#EEFBF3;border-color:#B5E8CB;color:#14532D}
.badge-draft,.badge-cancelled,.badge-expired,.badge-refunded,.badge-low,.badge-medium{background:var(--cream-2);border-color:var(--line);color:var(--muted)}
.badge-sample,.badge-pending{background:#FFF6E5;border-color:#EBCF9A;color:#7A4B0B}
.badge-featured{background:var(--accent);border-color:var(--accent);color:var(--ink)}
.badge-confirmed{background:#EAF2FF;border-color:#B9D0F5;color:#1E3F7A}
.badge-in_progress{background:#F1ECFF;border-color:#CDBEF5;color:#4B2A9A}
.badge-revision{background:#FFEFF3;border-color:#F3BCCB;color:#8A1C3B}
.badge-client_review{background:#E8F6F3;border-color:#A9DCCF;color:#0E5A49}
.badge-failed,.badge-high,.badge-urgent{background:#FDF0EF;border-color:#F3C0BC;color:#7A1C14}

/* ── Strip statistik (nomor indeks otomatis) ─────────── */
.stats{counter-reset:st;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:1.25rem;background:#fff;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden}
.stat{counter-increment:st;position:relative;display:flex;flex-direction:column-reverse;justify-content:flex-end;gap:1.1rem;min-height:132px;padding:1.2rem 1.35rem 1.35rem;border-left:1px solid var(--line);margin-left:-1px;transition:background .15s}
.stat::after{content:counter(st,decimal-leading-zero);position:absolute;top:1.2rem;right:1.35rem;font-family:var(--fm);font-size:.76rem;color:#A9B8AE}
.stat b{display:block;font-family:var(--ff-head);font-size:clamp(1.8rem,2.6vw,2.4rem);font-weight:600;letter-spacing:-.015em;line-height:1}
.stat span{font-family:var(--fm);font-size:.76rem;color:var(--muted);padding-right:2rem}
a.stat:hover{background:#FAFCFB}
a.stat:hover::after{content:'→';color:var(--green)}
.stat.is-dark{background:var(--ink);color:#fff}
.stat.is-dark span{color:#8FA396}
.stat.is-dark b{color:var(--accent)}
.stat.is-alert b{color:var(--danger)}
.stat.is-alert span::before{content:'● ';color:var(--danger)}
.late{color:var(--danger);font-weight:600}

/* ── Buttons ─────────────────────────────────────────── */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;padding:.6rem 1.05rem;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--ink);font-family:var(--ff-body);font-size:.82rem;font-weight:600;cursor:pointer;transition:background .15s,color .15s,border-color .15s;white-space:nowrap;text-decoration:none}
.btn:hover{border-color:var(--ink)}
.btn-primary{background:var(--ink);border-color:var(--ink);color:#fff}
.btn-primary:hover{background:var(--ink-2);color:var(--accent)}
.btn-accent{background:var(--accent);border-color:var(--accent);color:var(--ink)}
.btn-accent:hover{background:#7FE89A;border-color:#7FE89A}
.btn-ghost{background:transparent;color:var(--muted)}
.btn-ghost:hover{color:var(--ink)}
.btn-danger{color:var(--danger);border-color:#F3C0BC}
.btn-danger:hover{background:var(--danger);color:#fff;border-color:var(--danger)}
.btn-sm{padding:.38rem .7rem;font-size:.74rem;border-radius:7px}
.btn-block{width:100%}
.btn:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,button:focus-visible,summary:focus-visible{outline:3px solid var(--green);outline-offset:2px}

/* ── Forms ───────────────────────────────────────────── */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem 1.25rem}
.field{display:flex;flex-direction:column;gap:.4rem;min-width:0}
.field.full{grid-column:1/-1}
.field label,.filter-group label{font-family:var(--fm);font-size:.76rem;font-weight:500;color:var(--muted)}
.field label .req{color:var(--danger)}
.field input,.field select,.field textarea,.filter-group input,.filter-group select{font-family:var(--ff-body);font-size:.875rem;color:var(--ink);background:#fff;border:1px solid var(--line);border-radius:9px;padding:.65rem .8rem;width:100%;transition:border-color .15s,box-shadow .15s}
.field input:focus,.field select:focus,.field textarea:focus,.filter-group input:focus,.filter-group select:focus{border-color:var(--green);outline:none;box-shadow:0 0 0 3px rgba(157,245,180,.22)}
.field input[readonly],.field textarea[readonly]{background:var(--cream-2);color:var(--muted)}
.field textarea{resize:vertical;min-height:110px;line-height:1.65}
.field .hint{font-size:.72rem;color:var(--muted)}
.field-row-2{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
.check{display:flex;align-items:flex-start;gap:.55rem;font-size:.82rem;color:var(--ink);padding:.55rem 0}
.check input{width:16px;height:16px;accent-color:var(--green);margin-top:.15rem;flex-shrink:0}
.check small{display:block;color:var(--muted);font-size:.72rem;margin-top:.1rem}
.form-section{border-top:1px solid var(--line);margin-top:1.5rem;padding-top:1.5rem}
.form-section h3{font-family:var(--ff-head);font-size:1rem;font-weight:600;letter-spacing:-.005em;margin-bottom:1rem}
.form-actions{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;border-top:1px solid var(--line);margin-top:1.75rem;padding-top:1.25rem}
.form-actions .right{display:flex;gap:.5rem;flex-wrap:wrap}
.cover-preview{display:flex;align-items:center;gap:1rem;padding:.75rem;border:1px dashed var(--line);border-radius:10px;background:var(--cream-2);margin-bottom:.75rem}
.cover-preview img{width:120px;height:80px;object-fit:cover;border-radius:8px;border:1px solid var(--line)}
input[type=file]{max-width:100%;font-family:var(--ff-body);font-size:.82rem;color:var(--muted)}
input[type=file]::file-selector-button{margin-right:.75rem;padding:.55rem .9rem;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink);font:inherit;font-weight:600;cursor:pointer}
input[type=file]::file-selector-button:hover{border-color:var(--ink)}
/* Filter bar & daftar info — dipakai banyak halaman */
.filter-bar{display:flex;align-items:flex-end;gap:.85rem;flex-wrap:wrap;margin-bottom:1.25rem;padding:1rem 1.25rem;background:#fff;border:1px solid var(--line);border-radius:var(--radius)}
.filter-group{display:flex;flex-direction:column;gap:.35rem;min-width:160px}
.info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:1.5rem}
.info-item{padding:.9rem 1rem;border-left:1px solid var(--line);margin-left:-1px;font-size:.9rem;font-weight:500}
.info-item strong{display:block;margin-bottom:.3rem;font-family:var(--fm);font-size:.76rem;font-weight:500;color:var(--muted)}
.empty{text-align:center;padding:3rem 1.5rem;color:var(--muted)}
.empty .ic{font-family:var(--fm);font-size:.76rem;color:var(--green);margin-bottom:.75rem}
.empty h3{font-family:var(--ff-head);font-size:1.1rem;font-weight:600;color:var(--ink);margin-bottom:.35rem}
.empty p{font-size:.86rem;margin-bottom:1rem}

/* ── Motion: konten masuk bertahap, status hidup, interaksi halus ── */
@keyframes dashIn{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@keyframes barIn{from{transform:scaleY(0)}to{transform:scaleY(1)}}
@keyframes ping{0%{box-shadow:0 0 0 0 currentColor}70%,100%{box-shadow:0 0 0 5px transparent}}
.content > *:not(style){animation:dashIn .6s cubic-bezier(.2,.8,.2,1) both}
.content > :nth-child(2){animation-delay:.06s}.content > :nth-child(3){animation-delay:.12s}.content > :nth-child(4){animation-delay:.18s}
.content > :nth-child(5){animation-delay:.24s}.content > :nth-child(6){animation-delay:.3s}.content > :nth-child(n+7){animation-delay:.36s}
.sidebar-nav a.active::before{animation:barIn .5s cubic-bezier(.2,.8,.2,1) .3s both}
.sidebar-nav a{transition:background .2s,color .2s,padding-left .25s cubic-bezier(.2,.8,.2,1)}
.sidebar-nav a:hover:not(.active){padding-left:1rem}
.card{transition:border-color .2s,box-shadow .3s}
.card:hover{border-color:#D3DED7;box-shadow:0 10px 30px rgba(12,59,43,.05)}
.badge-in_progress::before{animation:ping 1.8s cubic-bezier(.2,.8,.2,1) infinite}
.btn{transition:background .15s,color .15s,border-color .15s,transform .15s}
.btn:active{transform:scale(.97)}
.stat b{transition:color .2s}
a.stat:hover b{color:var(--green)}
.stat.is-dark:hover b{color:#fff}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-delay:0s!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}

@media(max-width:900px){
  body{flex-direction:column}
  .sidebar{position:static;width:100%;border-right:0}
  .sb-brand{align-items:center;padding:.6rem 1.25rem}
  .sb-role{margin-left:auto}
  .sb-logout{display:inline-flex;align-items:center;min-height:44px;padding:0 .9rem;border:1px solid rgba(255,255,255,.2);border-radius:9px;font-size:.82rem;font-weight:600}
  .sb-label,.sidebar-footer{display:none}
  .sidebar-nav{display:flex;overflow-x:auto;gap:.25rem;padding:.5rem .75rem;scrollbar-width:none}
  .sidebar-nav::-webkit-scrollbar{display:none}
  .sidebar-nav a{grid-template-columns:auto auto;gap:.4rem;min-height:44px;white-space:nowrap;font-size:.86rem;padding:.5rem .8rem}
  .sidebar-nav .nav-num{display:none}
  .sidebar-nav a.active::before{display:none}
  .main{margin-left:0}
  .appbar-date,.crumb span,.crumb i{display:none}
  .crumb b{overflow:hidden;text-overflow:ellipsis}
  .appbar-right{gap:.6rem}
  .appbar-site{display:inline-flex;align-items:center;min-height:44px;padding:0 .8rem}
  .btn{min-height:44px}
  .btn-sm{min-height:40px}
  /* 16px: di bawah itu Safari iPhone memperbesar halaman saat kolom disentuh */
  .content input:not([type=checkbox]):not([type=radio]):not([type=file]),.content select,.content textarea{font-size:1rem}
  .stats{grid-template-columns:1fr 1fr}
  .stat{min-height:0;gap:.6rem;padding:1rem 1.1rem;border-top:1px solid var(--line);margin-top:-1px}
  .stat::after{display:none}
  .stat span{padding-right:0}
  .stat:last-child:nth-child(odd){grid-column:1/-1}
  .table td:first-child{white-space:nowrap}
  .table td:first-child a{display:inline-block;padding:.75rem 0}
  .content{padding:1.5rem 1rem 3rem}
  .form-grid{grid-template-columns:1fr}
}
</style>
<?php require __DIR__ . '/count-up.php'; ?>
</head>
<body>
<a href="#main" class="skip-link">Lewati ke konten utama</a>
<aside class="sidebar">
  <div class="sb-brand">
    <a href="<?= APP_URL ?>/" class="sidebar-logo" aria-label="BTMD — ke situs">btmd<span>.</span></a>
    <span class="sb-role"><?= e($shellLabel ?? 'Admin') ?></span>
    <a href="<?= APP_URL ?>/logout" class="sb-logout">Keluar</a>
  </div>
  <div class="sb-label">Menu</div>
  <ul class="sidebar-nav">
    <?php $navI = 0; foreach ($adminNav as $key => [$label, $href]): $navI++; ?>
      <li>
        <a href="<?= $href ?>" class="<?= $activeAdmin === $key ? 'active' : '' ?>"<?= $activeAdmin === $key ? ' aria-current="page"' : '' ?>>
          <span class="nav-num"><?= sprintf('%02d', $navI) ?></span><span><?= e($label) ?></span>
          <?php if (!empty($navBadges[$key])): ?><span class="nav-badge"><?= (int) $navBadges[$key] ?></span><?php endif; ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <script>
  { // HP: menu bergulir ke samping, jadi halaman aktif digeser ke dalam layar
    const nav = document.querySelector('.sidebar-nav'), on = nav.querySelector('.active');
    if (on) nav.scrollLeft = on.offsetLeft - nav.offsetLeft - 48;
  }
  </script>
  <div class="sidebar-footer">
    <?php if ($avatar = Session::get('user_avatar')): ?>
      <img class="sb-avatar" src="<?= APP_URL ?>/uploads/<?= e($avatar) ?>" alt="" width="38" height="38">
    <?php else: ?>
      <div class="sb-avatar" aria-hidden="true"><?= e($initials ?: 'B') ?></div>
    <?php endif; ?>
    <div class="sidebar-user">
      <b><?= e($userName) ?></b>
      <?= e(RolePermission::ROLES[Session::get('user_role')] ?? '') ?>
    </div>
    <a href="<?= APP_URL ?>/logout" class="sidebar-logout" title="Keluar" aria-label="Keluar"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg></a>
  </div>
</aside>
<main class="main" id="main">
  <div class="appbar">
    <div class="crumb"><span>BTMD</span><i>/</i><span><?= e($shellLabel ?? 'Admin') ?></span><i>/</i><b><?= e($pageTitle) ?></b></div>
    <div class="appbar-right">
      <span class="appbar-date"><?= date('d.m.Y') ?></span>
      <?php if (isset($recentNotifications)) require VIEW_PATH . '/partials/notification-bell.php'; ?>
      <a href="<?= APP_URL ?>/" class="appbar-site">Lihat situs ↗</a>
    </div>
  </div>
  <div class="content">
  <div class="topbar">
    <div>
      <div class="topbar-kicker"><?= e($pageKicker ?? ($shellLabel ?? 'Admin')) ?></div>
      <h1><?= e($pageTitle) ?></h1>
      <?php if (!empty($pageSubtitle)): ?><div class="sub"><?= e($pageSubtitle) ?></div><?php endif; ?>
    </div>
    <?php if (!empty($pageActions)): ?>
      <div class="page-actions"><?= $pageActions ?></div>
    <?php endif; ?>
  </div>

  <?php if ($successMsg): ?>
    <div class="alert alert-success" role="status"><?= e($successMsg) ?></div>
  <?php endif; ?>
  <?php if ($errorMsg): ?>
    <div class="alert alert-error" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>
