<?php
// ============================================================
//  config/app.php — konstanta global aplikasi
// ============================================================

define('APP_NAME',    'BTMD');

// Muat variabel lingkungan dari .env (tanpa override variabel yang sudah di-set)
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}
unset($envFile, $line, $k, $v);
define('APP_VERSION', '1.0.0');
// Default production: lupa set APP_ENV tidak boleh membuka error detail & cookie non-secure.
define('APP_ENV',     getenv('APP_ENV') ?: 'production'); // production | development
define('APP_DEBUG',   APP_ENV === 'development');
define('APP_URL',     getenv('APP_URL') ?: 'http://localhost/creative-agency/public');
define('APP_TIMEZONE','Asia/Jakarta');
// 2FA saat login: mati sementara; set TWOFA_ENABLED=1 di .env untuk menyalakan lagi
define('TWOFA_ENABLED', filter_var(getenv('TWOFA_ENABLED') ?: '0', FILTER_VALIDATE_BOOLEAN));

date_default_timezone_set(APP_TIMEZONE);

// Path
define('ROOT_PATH',    dirname(__DIR__));
define('PUBLIC_PATH',  ROOT_PATH . '/public');
define('VIEW_PATH',    ROOT_PATH . '/app/views');

// Session
define('SESSION_NAME',     'ca_session');
define('SESSION_LIFETIME', 7200); // 2 jam sejak aktivitas terakhir

// Upload limits
define('MAX_UPLOAD_MB',    10);
define('ALLOWED_IMAGES',   ['jpg','jpeg','png','webp','gif']);

// Mail
define('MAIL_FROM',      getenv('MAIL_FROM')      ?: 'no-reply@' . parse_url(APP_URL, PHP_URL_HOST));
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: APP_NAME);
// SMTP opsional: SMTP_HOST kosong = pakai mail() bawaan PHP. SMTP_SECURE: tls (port 587) | ssl (465) | none (hanya untuk uji lokal).
define('SMTP_HOST',   getenv('SMTP_HOST') ?: '');
define('SMTP_PORT',   (int) (getenv('SMTP_PORT') ?: 587));
define('SMTP_USER',   getenv('SMTP_USER') ?: '');
define('SMTP_PASS',   getenv('SMTP_PASS') ?: '');
define('SMTP_SECURE', getenv('SMTP_SECURE') ?: 'tls');

// Error selalu dicatat ke log server; hanya development yang menampilkannya di layar.
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
