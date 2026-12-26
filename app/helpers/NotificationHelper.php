<?php
// ============================================================
//  app/helpers/NotificationHelper.php
//  Membuat & membaca notifikasi in-app. Tabel `notifications`
//  sudah didefinisikan di database/migrations.sql.
// ============================================================

class NotificationHelper
{
    /**
     * Kirim notifikasi ke satu user.
     */
    public static function notify(
        int $userId,
        string $title,
        ?string $message = null,
        string $type = 'system',
        ?string $relatedType = null,
        ?int $relatedId = null
    ): void {
        try {
            $stmt = db()->prepare('
                INSERT INTO notifications (user_id, title, message, type, related_entity_type, related_entity_id)
                VALUES (:user_id, :title, :message, :type, :related_type, :related_id)
            ');
            $stmt->execute([
                'user_id'       => $userId,
                'title'         => $title,
                'message'       => $message,
                'type'          => $type,
                'related_type'  => $relatedType,
                'related_id'    => $relatedId,
            ]);

            // Klien jarang membuka dashboard → salinan lewat email. Staf cukup in-app (lonceng).
            $user = db()->prepare('SELECT name, email, role, is_active FROM users WHERE id = ?');
            $user->execute([$userId]);
            $user = $user->fetch();
            if ($user && $user['role'] === 'client' && $user['is_active']) {
                require_once ROOT_PATH . '/app/helpers/MailHelper.php';
                // shortcut: dikirim langsung di request (SMTP ±1–2 dtk per email); pindah ke antrean + cron bila volume naik.
                MailHelper::sendNotification($user['email'], $user['name'], $title, (string) $message,
                    self::linkFor(['related_entity_type' => $relatedType, 'related_entity_id' => $relatedId], 'client'));
            }
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan notifikasi menggagalkan alur utama (checkout, assign, dll)
            error_log('[NotificationHelper] notify gagal: ' . $e->getMessage());
        }
    }

    /** Kabari klien dan designer bahwa pesanan dibatalkan. */
    public static function orderCancelled(int $orderId): void
    {
        $order = db()->prepare('SELECT order_code, user_id, assigned_to FROM orders WHERE id = ?');
        $order->execute([$orderId]);
        $order = $order->fetch();
        self::notify((int) $order['user_id'], 'Pesanan dibatalkan', "Pesanan {$order['order_code']} dibatalkan. Hubungi kami bila ada pertanyaan.", 'order', 'order', $orderId);
        if ($order['assigned_to']) {
            self::notify((int) $order['assigned_to'], 'Pesanan dibatalkan', "Order {$order['order_code']} dibatalkan. Pengerjaannya bisa dihentikan.", 'order', 'order', $orderId);
        }
    }

    public static function unreadCount(int $userId): int
    {
        try {
            $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log('[NotificationHelper] unreadCount gagal: ' . $e->getMessage());
            return 0;
        }
    }

    public static function recent(int $userId, int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        try {
            $stmt = db()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT $limit");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            error_log('[NotificationHelper] recent gagal: ' . $e->getMessage());
            return [];
        }
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        $stmt = db()->prepare('
            UPDATE notifications SET is_read = 1, read_at = NOW()
            WHERE id = ? AND user_id = ?
        ');
        return $stmt->execute([$notificationId, $userId]);
    }

    public static function markAllRead(int $userId): bool
    {
        $stmt = db()->prepare('
            UPDATE notifications SET is_read = 1, read_at = NOW()
            WHERE user_id = ? AND is_read = 0
        ');
        return $stmt->execute([$userId]);
    }

    /**
     * Link tujuan saat notifikasi diklik, berdasarkan tipe & role user.
     */
    public static function linkFor(array $notification, string $userRole): string
    {
        $id = $notification['related_entity_id'];

        return match ($notification['related_entity_type']) {
            'order' => match ($userRole) {
                'client'   => APP_URL . '/dashboard/orders/' . $id,
                'designer' => APP_URL . '/designer/orders/' . $id,
                'manager'  => APP_URL . '/manager/orders/' . $id . '/edit',
                'admin', 'owner', 'cs' => APP_URL . '/admin/orders/' . $id . '/edit',
                default    => APP_URL,
            },
            'testimonial' => APP_URL . '/admin/testimonials',
            'message' => APP_URL . '/admin/messages/' . $id,
            'payment' => match ($userRole) {
                'finance', 'admin', 'owner' => APP_URL . '/finance/payments',
                default => APP_URL . '/dashboard',
            },
            default => APP_URL,
        };
    }
}
