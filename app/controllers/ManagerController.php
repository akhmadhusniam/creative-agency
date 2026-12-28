<?php
// ============================================================
//  app/controllers/ManagerController.php
//  Dashboard untuk Project Manager
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/models/User.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

class ManagerController
{
    private PDO $db;
    private User $userModel;

    public function __construct()
    {
        $this->db = db();
        $this->userModel = new User();
        Session::start();
        Session::requireRole('manager');
    }

    /**
     * Dashboard Manager - Overview semua order
     */
    public function dashboard(): void
    {
        Session::requirePermission('view_team_dashboard');

        // Angka yang perlu ditindaklanjuti manager (pesanan aktif = belum selesai/batal).
        $stats = $this->db->query('
            SELECT
                SUM(assigned_to IS NULL AND status NOT IN ("completed", "cancelled")) AS unassigned,
                SUM(status = "in_progress") AS in_progress,
                SUM(status = "revision") AS revision,
                SUM(deadline_date < CURDATE() AND status NOT IN ("completed", "cancelled")) AS overdue
            FROM orders
        ')->fetch();
        $stats = array_map('intval', $stats);

        $recentOrders = $this->db->query('
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   d.name AS designer_name, p.status AS payment_status
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN payments p ON o.id = p.order_id
            ORDER BY o.created_at DESC
            LIMIT 10
        ')->fetchAll();

        $designerWorkload = $this->workload();

        $overdueOrders = $this->db->query('
            SELECT o.*, u.name AS client_name, d.name AS designer_name
            FROM orders o
            JOIN users u ON o.user_id = u.id
            LEFT JOIN users d ON o.assigned_to = d.id
            WHERE o.deadline_date < CURDATE() AND o.status NOT IN ("completed", "cancelled")
            ORDER BY o.deadline_date ASC
        ')->fetchAll();

        $title = 'Dashboard Manager';
        require VIEW_PATH . '/manager/dashboard.php';
    }

    /**
     * Beban kerja designer aktif: hanya pesanan yang masih harus dikerjakan.
     */
    private function workload(): array
    {
        return $this->db->query('
            SELECT u.id, u.name, u.email, u.department,
                   COUNT(o.id) AS active_orders,
                   SUM(o.status = "in_progress") AS in_progress,
                   SUM(o.status = "revision") AS revision,
                   SUM(o.priority IN ("high", "urgent")) AS urgent_orders
            FROM users u
            LEFT JOIN orders o ON u.id = o.assigned_to AND o.status IN ("confirmed", "in_progress", "revision")
            WHERE u.role = "designer" AND u.is_active = 1
            GROUP BY u.id
            ORDER BY active_orders DESC, u.name
        ')->fetchAll();
    }

    /**
     * Kelola semua orders
     */
    public function orders(): void
    {
        Session::requirePermission('view_all_orders');
        $statusFilter = $_GET['status'] ?? '';
        $priorityFilter = $_GET['priority'] ?? '';

        $query = '
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   d.name AS designer_name, m.name AS manager_name,
                   COUNT(DISTINCT p.id) AS payment_count
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN users m ON o.manager_id = m.id
            LEFT JOIN payments p ON o.id = p.order_id
            WHERE 1=1
        ';

        $params = [];

        if (in_array($statusFilter, ORDER_STATUSES, true)) {
            $query .= ' AND o.status = ?';
            $params[] = $statusFilter;
        }

        if (in_array($priorityFilter, ORDER_PRIORITIES, true)) {
            $query .= ' AND o.priority = ?';
            $params[] = $priorityFilter;
        }

        $query .= ' GROUP BY o.id ORDER BY o.created_at DESC';

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $title = 'Kelola Pesanan';
        require VIEW_PATH . '/manager/orders.php';
    }

    /**
     * Edit order dan assign designer
     */
    public function editOrder(int $id): void
    {
        Session::requirePermission('assign_orders');
        $order = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   d.name AS designer_name, m.name AS manager_name,
                   p.id AS payment_id, p.status AS payment_status
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN users m ON o.manager_id = m.id
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.id = ?
        ');
        $order->execute([$id]);
        $order = $order->fetch();

        if (!$order) {
            Session::flash('error', 'Pesanan tidak ditemukan.');
            redirect(APP_URL . '/manager/orders');
        }

        $designers = $this->userModel->findByRole('designer');
        $managers = $this->userModel->findByRole('manager');

        $files = order_files($id);
        $clientFiles = order_files($id, true);
        $comments = order_comments($id);
        $title = 'Pesanan ' . $order['order_code'];
        require VIEW_PATH . '/manager/order-edit.php';
    }

    /**
     * Update order: assign designer, jadwal, dan status sesuai OrderState::formOptions().
     */
    public function updateOrder(int $id): void
    {
        Session::requirePermission('assign_orders');
        verifyCsrf();
        $back = APP_URL . '/manager/orders/' . $id . '/edit';

        $current = $this->db->prepare('SELECT assigned_to, status, order_code FROM orders WHERE id = ?');
        $current->execute([$id]);
        $current = $current->fetch();
        if (!$current) {
            Session::flash('error', 'Pesanan tidak ditemukan.');
            redirect(APP_URL . '/manager/orders');
        }

        if (empty($_POST['assigned_to'])) {
            Session::flash('error', 'Pilih designer untuk pesanan ini.');
            redirect($back);
        }
        if ($error = orderUpdateError($_POST)) {
            Session::flash('error', $error);
            redirect($back);
        }
        $status = $_POST['status'];
        if ($error = OrderState::formError('manager', $current['status'], $status)) {
            Session::flash('error', $error);
            redirect($back);
        }

        $assignedTo = (int) $_POST['assigned_to'];
        $updates = [
            'assigned_to' => $assignedTo,
            'priority'    => $_POST['priority'],
            'status'      => $status,
        ];
        if (!empty($_POST['manager_id'])) {
            $updates['manager_id'] = (int) $_POST['manager_id'];
        }
        if (!empty($_POST['deadline_date'])) {
            $updates['deadline_date'] = $_POST['deadline_date'];
        }

        if (!OrderState::saveForm($this->db, $id, $current['status'], $updates)) {
            Session::flash('error', 'Status pesanan ini baru saja diubah orang lain. Periksa data terbaru lalu simpan lagi.');
            redirect($back);
        }

        if ($status === 'cancelled' && $current['status'] !== 'cancelled') {
            NotificationHelper::orderCancelled($id);
        } elseif ($assignedTo !== (int) $current['assigned_to']) {
            // Notifikasi tugas hanya bila designer-nya berganti, bukan setiap simpan.
            NotificationHelper::notify(
                $assignedTo,
                'Tugas baru ditugaskan',
                "Kamu ditugaskan mengerjakan order {$current['order_code']}. Prioritas: " . (ORDER_PRIORITY_LABELS[$updates['priority']] ?? $updates['priority']) . '.',
                'assignment',
                'order',
                $id
            );
        }

        logAudit('order', $id, 'assign', $updates, ['status' => $current['status']]);

        Session::flash('success', 'Pesanan berhasil diperbarui.');
        redirect($back);
    }

    /**
     * approve: hasil lolos review → dikirim ke klien untuk disetujui.
     * reject: kembalikan ke designer untuk revisi internal.
     * complete: tandai selesai bila klien menyetujui di luar sistem (mis. WhatsApp).
     */
    public function approveOrder(int $id): void
    {
        Session::requirePermission('approve_completion');
        verifyCsrf();
        $back = APP_URL . '/manager/orders/' . $id . '/edit';

        // aksi => [event, judul+pesan untuk klien, judul+pesan untuk designer, flash, error bila status tidak cocok]
        $actions = [
            'approve'  => ['send_to_client', ['Hasil siap ditinjau', 'Hasil order %s siap. Setujui atau minta revisi di halaman pesanan Anda.'],
                           ['Lolos review', 'Order %s lolos review manager, menunggu persetujuan klien.'],
                           'Hasil dikirim ke klien untuk disetujui.', 'Hanya pesanan berstatus "Dikerjakan" yang bisa dikirim ke klien.'],
            'reject'   => ['request_revision', ['Order direvisi', 'Order %s perlu revisi. Tim kami sedang mengerjakannya kembali.'],
                           ['Perlu revisi', 'Manager meminta revisi untuk order %s.'],
                           'Pesanan dikembalikan ke designer untuk revisi.', 'Hanya pesanan berstatus "Dikerjakan" yang bisa dikembalikan untuk revisi.'],
            'complete' => ['complete', ['Order selesai', 'Order %s selesai. File hasil bisa diunduh di halaman pesanan Anda.'],
                           ['Order selesai', 'Order %s ditandai selesai.'],
                           'Pesanan ditandai selesai.', 'Hanya pesanan yang menunggu persetujuan klien yang bisa ditandai selesai.'],
        ];
        $action = $actions[$_POST['action'] ?? ''] ?? null;
        if ($action === null) {
            Session::flash('error', 'Aksi tidak valid.');
            redirect($back);
        }
        [$event, $toClient, $toDesigner, $success, $error] = $action;
        if (OrderState::apply($this->db, $id, $event, Session::userRole()) === null) {
            Session::flash('error', $error);
            redirect($back);
        }

        $orderRow = $this->db->prepare('SELECT user_id, assigned_to, order_code FROM orders WHERE id = ?');
        $orderRow->execute([$id]);
        $orderRow = $orderRow->fetch();

        $code = $orderRow['order_code'];
        NotificationHelper::notify((int) $orderRow['user_id'], $toClient[0], sprintf($toClient[1], $code), 'approval', 'order', $id);
        if ($orderRow['assigned_to']) {
            NotificationHelper::notify((int) $orderRow['assigned_to'], $toDesigner[0], sprintf($toDesigner[1], $code), 'approval', 'order', $id);
        }

        Session::flash('success', $success);
        redirect($back);
    }

    /**
     * View designer workload
     */
    public function teamWorkload(): void
    {
        Session::requirePermission('view_team_dashboard');
        $designers = $this->workload();

        $title = 'Beban Kerja Tim';
        require VIEW_PATH . '/manager/team-workload.php';
    }

    /**
     * Report dan analytics
     */
    public function analytics(): void
    {
        Session::requirePermission('view_team_dashboard');
        // Order completion rate
        $completeRate = $this->db->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed,
                ROUND(SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) * 100 / COUNT(*), 2) AS rate
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ')->fetch();

        // Average turnaround time
        $avgTurnaround = $this->db->query('
            SELECT 
                ROUND(AVG(DATEDIFF(updated_at, created_at)), 1) AS avg_days
            FROM orders
            WHERE status = "completed" AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ')->fetch();

        // Monthly revenue
        // Dihitung per bulan pembayaran dikonfirmasi, bukan saat tagihan dibuat.
        $monthlyRevenue = $this->db->query('
            SELECT
                DATE_FORMAT(COALESCE(p.paid_date, p.paid_at, p.created_at), "%Y-%m") AS month,
                SUM(p.amount - p.refund_amount) AS total
            FROM payments p
            WHERE p.status IN ("paid", "refunded") AND p.amount > p.refund_amount AND COALESCE(p.paid_date, p.paid_at, p.created_at) >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY month
            ORDER BY month DESC
        ')->fetchAll();

        // Performa per designer: completion rate & rata-rata waktu kerja
        $designerPerformance = $this->db->query('
            SELECT
                u.id, u.name,
                COUNT(o.id) AS total_assigned,
                SUM(CASE WHEN o.status = "completed" THEN 1 ELSE 0 END) AS completed,
                ROUND(SUM(CASE WHEN o.status = "completed" THEN 1 ELSE 0 END) * 100 / NULLIF(COUNT(o.id), 0), 1) AS completion_rate,
                ROUND(AVG(CASE WHEN o.status = "completed" THEN DATEDIFF(o.updated_at, o.created_at) END), 1) AS avg_days
            FROM users u
            LEFT JOIN orders o ON u.id = o.assigned_to AND o.status != "cancelled"
                AND o.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            WHERE u.role = "designer" AND u.is_active = 1
            GROUP BY u.id
            ORDER BY completion_rate DESC
        ')->fetchAll();

        // Order per status (untuk chart distribusi)
        $statusDistribution = $this->db->query('
            SELECT status, COUNT(*) AS total
            FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            GROUP BY status
        ')->fetchAll();

        $title = 'Analytics';
        require VIEW_PATH . '/manager/analytics.php';
    }
}
