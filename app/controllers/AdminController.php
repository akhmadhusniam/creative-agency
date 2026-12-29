<?php
// ============================================================
//  app/controllers/AdminController.php
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/models/User.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';
require_once ROOT_PATH . '/app/helpers/Site.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';
require_once ROOT_PATH . '/app/helpers/AuditLog.php';

class AdminController
{
    private PDO $db;
    private User $userModel;

    public function __construct()
    {
        $this->db = db();
        $this->userModel = new User();
        Session::start();
        // cs ikut masuk; tiap method memeriksa permission-nya sendiri (lihat RolePermission).
        Session::requireRole(['admin', 'owner', 'cs']);
    }

    /**
     * Dashboard Admin/Owner dengan role-based view
     */
    public function dashboard(): void
    {
        Session::requirePermission('view_all_dashboards');
        $userRole = Session::userRole();
        
        // Statistik umum
        $totalOrdersStmt = $this->db->query('SELECT COUNT(*) AS total FROM orders');
        $totalOrders = $totalOrdersStmt->fetchColumn();

        $pendingOrdersStmt = $this->db->query('SELECT COUNT(*) AS total FROM orders WHERE status = "pending"');
        $pendingOrders = $pendingOrdersStmt->fetchColumn();

        $paidOrdersStmt = $this->db->query('
            SELECT COUNT(*) AS total FROM orders o
            JOIN payments p ON o.id = p.order_id
            WHERE p.status = "paid"
        ');
        $paidOrders = $paidOrdersStmt->fetchColumn();

        $recentOrders = $this->db->query('
            SELECT o.*, u.name, u.phone, s.name AS service_name, 
                   d.name AS designer_name, m.name AS manager_name
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN users m ON o.manager_id = m.id
            ORDER BY o.created_at DESC
            LIMIT 10
        ')->fetchAll();

        // Staff stats
        $staffStats = $this->db->query('
            SELECT role, COUNT(*) AS count
            FROM users
            WHERE role IN ("designer", "manager", "finance", "cs", "admin", "owner")
            AND is_active = 1
            GROUP BY role
        ')->fetchAll();

        $title = 'Admin Dashboard';
        require VIEW_PATH . '/admin/dashboard.php';
    }

    /**
     * Kelola Orders dengan assignment
     */
    public function orders(): void
    {
        Session::requirePermission('view_orders');
        [$search, $like] = search_query();
        $statusFilter = in_array($_GET['status'] ?? '', ORDER_STATUSES, true) ? $_GET['status'] : '';
        $stmt = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name, 
                   d.name AS designer_name, m.name AS manager_name,
                   COUNT(DISTINCT p.id) AS payment_count,
                   (SELECT p2.status FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1) AS payment_status
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN users m ON o.manager_id = m.id
            LEFT JOIN payments p ON o.id = p.order_id
            WHERE (o.order_code LIKE ? OR u.name LIKE ? OR u.email LIKE ?) AND (? = "" OR o.status = ?)
            GROUP BY o.id
            ORDER BY o.created_at DESC, o.id DESC
            LIMIT ' . LIST_LIMIT);
        $stmt->execute([$like, $like, $like, $statusFilter, $statusFilter]);
        $orders = $stmt->fetchAll();

        $title = 'Kelola Pesanan';
        require VIEW_PATH . '/admin/orders.php';
    }

    /**
     * Form pesanan baru — admin mencatat pesanan setelah konsultasi (kontak/WhatsApp).
     */
    public function createOrder(): void
    {
        Session::requirePermission('create_orders');
        $services  = $this->db->query('SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
        $designers = $this->userModel->findByRole('designer');
        $managers  = $this->userModel->findByRole('manager');

        // ?message={id}: isi awal form dari pesan masuk, supaya data klien tidak diketik ulang.
        $prefill = [];
        if (!empty($_GET['message']) && RolePermission::can('handle_messages')) {
            $stmt = $this->db->prepare('SELECT * FROM messages WHERE id = ?');
            $stmt->execute([(int) $_GET['message']]);
            if ($m = $stmt->fetch()) {
                $about = array_filter(['Layanan' => $m['subject'], 'Perusahaan' => $m['company'], 'Budget' => $m['budget']]);
                $lines = array_map(static fn($label, $value) => "$label: $value", array_keys($about), $about);
                $prefill = [
                    'client_name' => $m['name'], 'client_email' => $m['email'], 'client_phone' => $m['phone'],
                    'brief' => ($lines ? implode("\n", $lines) . "\n\n" : '') . $m['body'],
                ];
            }
        }

        $title = 'Buat Pesanan';
        require VIEW_PATH . '/admin/order-form.php';
    }

    /**
     * Simpan pesanan baru + tagihan manual (dikonfirmasi finance lewat /finance/payments).
     */
    public function storeOrder(): void
    {
        Session::requirePermission('create_orders');
        verifyCsrf();

        $in = array_map(static fn($v) => is_string($v) ? trim($v) : '', $_POST);
        $in['status'] = 'pending';
        $fail = static function (string $msg) use ($in): never {
            Session::flash('error', $msg);
            Session::flash('old', $in);
            redirect(APP_URL . '/admin/orders/create');
        };

        $name  = $in['client_name'] ?? '';
        $email = strtolower($in['client_email'] ?? '');
        $phone = $in['client_phone'] ?? '';
        $total = $in['total'] ?? '';
        if ($name === '' || mb_strlen($name) > 100) {
            $fail('Nama klien wajib diisi (maks. 100 karakter).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $fail('Email klien tidak valid.');
        }
        if (strlen($phone) > 20) {
            $fail('Nomor WhatsApp maksimal 20 karakter.');
        }
        if (!is_numeric($total) || (float) $total <= 0 || (float) $total >= 1e10) {
            $fail('Total harga harus lebih dari 0.');
        }
        $svc = $this->db->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1');
        $svc->execute([(int) ($in['service_id'] ?? 0)]);
        if (!$svc->fetchColumn()) {
            $fail('Pilih layanan yang aktif.');
        }
        if ($error = orderUpdateError($in) ?? revisionLimitError($in['max_revisions'] ?? '', 0)) {
            $fail($error);
        }

        $client = $this->userModel->findByEmail($email);
        if ($client && $client['role'] !== 'client') {
            $fail('Email ini milik akun staf. Gunakan email klien.');
        }

        $this->db->beginTransaction();
        try {
            // Akun klien baru belum bisa login (password '!'); klien bisa memakai "lupa password" bila perlu.
            $clientId = $client ? (int) $client['id'] : $this->userModel->create([
                'name' => $name, 'email' => $email, 'password' => '!', 'phone' => $phone ?: null, 'role' => 'client',
            ]);
            $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->prepare('
                INSERT INTO orders (order_code, user_id, service_id, brief, subtotal, total, status, priority, max_revisions, deadline_date, assigned_to, manager_id)
                VALUES (?, ?, ?, ?, ?, ?, "pending", ?, ?, ?, ?, ?)
            ')->execute([
                $orderCode, $clientId, (int) $in['service_id'], $in['brief'] ?? '', $total, $total,
                $in['priority'], (int) $in['max_revisions'], ($in['deadline_date'] ?? '') ?: null, ($in['assigned_to'] ?? '') ?: null, ($in['manager_id'] ?? '') ?: null,
            ]);
            $orderId = (int) $this->db->lastInsertId();
            $this->db->prepare('INSERT INTO payments (order_id, gateway, amount, status) VALUES (?, "manual", ?, "pending")')
                     ->execute([$orderId, $total]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        foreach (['assigned_to' => 'Pesanan baru untuk Anda', 'manager_id' => 'Pesanan baru di tim Anda'] as $field => $heading) {
            if (!empty($in[$field])) {
                NotificationHelper::notify((int) $in[$field], $heading, "Order {$orderCode} menunggu konfirmasi pembayaran.", 'order', 'order', $orderId);
            }
        }
        // Akun tanpa password ('!') belum pernah masuk: jelaskan cara membuat password-nya.
        $howTo = !$client || $client['password'] === '!'
            ? "\n\nAkun Anda sudah kami buatkan dengan email {$email}. Untuk masuk pertama kali, buka halaman Login, pilih \"Lupa password\", lalu buat password lewat link yang dikirim ke email ini."
            : '';
        NotificationHelper::notify($clientId, 'Pesanan dan tagihan Anda sudah dibuat',
            "Pesanan {$orderCode} sebesar " . formatRupiah((float) $total) . ' menunggu pembayaran. Cara pembayaran dan unggah bukti transfer ada di halaman pesanan.' . $howTo,
            'order', 'order', $orderId);
        logAudit('order', $orderId, 'create', ['order_code' => $orderCode, 'client_id' => $clientId, 'total' => $total]);

        Session::flash('success', "Pesanan {$orderCode} dibuat. Tagihan menunggu konfirmasi finance.");
        redirect(APP_URL . '/admin/orders');
    }

    /**
     * Edit order dan assign designer
     */
    public function editOrder(int $id): void
    {
        Session::requirePermission('view_orders'); // tanpa manage_orders halaman ini hanya-baca
        $order = $this->db->prepare('
            SELECT o.*, u.name AS client_name, s.name AS service_name,
                   d.name AS designer_name, m.name AS manager_name,
                   (SELECT p.id FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_id,
                   (SELECT p.status FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS payment_status,
                   (SELECT p.paid_date FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS paid_date
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id
            LEFT JOIN users d ON o.assigned_to = d.id
            LEFT JOIN users m ON o.manager_id = m.id
            WHERE o.id = ?
        ');
        $order->execute([$id]);
        $order = $order->fetch();

        if (!$order) {
            Session::flash('error', 'Pesanan tidak ditemukan.');
            redirect(APP_URL . '/admin/orders');
        }

        $designers = $this->userModel->findByRole('designer');
        $managers = $this->userModel->findByRole('manager');

        $files = order_files($id);
        $clientFiles = order_files($id, true);
        $comments = order_comments($id);
        $title = (RolePermission::can('manage_orders') ? 'Edit Pesanan #' : 'Pesanan #') . e($order['order_code']);
        require VIEW_PATH . '/admin/order-edit.php';
    }

    /**
     * Update order assignment
     */
    public function updateOrder(int $id): void
    {
        Session::requirePermission('manage_orders');
        verifyCsrf();

        $back = APP_URL . '/admin/orders/' . $id . '/edit';
        $current = $this->db->prepare('SELECT status, revision_count, max_revisions, user_id, order_code, assigned_to FROM orders WHERE id = ?');
        $current->execute([$id]);
        $current = $current->fetch();
        if (!$current) {
            abort(404, 'Pesanan ini tidak ada atau sudah dihapus.');
        }
        $currentStatus = $current['status'];

        if ($error = orderUpdateError($_POST) ?? OrderState::formError(Session::userRole(), $currentStatus, $_POST['status'])
            ?? revisionLimitError($_POST['max_revisions'] ?? '', (int) $current['revision_count'])
            ?? ($_POST['status'] === 'client_review' && $currentStatus !== 'client_review' ? missing_result_error($id) : null)) {
            Session::flash('error', $error);
            redirect($back);
        }

        $assigned_to = $_POST['assigned_to'] ?? null;
        $manager_id = $_POST['manager_id'] ?? null;
        $priority = $_POST['priority'] ?? 'medium';
        $status = $_POST['status'] ?? '';
        $deadline_date = $_POST['deadline_date'] ?? null;

        $updates = [
            'priority' => $priority,
            'status'   => $status,
            'max_revisions' => (int) $_POST['max_revisions'],
        ];

        if ($assigned_to) {
            $updates['assigned_to'] = $assigned_to;
        }
        if ($manager_id) {
            $updates['manager_id'] = $manager_id;
        }
        if ($deadline_date) {
            $updates['deadline_date'] = $deadline_date;
        }

        if (!OrderState::saveForm($this->db, $id, $currentStatus, $updates)) {
            Session::flash('error', 'Status pesanan ini baru saja diubah orang lain. Periksa data terbaru lalu simpan lagi.');
            redirect($back);
        }

        logAudit('order', $id, 'update', $updates, ['status' => $currentStatus, 'max_revisions' => (int) $current['max_revisions']]);
        NotificationHelper::orderSaved($id, $currentStatus, (int) $current['assigned_to']);

        $success = 'Pesanan berhasil diperbarui.';
        // Pesanan yang sudah final tidak bisa direvisi lagi, jadi klien tidak perlu dikabari.
        if ($updates['max_revisions'] > (int) $current['max_revisions'] && OrderState::nextStates($status) !== []) {
            $left = $updates['max_revisions'] - (int) $current['revision_count'];
            NotificationHelper::notify((int) $current['user_id'], 'Jatah revisi ditambah',
                "Jatah revisi pesanan {$current['order_code']} sekarang {$updates['max_revisions']}, tersisa {$left}. Anda bisa meminta revisi di halaman pesanan saat hasilnya siap ditinjau.",
                'order', 'order', $id);
            $success .= ' Klien diberi tahu soal tambahan revisi.';
        }

        Session::flash('success', $success);
        redirect($back);
    }

    /**
     * Kelola Services
     */
    public function services(): void
    {
        Session::requirePermission('manage_services');
        $services = $this->db->query('
            SELECT s.*, sc.name AS category_name, COUNT(o.id) AS order_count
            FROM services s
            LEFT JOIN service_categories sc ON s.category_id = sc.id
            LEFT JOIN orders o ON s.id = o.service_id
            GROUP BY s.id
            ORDER BY s.sort_order, s.name
        ')->fetchAll();

        $title = 'Kelola Layanan';
        require VIEW_PATH . '/admin/services.php';
    }

    /** Form tambah paket layanan */
    public function createService(): void
    {
        Session::requirePermission('manage_services');
        $service    = null;
        $categories = $this->db->query('SELECT id, name FROM service_categories ORDER BY sort_order, name')->fetchAll();
        $title      = 'Tambah Layanan';
        require VIEW_PATH . '/admin/service-form.php';
    }

    /** Form edit paket layanan */
    public function editService(int $id): void
    {
        Session::requirePermission('manage_services');
        $service = $this->findService($id);
        $stmt = $this->db->prepare('SELECT feature FROM service_features WHERE service_id = ? ORDER BY id');
        $stmt->execute([$id]);
        $service['features'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        // Yang tampil di form = yang tampil di halaman publik (termasuk fitur bawaan dari profil paket).
        $service['features'] = implode("\n", site_service_features($service));

        $categories = $this->db->query('SELECT id, name FROM service_categories ORDER BY sort_order, name')->fetchAll();
        $title      = 'Edit Layanan';
        require VIEW_PATH . '/admin/service-form.php';
    }

    public function storeService(): void
    {
        Session::requirePermission('manage_services');
        verifyCsrf();
        $this->saveService(null, APP_URL . '/admin/services/create');
    }

    public function updateService(int $id): void
    {
        Session::requirePermission('manage_services');
        verifyCsrf();
        $this->saveService($this->findService($id), APP_URL . '/admin/services/' . $id . '/edit');
    }

    /** Tampilkan / sembunyikan paket. Tidak ada hapus: pesanan lama merujuk ke paketnya. */
    public function toggleService(int $id): void
    {
        Session::requirePermission('manage_services');
        verifyCsrf();
        $service = $this->findService($id);
        $next = $service['is_active'] ? 0 : 1;
        $this->db->prepare('UPDATE services SET is_active = ? WHERE id = ?')->execute([$next, $id]);
        logAudit('service', $id, 'toggle_active', ['is_active' => $next], ['is_active' => (int) $service['is_active']]);

        Session::flash('success', $service['name'] . ($next ? ' ditampilkan di halaman publik.' : ' disembunyikan dari halaman publik. Pesanan yang sudah ada tidak berubah.'));
        redirect(APP_URL . '/admin/services');
    }

    private function findService(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = ?');
        $stmt->execute([$id]);
        $service = $stmt->fetch();
        if (!$service) {
            Session::flash('error', 'Layanan tidak ditemukan.');
            redirect(APP_URL . '/admin/services');
        }
        return $service;
    }

    /** Validasi lalu simpan paket beserta isinya; $existing null = paket baru. */
    private function saveService(?array $existing, string $formUrl): never
    {
        $in = array_map(static fn($v) => is_string($v) ? trim($v) : '', $_POST);
        $error = serviceFieldsError($in);
        if (!$error) {
            $cat = $this->db->prepare('SELECT id FROM service_categories WHERE id = ?');
            $cat->execute([(int) ($in['category_id'] ?? 0)]);
            $error = $cat->fetchColumn() ? null : 'Pilih kategori.';
        }
        if ($error) {
            Session::flash('error', $error);
            Session::flash('old', $in);
            redirect($formUrl);
        }

        $data = [
            'category_id'   => (int) $in['category_id'],
            'name'          => $in['name'],
            'short_desc'    => $in['short_desc'],
            'price'         => $in['price_type'] === 'custom' ? 0 : (int) $in['price'],
            'price_type'    => $in['price_type'],
            'delivery_days' => (int) ($in['delivery_days'] ?? 0) ?: null,
            'sort_order'    => (int) ($in['sort_order'] ?? 0),
            'is_active'     => empty($in['is_active']) ? 0 : 1,
        ];

        $this->db->beginTransaction();
        try {
            if ($existing) {
                // Slug tidak pernah berubah: dipakai tautan publik, site_service_profile(), dan pricing_stage*.sql.
                $id = (int) $existing['id'];
                $this->db->prepare('
                    UPDATE services SET category_id = :category_id, name = :name, short_desc = :short_desc, price = :price,
                        price_type = :price_type, delivery_days = :delivery_days, sort_order = :sort_order, is_active = :is_active
                    WHERE id = :id
                ')->execute($data + ['id' => $id]);
                $this->db->prepare('DELETE FROM service_features WHERE service_id = ?')->execute([$id]);
            } else {
                $this->db->prepare('
                    INSERT INTO services (category_id, name, slug, short_desc, price, price_type, delivery_days, sort_order, is_active)
                    VALUES (:category_id, :name, :slug, :short_desc, :price, :price_type, :delivery_days, :sort_order, :is_active)
                ')->execute($data + ['slug' => $this->uniqueSlug('services', $in['name'])]);
                $id = (int) $this->db->lastInsertId();
            }
            $insert = $this->db->prepare('INSERT INTO service_features (service_id, feature) VALUES (?, ?)');
            foreach (serviceFeatures($in['features']) as $feature) {
                $insert->execute([$id, $feature]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        logAudit('service', $id, $existing ? 'update' : 'create', $data, $existing ? array_intersect_key($existing, $data) : null);
        Session::flash('success', $existing ? 'Perubahan layanan disimpan.' : 'Layanan ditambahkan.');
        redirect(APP_URL . '/admin/services');
    }

    /**
     * Kelola Portfolio
     */
    public function portfolio(): void
    {
        Session::requirePermission('manage_portfolio');
        $portfolio = $this->db->query('
            SELECT p.*, sc.name AS category_name
            FROM portfolio p
            LEFT JOIN service_categories sc ON p.category_id = sc.id
            ORDER BY p.sort_order, p.id DESC
        ')->fetchAll();

        $title = 'Kelola Portfolio';
        require VIEW_PATH . '/admin/portfolio.php';
    }

    /**
     * Form tambah portfolio
     */
    public function createPortfolio(): void
    {
        Session::requirePermission('manage_portfolio');

        $categories = $this->db->query('
            SELECT id, name FROM service_categories ORDER BY sort_order, name
        ')->fetchAll();

        $portfolio  = null;
        $isEdit     = false;
        $formAction = APP_URL . '/admin/portfolio';
        $title      = 'Tambah Portfolio';

        require VIEW_PATH . '/admin/portfolio-form.php';
    }

    /**
     * Simpan portfolio baru
     */
    public function storePortfolio(): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();

        $data = $this->portfolioPayload();
        if ($data === null) {
            redirect(APP_URL . '/admin/portfolio/create');
        }

        $upload = $this->handlePortfolioCover();
        if ($upload['error'] !== null) {
            Session::flash('errors', ['cover_image' => [$upload['error']]]);
            Session::flash('old', $_POST);
            redirect(APP_URL . '/admin/portfolio/create');
        }
        $data['cover_image'] = $upload['path'] ?? '';

        try {
            $stmt = $this->db->prepare('
                INSERT INTO portfolio
                    (category_id, title, slug, client_name, year, description,
                     challenge, solution, result, services_used, duration,
                     cover_image, tags, meta_title, meta_description,
                     is_featured, is_published, is_sample, sort_order)
                VALUES
                    (:category_id, :title, :slug, :client_name, :year, :description,
                     :challenge, :solution, :result, :services_used, :duration,
                     :cover_image, :tags, :meta_title, :meta_description,
                     :is_featured, :is_published, :is_sample, :sort_order)
            ');
            $stmt->execute($data);
        } catch (PDOException $e) {
            error_log('[portfolio.store] ' . $e->getMessage());
            $this->deletePortfolioCover($data['cover_image']);
            Session::flash('error', 'Portfolio gagal disimpan. Periksa kembali data Anda.');
            Session::flash('old', $_POST);
            redirect(APP_URL . '/admin/portfolio/create');
        }

        $id = (int) $this->db->lastInsertId();
        logAudit('portfolio', $id, 'create', [
            'title'  => $data['title'],
            'slug'   => $data['slug'],
            'status' => $data['is_published'] ? 'published' : 'draft',
        ]);

        Session::flash('success', 'Portfolio berhasil ditambahkan.');
        redirect(APP_URL . '/admin/portfolio');
    }

    /**
     * Form edit portfolio
     */
    public function editPortfolio(int $id): void
    {
        Session::requirePermission('manage_portfolio');

        $stmt = $this->db->prepare('SELECT * FROM portfolio WHERE id = ?');
        $stmt->execute([$id]);
        $portfolio = $stmt->fetch();

        if (!$portfolio) {
            Session::flash('error', 'Portfolio tidak ditemukan.');
            redirect(APP_URL . '/admin/portfolio');
        }

        $categories = $this->db->query('
            SELECT id, name FROM service_categories ORDER BY sort_order, name
        ')->fetchAll();

        $isEdit     = true;
        $formAction = APP_URL . '/admin/portfolio/' . $id . '/update';
        $title      = 'Edit Portfolio';

        require VIEW_PATH . '/admin/portfolio-form.php';
    }

    /**
     * Simpan perubahan portfolio
     */
    public function updatePortfolio(int $id): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();

        $stmt = $this->db->prepare('SELECT * FROM portfolio WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            Session::flash('error', 'Portfolio tidak ditemukan.');
            redirect(APP_URL . '/admin/portfolio');
        }

        $data = $this->portfolioPayload($id);
        if ($data === null) {
            redirect(APP_URL . '/admin/portfolio/' . $id . '/edit');
        }

        $upload = $this->handlePortfolioCover();
        if ($upload['error'] !== null) {
            Session::flash('errors', ['cover_image' => [$upload['error']]]);
            Session::flash('old', $_POST);
            redirect(APP_URL . '/admin/portfolio/' . $id . '/edit');
        }

        $oldCover = (string) $existing['cover_image'];
        $newCover = $oldCover;

        if ($upload['path'] !== null) {
            $newCover = $upload['path'];
        } elseif (!empty($_POST['remove_cover'])) {
            $newCover = '';
        }
        $data['cover_image'] = $newCover;

        try {
            $stmt = $this->db->prepare('
                UPDATE portfolio SET
                    category_id = :category_id, title = :title, slug = :slug,
                    client_name = :client_name, year = :year, description = :description,
                    challenge = :challenge, solution = :solution, result = :result,
                    services_used = :services_used, duration = :duration,
                    cover_image = :cover_image, tags = :tags,
                    meta_title = :meta_title, meta_description = :meta_description,
                    is_featured = :is_featured, is_published = :is_published,
                    is_sample = :is_sample, sort_order = :sort_order
                WHERE id = :id
            ');
            $data['id'] = $id;
            $stmt->execute($data);
        } catch (PDOException $e) {
            error_log('[portfolio.update] ' . $e->getMessage());
            $this->deletePortfolioCover((string) $upload['path']);
            Session::flash('error', 'Perubahan gagal disimpan. Periksa kembali data Anda.');
            Session::flash('old', $_POST);
            redirect(APP_URL . '/admin/portfolio/' . $id . '/edit');
        }

        if ($newCover !== $oldCover) {
            $this->deletePortfolioCover($oldCover);
        }

        logAudit('portfolio', $id, 'update', [
            'title'  => $data['title'],
            'slug'   => $data['slug'],
            'status' => $data['is_published'] ? 'published' : 'draft',
        ], [
            'title'  => $existing['title'],
            'slug'   => $existing['slug'],
            'status' => $existing['is_published'] ? 'published' : 'draft',
        ]);

        Session::flash('success', 'Perubahan portfolio berhasil disimpan.');
        redirect(APP_URL . '/admin/portfolio');
    }

    /**
     * Hapus portfolio
     */
    public function deletePortfolio(int $id): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();

        $stmt = $this->db->prepare('SELECT title, slug, cover_image FROM portfolio WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            Session::flash('error', 'Portfolio tidak ditemukan.');
            redirect(APP_URL . '/admin/portfolio');
        }

        $this->db->prepare('DELETE FROM portfolio WHERE id = ?')->execute([$id]);
        $this->deletePortfolioCover((string) $existing['cover_image']);

        logAudit('portfolio', $id, 'delete', [], [
            'title' => $existing['title'],
            'slug'  => $existing['slug'],
        ]);

        Session::flash('success', 'Portfolio berhasil dihapus.');
        redirect(APP_URL . '/admin/portfolio');
    }

    /** Testimoni: ulasan klien + contoh. Izin konten publik sama dengan portfolio. */
    public function testimonials(): void
    {
        Session::requirePermission('manage_portfolio');
        $testimonials = $this->db->query('
            SELECT t.*, o.order_code FROM testimonials t
            LEFT JOIN orders o ON o.id = t.order_id
            ORDER BY t.is_featured = 0 AND t.is_sample = 0 DESC, t.created_at DESC
        ')->fetchAll();

        $title = 'Testimoni';
        require VIEW_PATH . '/admin/testimonials.php';
    }

    public function toggleTestimonial(int $id): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();
        $back = APP_URL . '/admin/testimonials';

        // Tampil hanya bila klien mengizinkan; penjaga ada di WHERE supaya tidak bisa dilewati.
        $stmt = $this->db->prepare('UPDATE testimonials SET is_featured = 1 - is_featured WHERE id = ? AND (consent_public = 1 OR is_featured = 1)');
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            Session::flash('error', 'Ulasan ini tidak bisa ditampilkan: klien tidak mengizinkan publikasi.');
            redirect($back);
        }
        $featured = (int) $this->db->query('SELECT is_featured FROM testimonials WHERE id = ' . $id)->fetchColumn();
        logAudit('testimonial', $id, 'toggle_featured', ['is_featured' => $featured]);

        Session::flash('success', $featured ? 'Testimoni ditampilkan di beranda.' : 'Testimoni disembunyikan dari beranda.');
        redirect($back);
    }

    public function deleteTestimonial(int $id): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();
        $stmt = $this->db->prepare('SELECT client_name, rating, order_id FROM testimonials WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if ($existing) {
            $this->db->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
            logAudit('testimonial', $id, 'delete', [], $existing);
        }
        Session::flash('success', 'Testimoni dihapus.');
        redirect(APP_URL . '/admin/testimonials');
    }

    /**
     * Toggle status publikasi portfolio
     */
    public function togglePortfolio(int $id): void
    {
        Session::requirePermission('manage_portfolio');
        verifyCsrf();

        $stmt = $this->db->prepare('SELECT is_published FROM portfolio WHERE id = ?');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            Session::flash('error', 'Portfolio tidak ditemukan.');
            redirect(APP_URL . '/admin/portfolio');
        }

        $next = $current ? 0 : 1;
        $this->db->prepare('UPDATE portfolio SET is_published = ? WHERE id = ?')->execute([$next, $id]);

        logAudit('portfolio', $id, 'toggle_publish', ['is_published' => $next], ['is_published' => (int) $current]);

        Session::flash('success', $next ? 'Portfolio dipublikasikan.' : 'Portfolio dijadikan draft.');
        redirect(APP_URL . '/admin/portfolio');
    }

    /**
     * Validasi & normalisasi input portfolio.
     * Mengembalikan null (dan menyimpan flash error) bila tidak valid.
     */
    private function portfolioPayload(int $ignoreId = 0): ?array
    {
        $v = new Validator($_POST);
        $v->required(['title', 'description'])
          ->maxLength(['title' => 120, 'client_name' => 100, 'services_used' => 255, 'duration' => 50, 'tags' => 255, 'meta_title' => 160, 'meta_description' => 255]);
        $errors = $v->errors();

        $year = null;
        $yearRaw = trim((string) ($_POST['year'] ?? ''));
        if ($yearRaw !== '') {
            if (!ctype_digit($yearRaw) || (int) $yearRaw < 1990 || (int) $yearRaw > 2100) {
                $errors['year'][] = 'Tahun harus berupa angka antara 1990 dan 2100.';
            } else {
                $year = (int) $yearRaw;
            }
        }

        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $sortOrder = max(0, min(255, $sortOrder));

        $categoryId = null;
        $categoryRaw = trim((string) ($_POST['category_id'] ?? ''));
        if ($categoryRaw !== '') {
            $check = $this->db->prepare('SELECT id FROM service_categories WHERE id = ?');
            $check->execute([(int) $categoryRaw]);
            if ($check->fetchColumn()) {
                $categoryId = (int) $categoryRaw;
            } else {
                $errors['category_id'][] = 'Kategori yang dipilih tidak valid.';
            }
        }

        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $_POST);
            return null;
        }

        $title = trim((string) $_POST['title']);
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $slug = $this->uniqueSlug('portfolio', $slugInput !== '' ? $slugInput : $title, $ignoreId);

        return [
            'category_id'      => $categoryId,
            'title'            => $title,
            'slug'             => $slug,
            'client_name'      => trim((string) ($_POST['client_name'] ?? '')) ?: null,
            'year'             => $year,
            'description'      => trim((string) $_POST['description']),
            'challenge'        => trim((string) ($_POST['challenge'] ?? '')) ?: null,
            'solution'         => trim((string) ($_POST['solution'] ?? '')) ?: null,
            'result'           => trim((string) ($_POST['result'] ?? '')) ?: null,
            'services_used'    => trim((string) ($_POST['services_used'] ?? '')) ?: null,
            'duration'         => trim((string) ($_POST['duration'] ?? '')) ?: null,
            'tags'             => trim((string) ($_POST['tags'] ?? '')) ?: null,
            'meta_title'       => trim((string) ($_POST['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')) ?: null,
            'is_featured'      => !empty($_POST['is_featured']) ? 1 : 0,
            'is_published'     => !empty($_POST['is_published']) ? 1 : 0,
            'is_sample'        => !empty($_POST['is_sample']) ? 1 : 0,
            'sort_order'       => $sortOrder,
        ];
    }

    /**
     * Buat slug unik dari judul/input, dengan suffix angka bila bentrok. $table selalu literal dari kode.
     */
    private function uniqueSlug(string $table, string $source, int $ignoreId = 0): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $source), '-'));
        if ($slug === '') {
            $slug = $table;
        }
        $slug = substr($slug, 0, 100);

        $base = $slug;
        $n = 2;
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?");

        do {
            $stmt->execute([$slug, $ignoreId]);
            $exists = (int) $stmt->fetchColumn() > 0;
            if ($exists) {
                $slug = $base . '-' . $n++;
            }
        } while ($exists);

        return $slug;
    }

    /**
     * Upload cover portfolio. Mengembalikan path relatif /uploads atau error.
     *
     * @return array{path: ?string, error: ?string}
     */
    private function handlePortfolioCover(): array
    {
        $file = $_FILES['cover_image'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Upload cover gagal. Coba lagi.'];
        }
        if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
            return ['path' => null, 'error' => 'Ukuran cover melebihi ' . MAX_UPLOAD_MB . ' MB.'];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_IMAGES, true)) {
            return ['path' => null, 'error' => 'Format cover harus JPG, PNG, WEBP, atau GIF.'];
        }
        if (@getimagesize($file['tmp_name']) === false) {
            return ['path' => null, 'error' => 'File cover tidak dikenali sebagai gambar.'];
        }

        $dir = ROOT_PATH . '/public/uploads/portfolio';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['path' => null, 'error' => 'Folder upload tidak dapat dibuat.'];
        }

        $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return ['path' => null, 'error' => 'Cover gagal disimpan di server.'];
        }

        return ['path' => 'portfolio/' . $name, 'error' => null];
    }

    /**
     * Hapus file cover lama (hanya di dalam public/uploads/portfolio).
     */
    private function deletePortfolioCover(string $path): void
    {
        if ($path === '' || !str_starts_with($path, 'portfolio/')) {
            return;
        }

        $full = ROOT_PATH . '/public/uploads/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Daftar staf + jumlah pesanan aktif yang dipegang masing-masing.
     */
    public function users(): void
    {
        Session::requirePermission('manage_users');
        $roles = "'" . implode("','", STAFF_ROLES) . "'";
        $users = $this->db->query("
            SELECT u.id, u.name, u.email, u.role, u.department, u.is_active, u.hire_date,
                   (u.twofa_enabled = 1 AND u.twofa_secret IS NOT NULL) AS has_2fa,
                   (SELECT COUNT(*) FROM orders o
                     WHERE (o.assigned_to = u.id OR o.manager_id = u.id)
                       AND o.status NOT IN ('completed', 'cancelled')) AS active_orders
            FROM users u
            WHERE u.role IN ($roles)
            ORDER BY u.is_active DESC, FIELD(u.role, 'owner', 'admin', 'manager', 'finance', 'cs', 'designer'), u.name
        ")->fetchAll();

        $title = 'Staf';
        require VIEW_PATH . '/admin/users.php';
    }

    public function createUser(): void
    {
        Session::requirePermission('manage_users');
        $user  = null;
        $roles = $this->assignableRoles();
        $title = 'Tambah Staf';
        require VIEW_PATH . '/admin/user-form.php';
    }

    /**
     * Buat akun staf tanpa password; staf mengatur password sendiri lewat link undangan.
     */
    public function storeUser(): void
    {
        Session::requirePermission('manage_users');
        verifyCsrf();

        $in = [
            'name'       => trim($_POST['name'] ?? ''),
            'email'      => strtolower(trim($_POST['email'] ?? '')),
            'role'       => $_POST['role'] ?? '',
            'department' => trim($_POST['department'] ?? ''),
            'hire_date'  => trim($_POST['hire_date'] ?? ''),
        ];
        $error = match (true) {
            $in['name'] === '' || mb_strlen($in['name']) > 100 => 'Nama wajib diisi (maks. 100 karakter).',
            !filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen($in['email']) > 150 => 'Email tidak valid.',
            default => staffChangeError(Session::userRole(), (int) Session::userId(), ['role' => $in['role'], 'name' => $in['name']], $in['role'], 0)
                ?? staffFieldsError($in)
                ?? ($this->userModel->findByEmail($in['email']) ? 'Email sudah terdaftar. Gunakan email lain.' : null),
        };
        if ($error) {
            Session::flash('error', $error);
            Session::flash('old', $in);
            redirect(APP_URL . '/admin/users/create');
        }

        $id = $this->userModel->create([
            'name'       => $in['name'],
            'email'      => $in['email'],
            'password'   => '!', // bukan hash bcrypt -> tidak bisa login sampai password diatur
            'role'       => $in['role'],
            'department' => $in['department'] ?: null,
        ]);
        if ($in['hire_date'] !== '') {
            $this->userModel->update($id, ['hire_date' => $in['hire_date']]);
        }

        logAudit('user', $id, 'create', ['role' => $in['role'], 'email' => $in['email']]);
        $this->flashInvite($id, $in['name']);
        redirect(APP_URL . '/admin/users');
    }

    public function editUser(int $id): void
    {
        Session::requirePermission('manage_users');
        $user = $this->staffOrBack($id, false);

        $user['active_orders'] = $this->activeOrderCount($id);
        $roles = $this->assignableRoles();
        $title = 'Edit Staf';
        require VIEW_PATH . '/admin/user-form.php';
    }

    /**
     * Ubah role, divisi, dan tanggal mulai kerja.
     */
    public function updateUser(int $id): void
    {
        Session::requirePermission('manage_users');
        verifyCsrf();
        $target = $this->staffOrBack($id, false);
        $back   = APP_URL . '/admin/users/' . $id . '/edit';

        $role = $_POST['role'] ?? '';
        $in   = ['department' => trim($_POST['department'] ?? ''), 'hire_date' => trim($_POST['hire_date'] ?? '')];
        $error = staffChangeError(Session::userRole(), (int) Session::userId(), $target, $role, $this->activeOrderCount($id))
            ?? staffFieldsError($in);
        if ($error) {
            Session::flash('error', $error);
            redirect($back);
        }

        $new = ['role' => $role, 'department' => $in['department'] ?: null, 'hire_date' => $in['hire_date'] ?: null];
        $this->userModel->update($id, $new);
        logAudit('user', $id, 'update_role', $new, array_intersect_key($target, $new));

        Session::flash('success', 'Data ' . $target['name'] . ' diperbarui.');
        redirect(APP_URL . '/admin/users');
    }

    /**
     * Nonaktifkan / aktifkan staf.
     */
    public function toggleUserStatus(int $id): void
    {
        Session::requirePermission('manage_users');
        verifyCsrf();
        $user = $this->staffOrBack($id, true);

        if ($user['is_active']) {
            $this->userModel->deactivate($id);
            logAudit('user', $id, 'deactivate', ['is_active' => 0], ['is_active' => 1]);
            Session::flash('success', $user['name'] . ' dinonaktifkan.');
        } else {
            $this->userModel->activate($id);
            logAudit('user', $id, 'activate', ['is_active' => 1], ['is_active' => 0]);
            Session::flash('success', $user['name'] . ' diaktifkan kembali.');
        }
        redirect(APP_URL . '/admin/users');
    }

    /**
     * Buat ulang link atur password (link lama kedaluwarsa / staf lupa password).
     */
    public function inviteUser(int $id): void
    {
        Session::requirePermission('manage_users');
        verifyCsrf();
        $user = $this->staffOrBack($id, false);

        logAudit('user', $id, 'invite', []);
        $this->flashInvite($id, $user['name']);
        redirect(APP_URL . '/admin/users');
    }

    /**
     * Staf kehilangan HP dan kode pemulihan: matikan 2FA-nya sekaligus password lamanya, lalu buat link baru.
     * Tanpa itu, siapa pun yang tahu password lama bisa memasang 2FA miliknya sendiri.
     */
    public function resetTwoFactor(int $id): void
    {
        Session::requirePermission('manage_users');
        verifyCsrf();
        $user = $this->staffOrBack($id, false);
        if ($id === (int) Session::userId()) {
            Session::flash('error', 'Anda tidak dapat mereset 2FA akun sendiri.');
            redirect(APP_URL . '/admin/users');
        }

        $this->userModel->clearTwoFactor($id);
        $this->userModel->update($id, ['password' => '!']);
        logAudit('user', $id, 'reset_2fa', []);
        $this->flashInvite($id, $user['name']);
        redirect(APP_URL . '/admin/users');
    }

    /**
     * Ambil akun staf dan cek boleh dikelola oleh user ini; kalau tidak, kembali ke daftar.
     * $toggle = cek untuk nonaktif/aktifkan (termasuk pesanan aktif saat menonaktifkan).
     */
    private function staffOrBack(int $id, bool $toggle): array
    {
        $user = $this->userModel->findById($id);
        if (!$user) {
            Session::flash('error', 'Staf tidak ditemukan.');
            redirect(APP_URL . '/admin/users');
        }
        $newRole = $toggle && $user['is_active'] ? null : $user['role'];
        $orders  = $newRole === null ? $this->activeOrderCount($id) : 0;
        if ($error = staffChangeError(Session::userRole(), (int) Session::userId(), $user, $newRole, $orders)) {
            Session::flash('error', $error);
            redirect(APP_URL . '/admin/users');
        }
        return $user;
    }

    private function activeOrderCount(int $userId): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) FROM orders
            WHERE (assigned_to = ? OR manager_id = ?) AND status NOT IN ("completed", "cancelled")
        ');
        $stmt->execute([$userId, $userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Role yang boleh dipilih: admin/owner hanya untuk owner. */
    private function assignableRoles(): array
    {
        $roles = array_intersect_key(RolePermission::getAllRoles(), array_flip(STAFF_ROLES));
        return Session::userRole() === 'owner' ? $roles : array_diff_key($roles, ['admin' => 1, 'owner' => 1]);
    }

    /**
     * Buat token atur password (berlaku 3 hari) dan tampilkan link-nya sekali ke admin.
     */
    private function flashInvite(int $userId, string $name): void
    {
        $token = bin2hex(random_bytes(32));
        $this->userModel->setResetToken($userId, $token, date('Y-m-d H:i:s', strtotime('+3 days')));
        Session::flash('invite', ['name' => $name, 'link' => APP_URL . '/reset-password?token=' . $token]);
    }

    /**
     * Halaman pengaturan situs (identitas & kontak)
     */
    public function settings(): void
    {
        Session::requirePermission('manage_settings');
        $settings = (Session::getFlash('old') ?? []) + site_settings();
        $title = 'Pengaturan Situs';
        require VIEW_PATH . '/admin/settings.php';
    }

    /**
     * Simpan perubahan pengaturan situs
     */
    public function updateSettings(): void
    {
        Session::requirePermission('manage_settings');
        verifyCsrf();

        // Whitelist key yang boleh diubah lewat form ini
        $allowedKeys = [
            'site_name', 'site_tagline', 'site_email', 'site_phone', 'site_whatsapp',
            'site_address', 'site_hours_office', 'site_hours_wa', 'site_maps_query',
            'site_meeting_url', 'site_instagram', 'site_linkedin', 'payment_info',
            'about_founded', 'about_city', 'about_heading', 'about_lead', 'about_team',
        ];
        $in = array_map(static fn($v) => is_string($v) ? trim($v) : '', array_intersect_key($_POST, array_flip($allowedKeys)));
        if ($error = settingsError($in)) {
            Session::flash('error', $error);
            Session::flash('old', $in);
            redirect(APP_URL . '/admin/settings');
        }
        $oldPaymentInfo = site_setting('payment_info');

        $stmt = $this->db->prepare('
            INSERT INTO settings (`key`, `value`) VALUES (:key, :value)
            ON DUPLICATE KEY UPDATE `value` = :value2
        ');

        foreach ($in as $key => $value) {
            $stmt->execute(['key' => $key, 'value' => $value, 'value2' => $value]);
        }

        if (function_exists('logAudit')) {
            logAudit('settings', 0, 'update', ['keys' => $allowedKeys]);
            // Rekening tujuan diganti = uang klien pindah arah; nilai lama & baru harus bisa dilacak.
            $newPaymentInfo = $in['payment_info'] ?? $oldPaymentInfo;
            if ($newPaymentInfo !== $oldPaymentInfo) {
                logAudit('settings', 0, 'update_payment_info', ['payment_info' => $newPaymentInfo], ['payment_info' => $oldPaymentInfo]);
            }
        }

        Session::flash('success', 'Pengaturan berhasil disimpan.');
        redirect(APP_URL . '/admin/settings');
    }

    /**
     * Viewer audit log — untuk admin/owner memantau aksi sensitif
     */
    public function auditLogs(): void
    {
        Session::requirePermission('view_all_dashboards');
        $entityFilter = $_GET['entity_type'] ?? '';
        $dateFrom = $_GET['from'] ?? '';
        $dateTo = $_GET['to'] ?? '';

        $query = '
            SELECT a.*, u.name AS user_name, u.role AS user_role
            FROM audit_logs a
            JOIN users u ON a.user_id = u.id
            WHERE 1=1
        ';
        $params = [];

        if ($entityFilter) {
            $query .= ' AND a.entity_type = ?';
            $params[] = $entityFilter;
        }
        if ($dateFrom) {
            $query .= ' AND a.created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo) {
            $query .= ' AND a.created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }

        $query .= ' ORDER BY a.created_at DESC LIMIT 200';

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        $entityTypes = $this->db->query('SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type')
                                  ->fetchAll(PDO::FETCH_COLUMN);

        $title = 'Audit Log';
        require VIEW_PATH . '/admin/audit-logs.php';
    }

    /**
     * Inbox pesan dari form kontak publik
     */
    public function messages(): void
    {
        Session::requirePermission('handle_messages');
        $typeFilter = $_GET['type'] ?? '';
        $statusFilter = $_GET['status'] ?? '';

        $query = 'SELECT * FROM messages WHERE 1=1';
        $params = [];

        if ($typeFilter) {
            $query .= ' AND inquiry_type = ?';
            $params[] = $typeFilter;
        }
        if ($statusFilter === 'unread') {
            $query .= ' AND is_read = 0';
        } elseif ($statusFilter === 'read') {
            $query .= ' AND is_read = 1';
        }

        $query .= ' ORDER BY created_at DESC LIMIT 200';

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $messages = $stmt->fetchAll();

        $unreadMessages = $this->db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

        $title = 'Pesan Masuk';
        require VIEW_PATH . '/admin/messages.php';
    }

    /**
     * Detail satu pesan — otomatis ditandai sudah dibaca
     */
    public function viewMessage(int $id): void
    {
        Session::requirePermission('handle_messages');
        $stmt = $this->db->prepare('SELECT * FROM messages WHERE id = ?');
        $stmt->execute([$id]);
        $message = $stmt->fetch();

        if (!$message) {
            abort(404, 'Pesan ini tidak ada atau sudah dihapus.');
        }

        if (!$message['is_read']) {
            $this->db->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
            $message['is_read'] = 1;
        }

        $title = 'Detail Pesan';
        require VIEW_PATH . '/admin/message-detail.php';
    }

    /** Hapus pesan kontak (spam, atau permintaan pengirim sesuai /privacy). */
    public function deleteMessage(int $id): void
    {
        Session::requirePermission('handle_messages');
        verifyCsrf();
        $stmt = $this->db->prepare('DELETE FROM messages WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            abort(404, 'Pesan ini tidak ada atau sudah dihapus.');
        }
        // Notifikasi staf memuat nama pengirim dan awal pesannya.
        $this->db->prepare("DELETE FROM notifications WHERE related_entity_type = 'message' AND related_entity_id = ?")->execute([$id]);
        logAudit('message', $id, 'delete');

        Session::flash('success', 'Pesan dihapus.');
        redirect(APP_URL . '/admin/messages');
    }
}
