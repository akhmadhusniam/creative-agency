<?php
// ============================================================
//  app/controllers/ClientDataController.php — data pribadi klien
//  Memenuhi janji di /privacy: melihat, menyalin, dan menghapus data atas permintaan klien.
//  Tabel baru yang menyimpan data klien wajib ditambahkan ke export() dan erase().
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/models/User.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

class ClientDataController
{
    /** Email pengganti akun yang datanya sudah dihapus. */
    private const ERASED = "CONCAT('klien-', u.id, '@dihapus.invalid')";

    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        Session::start();
        Session::requirePermission('manage_users');
    }

    public function index(): void
    {
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $like   = '%' . addcslashes($search, '%_\\') . '%';
        $clients = $this->rows("
            SELECT u.id, u.name, u.email, u.phone, u.created_at, COUNT(o.id) AS order_count, MAX(o.created_at) AS last_order
            FROM users u LEFT JOIN orders o ON o.user_id = u.id
            WHERE u.role = 'client' AND u.email <> " . self::ERASED . ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)
            GROUP BY u.id ORDER BY u.created_at DESC, u.id DESC LIMIT 200
        ', [$like, $like, $like]);

        $title = 'Klien';
        require VIEW_PATH . '/admin/clients.php';
    }

    public function show(int $id): void
    {
        $client = $this->clientOr404($id);
        $orders = $this->rows('
            SELECT o.id, o.order_code, o.status, o.total, o.created_at, s.name AS service_name, p.status AS payment_status
            FROM orders o JOIN services s ON s.id = o.service_id LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC
        ', [$id]);
        $messages = $this->messages($client);
        $activeOrders = count(array_filter($orders, static fn($o) => !in_array($o['status'], ['completed', 'cancelled'], true)));
        $refundDue = array_filter($orders, static fn($o) => $o['status'] === 'cancelled' && $o['payment_status'] === 'paid');

        $title = $client['name'];
        require VIEW_PATH . '/admin/client-detail.php';
    }

    /** Salinan data klien dalam satu file JSON. Catatan internal tim tidak ikut. */
    public function export(int $id): never
    {
        $client = $this->clientOr404($id);
        $orders = $this->rows('
            SELECT o.id, o.order_code, s.name AS service, o.brief, o.status, o.total, o.revision_note, o.created_at,
                   p.status AS payment_status, p.payment_method, p.invoice_number, p.paid_date, p.proof_uploaded_at,
                   p.refund_amount, p.refund_date, p.refund_note
            FROM orders o JOIN services s ON s.id = o.service_id LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.user_id = ? ORDER BY o.id
        ', [$id]);
        foreach ($orders as &$order) {
            $orderId = $order['id'];
            unset($order['id']);
            $order['comments'] = array_map(static fn($c) => ['author' => $c['author_name'], 'body' => $c['body'], 'created_at' => $c['created_at']], order_comments($orderId));
            $files = array_merge(order_files($orderId, true), in_array($order['status'], CLIENT_FILE_STATUSES, true) ? order_files($orderId) : []);
            $order['files'] = array_map(static fn($f) => ['name' => $f['original_name'], 'size_bytes' => $f['size_bytes'], 'created_at' => $f['created_at']], $files);
        }
        unset($order);

        $data = [
            'exported_at' => date('c'),
            'profile'  => array_intersect_key($client, array_flip(['name', 'email', 'phone', 'created_at'])) + ['has_photo' => !empty($client['avatar'])],
            'orders'   => $orders,
            'messages' => $this->messages($client),
            'reviews'  => $this->rows('SELECT client_name, client_title, content, rating, consent_public, created_at FROM testimonials WHERE user_id = ?', [$id]),
            'notifications' => $this->rows('SELECT title, message, created_at FROM notifications WHERE user_id = ? ORDER BY id', [$id]),
            'activity' => $this->rows('SELECT action, ip_address, user_agent, created_at FROM audit_logs WHERE user_id = ? ORDER BY id', [$id]),
        ];
        logAudit('user', $id, 'export_data');

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="data-klien-' . $id . '-' . date('Ymd') . '.json"');
        header('Cache-Control: private, no-store');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * Hapus data pribadi klien. Baris akun dan pesanan tetap ada tanpa identitas, karena pembukuan
     * dan audit log menunjuk ke sana. Pembayaran yang uangnya sudah masuk disimpan utuh beserta buktinya.
     */
    public function erase(int $id): void
    {
        verifyCsrf();
        $client = $this->clientOr404($id);
        $back = APP_URL . '/admin/clients/' . $id;
        $typed = is_string($_POST['confirm_email'] ?? null) ? strtolower(trim($_POST['confirm_email'])) : '';
        if ($typed !== strtolower($client['email'])) {
            Session::flash('error', 'Email konfirmasi tidak sama. Tidak ada data yang dihapus.');
            redirect($back);
        }

        $mine = 'SELECT id FROM orders WHERE user_id = ?';
        $this->db->beginTransaction();
        try {
            $active = $this->rows("SELECT status FROM orders WHERE user_id = ? FOR UPDATE", [$id]);
            if (array_diff(array_column($active, 'status'), ['completed', 'cancelled'])) {
                $this->db->rollBack();
                Session::flash('error', 'Klien ini masih punya pesanan berjalan. Selesaikan atau batalkan dulu pesanannya.');
                redirect($back);
            }
            $unpaid = "order_id IN ($mine) AND status NOT IN ('paid', 'refunded')";
            $paths = array_column(array_merge(
                $this->rows("SELECT path FROM order_files WHERE order_id IN ($mine)", [$id]),
                $this->rows("SELECT proof_path AS path FROM payments WHERE proof_path IS NOT NULL AND $unpaid", [$id])
            ), 'path');

            // Notifikasi staf memuat nama klien, jadi dihapus sebelum baris yang ditunjuknya hilang.
            $this->run("DELETE FROM notifications WHERE user_id = ?
                OR (related_entity_type = 'order' AND related_entity_id IN ($mine))
                OR (related_entity_type = 'payment' AND related_entity_id IN (SELECT id FROM payments WHERE order_id IN ($mine)))
                OR (related_entity_type = 'testimonial' AND related_entity_id IN (SELECT id FROM testimonials WHERE user_id = ? OR order_id IN ($mine)))
                OR (related_entity_type = 'message' AND related_entity_id IN (SELECT id FROM messages WHERE user_id = ? OR email = ?))",
                [$id, $id, $id, $id, $id, $id, $client['email']]);
            $this->run('DELETE FROM messages WHERE user_id = ? OR email = ?', [$id, $client['email']]);
            $this->run("DELETE FROM testimonials WHERE user_id = ? OR order_id IN ($mine)", [$id, $id]);
            $this->run("DELETE FROM order_comments WHERE order_id IN ($mine)", [$id]);
            $this->run("DELETE FROM order_files WHERE order_id IN ($mine)", [$id]);
            $this->run("UPDATE payments SET proof_path = NULL, proof_uploaded_at = NULL, gateway_payload = NULL, notes = NULL WHERE $unpaid", [$id]);
            $this->run('UPDATE orders SET brief = NULL, attachments = NULL, notes = NULL, revision_note = NULL WHERE user_id = ?', [$id]);

            // Audit log: jejak aksinya tetap, isi yang mengenali klien (IP, browser, nama file, nama pengulas) hilang.
            $this->run('UPDATE audit_logs SET ip_address = NULL, user_agent = NULL, old_values = NULL, new_values = NULL WHERE user_id = ?', [$id]);
            $this->run("UPDATE audit_logs SET old_values = NULL, new_values = NULL
                WHERE (entity_type = 'order' AND action IN ('upload_file', 'delete_file') AND entity_id IN ($mine))
                   OR (entity_type = 'testimonial' AND action = 'delete' AND JSON_VALUE(old_values, '$.order_id') IN ($mine))", [$id, $id]);

            (new User())->update($id, [
                'name' => 'Klien dihapus', 'email' => "klien-$id@dihapus.invalid", 'password' => '!', 'phone' => null, 'avatar' => null,
                'department' => null, 'is_active' => 0, 'is_verified' => 0, 'verify_token' => null, 'reset_token' => null, 'reset_expires' => null,
                'twofa_secret' => null, 'twofa_enabled' => 0, 'twofa_recovery' => null, 'failed_logins' => 0, 'locked_until' => null,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // File dihapus setelah commit: bila transaksi gagal, pesanan tidak kehilangan filenya.
        delete_avatar($client['avatar']);
        $left = (int) ($client['avatar'] && is_file(ROOT_PATH . '/public/uploads/' . $client['avatar']));
        foreach ($paths as $path) {
            $full = private_file($path);
            if ($full !== null && !@unlink($full)) {
                $left++;
                error_log("Hapus data klien #$id: file $path gagal dihapus");
            }
        }
        logAudit('user', $id, 'erase_data');

        if ($left > 0) {
            Session::flash('error', "Data klien dihapus, tetapi $left file gagal dihapus dari server. Nama filenya ada di log error.");
        } else {
            Session::flash('success', 'Data klien dihapus. Catatan pembayaran yang sudah lunas tetap disimpan tanpa nama klien.');
        }
        redirect(APP_URL . '/admin/clients');
    }

    private function clientOr404(int $id): array
    {
        return $this->rows("SELECT u.* FROM users u WHERE u.id = ? AND u.role = 'client' AND u.email <> " . self::ERASED, [$id])[0]
            ?? abort(404, 'Klien tidak ditemukan.');
    }

    /** Pesan form kontak milik klien, termasuk yang dikirim sebelum akunnya ada. */
    private function messages(array $client): array
    {
        return $this->rows('
            SELECT id, name, email, company, phone, inquiry_type, subject, budget, body, created_at
            FROM messages WHERE user_id = ? OR email = ? ORDER BY id DESC
        ', [$client['id'], $client['email']]);
    }

    private function rows(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function run(string $sql, array $params): void
    {
        $this->db->prepare($sql)->execute($params);
    }
}
