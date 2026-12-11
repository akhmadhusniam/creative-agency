<?php
// ============================================================
//  app/controllers/CommentController.php — diskusi per pesanan
//  Akses mengikuti RolePermission::canAccessOrder: klien pesanan miliknya,
//  designer pesanan tugasnya, manager/admin/owner semua pesanan.
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';

class CommentController
{
    public function store(int $id): void
    {
        Session::start();
        Session::requireLogin();
        verifyCsrf();

        $db = db();
        $order = $db->prepare('SELECT id, order_code, user_id, assigned_to, manager_id FROM orders WHERE id = ?');
        $order->execute([$id]);
        $order = $order->fetch();
        if (!$order || !RolePermission::canAccessOrder($id)) {
            abort(404, 'Pesanan tidak ditemukan.');
        }

        $role = Session::userRole();
        $back = NotificationHelper::linkFor(['related_entity_type' => 'order', 'related_entity_id' => $id], $role) . '#komentar';
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 2000) {
            Session::flash('error', 'Komentar wajib diisi, maksimal 2000 karakter.');
            redirect($back);
        }

        $me = Session::userId();
        $db->prepare('INSERT INTO order_comments (order_id, user_id, body) VALUES (?, ?, ?)')->execute([$id, $me, $body]);

        // Semua peserta pesanan selain penulis: klien, designer, manager (atau semua manager bila belum ditentukan).
        $ids = [(int) $order['user_id'], (int) $order['assigned_to'], (int) $order['manager_id']];
        if (!$order['manager_id']) {
            $ids = array_merge($ids, $db->query('SELECT id FROM users WHERE role = "manager" AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN));
        }
        $who = Session::get('user_name') ?: 'Seseorang';
        foreach (array_diff(array_unique(array_filter(array_map('intval', $ids))), [$me]) as $userId) {
            NotificationHelper::notify($userId, 'Komentar baru', "{$who} di order {$order['order_code']}: " . mb_strimwidth($body, 0, 100, '…'), 'order', 'order', $id);
        }

        Session::flash('success', 'Komentar terkirim.');
        redirect($back);
    }
}
