<?php
// ============================================================
//  app/controllers/DesignerController.php
//  Dashboard untuk Designer/Staff
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/models/User.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';

class DesignerController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        Session::start();
        Session::requireRole('designer');
    }

    /**
     * Dashboard Designer - Tampilkan order yang di-assign
     */
    public function dashboard(): void
    {
        Session::requirePermission('view_assigned_orders');
        $userId = Session::userId();

        // Order yang di-assign ke designer ini
        $assignedOrders = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   m.name AS manager_name, p.status AS payment_status
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users m ON o.manager_id = m.id
            LEFT JOIN payments p ON o.id = p.order_id
            WHERE o.assigned_to = ? AND o.status != "cancelled"
            ORDER BY o.priority DESC, o.deadline_date ASC
        ');
        $assignedOrders->execute([$userId]);
        $assignedOrders = $assignedOrders->fetchAll();

        // Count orders by status
        $statusCounts = $this->db->prepare('
            SELECT status, COUNT(*) AS count
            FROM orders
            WHERE assigned_to = ? AND status != "cancelled"
            GROUP BY status
        ');
        $statusCounts->execute([$userId]);
        $statusCounts = $statusCounts->fetchAll(PDO::FETCH_KEY_PAIR);

        // Urgency count
        $urgentCount = $this->db->prepare('
            SELECT COUNT(*) FROM orders
            WHERE assigned_to = ? AND priority IN ("high", "urgent")
            AND status IN ("pending", "confirmed", "in_progress")
        ');
        $urgentCount->execute([$userId]);
        $urgentCount = $urgentCount->fetchColumn();

        // Overdue count
        $overdueCount = $this->db->prepare('
            SELECT COUNT(*) FROM orders
            WHERE assigned_to = ? AND deadline_date < NOW()
            AND status NOT IN ("completed", "cancelled")
        ');
        $overdueCount->execute([$userId]);
        $overdueCount = $overdueCount->fetchColumn();

        $title = 'Designer Dashboard - Pesanan Saya';
        $unreadCount = NotificationHelper::unreadCount($userId);
        $recentNotifications = NotificationHelper::recent($userId);
        require VIEW_PATH . '/designer/dashboard.php';
    }

    /**
     * Lihat detail order
     */
    public function viewOrder(int $id): void
    {
        Session::requirePermission('view_assigned_orders');
        $userId = Session::userId();

        // Cek apakah designer ini memiliki akses ke order ini
        if (!RolePermission::canAccessOrder($id)) {
            http_response_code(403);
            die('Anda tidak memiliki akses ke pesanan ini.');
        }

        $order = $this->db->prepare('
            SELECT o.*, u.name AS client_name, u.email AS client_email, u.phone,
                   s.name AS service_name, s.description, m.name AS manager_name,
                   p.status AS payment_status, p.id AS payment_id
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users m ON o.manager_id = m.id
            LEFT JOIN payments p ON o.id = p.order_id
            WHERE o.id = ? AND o.assigned_to = ?
        ');
        $order->execute([$id, $userId]);
        $order = $order->fetch();

        if (!$order) {
            Session::flash('error', 'Pesanan tidak ditemukan.');
            redirect(APP_URL . '/designer/dashboard');
        }

        $attachments = $this->db->prepare('
            SELECT a.id, a.original_name, a.file_path, a.file_size, a.created_at, u.name AS uploader_name
            FROM order_attachments a
            JOIN users u ON a.uploaded_by = u.id
            WHERE a.order_id = ?
            ORDER BY a.created_at DESC
        ');
        $attachments->execute([$id]);
        $attachments = $attachments->fetchAll();

        $title = 'Pesanan #' . $order['order_code'];
        $unreadCount = NotificationHelper::unreadCount($userId);
        $recentNotifications = NotificationHelper::recent($userId);
        require VIEW_PATH . '/designer/order-detail.php';
    }

    /**
     * Update status order
     */
    public function updateOrderStatus(int $id): void
    {
        Session::requirePermission('edit_assigned_orders');
        verifyCsrf();
        $userId = Session::userId();

        // Cek akses
        $stmt = $this->db->prepare('SELECT assigned_to FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if (!$order || $order['assigned_to'] != $userId) {
            http_response_code(403);
            die('Anda tidak memiliki akses mengubah pesanan ini.');
        }

        $status = $_POST['status'] ?? '';
        $allowedStatuses = ['confirmed', 'in_progress', 'revision', 'completed'];

        if (!in_array($status, $allowedStatuses)) {
            Session::flash('error', 'Status tidak valid.');
            redirectBack(APP_URL . '/designer/orders/' . $id);
        }

        $stmt = $this->db->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$status, $id]);

        require_once ROOT_PATH . '/app/helpers/AuditLog.php';
        logAudit('order', $id, 'status_update', ['status' => $status]);

        Session::flash('success', 'Status pesanan berhasil diperbarui.');
        redirectBack(APP_URL . '/designer/orders/' . $id);
    }

    /**
     * Upload revisi/assets
     */
    public function uploadAsset(int $orderId): void
    {
        Session::requirePermission('upload_assets');
        verifyCsrf();
        $userId = Session::userId();
        $back   = APP_URL . '/designer/orders/' . $orderId;

        // Cek akses
        if (!RolePermission::canAccessOrder($orderId)) {
            http_response_code(403);
            die('Akses ditolak.');
        }

        if (!isset($_FILES['asset']) || $_FILES['asset']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'File wajib dipilih.');
            redirectBack($back);
        }

        $file = $_FILES['asset'];

        // Batas ukuran: 10MB
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            Session::flash('error', 'Ukuran file maksimal 10MB.');
            redirectBack($back);
        }

        // Whitelist ekstensi — file eksekusi (php, html, js, dll) TIDAK diizinkan sama sekali,
        // supaya folder upload publik tidak bisa dipakai menjalankan kode.
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip', 'psd', 'ai', 'fig'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            Session::flash('error', 'Tipe file tidak diizinkan. Gunakan: ' . implode(', ', $allowedExtensions) . '.');
            redirectBack($back);
        }

        // Verifikasi MIME type sebenarnya (bukan cuma percaya ekstensi/nama file dari client),
        // supaya file .php yang di-rename jadi .jpg tetap ketolak.
        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'application/zip', 'application/x-zip-compressed',
            // psd/ai/fig sering terbaca sebagai octet-stream oleh finfo, jadi diizinkan sebagai fallback
            'application/octet-stream',
        ];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, $allowedMimes, true)) {
            Session::flash('error', 'File tidak valid atau rusak.');
            redirectBack($back);
        }

        // Simpan di luar document root: file klien tidak boleh bisa diunduh
        // hanya dengan menebak/membagikan URL. Unduhan lewat OrderFileController.
        $relativeDir = 'order-assets/' . $orderId;
        $uploadDir   = PRIVATE_UPLOAD_PATH . '/' . $relativeDir . '/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
            Session::flash('error', 'Folder penyimpanan tidak bisa dibuat.');
            redirectBack($back);
        }

        // Nama file acak (bukan dari input user) — hindari path traversal & penebakan nama file
        $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
        $filePath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            Session::flash('error', 'Gagal upload file.');
            redirectBack($back);
        }

        // Simpan path ke database
        $originalName = mb_substr(basename((string) $file['name']), 0, 255);
        $stmt = $this->db->prepare('
            INSERT INTO order_attachments (order_id, uploaded_by, file_path, original_name, mime_type, file_size, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ');
        $stmt->execute([$orderId, $userId, $relativeDir . '/' . $fileName, $originalName, $mimeType, (int) $file['size']]);

        require_once ROOT_PATH . '/app/helpers/AuditLog.php';
        logAudit('order', $orderId, 'upload_asset', ['file' => $originalName]);

        Session::flash('success', 'File berhasil diunggah.');
        redirectBack($back);
    }

    /**
     * Lihat list pesanan yang pending review
     */
    public function pendingReview(): void
    {
        Session::requirePermission('view_assigned_orders');
        $userId = Session::userId();

        $orders = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   m.name AS manager_name
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users m ON o.manager_id = m.id
            WHERE o.assigned_to = ? AND o.status IN ("in_progress", "revision")
            ORDER BY o.updated_at DESC
        ');
        $orders->execute([$userId]);
        $orders = $orders->fetchAll();

        $title = 'Pesanan Pending Review';
        $unreadCount = NotificationHelper::unreadCount($userId);
        $recentNotifications = NotificationHelper::recent($userId);
        require VIEW_PATH . '/designer/pending-review.php';
    }
}
