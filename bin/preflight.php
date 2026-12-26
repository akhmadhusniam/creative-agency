<?php
// ============================================================
//  bin/preflight.php — cek kesiapan production. Hanya membaca, tidak mengubah apa pun.
//  Pakai: sudo -u www-data php bin/preflight.php [--mail=alamat@anda.com]
//  GAGAL = jangan buka situs ke publik; CEK = putuskan sendiri. Exit code 1 bila ada GAGAL.
// ============================================================
PHP_SAPI === 'cli' || exit(1);

require dirname(__DIR__) . '/config/app.php';
require ROOT_PATH . '/app/helpers/Http.php';
require ROOT_PATH . '/config/database.php';
require ROOT_PATH . '/app/helpers/Validator.php';
require ROOT_PATH . '/app/helpers/Site.php';

$failed = 0;
function must(bool $ok, string $what, string $fix): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo $ok ? "  OK     $what\n" : "  GAGAL  $what — $fix\n";
}
function should(bool $ok, string $what, string $fix): void
{
    echo $ok ? "  OK     $what\n" : "  CEK    $what — $fix\n";
}
/** "25M" → byte. 0 pada post_max_size berarti tanpa batas. */
function ini_bytes(string $key): int
{
    $v = trim((string) ini_get($key));
    return (int) $v * (['K' => 1024, 'M' => 1024 ** 2, 'G' => 1024 ** 3][strtoupper(substr($v, -1))] ?? 1);
}

echo "Konfigurasi (.env)\n";
must(is_readable(ROOT_PATH . '/.env'), '.env bisa dibaca user ini', 'sudo chown :www-data .env && sudo chmod 640 .env');
$host = (string) parse_url(APP_URL, PHP_URL_HOST);
must(APP_ENV === 'production', 'APP_ENV=production', 'isi APP_ENV=production');
must(str_starts_with(APP_URL, 'https://') && str_contains($host, '.'), 'APP_URL memakai https dan domain', 'isi APP_URL=https://domainanda (tanpa garis miring di akhir)');
must(!str_ends_with(APP_URL, '/'), 'APP_URL tanpa garis miring di akhir', 'hapus "/" terakhir');
must(TWOFA_ENABLED, '2FA menyala', 'isi TWOFA_ENABLED=1');
must(DB_USER !== 'root' && DB_PASS !== '', 'Database memakai user khusus berpassword', 'jangan pakai root di production');
must(SMTP_HOST !== '', 'SMTP diisi', 'isi SMTP_*; tanpa itu email verifikasi dan reset password sering tidak sampai');
must(!preg_match('/domainanda|localhost|creativeagency\.id/', MAIL_FROM), 'MAIL_FROM memakai domain sendiri', 'isi MAIL_FROM dengan alamat di domain Anda');
if (PHP_OS_FAMILY !== 'Windows' && is_file(ROOT_PATH . '/.env')) {
    must((fileperms(ROOT_PATH . '/.env') & 0007) === 0, '.env tidak bisa dibaca user lain', 'chmod 640 .env');
}

echo "PHP & folder\n";
foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo'] as $ext) {
    must(extension_loaded($ext), "Ekstensi $ext", "pasang ekstensi PHP $ext");
}
must(ini_bytes('upload_max_filesize') >= DELIVERABLE_MAX_MB * 1024 ** 2, 'upload_max_filesize cukup', 'minimal ' . DELIVERABLE_MAX_MB . 'M');
must(ini_bytes('post_max_size') === 0 || ini_bytes('post_max_size') > DELIVERABLE_MAX_MB * 1024 ** 2, 'post_max_size cukup', 'minimal ' . (DELIVERABLE_MAX_MB + 1) . 'M');
must((int) ini_get('session.gc_maxlifetime') >= SESSION_LIFETIME, 'Sesi bertahan selama SESSION_LIFETIME', 'session.gc_maxlifetime = ' . SESSION_LIFETIME);
foreach (['storage', 'public/uploads'] as $dir) {
    must(is_writable(ROOT_PATH . '/' . $dir), "$dir/ bisa ditulis", 'beri izin tulis untuk www-data (jalankan cek ini sebagai www-data)');
}

echo "Database\n";
try {
    $db = db();
    $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff(['users', 'orders', 'payments', 'order_files', 'order_comments', 'notifications', 'audit_logs', 'rate_limits'], $tables);
    must(!$missing, 'Tabel lengkap', 'jalankan database/migrations.sql; belum ada: ' . implode(', ', $missing));
} catch (Throwable $e) {
    must(false, 'Koneksi database', $e->getMessage());
    exit(1);
}
if ($missing) {
    exit(1);
}

$staff = $db->query('SELECT email, password, role, is_active FROM users WHERE role <> "client"')->fetchAll();
$ready = array_filter($staff, fn($u) => $u['role'] === 'owner' && $u['is_active'] && $u['password'] !== '!' && !str_ends_with($u['email'], '@creativeagency.id'));
must((bool) $ready, 'Akun owner siap dipakai', 'jalankan php bin/owner.php lalu buat password lewat link-nya');
$weak = array_filter($staff, fn($u) => password_verify('Admin@1234', $u['password'])); // password publik di seed_dev_staff.sql
must(!$weak, 'Tidak ada akun dengan password contoh', 'ganti atau nonaktifkan: ' . implode(', ', array_column($weak, 'email')));

echo "Isi situs (/admin/settings, /admin/portfolio)\n";
must(!str_contains(site_setting('site_email'), 'creativeagency.id'), 'Email kontak asli', 'masih alamat contoh');
must(site_setting('site_whatsapp') !== '6281234567890' && !str_contains(site_setting('site_phone'), '812-3456-7890'), 'Nomor telepon & WhatsApp asli', 'masih nomor contoh');
must(!str_contains(site_setting('site_address') . site_setting('site_maps_query'), 'Kemang Raya No. 12B'), 'Alamat asli atau kosong', 'masih alamat contoh');
should(site_setting('payment_info') !== '', 'Rekening tujuan transfer terisi', 'klien akan diminta menanyakannya lewat WhatsApp');
$stats = site_stats();
should(!str_contains((string) file_get_contents(VIEW_PATH . '/about.php'), 'Ariel Pratama'), 'Tim & sejarah di /about sudah diganti', 'nama tim, tahun 2019, dan cerita kamar kos bawaan templat; pastikan benar atau ganti di app/views/about.php');
should($stats['projects'] > 0, 'Ada portfolio yang tayang', 'publikasikan dari /admin/portfolio');
should($stats['sample_projects'] === 0, 'Tidak ada portfolio contoh yang tayang', $stats['sample_projects'] . ' masih contoh');

$mailTo = getopt('', ['mail:'])['mail'] ?? null;
if ($mailTo !== null) {
    echo "Email\n";
    require ROOT_PATH . '/app/helpers/MailHelper.php';
    must(MailHelper::sendNotification((string) $mailTo, 'Tes', 'Tes email dari server', 'Bila Anda membaca ini, pengiriman email sudah jalan.', APP_URL),
        "Email tes diterima server SMTP untuk $mailTo (cek juga folder spam)", 'lihat pesan [MailHelper] di log');
}

echo $failed ? "\n$failed hal harus dibereskan sebelum situs dibuka.\n" : "\nSiap.\n";
exit($failed ? 1 : 0);
