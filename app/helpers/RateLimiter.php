<?php
// ============================================================
//  app/helpers/RateLimiter.php
//  Pembatas percobaan berbasis database (tabel rate_limits).
//
//  Pemakaian:
//    if (RateLimiter::tooManyAttempts('login_ip', $ip, 20, 900)) { ...tolak... }
//    RateLimiter::hit('login_ip', $ip);      // catat satu percobaan
//    RateLimiter::clear('login_email', $email); // reset setelah berhasil
//
//  Identifier (IP, email, user id) disimpan sebagai hash SHA-256,
//  jadi tabel ini tidak menyimpan data pribadi dalam bentuk mentah.
// ============================================================

require_once ROOT_PATH . '/config/database.php';

class RateLimiter
{
    /** Baris yang lebih tua dari ini dibersihkan (detik). Harus >= window terpanjang. */
    private const RETENTION_SECONDS = 86400;

    public static function tooManyAttempts(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): bool
    {
        return self::attempts($bucket, $identifier, $windowSeconds) >= $maxAttempts;
    }

    public static function attempts(string $bucket, string $identifier, int $windowSeconds): int
    {
        try {
            $stmt = db()->prepare('
                SELECT COUNT(*) FROM rate_limits
                WHERE bucket = ? AND identifier = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
            ');
            $stmt->execute([$bucket, self::key($identifier), $windowSeconds]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            // Tabel belum dimigrasi: jangan kunci semua orang keluar, tapi catat di log.
            error_log('RateLimiter unavailable: ' . $e->getMessage());
            return 0;
        }
    }

    public static function hit(string $bucket, string $identifier): void
    {
        try {
            db()->prepare('INSERT INTO rate_limits (bucket, identifier, created_at) VALUES (?, ?, NOW())')
                ->execute([$bucket, self::key($identifier)]);

            // Bersihkan baris lama sesekali (±1% request) agar tabel tidak membengkak.
            if (random_int(1, 100) === 1) {
                db()->prepare('DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)')
                    ->execute([self::RETENTION_SECONDS]);
            }
        } catch (PDOException $e) {
            error_log('RateLimiter unavailable: ' . $e->getMessage());
        }
    }

    public static function clear(string $bucket, string $identifier): void
    {
        try {
            db()->prepare('DELETE FROM rate_limits WHERE bucket = ? AND identifier = ?')
                ->execute([$bucket, self::key($identifier)]);
        } catch (PDOException $e) {
            error_log('RateLimiter unavailable: ' . $e->getMessage());
        }
    }

    /**
     * IP klien. Sengaja hanya REMOTE_ADDR: header X-Forwarded-For bisa dipalsukan
     * siapa saja. Jika aplikasi berada di belakang reverse proxy, atur proxy
     * (mis. mod_remoteip) agar REMOTE_ADDR berisi IP asli.
     */
    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private static function key(string $identifier): string
    {
        return hash('sha256', mb_strtolower(trim($identifier)));
    }
}
