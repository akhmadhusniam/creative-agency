<?php
// ============================================================
//  app/helpers/Session.php
// ============================================================

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => APP_ENV === 'production',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
            // Polling lonceng bukan aktivitas pengguna: tab yang ditinggal tetap keluar sendiri.
            $active = !str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/notifications/unread');
            if ($active && isset($_COOKIE[SESSION_NAME])) {
                // PHP hanya mengirim cookie saat sesi dibuat; kirim ulang supaya masa berlakunya ikut mundur.
                $cookie = session_get_cookie_params();
                unset($cookie['lifetime']);
                setcookie(SESSION_NAME, session_id(), ['expires' => time() + SESSION_LIFETIME] + $cookie);
            }
            self::syncUser();
            if ($active) {
                $_SESSION['last_active'] = time();
            }
        }
    }

    /**
     * Baca ulang role & status aktif dari DB sekali per request, supaya
     * nonaktif/ganti role oleh admin langsung berlaku untuk sesi yang sedang login.
     */
    private static function syncUser(): void
    {
        if (!self::isLoggedIn()) {
            return;
        }

        $stmt = db()->prepare('SELECT role, is_active, password FROM users WHERE id = ?');
        $stmt->execute([self::userId()]);
        $row = $stmt->fetch();

        // Role berubah -> wajib login ulang, supaya 2FA (admin/owner) & menu role baru benar-benar diterapkan.
        $roleChanged = $row && $row['role'] !== ($_SESSION['user_role'] ?? null);
        // Password diganti atau direset -> perangkat lain yang masih masuk ikut keluar.
        $passwordChanged = $row && self::passwordMark($row['password']) !== ($_SESSION['user_password_mark'] ?? null);
        $idle = time() - ($_SESSION['last_active'] ?? time()) > SESSION_LIFETIME;
        if (!$row || !$row['is_active'] || $roleChanged || $passwordChanged || $idle) {
            foreach (['user_id', 'user_password_mark', 'user_name', 'user_role', 'user_email', 'user_department', 'user_is_active'] as $key) {
                unset($_SESSION[$key]);
            }
            session_regenerate_id(true);
            self::flash('error', match (true) {
                !$row || !$row['is_active'] => 'Akun Anda telah dinonaktifkan.',
                $roleChanged                => 'Role akun Anda berubah. Silakan masuk kembali.',
                $idle                       => 'Anda keluar otomatis karena lama tidak aktif. Silakan masuk kembali.',
                default                     => 'Sesi Anda berakhir. Silakan masuk kembali.',
            });
            return;
        }

        $_SESSION['user_is_active'] = $row['is_active'];
    }

    /** Penanda password yang sedang berlaku; hash aslinya tidak ikut tersimpan di file sesi. */
    public static function passwordMark(string $passwordHash): string
    {
        return hash('sha256', $passwordHash);
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Flash: simpan sekali, baca sekali */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $val = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function isAdmin(): bool
    {
        $role = $_SESSION['user_role'] ?? '';
        return in_array($role, ['admin', 'owner']);
    }

    public static function userRole(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Get user data from session
     */
    public static function user(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }
        return [
            'id'    => self::userId(),
            'name'  => $_SESSION['user_name'] ?? null,
            'email' => $_SESSION['user_email'] ?? null,
            'role'  => self::userRole(),
            'department' => $_SESSION['user_department'] ?? null,
            'is_active' => $_SESSION['user_is_active'] ?? true,
        ];
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Require login — redirect jika belum login */
    public static function requireLogin(string $redirect = ''): void
    {
        if (!self::isLoggedIn()) {
            // Link pesanan dari email: setelah masuk, klien diantar ke halaman itu (AuthController::completeLogin).
            $path = substr($_SERVER['REQUEST_URI'], strlen(parse_url(APP_URL, PHP_URL_PATH) ?: ''));
            if ($_SERVER['REQUEST_METHOD'] === 'GET' && str_starts_with($path, '/dashboard/')) {
                self::set('after_login', $path);
            }
            $redirect = $redirect ?: APP_URL . '/login';
            redirect($redirect);
        }
    }

    /** Require admin atau owner */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            abort(403);
        }
    }

    /**
     * Require specific role dengan flexible check
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireLogin();
        $userRole = self::userRole();
        $allowedRoles = (array) $roles;
        
        if (!in_array($userRole, $allowedRoles)) {
            abort(403, 'Halaman ini hanya untuk role tertentu dan tidak tersedia untuk akun Anda.');
        }
    }

    /**
     * Require permission
     */
    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        
        if (!class_exists('RolePermission')) {
            require_once ROOT_PATH . '/app/helpers/RolePermission.php';
        }
        
        if (!RolePermission::can($permission)) {
            abort(403);
        }
    }
}
