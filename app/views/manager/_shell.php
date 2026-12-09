<?php
// app/views/manager/_shell.php — shell panel (partials/admin-nav.php) dengan menu manager.
// Variabel: $activeAdmin, $pageTitle, $pageSubtitle (opsional), $pageActions (opsional)
$shellLabel = 'Manager';
$adminNav = [
    'dashboard' => ['Dashboard',  APP_URL . '/manager/dashboard', '▦'],
    'orders'    => ['Pesanan',    APP_URL . '/manager/orders',    '▤'],
    'team'      => ['Tim',        APP_URL . '/manager/team',      '◉'],
    'analytics' => ['Analytics',  APP_URL . '/manager/analytics', '◧'],
    'notif'     => ['Notifikasi', APP_URL . '/notifications',     '●'],
];
require VIEW_PATH . '/partials/admin-nav.php';
