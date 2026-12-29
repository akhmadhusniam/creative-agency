<?php
// ============================================================
//  public/index.php — Front Router
// ============================================================

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/app/helpers/Http.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/helpers/Session.php';
require_once dirname(__DIR__) . '/app/helpers/Validator.php';
require_once dirname(__DIR__) . '/app/helpers/Site.php';
require_once dirname(__DIR__) . '/app/helpers/OrderState.php';

// Response di-buffer: kalau error terjadi di tengah view, abort() masih bisa
// membuang HTML setengah jadi dan mengirim status + halaman error yang benar.
ob_start();
install_error_handlers();
header('X-Request-Id: ' . request_id());

Session::start();

// Parse request
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base   = parse_url(APP_URL, PHP_URL_PATH) ?: '';
$path   = '/' . ltrim(substr($uri, strlen($base)), '/');
$method = $_SERVER['REQUEST_METHOD'];
$routeMethod = $method === 'HEAD' ? 'GET' : $method; // HEAD = GET tanpa body (Apache yang membuang body-nya)

// Normalisasi URL: buang trailing slash (kecuali root) dengan redirect permanen.
// Menjaga satu versi URL kanonik untuk SEO dan mencegah duplikasi halaman.
if ($path !== '/' && str_ends_with($path, '/')) {
    $target = APP_URL . rtrim($path, '/');
    $query  = $_SERVER['QUERY_STRING'] ?? '';
    if ($query !== '') {
        $target .= '?' . $query;
    }
    header('Location: ' . $target, true, in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
    exit;
}

// ── Routing table ──────────────────────────────────────────
$routes = [
    'GET'  => [
        '/'                   => ['PageController',   'home'],
        '/services'           => ['PageController',   'services'],
        '/services/{slug}'    => ['PageController',   'serviceDetail'],
        '/portfolio'          => ['PageController',   'portfolio'],
        '/portfolio/{slug}'   => ['PageController',   'portfolioDetail'],
        '/about'              => ['PageController',   'about'],
        '/contact'            => ['PageController',   'contact'],
        '/privacy'            => ['PageController',   'privacy'],
        '/terms'              => ['PageController',   'terms'],

        // SEO
        '/robots.txt'         => ['PageController',   'robots'],
        '/sitemap.xml'        => ['PageController',   'sitemap'],

        '/login'              => ['AuthController',   'showLogin'],
        '/register'           => ['AuthController',   'showRegister'],
        '/logout'             => ['AuthController',   'logout'],
        '/forgot-password'    => ['AuthController',   'showForgotPassword'],
        '/verify-email'       => ['AuthController',   'verifyEmail'],
        '/reset-password'     => ['AuthController',   'showResetPassword'],

        // Portal staff + 2FA (single sign-in: /admin/login dialihkan ke /login)
        '/admin/login'        => ['AuthController',   'showStaffLogin'],
        '/admin/2fa'          => ['AuthController',   'showTwoFactor'],
        '/admin/2fa/setup'    => ['AuthController',   'showSetupTwoFactor'],
        '/admin/2fa/settings' => ['AuthController',   'twoFactorSettings'],

        '/account/password'   => ['AuthController',   'showChangePassword'],

        '/dashboard'          => ['ClientController', 'dashboard'],
        '/dashboard/orders'   => ['ClientController', 'orders'],
        '/dashboard/orders/{id}' => ['ClientController', 'orderDetail'],
        '/dashboard/orders/{id}/invoice' => ['ClientController', 'invoice'],
        '/dashboard/orders/{id}/proof'   => ['ClientController', 'proof'],
        '/finance/payments/{id}/proof'   => ['FinanceController', 'proof'],
        '/files/{id}'                    => ['FileController', 'download'],
        '/dashboard/profile'  => ['ClientController', 'profile'],

        '/admin'              => ['AdminController',  'dashboard'],
        '/admin/dashboard'    => ['AdminController',  'dashboard'],
        '/admin/orders'       => ['AdminController',  'orders'],
        '/admin/orders/create' => ['AdminController','createOrder'],
        '/admin/orders/{id}/edit' => ['AdminController','editOrder'],
        '/admin/users'        => ['AdminController',  'users'],
        '/admin/users/create' => ['AdminController','createUser'],
        '/admin/users/{id}/edit' => ['AdminController','editUser'],
        '/admin/clients'      => ['ClientDataController', 'index'],
        '/admin/clients/{id}' => ['ClientDataController', 'show'],
        '/admin/clients/{id}/export' => ['ClientDataController', 'export'],
        '/admin/services'     => ['AdminController',  'services'],
        '/admin/services/create' => ['AdminController', 'createService'],
        '/admin/services/{id}/edit' => ['AdminController', 'editService'],
        '/admin/portfolio'    => ['AdminController',  'portfolio'],
        '/admin/portfolio/create' => ['AdminController', 'createPortfolio'],
        '/admin/portfolio/{id}/edit' => ['AdminController', 'editPortfolio'],
        '/admin/testimonials'  => ['AdminController', 'testimonials'],
        '/admin/settings'     => ['AdminController',  'settings'],
        '/finance/dashboard'  => ['FinanceController', 'dashboard'],
        '/finance/payments'   => ['FinanceController', 'payments'],
        '/finance/reports'    => ['FinanceController', 'reports'],
        '/finance/invoice/{id}' => ['FinanceController', 'invoice'],
        '/admin/audit-logs'      => ['AdminController', 'auditLogs'],
        '/admin/messages'        => ['AdminController', 'messages'],
        '/admin/messages/{id}'   => ['AdminController', 'viewMessage'],
        '/notifications'        => ['NotificationController', 'index'],
        '/notifications/unread' => ['NotificationController', 'unread'],

        '/designer/dashboard' => ['DesignerController','dashboard'],
        '/designer/orders/{id}' => ['DesignerController','viewOrder'],
        '/designer/pending'   => ['DesignerController','pendingReview'],

        '/manager/dashboard'  => ['ManagerController', 'dashboard'],
        '/manager/orders'     => ['ManagerController', 'orders'],
        '/manager/orders/{id}/edit' => ['ManagerController','editOrder'],
        '/manager/team'       => ['ManagerController', 'teamWorkload'],
        '/manager/analytics'  => ['ManagerController', 'analytics'],
    ],
    'POST' => [
        '/login'              => ['AuthController',   'login'],
        '/register'           => ['AuthController',   'register'],
        '/forgot-password'    => ['AuthController',   'forgotPassword'],
        '/reset-password'     => ['AuthController',   'resetPassword'],
        '/account/password'   => ['AuthController',   'changePassword'],
        '/contact'            => ['PageController',   'sendContact'],

        // Portal staff + 2FA
        '/admin/login'        => ['AuthController',   'showStaffLogin'],
        '/admin/2fa'          => ['AuthController',   'verifyTwoFactor'],
        '/admin/2fa/setup'    => ['AuthController',   'enableTwoFactor'],
        '/admin/2fa/disable'  => ['AuthController',   'disableTwoFactor'],
        
        '/admin/orders/store'  => ['AdminController','storeOrder'],
        '/admin/orders/{id}/update' => ['AdminController','updateOrder'],
        '/admin/users/{id}/update'  => ['AdminController','updateUser'],
        '/admin/users/store'        => ['AdminController','storeUser'],
        '/admin/users/{id}/toggle'  => ['AdminController','toggleUserStatus'],
        '/admin/users/{id}/invite'  => ['AdminController','inviteUser'],
        '/admin/users/{id}/reset-2fa' => ['AdminController','resetTwoFactor'],
        '/admin/messages/{id}/delete' => ['AdminController','deleteMessage'],
        '/admin/clients/{id}/erase' => ['ClientDataController','erase'],
        '/admin/settings'           => ['AdminController','updateSettings'],
        '/admin/services/store'       => ['AdminController','storeService'],
        '/admin/services/{id}/update' => ['AdminController','updateService'],
        '/admin/services/{id}/toggle' => ['AdminController','toggleService'],
        '/admin/portfolio'          => ['AdminController','storePortfolio'],
        '/admin/portfolio/{id}/update' => ['AdminController','updatePortfolio'],
        '/admin/portfolio/{id}/delete' => ['AdminController','deletePortfolio'],
        '/admin/portfolio/{id}/toggle' => ['AdminController','togglePortfolio'],
        '/admin/testimonials/{id}/toggle' => ['AdminController','toggleTestimonial'],
        '/admin/testimonials/{id}/delete' => ['AdminController','deleteTestimonial'],
        '/dashboard/orders/{id}/testimonial' => ['ClientController', 'submitTestimonial'],
        '/finance/payments/{id}/approve' => ['FinanceController', 'approvePayment'],
        '/finance/payments/{id}/fail'    => ['FinanceController', 'failPayment'],
        '/finance/payments/{id}/refund'  => ['FinanceController', 'refundPayment'],
        '/notifications/{id}/read' => ['NotificationController', 'markRead'],
        '/notifications/read-all'  => ['NotificationController', 'markAllRead'],

        '/designer/orders/{id}/status' => ['DesignerController','updateOrderStatus'],
        '/designer/orders/{id}/submit' => ['DesignerController','submitForReview'],
        '/designer/orders/{id}/files'  => ['DesignerController','uploadFile'],
        '/designer/files/{id}/delete'  => ['DesignerController','deleteFile'],

        '/manager/orders/{id}/update'  => ['ManagerController','updateOrder'],
        '/manager/orders/{id}/approve' => ['ManagerController','approveOrder'],

        '/dashboard/profile'  => ['ClientController', 'updateProfile'],
        '/dashboard/orders/{id}/proof' => ['ClientController', 'uploadProof'],
        '/dashboard/orders/{id}/files' => ['ClientController', 'uploadFile'],
        '/dashboard/orders/{id}/review' => ['ClientController', 'reviewResult'],
        '/orders/{id}/comments'        => ['CommentController', 'store'],
    ],
];

// ── Route matcher ──────────────────────────────────────────
function matchRoute(array $routeMap, string $path, string $method): ?array
{
    $map = $routeMap[$method] ?? [];

    // Exact match
    if (isset($map[$path])) {
        return ['handler' => $map[$path], 'params' => []];
    }

    // Pattern match {slug} / {id}
    foreach ($map as $pattern => $handler) {
        // {id} hanya angka (maks 10 digit, muat di INT) — selain itu 404, bukan TypeError 500.
        $regex = '#^' . preg_replace(['/\{id\}/', '/\{[a-z_]+\}/'], ['(\d{1,10})', '([^/]+)'], $pattern) . '$#';
        if (preg_match($regex, $path, $matches)) {
            array_shift($matches);
            return ['handler' => $handler, 'params' => $matches];
        }
    }

    return null;
}

$match = matchRoute($routes, $path, $routeMethod);

if (!$match) {
    // Alamatnya ada tapi metodenya salah → 405 + header Allow, bukan 404 yang menyesatkan.
    $allowed = array_values(array_filter(
        array_keys($routes),
        static fn ($m) => matchRoute($routes, $path, $m) !== null
    ));
    if ($allowed) {
        header('Allow: ' . implode(', ', in_array('GET', $allowed, true) ? [...$allowed, 'HEAD'] : $allowed));
        abort(405);
    }
    abort(404);
}

// ── Load & dispatch controller ────────────────────────────
[$controllerClass, $action] = $match['handler'];
$params = $match['params'];

$controllerFile = ROOT_PATH . '/app/controllers/' . $controllerClass . '.php';

if (!file_exists($controllerFile)) {
    throw new LogicException('Controller tidak ditemukan: ' . $controllerClass);
}

require_once $controllerFile;

$controller = new $controllerClass();

if (!method_exists($controller, $action)) {
    throw new LogicException('Method tidak ditemukan: ' . $controllerClass . '::' . $action);
}

call_user_func_array([$controller, $action], $params);
