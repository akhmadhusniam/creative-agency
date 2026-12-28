<?php
// ============================================================
//  app/controllers/ClientController.php
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/models/User.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

class ClientController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        Session::start();
        Session::requireLogin();
    }

    public function dashboard(): void
    {
        // Menu situs publik menautkan ke /dashboard untuk semua akun; staf diteruskan ke portalnya sendiri.
        require_once ROOT_PATH . '/app/helpers/RolePermission.php';
        if (Session::userRole() !== 'client') {
            redirect(RolePermission::getDashboardUrl((string) Session::userRole()));
        }
        Session::requirePermission('view_own_orders');
        $userId = Session::userId();
        $orders = $this->db->prepare('
            SELECT o.*, s.name AS service_name
            FROM orders o
            JOIN services s ON o.service_id = s.id
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
            LIMIT 10
        ');
        $orders->execute([$userId]);
        $orders = $orders->fetchAll();

        $title = 'Dashboard';
        require VIEW_PATH . '/client/dashboard.php';
    }

    public function orders(): void
    {
        Session::requirePermission('view_own_orders');
        $userId = Session::userId();
        $orders = $this->db->prepare('
            SELECT o.*, s.name AS service_name, p.status AS payment_status
            FROM orders o
            JOIN services s ON o.service_id = s.id
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
        ');
        $orders->execute([$userId]);
        $orders = $orders->fetchAll();

        $title = 'Pesanan Saya';
        require VIEW_PATH . '/client/orders.php';
    }

    public function orderDetail(int $id): void
    {
        Session::requirePermission('view_own_orders');
        $order = $this->ownOrder($id);
        $files = in_array($order['status'], CLIENT_FILE_STATUSES, true) ? order_files($id) : [];
        $clientFiles = order_files($id, true);
        $comments = order_comments($id);
        $testimonial = null;
        if ($order['status'] === 'completed') {
            $t = $this->db->prepare('SELECT * FROM testimonials WHERE order_id = ?');
            $t->execute([$id]);
            $testimonial = $t->fetch() ?: null;
        }
        $title = 'Pesanan ' . $order['order_code'];
        require VIEW_PATH . '/client/order-detail.php';
    }

    /** Klien mengirim bahan kerja (logo, foto, teks) selama pesanan belum selesai atau dibatalkan. */
    public function uploadFile(int $id): void
    {
        Session::requirePermission('view_own_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);
        $back  = APP_URL . '/dashboard/orders/' . $id . '#bahan';

        if (OrderState::nextStates($order['status']) === []) {
            Session::flash('error', 'Pesanan ini sudah ditutup, jadi bahan tidak bisa dikirim lagi.');
            redirect($back);
        }
        if (count(order_files($id, true)) >= CLIENT_FILES_MAX) {
            Session::flash('error', 'Maksimal ' . CLIENT_FILES_MAX . ' file per pesanan. Hubungi kami bila masih ada bahan lain.');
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
        logAudit('order', $id, 'upload_client_file', ['file' => $name]);
        $this->notifyTeam($order, 'Bahan baru dari klien', "{$order['client_name']} mengirim {$name} untuk order {$order['order_code']}.", 'order');

        Session::flash('success', "File {$name} terkirim ke tim kami.");
        redirect($back);
    }

    /** Klien menyetujui hasil (→ selesai) atau minta revisi dengan catatan, dalam batas jatah revisi. */
    public function reviewResult(int $id): void
    {
        Session::requirePermission('view_own_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);
        $back  = APP_URL . '/dashboard/orders/' . $id;
        $code  = $order['order_code'];

        if (($_POST['action'] ?? '') === 'approve') {
            if (OrderState::apply($this->db, $id, 'complete', 'client') === null) {
                Session::flash('error', 'Pesanan ini tidak sedang menunggu persetujuan Anda.');
                redirect($back);
            }
            $this->notifyTeam($order, 'Klien menyetujui hasil', "Klien menyetujui hasil order {$code}. Pesanan selesai.");
            Session::flash('success', 'Terima kasih! Pesanan selesai, file hasil bisa diunduh kapan saja.');
            redirect($back);
        }

        $note = trim((string) ($_POST['note'] ?? ''));
        if (mb_strlen($note) < 10 || mb_strlen($note) > 2000) {
            Session::flash('error', 'Jelaskan bagian yang perlu direvisi (10–2000 karakter).');
            redirect($back);
        }
        if ((int) $order['revision_count'] >= (int) $order['max_revisions']) {
            Session::flash('error', 'Jatah revisi untuk pesanan ini sudah habis. Hubungi kami untuk revisi tambahan.');
            redirect($back);
        }
        // apply() hanya berhasil sekali per putaran, jadi klik ganda tidak menambah hitungan revisi dua kali.
        if (OrderState::apply($this->db, $id, 'client_revision', 'client') === null) {
            Session::flash('error', 'Pesanan ini tidak sedang menunggu persetujuan Anda.');
            redirect($back);
        }
        $this->db->prepare('UPDATE orders SET revision_count = revision_count + 1, revision_note = ? WHERE id = ?')->execute([$note, $id]);
        $this->notifyTeam($order, 'Klien minta revisi', "Klien minta revisi order {$code}: " . mb_strimwidth($note, 0, 120, '…'));

        Session::flash('success', 'Permintaan revisi terkirim. Desainer akan mengerjakannya kembali.');
        redirect($back);
    }

    /** Ulasan klien untuk pesanan yang selesai — satu per pesanan, ditinjau admin sebelum tampil. */
    public function submitTestimonial(int $id): void
    {
        Session::requirePermission('view_own_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);
        $back  = APP_URL . '/dashboard/orders/' . $id . '#ulasan';

        $rating  = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $content = trim((string) ($_POST['content'] ?? ''));
        $titleIn = trim((string) ($_POST['client_title'] ?? ''));
        $error = match (true) {
            $order['status'] !== 'completed'                          => 'Ulasan bisa diberikan setelah pesanan selesai.',
            $rating === false                                         => 'Pilih rating 1 sampai 5 bintang.',
            mb_strlen($content) < 20 || mb_strlen($content) > 1000    => 'Tulis ulasan 20–1000 karakter.',
            mb_strlen($titleIn) > 100                                 => 'Jabatan/perusahaan maksimal 100 karakter.',
            default                                                   => null,
        };
        if ($error !== null) {
            Session::flash('error', $error);
            redirect($back);
        }

        try {
            $this->db->prepare('
                INSERT INTO testimonials (user_id, order_id, client_name, client_title, content, rating, is_featured, is_sample, consent_public)
                VALUES (?, ?, ?, ?, ?, ?, 0, 0, ?)
            ')->execute([Session::userId(), $id, $order['client_name'], $titleIn ?: null, $content, $rating, empty($_POST['consent_public']) ? 0 : 1]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') { // 23000 = unique order_id: ulasan untuk pesanan ini sudah ada
                throw $e;
            }
            Session::flash('error', 'Anda sudah memberi ulasan untuk pesanan ini.');
            redirect($back);
        }
        $testimonialId = (int) $this->db->lastInsertId();

        foreach ($this->db->query('SELECT id FROM users WHERE role IN ("admin", "owner") AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
            NotificationHelper::notify((int) $adminId, 'Ulasan baru', "{$order['client_name']} memberi {$rating}★ untuk order {$order['order_code']}.", 'system', 'testimonial', $testimonialId);
        }

        Session::flash('success', 'Terima kasih atas ulasannya!');
        redirect($back);
    }

    /** Beri tahu designer dan manager pesanan (atau semua manager bila belum ditentukan). */
    private function notifyTeam(array $order, string $title, string $message, string $type = 'approval'): void
    {
        $ids = array_filter([(int) $order['assigned_to'], (int) $order['manager_id']]);
        if (!$order['manager_id']) {
            $ids = array_merge($ids, $this->db->query('SELECT id FROM users WHERE role = "manager" AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN));
        }
        foreach (array_unique(array_map('intval', $ids)) as $userId) {
            NotificationHelper::notify($userId, $title, $message, $type, 'order', (int) $order['id']);
        }
    }

    public function invoice(int $id): void
    {
        Session::requirePermission('view_own_orders');
        $order = $this->ownOrder($id);
        if (empty($order['payment_id'])) {
            abort(404, 'Tagihan untuk pesanan ini belum dibuat.');
        }
        $stmt = $this->db->prepare('SELECT * FROM payments WHERE id = ?');
        $stmt->execute([$order['payment_id']]);
        // Kolom yang dipakai finance/invoice.php, diisi dari pesanan milik klien sendiri.
        $payment = $stmt->fetch() + [
            'order_code' => $order['order_code'], 'brief' => $order['brief'], 'service_name' => $order['service_name'],
            'client_name' => $order['client_name'], 'client_email' => $order['client_email'], 'client_phone' => $order['client_phone'],
        ];
        $title = in_array($payment['status'], ['paid', 'refunded'], true) ? 'Invoice ' . $payment['invoice_number'] : 'Tagihan ' . $order['order_code'];
        require VIEW_PATH . '/finance/invoice.php';
    }

    public function uploadProof(int $id): void
    {
        Session::requirePermission('view_own_orders');
        verifyCsrf();
        $order = $this->ownOrder($id);
        $back  = APP_URL . '/dashboard/orders/' . $id;

        if (!in_array($order['payment_status'], ['pending', 'failed'], true) || $order['status'] === 'cancelled') {
            Session::flash('error', 'Bukti transfer hanya bisa diunggah untuk tagihan yang belum lunas.');
            redirect($back);
        }
        $upload = store_payment_proof($_FILES['proof'] ?? null);
        if ($upload['error'] !== null) {
            Session::flash('error', $upload['error']);
            redirect($back);
        }

        // Status dicek lagi di UPDATE: finance bisa saja menyetujui tagihan saat file sedang diunggah.
        // Bukti baru untuk tagihan yang ditandai gagal membuka lagi tagihannya.
        $stmt = $this->db->prepare('UPDATE payments SET proof_path = ?, proof_uploaded_at = NOW(), status = "pending" WHERE id = ? AND status IN ("pending", "failed")');
        $stmt->execute([$upload['path'], $order['payment_id']]);
        if ($stmt->rowCount() !== 1) {
            @unlink(ROOT_PATH . '/storage/' . $upload['path']);
            Session::flash('error', 'Status tagihan sudah berubah. Muat ulang halaman ini.');
            redirect($back);
        }
        if ($old = private_file($order['proof_path'])) {
            @unlink($old);
        }

        $approvers = $this->db->query('SELECT id FROM users WHERE is_active = 1 AND role IN ("finance", "admin", "owner")')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($approvers as $userId) {
            NotificationHelper::notify((int) $userId, 'Bukti transfer masuk', "Klien mengunggah bukti transfer untuk order {$order['order_code']}.", 'payment', 'payment', (int) $order['payment_id']);
        }
        logAudit('payment', (int) $order['payment_id'], 'upload_proof', ['order_code' => $order['order_code']]);

        Session::flash('success', 'Bukti transfer terkirim. Finance akan mengonfirmasi pembayaran Anda.');
        redirect($back);
    }

    public function proof(int $id): void
    {
        Session::requirePermission('view_own_orders');
        send_private_file($this->ownOrder($id)['proof_path']);
    }

    /** Pesanan milik klien yang login; pesanan orang lain = 404 agar ID tidak bisa ditebak. */
    private function ownOrder(int $id): array
    {
        $stmt = $this->db->prepare('
            SELECT o.*, s.name AS service_name, s.slug AS service_slug,
                   u.name AS client_name, u.email AS client_email, u.phone AS client_phone,
                   p.id AS payment_id, p.status AS payment_status, p.amount AS payment_amount,
                   p.proof_path, p.proof_uploaded_at, p.refund_amount, p.refund_date, p.refund_note
            FROM orders o
            JOIN services s ON o.service_id = s.id
            JOIN users u ON o.user_id = u.id
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.id = ? AND o.user_id = ?
        ');
        $stmt->execute([$id, Session::userId()]);
        return $stmt->fetch() ?: abort(404, 'Pesanan tidak ditemukan.');
    }

    public function profile(): void
    {
        Session::requirePermission('edit_profile');
        $userId = Session::userId();
        $userModel = new User();
        $user = $userModel->findById($userId);

        $title = 'Profil Saya';
        $success = Session::getFlash('success');
        require VIEW_PATH . '/client/profile.php';
    }

    public function updateProfile(): void
    {
        Session::requirePermission('edit_profile');
        verifyCsrf();
        $userId = Session::userId();

        $v = new Validator($_POST);
        $v->required(['name'])->maxLength(['name' => 100, 'phone' => 20]);

        if (!$v->passes()) {
            Session::flash('errors', $v->errors());
            redirect(APP_URL . '/dashboard/profile');
        }

        $userModel = new User();
        $data = ['name' => trim($_POST['name'])];
        if (!empty($_POST['phone'])) {
            $data['phone'] = trim($_POST['phone']);
        }
        // Update password jika diisi — wajib konfirmasi password lama agar sesi yang
        // tertinggal terbuka tidak bisa dipakai mengambil alih akun.
        if (!empty($_POST['password'])) {
            $current = $userModel->findById($userId);
            if (!$current || !password_verify($_POST['current_password'] ?? '', $current['password'])) {
                Session::flash('error', 'Password saat ini salah.');
                redirect(APP_URL . '/dashboard/profile');
            }
            if (mb_strlen($_POST['password']) < 8) {
                Session::flash('error', 'Password minimal 8 karakter.');
                redirect(APP_URL . '/dashboard/profile');
            }
            $data['password'] = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        // Avatar: file baru menggantikan yang lama; centang "hapus" mengosongkan.
        $oldAvatar = $userModel->findById($userId)['avatar'] ?? null;
        if (($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = store_avatar($_FILES['avatar']);
            if ($upload['error'] !== null) {
                Session::flash('error', 'Foto profil: ' . $upload['error']);
                redirect(APP_URL . '/dashboard/profile');
            }
            $data['avatar'] = $upload['path'];
        } elseif (!empty($_POST['remove_avatar'])) {
            $data['avatar'] = null;
        }

        $userModel->update($userId, $data);
        if (array_key_exists('avatar', $data)) {
            delete_avatar($oldAvatar);
            Session::set('user_avatar', $data['avatar']);
        }
        if (isset($data['password'])) {
            Session::set('user_password_mark', Session::passwordMark($data['password'])); // perangkat ini tetap masuk
        }
        Session::set('user_name', $data['name']);
        Session::flash('success', 'Profil berhasil diperbarui.');
        redirect(APP_URL . '/dashboard/profile');
    }
}
