<?php
// ============================================================
//  app/controllers/NotificationController.php
//  Halaman daftar notifikasi lengkap + aksi tandai dibaca.
//  Bisa diakses oleh user role manapun yang sudah login.
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/Validator.php';
require_once ROOT_PATH . '/app/helpers/NotificationHelper.php';

class NotificationController
{
    public function __construct()
    {
        Session::start();
        if (!Session::isLoggedIn()) {
            if (wants_json()) {
                abort(401); // polling dari tab lama: jawab JSON, jangan redirect ke halaman login
            }
            redirect(APP_URL . '/login');
        }
    }

    public function index(): void
    {
        $userId = Session::userId();
        $notifications = NotificationHelper::recent($userId, 50);
        $userRole = Session::userRole();
        $title = 'Notifikasi';
        require VIEW_PATH . '/notifications/index.php';
    }

    /** Jumlah notifikasi belum dibaca, untuk polling lonceng (public/js/app.js). */
    public function unread(): void
    {
        json_response(['unread' => NotificationHelper::unreadCount(Session::userId())]);
    }

    public function markRead(int $id): void
    {
        verifyCsrf();
        $userId = Session::userId();

        $stmt = db()->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $notification = $stmt->fetch();

        if ($notification) {
            NotificationHelper::markRead($id, $userId);
            $target = NotificationHelper::linkFor($notification, Session::userRole());
            redirect($target);
        }

        redirect(APP_URL . '/notifications');
    }

    public function markAllRead(): void
    {
        verifyCsrf();
        NotificationHelper::markAllRead(Session::userId());
        $back = $_SERVER['HTTP_REFERER'] ?? '';
        redirect(str_starts_with($back, rtrim(APP_URL, '/') . '/') ? $back : APP_URL . '/notifications');
    }
}
