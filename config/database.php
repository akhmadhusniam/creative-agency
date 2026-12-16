<?php
// ============================================================
//  config/database.php — PDO connection singleton
// ============================================================

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'creative_agency');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Server DB biasanya UTC: samakan NOW() dengan jam PHP (kedaluwarsa link reset, jam komentar, laporan).
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            // Jangan tampilkan detail error ke user di production
            error_log('[req ' . request_id() . '] DB Connection Error: ' . $e->getMessage());
            // Tanpa $previous: trace PDO bisa memuat kredensial.
            throw new HttpException(503, 'Database sedang tidak dapat dihubungi. Coba lagi dalam beberapa menit.');
        }
    }
    return $pdo;
}
