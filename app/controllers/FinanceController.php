<?php
// ============================================================
//  app/controllers/FinanceController.php
//  Dashboard untuk role Finance — payment approval, invoice, revenue report
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

class FinanceController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        Session::start();
        // Finance, admin, dan owner semua boleh akses (owner/admin inherit permission finance)
        // cs hanya lolos ke invoice(); tiap method tetap memeriksa permission-nya sendiri.
        Session::requireRole(['finance', 'admin', 'owner', 'cs']);
    }

    /**
     * Dashboard Finance — ringkasan pembayaran & revenue
     */
    public function dashboard(): void
    {
        Session::requirePermission('view_all_payments');
        $totalRevenue = $this->db->query('
            SELECT COALESCE(SUM(amount - refund_amount), 0) FROM payments WHERE status IN ("paid", "refunded")
        ')->fetchColumn();

        $monthRevenue = $this->db->query('
            SELECT COALESCE(SUM(amount - refund_amount), 0) FROM payments
            WHERE status IN ("paid", "refunded") AND MONTH(paid_date) = MONTH(NOW()) AND YEAR(paid_date) = YEAR(NOW())
        ')->fetchColumn();

        // Tagihan dari pesanan yang sudah dibatalkan tidak perlu ditindaklanjuti.
        [$pendingCount, $pendingAmount] = $this->db->query('
            SELECT COUNT(*), COALESCE(SUM(p.amount), 0)
            FROM payments p JOIN orders o ON o.id = p.order_id
            WHERE p.status = "pending" AND o.status <> "cancelled"
        ')->fetch(PDO::FETCH_NUM);

        $paidCount = $this->db->query('SELECT COUNT(*) FROM payments WHERE status = "paid"')->fetchColumn();

        $statusBreakdown = $this->db->query('
            SELECT status, COUNT(*) AS total, COALESCE(SUM(amount), 0) AS amount
            FROM payments
            GROUP BY status
        ')->fetchAll();

        $recentPayments = $this->db->query('
            SELECT p.*, o.order_code, u.name AS client_name, s.name AS service_name
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            ORDER BY p.created_at DESC
            LIMIT 10
        ')->fetchAll();

        $title = 'Dashboard Finance';
        require VIEW_PATH . '/finance/dashboard.php';
    }

    /**
     * Daftar semua pembayaran, dengan filter status
     */
    public function payments(): void
    {
        Session::requirePermission('view_all_payments');
        $statusFilter = in_array($_GET['status'] ?? '', PAYMENT_STATUSES, true) ? $_GET['status'] : '';
        [$search, $like] = search_query();

        $query = '
            SELECT p.*, o.order_code, o.status AS order_status, u.name AS client_name, s.name AS service_name
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            WHERE (o.order_code LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR p.invoice_number LIKE ?) AND (? = "" OR p.status = ?)
        ';
        $params = [$like, $like, $like, $like, $statusFilter, $statusFilter];

        $stmt = $this->db->prepare($query . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . LIST_LIMIT);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();

        // Yang perlu ditindaklanjuti tidak ikut dibatasi: tagihan lama yang belum beres harus tetap terlihat.
        $stmt = $this->db->prepare($query . ' AND (p.status = "pending" OR (p.status = "paid" AND o.status = "cancelled")) ORDER BY p.created_at DESC, p.id DESC');
        $stmt->execute($params);
        $todo = $stmt->fetchAll();

        $title = 'Kelola Pembayaran';
        require VIEW_PATH . '/finance/payments.php';
    }

    /**
     * Konfirmasi pembayaran manual: catat metode, tanggal uang diterima, catatan.
     * Hanya tagihan "pending" dari pesanan yang tidak dibatalkan.
     */
    public function approvePayment(int $id): void
    {
        Session::requirePermission('approve_payments');
        verifyCsrf();
        $back = APP_URL . '/finance/payments?status=pending';

        $payment = $this->findPayment($id);
        if ($error = paymentApprovalError($_POST, date('Y-m-d'))) {
            Session::flash('error', $error);
            redirect($back);
        }

        $invoiceNumber = $payment['invoice_number'] ?: $this->generateInvoiceNumber((int) $payment['order_id']);

        // Status dicek di dalam UPDATE supaya klik ganda / tagihan gagal / pesanan batal tidak ikut lunas.
        $update = $this->db->prepare('
            UPDATE payments p JOIN orders o ON o.id = p.order_id SET
                p.status = "paid",
                p.payment_method = :method,
                p.paid_date = :paid_date,
                p.approver_id = :approver_id,
                p.invoice_number = :invoice_number,
                p.notes = :notes
            WHERE p.id = :id AND p.status = "pending" AND o.status <> "cancelled"
        ');
        $update->execute([
            'method'         => $_POST['payment_method'],
            'paid_date'      => $_POST['paid_date'] . ' ' . date('H:i:s'),
            'approver_id'    => Session::userId(),
            'invoice_number' => $invoiceNumber,
            'notes'          => trim($_POST['notes'] ?? '') ?: $payment['notes'],
            'id'             => $id,
        ]);
        if ($update->rowCount() !== 1) {
            Session::flash('error', $payment['order_status'] === 'cancelled'
                ? 'Pesanan ' . $payment['order_code'] . ' sudah dibatalkan — tagihannya tidak bisa disetujui.'
                : 'Hanya tagihan berstatus "Menunggu" yang bisa disetujui.');
            redirect($back);
        }

        // Pesanan ikut pindah ke "Siap dikerjakan" bila masih menunggu pembayaran.
        if (OrderState::apply($this->db, (int) $payment['order_id'], 'confirm_payment', Session::userRole()) !== null) {
            foreach (array_unique(array_filter([(int) $payment['assigned_to'], (int) $payment['manager_id']])) as $userId) {
                NotificationHelper::notify($userId, 'Siap dikerjakan', "Pembayaran order {$payment['order_code']} sudah lunas. Pengerjaan bisa dimulai.", 'order', 'order', (int) $payment['order_id']);
            }
        }

        NotificationHelper::notify(
            (int) $payment['user_id'],
            'Pembayaran dikonfirmasi',
            "Pembayaran untuk order {$payment['order_code']} sudah kami konfirmasi. Invoice {$invoiceNumber} tersedia.",
            'payment',
            'order',
            (int) $payment['order_id']
        );

        logAudit('payment', $id, 'approve', [
            'invoice_number' => $invoiceNumber,
            'payment_method' => $_POST['payment_method'],
            'paid_date'      => $_POST['paid_date'],
        ]);

        Session::flash('success', 'Pembayaran ' . $payment['order_code'] . ' disetujui, invoice ' . $invoiceNumber . ' dibuat.');
        redirect($back);
    }

    /**
     * Tandai tagihan gagal (klien tidak jadi membayar / transfer tidak ditemukan).
     */
    public function failPayment(int $id): void
    {
        Session::requirePermission('approve_payments');
        verifyCsrf();
        $back = APP_URL . '/finance/payments?status=pending';

        $payment = $this->findPayment($id);
        $notes = trim($_POST['notes'] ?? '');
        if (mb_strlen($notes) > 1000) {
            Session::flash('error', 'Catatan maksimal 1000 karakter.');
            redirect($back);
        }

        $stmt = $this->db->prepare('UPDATE payments SET status = "failed", approver_id = ?, notes = ? WHERE id = ? AND status = "pending"');
        $stmt->execute([Session::userId(), $notes ?: $payment['notes'], $id]);
        if ($stmt->rowCount() !== 1) {
            Session::flash('error', 'Hanya tagihan berstatus "Menunggu" yang bisa ditandai gagal.');
            redirect($back);
        }

        logAudit('payment', $id, 'fail', ['notes' => $notes]);
        // Catatan finance bersifat internal, jadi tidak ikut dikirim ke klien.
        if ($payment['order_status'] !== 'cancelled') {
            NotificationHelper::notify((int) $payment['user_id'], 'Pembayaran belum bisa dikonfirmasi',
                "Pembayaran untuk order {$payment['order_code']} belum bisa kami konfirmasi. Periksa nominal dan rekening tujuannya, lalu unggah ulang bukti transfer di halaman pesanan.",
                'payment', 'order', (int) $payment['order_id']);
        }

        Session::flash('success', 'Tagihan ' . $payment['order_code'] . ' ditandai gagal.');
        redirect($back);
    }

    public function proof(int $id): void
    {
        Session::requirePermission('view_all_payments');
        send_private_file($this->findPayment($id)['proof_path']);
    }

    /** Catat dana yang sudah ditransfer balik — hanya untuk pesanan lunas yang dibatalkan, sekali per tagihan. */
    public function refundPayment(int $id): void
    {
        Session::requirePermission('approve_payments');
        verifyCsrf();
        $back = APP_URL . '/finance/payments';

        $payment = $this->findPayment($id);
        if ($error = refundError($_POST, (float) $payment['amount'], date('Y-m-d'))) {
            Session::flash('error', $error);
            redirect($back);
        }
        $note = trim($_POST['refund_note'] ?? '');

        $stmt = $this->db->prepare('
            UPDATE payments p JOIN orders o ON o.id = p.order_id SET
                p.status = "refunded", p.refund_amount = ?, p.refund_date = ?, p.refund_note = ?
            WHERE p.id = ? AND p.status = "paid" AND o.status = "cancelled"
        ');
        $stmt->execute([$_POST['refund_amount'], $_POST['refund_date'], $note ?: null, $id]);
        if ($stmt->rowCount() !== 1) {
            Session::flash('error', 'Dana hanya bisa dikembalikan untuk pesanan lunas yang sudah dibatalkan.');
            redirect($back);
        }

        $amount = formatRupiah((float) $_POST['refund_amount']);
        NotificationHelper::notify((int) $payment['user_id'], 'Dana dikembalikan',
            "Kami sudah mentransfer {$amount} untuk pesanan {$payment['order_code']} yang dibatalkan." . ($note !== '' ? "\n\nRincian: {$note}" : ''),
            'payment', 'order', (int) $payment['order_id']);
        logAudit('payment', $id, 'refund', ['refund_amount' => $_POST['refund_amount'], 'refund_date' => $_POST['refund_date'], 'refund_note' => $note]);

        Session::flash('success', "Pengembalian dana {$payment['order_code']} sebesar {$amount} tercatat, klien diberi tahu.");
        redirect($back);
    }

    private function findPayment(int $id): array
    {
        $stmt = $this->db->prepare('
            SELECT p.*, o.status AS order_status, o.user_id, o.order_code, o.assigned_to, o.manager_id
            FROM payments p JOIN orders o ON o.id = p.order_id
            WHERE p.id = ?
        ');
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if (!$payment) {
            Session::flash('error', 'Pembayaran tidak ditemukan.');
            redirect(APP_URL . '/finance/payments');
        }
        return $payment;
    }

    /**
     * Tampilkan invoice (halaman print-friendly, bisa disimpan sebagai PDF via print browser)
     */
    public function invoice(int $id): void
    {
        Session::requirePermission('view_invoices');
        $stmt = $this->db->prepare('
            SELECT p.*, o.order_code, o.brief, o.total AS order_total,
                   u.name AS client_name, u.email AS client_email, u.phone AS client_phone,
                   s.name AS service_name
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            WHERE p.id = ?
        ');
        $stmt->execute([$id]);
        $payment = $stmt->fetch();

        if (!$payment) {
            abort(404, 'Invoice ini tidak ada atau pembayarannya sudah dihapus.');
        }

        // Belum lunas = tagihan; nomor invoice baru dibuat saat pembayaran disetujui (GET tidak menulis data).
        $isPaid = in_array($payment['status'], ['paid', 'refunded'], true);
        $title  = $isPaid ? 'Invoice ' . $payment['invoice_number'] : 'Tagihan ' . $payment['order_code'];
        require VIEW_PATH . '/finance/invoice.php';
    }

    /**
     * Laporan revenue — bulanan & per layanan
     */
    public function reports(): void
    {
        Session::requirePermission('view_financial_reports');
        $monthlyRevenue = $this->db->query('
            SELECT DATE_FORMAT(paid_date, "%Y-%m") AS month, SUM(amount - refund_amount) AS total, COUNT(*) AS count
            FROM payments
            WHERE status IN ("paid", "refunded") AND amount > refund_amount AND paid_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(paid_date, "%Y-%m")
            ORDER BY month ASC
        ')->fetchAll();

        $revenueByService = $this->db->query('
            SELECT s.name AS service_name, SUM(p.amount - p.refund_amount) AS total, COUNT(*) AS count
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN services s ON o.service_id = s.id
            WHERE p.status IN ("paid", "refunded") AND p.amount > p.refund_amount
            GROUP BY s.id
            ORDER BY total DESC
            LIMIT 10
        ')->fetchAll();

        $topClients = $this->db->query('
            SELECT u.name AS client_name, SUM(p.amount - p.refund_amount) AS total, COUNT(*) AS count
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            WHERE p.status IN ("paid", "refunded") AND p.amount > p.refund_amount
            GROUP BY u.id
            ORDER BY total DESC
            LIMIT 10
        ')->fetchAll();

        $title = 'Laporan Revenue';
        require VIEW_PATH . '/finance/reports.php';
    }

    private function generateInvoiceNumber(int $orderId): string
    {
        return 'INV-' . date('Ymd') . '-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
    }
}
