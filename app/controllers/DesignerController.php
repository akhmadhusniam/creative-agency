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
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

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

        $stmt = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name, m.name AS manager_name
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users m ON o.manager_id = m.id
            WHERE o.assigned_to = ? AND o.status != "cancelled"
            ORDER BY o.status = "completed", o.priority DESC, o.deadline_date IS NULL, o.deadline_date ASC
        ');
        $stmt->execute([$userId]);
        $assignedOrders = $stmt->fetchAll();

        // Terlambat = deadline sudah lewat (bukan hari ini) dan pesanan belum selesai.
        $today = date('Y-m-d');
        $isOverdue = static fn(array $o): bool =>
            !empty($o['deadline_date']) && $o['deadline_date'] < $today && $o['status'] !== 'completed';

        $stats = ['total' => count($assignedOrders), 'in_progress' => 0, 'urgent' => 0, 'overdue' => 0];
        foreach ($assignedOrders as $o) {
            $stats['in_progress'] += (int) ($o['status'] === 'in_progress');
            $stats['urgent']      += (int) (in_array($o['priority'], ['high', 'urgent'], true) && $o['status'] !== 'completed');
            $stats['overdue']     += (int) $isOverdue($o);
        }

        $title = 'Pesanan Saya';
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
            abort(403, 'Pesanan ini tidak ditugaskan kepada Anda.');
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

        $files = order_files($id);
        $clientFiles = order_files($id, true);
        $comments = order_comments($id);
        $title = 'Pesanan #' . e($order['order_code']);
        require VIEW_PATH . '/designer/order-detail.php';
    }

    /**
     * Designer hanya bisa memulai/melanjutkan pengerjaan. "Selesai" diputuskan manager
     * (ManagerController::approveOrder), "Siap dikerjakan" oleh finance setelah pembayaran.
     */
    public function updateOrderStatus(int $id): void
    {
        Session::requirePermission('edit_assigned_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);

        if (($_POST['status'] ?? '') !== 'in_progress'
            || OrderState::apply($this->db, $id, 'start_work', Session::userRole()) === null) {
            Session::flash('error', 'Status pesanan ini tidak bisa diubah dari halaman designer.');
            redirect(APP_URL . '/designer/orders/' . $id);
        }

        Session::flash('success', 'Pesanan ditandai sedang dikerjakan.');
        redirect(APP_URL . '/designer/orders/' . $id);
    }

    /**
     * Minta manager meninjau hasil (status tidak berubah; manager menyetujui atau minta revisi).
     */
    public function submitForReview(int $id): void
    {
        Session::requirePermission('edit_assigned_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);

        if ($order['status'] !== 'in_progress') {
            Session::flash('error', 'Hanya pesanan yang sedang dikerjakan yang bisa diajukan untuk review.');
            redirect(APP_URL . '/designer/orders/' . $id);
        }
        if (!order_files($id)) {
            Session::flash('error', 'Unggah minimal satu file hasil sebelum meminta review.');
            redirect(APP_URL . '/designer/orders/' . $id);
        }

        $managerIds = $order['manager_id']
            ? [(int) $order['manager_id']]
            : array_map('intval', array_column((new User())->findByRole('manager'), 'id'));
        foreach ($managerIds as $managerId) {
            NotificationHelper::notify(
                $managerId,
                'Siap direview',
                'Order ' . $order['order_code'] . ' siap direview oleh ' . (Session::get('user_name') ?: 'designer') . '.',
                'order',
                'order',
                $id
            );
        }
        logAudit('order', $id, 'submit_review', ['managers' => $managerIds]);

        Session::flash('success', $managerIds ? 'Manager sudah diberi tahu untuk meninjau pesanan ini.' : 'Belum ada manager aktif untuk dinotifikasi.');
        redirect(APP_URL . '/designer/orders/' . $id);
    }

    /** Unggah file hasil — hanya saat pesanan sedang dikerjakan. */
    public function uploadFile(int $id): void
    {
        Session::requirePermission('edit_assigned_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);
        $back  = APP_URL . '/designer/orders/' . $id;

        if ($order['status'] !== 'in_progress') {
            Session::flash('error', 'File hasil hanya bisa diunggah saat pesanan sedang dikerjakan.');
            redirect($back);
        }
        $upload = store_deliverable($_FILES['file'] ?? null);
        if ($upload['error'] !== null) {
            Session::flash('error', $upload['error']);
            redirect($back);
        }

        $name = clean_file_name($_FILES['file']['name'] ?? '');
        $this->db->prepare('INSERT INTO order_files (order_id, uploaded_by, path, original_name, size_bytes) VALUES (?, ?, ?, ?, ?)')
                 ->execute([$id, Session::userId(), $upload['path'], $name, (int) $_FILES['file']['size']]);
        logAudit('order', $id, 'upload_file', ['file' => $name]);

        Session::flash('success', "File {$name} terunggah.");
        redirect($back);
    }

    /** Hapus file hasil yang salah unggah — hanya selama pesanan masih dikerjakan. Bahan dari klien tidak bisa dihapus. */
    public function deleteFile(int $fileId): void
    {
        Session::requirePermission('edit_assigned_orders');
        verifyCsrf();
        $stmt = $this->db->prepare('
            SELECT f.id, f.path, f.original_name, f.order_id, o.status FROM order_files f
            JOIN orders o ON o.id = f.order_id
            WHERE f.id = ? AND o.assigned_to = ? AND NOT (f.uploaded_by <=> o.user_id)
        ');
        $stmt->execute([$fileId, Session::userId()]);
        $file = $stmt->fetch() ?: abort(404, 'File tidak ditemukan.');
        $back = APP_URL . '/designer/orders/' . $file['order_id'];

        if ($file['status'] !== 'in_progress') {
            Session::flash('error', 'File hanya bisa dihapus selama pesanan masih dikerjakan.');
            redirect($back);
        }
        $this->db->prepare('DELETE FROM order_files WHERE id = ?')->execute([$fileId]);
        if ($full = private_file($file['path'])) {
            @unlink($full);
        }
        logAudit('order', (int) $file['order_id'], 'delete_file', ['file' => $file['original_name']]);

        Session::flash('success', "File {$file['original_name']} dihapus.");
        redirect($back);
    }

    /** Pesanan milik designer yang login, atau 403. */
    private function ownOrder(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id, order_code, status, manager_id FROM orders WHERE id = ? AND assigned_to = ?');
        $stmt->execute([$id, Session::userId()]);
        $order = $stmt->fetch();
        if (!$order) {
            abort(403, 'Anda tidak bisa mengubah pesanan yang tidak ditugaskan kepada Anda.');
        }
        return $order;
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
            WHERE o.assigned_to = ? AND o.status IN ("confirmed", "in_progress", "revision")
            ORDER BY o.updated_at DESC
        ');
        $orders->execute([$userId]);
        $orders = $orders->fetchAll();

        $title = 'Perlu Dikerjakan';
        require VIEW_PATH . '/designer/pending-review.php';
    }
}
