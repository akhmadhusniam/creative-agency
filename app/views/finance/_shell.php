<?php
// app/views/finance/_shell.php — shell panel (partials/admin-nav.php) dengan menu finance.
// Variabel: $activeAdmin, $pageTitle, $pageSubtitle (opsional), $pageActions (opsional)
$shellLabel = 'Finance';
$adminNav = [
    'dashboard' => ['Dashboard',  APP_URL . '/finance/dashboard', '▦'],
    'payments'  => ['Pembayaran', APP_URL . '/finance/payments',  '▤'],
    'reports'   => ['Laporan',    APP_URL . '/finance/reports',   '◧'],
    'notif'     => ['Notifikasi', APP_URL . '/notifications',     '●'],
];
require VIEW_PATH . '/partials/admin-nav.php';
