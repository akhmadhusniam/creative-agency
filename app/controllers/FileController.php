<?php
// ============================================================
//  app/controllers/FileController.php — unduh file pesanan (hasil desain & bahan dari klien)
//  Satu tempat aturan akses: klien mengikuti client_can_download();
//  staf mengikuti RolePermission::canAccessOrder (designer hanya pesanan tugasnya).
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';

class FileController
{
    public function download(int $id): void
    {
        Session::start();
        Session::requireLogin();

        $stmt = db()->prepare('
            SELECT f.path, f.original_name, f.order_id, f.uploaded_by, o.user_id, o.status
            FROM order_files f JOIN orders o ON o.id = f.order_id
            WHERE f.id = ?
        ');
        $stmt->execute([$id]);
        $file = $stmt->fetch();

        $allowed = $file && (Session::userRole() === 'client'
            ? client_can_download($file, Session::userId())
            : RolePermission::canAccessOrder((int) $file['order_id']));
        if (!$allowed) {
            abort(404, 'File tidak ditemukan.'); // 404, bukan 403: jangan bocorkan bahwa file ada
        }

        send_private_file($file['path'], $file['original_name']);
    }
}
