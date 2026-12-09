<?php
// app/views/client/_shell.php — shell panel (partials/admin-nav.php) dengan menu klien.
// Variabel: $activeAdmin, $pageTitle, $pageSubtitle (opsional), $pageActions (opsional)
$shellLabel = 'Klien';
$adminNav = [
    'dashboard' => ['Dashboard',    APP_URL . '/dashboard',         '▦'],
    'orders'    => ['Pesanan Saya', APP_URL . '/dashboard/orders',  '▤'],
    'profile'   => ['Profil',       APP_URL . '/dashboard/profile', '◉'],
    'notif'     => ['Notifikasi',   APP_URL . '/notifications',     '●'],
    'services'  => ['Layanan',      APP_URL . '/services',          '◈'],
    'contact'   => ['Kontak',       APP_URL . '/contact',           '✉'],
];
require VIEW_PATH . '/partials/admin-nav.php';
