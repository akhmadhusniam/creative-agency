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
                $sent = MailHelper::sendNotification($user['email'], $user['name'], $title, (string) $message,
                    self::linkFor(['related_entity_type' => $relatedType, 'related_entity_id' => $relatedId], 'client'));
                if (!$sent) {
                    self::mailFailed($user['name'], $title, $relatedType, $relatedId);
                }
            }
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan notifikasi menggagalkan alur utama (checkout, assign, dll)
            error_log('[NotificationHelper] notify gagal: ' . $e->getMessage());
        }
    }

    /** Email gagal terkirim: minta staf menyampaikannya dengan cara lain. CS hanya bisa membuka pesanan, bukan data akun. */
    public static function mailFailed(string $name, string $subject, ?string $relatedType, ?int $relatedId): void
    {
        $roles = $relatedType === 'order' ? '"cs", "admin", "owner"' : '"admin", "owner"';
        foreach (db()->query("SELECT id FROM users WHERE role IN ($roles) AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN) as $userId) {
            self::notify((int) $userId, 'Email gagal terkirim', "Email \"{$subject}\" untuk {$name} tidak terkirim. Hubungi langsung lewat WhatsApp atau telepon. Bila terjadi berulang, pengaturan SMTP perlu diperiksa.",
                'system', $relatedType, $relatedId);
        }
    }

    /** Setelah form edit pesanan disimpan: kabari designer baru, lalu semua pihak bila statusnya berpindah. */
    public static function orderSaved(int $orderId, string $oldStatus, int $oldDesigner): void
    {
        $stmt = db()->prepare('SELECT order_code, status, priority, assigned_to FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if ($order['assigned_to'] && (int) $order['assigned_to'] !== $oldDesigner && OrderState::nextStates($order['status']) !== []) {
            self::notify((int) $order['assigned_to'], 'Tugas baru ditugaskan', "Kamu ditugaskan mengerjakan order {$order['order_code']}. Prioritas: "
                . (ORDER_PRIORITY_LABELS[$order['priority']] ?? $order['priority']) . '.', 'assignment', 'order', $orderId);
        }
        if ($order['status'] !== $oldStatus) {
            self::orderMoved($orderId, $order['status']);
        }
    }

    /** Kabari klien dan designer bahwa staf memindahkan pesanan ke $status. */
    public static function orderMoved(int $orderId, string $status): void
    {
        if ($status === 'cancelled') {
            self::orderCancelled($orderId);
            return;
        }
        // status => [judul+pesan untuk klien, judul+pesan untuk designer]
        $messages = [
            'client_review' => [['Hasil siap ditinjau', 'Hasil order %s siap. Setujui atau minta revisi di halaman pesanan Anda.'],
                                ['Lolos review', 'Order %s lolos review manager, menunggu persetujuan klien.']],
            'revision'      => [['Order direvisi', 'Order %s perlu revisi. Tim kami sedang mengerjakannya kembali.'],
                                ['Perlu revisi', 'Manager meminta revisi untuk order %s.']],
            'completed'     => [['Order selesai', 'Order %s selesai. File hasil bisa diunduh di halaman pesanan Anda.'],
                                ['Order selesai', 'Order %s ditandai selesai.']],
        ][$status] ?? null;
        if ($messages === null) {
            return;
        }
        $stmt = db()->prepare('SELECT order_code, user_id, assigned_to FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        [$toClient, $toDesigner] = $messages;
        self::notify((int) $order['user_id'], $toClient[0], sprintf($toClient[1], $order['order_code']), 'approval', 'order', $orderId);
        if ($order['assigned_to']) {
            self::notify((int) $order['assigned_to'], $toDesigner[0], sprintf($toDesigner[1], $order['order_code']), 'approval', 'order', $orderId);
        }
    }

    /** Kabari klien dan designer bahwa pesanan dibatalkan; finance juga bila uangnya sudah masuk. */
    private static function orderCancelled(int $orderId): void
    {
        $order = db()->prepare('SELECT o.order_code, o.user_id, o.assigned_to, p.id AS payment_id, p.status AS payment_status
            FROM orders o LEFT JOIN payments p ON p.order_id = o.id WHERE o.id = ?');
        $order->execute([$orderId]);
        $order = $order->fetch();
        $refundDue = $order['payment_status'] === 'paid';
        self::notify((int) $order['user_id'], 'Pesanan dibatalkan', "Pesanan {$order['order_code']} dibatalkan. "
            . ($refundDue ? 'Pengembalian dana Anda kami proses sesuai Syarat Layanan.' : 'Hubungi kami bila ada pertanyaan.'), 'order', 'order', $orderId);
        if ($order['assigned_to']) {
            self::notify((int) $order['assigned_to'], 'Pesanan dibatalkan', "Order {$order['order_code']} dibatalkan. Pengerjaannya bisa dihentikan.", 'order', 'order', $orderId);
        }
        if ($refundDue) {
            $finance = db()->query('SELECT id FROM users WHERE role = "finance" AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN)
                ?: db()->query('SELECT id FROM users WHERE role IN ("admin", "owner") AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($finance as $userId) {
                self::notify((int) $userId, 'Perlu pengembalian dana', "Order {$order['order_code']} sudah lunas lalu dibatalkan. Transfer dananya, lalu catat di halaman pembayaran.", 'payment', 'payment', (int) $order['payment_id']);
            }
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
            'client' => APP_URL . '/admin/clients/' . $id,
            'staff' => APP_URL . '/admin/users',
            'message' => APP_URL . '/admin/messages/' . $id,
            'payment' => match ($userRole) {
                'finance', 'admin', 'owner' => APP_URL . '/finance/payments',
                default => APP_URL . '/dashboard',
            },
            default => APP_URL,
        };
    }
}
