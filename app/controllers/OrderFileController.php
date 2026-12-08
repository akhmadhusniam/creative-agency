<?php
// ============================================================
//  app/controllers/OrderFileController.php
//  Unduhan lampiran order. File disimpan di luar document root
//  (PRIVATE_UPLOAD_PATH), jadi satu-satunya jalan mengaksesnya
//  adalah lewat controller ini, yang mengecek hak akses order.
// ============================================================

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/helpers/Session.php';
require_once ROOT_PATH . '/app/helpers/RolePermission.php';

class OrderFileController
{
    public function download(string $orderId, string $fileId): void
    {
        Session::start();
        Session::requireLogin();

        $orderId = (int) $orderId;
        $fileId  = (int) $fileId;

        // Owner/admin/manager: semua order; designer: order yang di-assign; client: order miliknya
        if ($orderId <= 0 || $fileId <= 0 || !RolePermission::canAccessOrder($orderId)) {
            $this->notFound();
        }

        $stmt = db()->prepare('
            SELECT file_path, original_name, mime_type
            FROM order_attachments
            WHERE id = ? AND order_id = ?
        ');
        $stmt->execute([$fileId, $orderId]);
        $file = $stmt->fetch();

        if (!$file) {
            $this->notFound();
        }

        // Pastikan path tetap di dalam folder penyimpanan privat
        $base = realpath(PRIVATE_UPLOAD_PATH);
        $path = realpath(PRIVATE_UPLOAD_PATH . '/' . $file['file_path']);
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            $this->notFound();
        }

        $downloadName = $file['original_name'] ?: basename($path);
        $downloadName = str_replace(['"', "\r", "\n", '\\'], '', $downloadName);

        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $downloadName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');

        readfile($path);
        exit;
    }

    private function notFound(): never
    {
        http_response_code(404);
        die('File tidak ditemukan.');
    }
}
