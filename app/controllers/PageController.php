<?php
// ============================================================
//  app/controllers/PageController.php
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/Site.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';

class PageController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        Session::start();
    }

    // ---------- HOME ----------
    public function home(): void
    {
        // Layanan aktif: sumber harga terendah per kategori di beranda
        $services = $this->db->query('
            SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
            FROM services s
            JOIN service_categories sc ON s.category_id = sc.id
            WHERE s.is_active = 1
            ORDER BY s.sort_order ASC
        ')->fetchAll();

        // Portfolio featured
        $portfolio = $this->db->query('
            SELECT p.*, sc.name AS category_name, sc.slug AS category_slug
            FROM portfolio p
            LEFT JOIN service_categories sc ON p.category_id = sc.id
            WHERE p.is_featured = 1 AND p.is_published = 1 AND p.is_sample = 0
            ORDER BY p.sort_order ASC LIMIT 6
        ')->fetchAll();

        // Testimonial featured
        $testimonials = $this->db->query('
            SELECT * FROM testimonials WHERE is_featured = 1 AND is_sample = 0
            ORDER BY id DESC LIMIT 6
        ')->fetchAll();

        $title = 'Beranda';
        require VIEW_PATH . '/home.php';
    }

    // ---------- SERVICES ----------
    public function services(): void
    {
        $categories = $this->db->query('
            SELECT sc.*, COUNT(s.id) AS service_count
            FROM service_categories sc
            LEFT JOIN services s ON s.category_id = sc.id AND s.is_active = 1
            GROUP BY sc.id
            ORDER BY sc.sort_order ASC
        ')->fetchAll();

        $services = $this->db->query('
            SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
            FROM services s
            JOIN service_categories sc ON s.category_id = sc.id
            WHERE s.is_active = 1
            ORDER BY sc.sort_order, s.sort_order
        ')->fetchAll();

        // Attach maks. 4 fitur ke setiap layanan — satu query untuk semua layanan
        $featuresByService = $this->db->query(
            'SELECT service_id, feature FROM service_features ORDER BY service_id, id'
        )->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        foreach ($services as &$svc) {
            $svc['features'] = array_slice($featuresByService[$svc['id']] ?? [], 0, 4);
        }
        unset($svc);

        $title = 'Layanan Kami';
        require VIEW_PATH . '/services.php';
    }

    // ---------- SERVICE DETAIL ----------
    public function serviceDetail(string $slug): void
    {
        $stmt = $this->db->prepare('
            SELECT s.*, sc.name AS category_name, sc.slug AS category_slug
            FROM services s
            JOIN service_categories sc ON s.category_id = sc.id
            WHERE s.slug = ? AND s.is_active = 1
        ');
        $stmt->execute([$slug]);
        $service = $stmt->fetch();

        if (!$service) {
            abort(404, 'Layanan ini tidak ada atau sedang tidak ditawarkan.');
        }

        // Semua paket di kategori yang sama (termasuk paket ini) untuk kode paket & tabel pembanding.
        $siblings = $this->db->prepare('
            SELECT * FROM services WHERE category_id = ? AND is_active = 1 ORDER BY sort_order, id
        ');
        $siblings->execute([$service['category_id']]);
        $siblings = $siblings->fetchAll();

        $ids = array_column($siblings, 'id');
        $features = $this->db->prepare(
            'SELECT service_id, feature FROM service_features WHERE service_id IN ('
            . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY service_id, id'
        );
        $features->execute($ids);
        $featuresById = $features->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        foreach ($siblings as &$sibling) {
            $sibling['features'] = $featuresById[$sibling['id']] ?? [];
        }
        unset($sibling);
        $service['features'] = $featuresById[$service['id']] ?? [];

        $title = $service['name'];
        require VIEW_PATH . '/service-detail.php';
    }

    // ---------- PORTFOLIO ----------
    public function portfolio(): void
    {
        $categories = $this->db->query('
            SELECT * FROM service_categories ORDER BY sort_order
        ')->fetchAll();

        $portfolio = $this->db->query('
            SELECT p.*, sc.name AS category_name, sc.slug AS category_slug
            FROM portfolio p
            LEFT JOIN service_categories sc ON p.category_id = sc.id
            WHERE p.is_published = 1
            ORDER BY p.sort_order, p.id DESC
        ')->fetchAll();

        $title = 'Portfolio';
        require VIEW_PATH . '/portfolio.php';
    }

    // ---------- PORTFOLIO DETAIL (STUDI KASUS) ----------
    public function portfolioDetail(string $slug): void
    {
        $stmt = $this->db->prepare('
            SELECT p.*, sc.name AS category_name, sc.slug AS category_slug
            FROM portfolio p
            LEFT JOIN service_categories sc ON p.category_id = sc.id
            WHERE p.slug = ? AND p.is_published = 1
        ');
        $stmt->execute([$slug]);
        $portfolio = $stmt->fetch();

        if (!$portfolio) {
            abort(404, 'Karya ini tidak ada atau belum dipublikasikan.');
        }

        // Daftar layanan yang dipakai (dipisah koma di database)
        $portfolio['services_list'] = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($portfolio['services_used'] ?? ''))
        )));

        // Galeri gambar (JSON array path relatif terhadap /uploads)
        $portfolio['gallery'] = [];
        if (!empty($portfolio['images'])) {
            $decoded = json_decode($portfolio['images'], true);
            if (is_array($decoded)) {
                $portfolio['gallery'] = array_values(array_filter(array_map(
                    fn($img) => is_string($img) ? trim($img) : '',
                    $decoded
                )));
            }
        }

        // Karya terkait: kategori sama dulu, lalu lengkapi dari kategori lain
        $relatedStmt = $this->db->prepare('
            SELECT p.id, p.title, p.slug, p.client_name, p.cover_image, p.category_id,
                   sc.name AS category_name, sc.slug AS category_slug
            FROM portfolio p
            LEFT JOIN service_categories sc ON p.category_id = sc.id
            WHERE p.is_published = 1 AND p.id <> ?
            ORDER BY (p.category_id = ?) DESC, p.sort_order ASC, p.id DESC
            LIMIT 3
        ');
        $relatedStmt->execute([$portfolio['id'], $portfolio['category_id']]);
        $related = $relatedStmt->fetchAll();

        $coverUrl = $portfolio['cover_image'] !== ''
            ? APP_URL . '/uploads/' . ltrim($portfolio['cover_image'], '/')
            : '';

        $canonical = APP_URL . '/portfolio/' . rawurlencode($portfolio['slug']);

        $title = $portfolio['title'];
        $seo = [
            'title'       => $portfolio['meta_title'] ?: $portfolio['title'],
            'description' => $portfolio['meta_description']
                ?: mb_substr(strip_tags((string) $portfolio['description']), 0, 160),
            'canonical'   => $canonical,
            'type'        => 'article',
            'image'       => $coverUrl,
            'jsonLd'      => [
                [
                    '@context'      => 'https://schema.org',
                    '@type'         => 'CreativeWork',
                    'name'          => $portfolio['title'],
                    'headline'      => $portfolio['title'],
                    'description'   => $portfolio['meta_description'] ?: strip_tags((string) $portfolio['description']),
                    'url'           => $canonical,
                    'image'         => $coverUrl ?: null,
                    'dateCreated'   => $portfolio['year'] ? (string) $portfolio['year'] : null,
                    'keywords'      => $portfolio['tags'] ?: null,
                    'creator'       => [
                        '@type' => 'Organization',
                        'name'  => site_setting('site_name', APP_NAME),
                        'url'   => APP_URL . '/',
                    ],
                    'about'         => $portfolio['category_name'] ?: null,
                ],
                [
                    '@context'        => 'https://schema.org',
                    '@type'           => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => APP_URL . '/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Portfolio', 'item' => APP_URL . '/portfolio'],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $portfolio['title'], 'item' => $canonical],
                    ],
                ],
            ],
        ];

        require VIEW_PATH . '/portfolio-detail.php';
    }

    // ---------- ABOUT ----------
    public function about(): void
    {
        $title = 'Tentang Kami';
        require VIEW_PATH . '/about.php';
    }

    // ---------- PRIVACY ----------
    public function privacy(): void
    {
        $title = 'Kebijakan Privasi';
        require VIEW_PATH . '/privacy.php';
    }

    // ---------- TERMS ----------
    public function terms(): void
    {
        $title = 'Syarat Layanan';
        require VIEW_PATH . '/terms.php';
    }

    // ---------- CONTACT ----------
    public function contact(): void
    {
        $requestedService = null;
        $serviceSlug = is_string($_GET['service'] ?? null) ? trim($_GET['service']) : '';

        if ($serviceSlug !== '') {
            $stmt = $this->db->prepare('
                SELECT s.id, s.name, s.slug, s.price, s.price_type,
                       sc.name AS category_name, sc.slug AS category_slug
                FROM services s
                LEFT JOIN service_categories sc ON s.category_id = sc.id
                WHERE s.slug = ? AND s.is_active = 1
                LIMIT 1
            ');
            $stmt->execute([$serviceSlug]);
            $requestedService = $stmt->fetch() ?: null;
        }

        $intent = is_string($_GET['intent'] ?? null) ? trim($_GET['intent']) : '';
        $isProjectIntent = $intent === 'project';
        $isSent = (($_GET['sent'] ?? '') === '1');
        $isSentProject = $isSent && (($_GET['project'] ?? '') === '1');

        if ($isSent) {
            // Confirmation pages can contain a submitted name; keep them out
            // of shared/browser caches and search results.
            header('Cache-Control: no-store, private');
        }

        $title = $isProjectIntent || $requestedService ? 'Mulai Proyek' : 'Hubungi Kami';
        require VIEW_PATH . '/contact.php';
    }

    // ---------- SEO: ROBOTS.TXT ----------
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');

        echo "User-agent: *\n";
        echo "Allow: /\n";

        foreach ([
            '/admin', '/dashboard', '/designer', '/manager', '/finance',
            '/notifications', '/login', '/register', '/forgot-password',
            '/reset-password', '/verify-email',
        ] as $path) {
            echo 'Disallow: ' . $path . "\n";
        }

        echo "\nSitemap: " . APP_URL . "/sitemap.xml\n";
    }

    // ---------- SEO: SITEMAP.XML ----------
    public function sitemap(): void
    {
        $urls = [
            ['loc' => APP_URL . '/',          'changefreq' => 'weekly',  'priority' => '1.0'],
            ['loc' => APP_URL . '/services',  'changefreq' => 'weekly',  'priority' => '0.9'],
            ['loc' => APP_URL . '/portfolio', 'changefreq' => 'weekly',  'priority' => '0.9'],
            ['loc' => APP_URL . '/about',     'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => APP_URL . '/contact',   'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => APP_URL . '/terms',     'changefreq' => 'yearly',  'priority' => '0.2'],
            ['loc' => APP_URL . '/privacy',   'changefreq' => 'yearly',  'priority' => '0.2'],
        ];

        $services = $this->db->query('
            SELECT slug, created_at FROM services WHERE is_active = 1 ORDER BY sort_order
        ')->fetchAll();

        foreach ($services as $svc) {
            $urls[] = [
                'loc'        => APP_URL . '/services/' . $svc['slug'],
                'lastmod'    => !empty($svc['created_at']) ? date('Y-m-d', strtotime($svc['created_at'])) : null,
                'changefreq' => 'monthly',
                'priority'   => '0.8',
            ];
        }

        $projects = $this->db->query('
            SELECT slug, created_at FROM portfolio
            WHERE is_published = 1
            ORDER BY sort_order, id DESC
        ')->fetchAll();

        foreach ($projects as $project) {
            $urls[] = [
                'loc'        => APP_URL . '/portfolio/' . rawurlencode($project['slug']),
                'lastmod'    => !empty($project['created_at']) ? date('Y-m-d', strtotime($project['created_at'])) : null,
                'changefreq' => 'monthly',
                'priority'   => '0.7',
            ];
        }

        header('Content-Type: application/xml; charset=UTF-8');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                echo '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            }
            echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            echo '    <priority>' . $u['priority'] . "</priority>\n";
            echo "  </url>\n";
        }

        echo '</urlset>';
    }

    public function sendContact(): void
    {
        verifyCsrf();

        // Honeypot terisi = bot. Pura-pura sukses supaya bot tidak mencoba cara lain.
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            redirect(APP_URL . '/contact?sent=1#form-konsultasi');
        }

        // Semua isian formulir ini teks; kiriman berbentuk array dibuang.
        $_POST = array_filter($_POST, 'is_string');

        $inquiryType = trim($_POST['inquiry_type'] ?? 'Klien Baru') ?: 'Klien Baru';
        $serviceSlug = is_string($_POST['service'] ?? null) ? trim($_POST['service']) : '';
        $intent = is_string($_POST['intent'] ?? null) ? trim($_POST['intent']) : '';
        $returnParams = [];

        if (preg_match('/^[a-z0-9-]{1,120}$/', $serviceSlug)) {
            $returnParams['service'] = $serviceSlug;
        }
        if ($intent === 'project') {
            $returnParams['intent'] = 'project';
        }

        $returnUrl = APP_URL . '/contact';
        if ($returnParams !== []) {
            $returnUrl .= '?' . http_build_query($returnParams);
        }

        $v = new Validator($_POST);
        $v->required(['name','email','body'])->email('email')
          ->maxLength(['name' => 100, 'email' => 150, 'phone' => 30, 'subject' => 200, 'body' => 10000, 'company' => 150, 'budget' => 50, 'inquiry_type' => 50]);
        if ($inquiryType === 'Klien Baru') {
            $v->required(['subject']);
        }

        if (!$v->passes()) {
            Session::flash('errors', $v->errors());
            Session::flash('old', $_POST);
            redirect($returnUrl . '#form-konsultasi');
        }

        if (rate_limited('contact_ip', client_ip(), 5, 3600)) {
            Session::flash('error', 'Terlalu banyak pesan dari jaringan Anda. Coba lagi dalam 1 jam, atau hubungi kami lewat WhatsApp.');
            Session::flash('old', $_POST);
            redirect($returnUrl . '#form-konsultasi');
        }

        $payload = [
            'user_id'      => Session::userId(),
            'inquiry_type' => $inquiryType,
            'name'         => trim($_POST['name']),
            'email'        => strtolower(trim($_POST['email'])),
            'company'      => trim($_POST['company'] ?? '') ?: null,
            'phone'        => trim($_POST['phone'] ?? '') ?: null,
            'subject'      => trim($_POST['subject'] ?? '') ?: null,
            'budget'       => trim($_POST['budget'] ?? '') ?: null,
            'body'         => trim($_POST['body']),
        ];

        try {
            $stmt = $this->db->prepare('
                INSERT INTO messages (user_id, inquiry_type, name, email, company, phone, subject, budget, body)
                VALUES (:user_id, :inquiry_type, :name, :email, :company, :phone, :subject, :budget, :body)
            ');
            $stmt->execute($payload);
        } catch (PDOException $e) {
            $stmt = $this->db->prepare('
                INSERT INTO messages (user_id, name, email, subject, body)
                VALUES (:user_id, :name, :email, :subject, :body)
            ');
            $stmt->execute([
                'user_id' => $payload['user_id'],
                'name'    => $payload['name'],
                'email'   => $payload['email'],
                'subject' => $payload['subject'] ?? $payload['inquiry_type'],
                'body'    => $payload['body'],
            ]);
        }

        // Customer service menindaklanjuti pesan masuk: beri tahu lewat lonceng (admin/owner bila belum ada CS aktif).
        $messageId = (int) $this->db->lastInsertId();
        $about = $payload['subject'] ?? $payload['inquiry_type'];
        $handlers = $this->db->query('SELECT id FROM users WHERE role = "cs" AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN)
            ?: $this->db->query('SELECT id FROM users WHERE role IN ("admin", "owner") AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($handlers as $handlerId) {
            NotificationHelper::notify((int) $handlerId, 'Pesan masuk baru', "{$payload['name']}: " . mb_strimwidth($about, 0, 80, '…'), 'system', 'message', $messageId);
        }

        $submittedService = null;
        if (isset($returnParams['service'])) {
            $stmt = $this->db->prepare('
                SELECT name FROM services
                WHERE slug = ? AND is_active = 1
                LIMIT 1
            ');
            $stmt->execute([$returnParams['service']]);
            $submittedService = $stmt->fetchColumn() ?: null;
        }

        $isProjectSubmission = $intent === 'project' || $serviceSlug !== '';
        Session::flash('contact_sent', [
            'name'             => $payload['name'],
            'service'          => $submittedService,
            'inquiry_type'     => $inquiryType,
            'is_project'       => $isProjectSubmission,
        ]);

        // Query context keeps the confirmation state on refresh and avoids
        // resubmitting the same brief from the browser's reload button.
        $sentParams = ['sent' => '1'];
        if ($isProjectSubmission) {
            $sentParams['project'] = '1';
        }
        if (isset($returnParams['service'])) {
            $sentParams['service'] = $returnParams['service'];
        }
        redirect(APP_URL . '/contact?' . http_build_query($sentParams) . '#form-konsultasi');
    }
}
