<?php
// app/views/designer/_shell.php — shell panel (partials/admin-nav.php) dengan menu designer.
// Variabel: $activeAdmin, $pageTitle, $pageSubtitle (opsional), $pageActions (opsional)
$shellLabel = 'Designer';
$adminNav = [
    'dashboard' => ['Pesanan Saya',     APP_URL . '/designer/dashboard', '▦'],
    'pending'   => ['Perlu Dikerjakan', APP_URL . '/designer/pending',   '▤'],
    'notif'     => ['Notifikasi',       APP_URL . '/notifications',      '●'],
];
require VIEW_PATH . '/partials/admin-nav.php';
