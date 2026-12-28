<?php
// ============================================================
//  bin/daily.php — tugas harian, dipanggil cron (lihat deploy/setup-server.sh)
//  Janji di /terms: klien yang tidak menanggapi hasil diingatkan setelah 14 hari,
//  lalu 7 hari setelah pengingat pesanannya ditandai selesai.
//  Komentar klien dihitung sebagai tanggapan; pesanan itu dilanjutkan staf secara manual.
//  Aman dijalankan berulang.
// ============================================================
PHP_SAPI === 'cli' || exit(1);

require dirname(__DIR__) . '/config/app.php';
require ROOT_PATH . '/app/helpers/Http.php';
require ROOT_PATH . '/config/database.php';
require ROOT_PATH . '/app/helpers/Session.php';
require ROOT_PATH . '/app/helpers/Validator.php';
require ROOT_PATH . '/app/helpers/Site.php';
require ROOT_PATH . '/app/helpers/OrderState.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';

$db = db();
// updated_at = saat hasil dikirim, atau perubahan terakhir staf sesudahnya (hanya memperpanjang waktu klien).
$silent = fn(string $since) => "o.status = 'client_review' AND NOT EXISTS (
    SELECT 1 FROM order_comments c WHERE c.order_id = o.id AND c.user_id = o.user_id AND c.created_at >= $since)";

$done = $db->query("SELECT o.id, o.order_code, o.user_id, o.assigned_to, o.manager_id FROM orders o
    WHERE o.review_reminded_at <= NOW() - INTERVAL 7 DAY AND " . $silent('o.review_reminded_at'))->fetchAll();
foreach ($done as $o) {
    if (OrderState::apply($db, (int) $o['id'], 'complete', 'admin') === null) {
        continue; // klien menanggapi tepat saat tugas ini berjalan
    }
    NotificationHelper::notify((int) $o['user_id'], 'Pesanan ditandai selesai',
        "Pesanan {$o['order_code']} kami tandai selesai karena belum ada tanggapan sejak pengingat 7 hari lalu. File hasil tetap bisa diunduh di halaman pesanan.", 'order', 'order', (int) $o['id']);
    foreach (array_unique(array_filter([(int) $o['assigned_to'], (int) $o['manager_id']])) as $userId) {
        NotificationHelper::notify($userId, 'Pesanan ditandai selesai', "Order {$o['order_code']} selesai otomatis: klien tidak menanggapi sampai 7 hari setelah pengingat.", 'order', 'order', (int) $o['id']);
    }
    echo "Selesai otomatis: {$o['order_code']}\n";
}

$remind = $db->query("SELECT o.id, o.order_code, o.user_id FROM orders o
    WHERE o.review_reminded_at IS NULL AND o.updated_at <= NOW() - INTERVAL 14 DAY AND " . $silent('o.updated_at'))->fetchAll();
$mark = $db->prepare("UPDATE orders SET review_reminded_at = NOW() WHERE id = ? AND status = 'client_review' AND review_reminded_at IS NULL");
foreach ($remind as $o) {
    $mark->execute([$o['id']]); // ditandai dulu, supaya klien tidak menerima pengingat dua kali
    if ($mark->rowCount() !== 1) {
        continue;
    }
    NotificationHelper::notify((int) $o['user_id'], 'Hasil menunggu persetujuan Anda',
        "Hasil pesanan {$o['order_code']} sudah siap sejak 14 hari lalu. Setujui atau minta revisi di halaman pesanan. Bila tidak ada tanggapan dalam 7 hari, pesanan kami tandai selesai sesuai Syarat Layanan.", 'order', 'order', (int) $o['id']);
    echo "Diingatkan: {$o['order_code']}\n";
}
