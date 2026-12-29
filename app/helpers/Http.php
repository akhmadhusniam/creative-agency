<?php
// ============================================================
//  app/helpers/Http.php — siklus request–response & error handling
//
//  Satu jalur keluar untuk semua kegagalan:
//    abort(kode)          → halaman error HTML atau JSON (sesuai Accept)
//    exception tak tertangkap / fatal error → dicatat dengan ID request → 500/503
//  Setiap response membawa header X-Request-Id; ID yang sama tampil di halaman
//  error dan di log server, jadi laporan "error ABC123" bisa langsung dilacak.
// ============================================================

/** Exception yang sudah tahu status HTTP-nya (mis. 503 saat DB mati). */
class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }
}

/** ID pendek unik per request, dipakai di header, log, dan halaman error. */
function request_id(): string
{
    static $id = null;
    return $id ??= strtoupper(bin2hex(random_bytes(4)));
}

/** Klien meminta JSON (fetch/XHR) alih-alih halaman HTML. */
function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/** Kirim JSON dan akhiri request. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Teks bawaan tiap status: [judul, penjelasan untuk pengguna]. */
function http_error_copy(int $status): array
{
    return [
        400 => ['Permintaan Tidak Valid', 'Data yang dikirim tidak bisa kami proses. Periksa kembali isian Anda lalu coba lagi.'],
        401 => ['Sesi Berakhir', 'Silakan masuk kembali untuk melanjutkan.'],
        403 => ['Akses Ditolak', 'Akun Anda tidak memiliki izin untuk membuka halaman atau menjalankan aksi ini.'],
        404 => ['Halaman Tidak Ditemukan', 'Sepertinya halaman yang Anda cari sudah dipindahkan, dihapus, atau memang tidak pernah ada.'],
        405 => ['Metode Tidak Diizinkan', 'Alamat ini ada, tetapi tidak menerima cara akses yang dipakai. Buka lewat tombol atau tautan di situs.'],
        413 => ['File Terlalu Besar', 'File yang dikirim melebihi batas, jadi tidak ada yang tersimpan. Pilih file yang lebih kecil lalu coba lagi.'],
        419 => ['Sesi Formulir Kedaluwarsa', 'Formulir terlalu lama terbuka sehingga token keamanannya habis. Muat ulang halaman lalu kirim lagi.'],
        429 => ['Terlalu Banyak Permintaan', 'Tunggu sebentar sebelum mencoba lagi.'],
        503 => ['Layanan Sedang Gangguan', 'Sistem kami sedang tidak dapat dihubungi. Coba lagi dalam beberapa menit.'],
    ][$status] ?? ['Terjadi Kesalahan', 'Ada yang tidak beres di sisi kami. Tim kami bisa melacaknya lewat kode referensi di bawah.'];
}

/**
 * Hentikan request dengan status error. HTML untuk browser, JSON untuk fetch.
 * $detail hanya ditampilkan saat APP_DEBUG (mis. pesan exception).
 */
function abort(int $status, string $message = '', string $detail = ''): never
{
    // Buang output setengah jadi supaya halaman error tidak tertempel di tengah view.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    [$heading, $defaultMessage] = http_error_copy($status);
    $message = $message !== '' ? $message : $defaultMessage;

    // Apache mengubah kode non-standar 419 menjadi 500; kirim 403 di HTTP, 419 tetap di halaman/JSON.
    $wire = $status === 419 ? 403 : $status;
    if (!headers_sent()) {
        http_response_code($wire);
        header('X-Request-Id: ' . request_id());
        header('Cache-Control: no-store');
    }

    if (wants_json()) {
        json_response(['error' => [
            'status'     => $status,
            'message'    => $message,
            'request_id' => request_id(),
        ]], $wire);
    }

    $detail = APP_DEBUG ? $detail : '';
    $title  = $heading;
    try {
        require VIEW_PATH . '/partials/error.php';
    } catch (Throwable) {
        // View error ikut gagal (mis. DB mati): tetap beri jawaban yang jujur.
        echo e("$status — $heading. Kode referensi: " . request_id());
    }
    exit;
}

/** Catat exception ke log server dengan ID request, lalu tampilkan halaman error. */
function handle_uncaught(Throwable $e): never
{
    $status = $e instanceof HttpException ? $e->status : 500;
    error_log(sprintf(
        '[req %s] %s %s → %d %s: %s @ %s:%d',
        request_id(),
        $_SERVER['REQUEST_METHOD'] ?? 'CLI',
        $_SERVER['REQUEST_URI'] ?? '',
        $status,
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    $message = $e instanceof HttpException ? $e->getMessage() : '';
    abort($status, $message, $e::class . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine());
}

/** Pasang penangkap global: exception tak tertangkap & fatal error (yang dulu jadi halaman putih). */
function install_error_handlers(): void
{
    set_exception_handler('handle_uncaught');

    register_shutdown_function(static function (): void {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            handle_uncaught(new ErrorException($err['message'], 0, $err['type'], $err['file'], $err['line']));
        }
    });
}

/** Kiriman melebihi post_max_size: PHP membuang seluruh isinya, termasuk token CSRF. */
function upload_too_large(): never
{
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    if (wants_json() || !str_starts_with($back, rtrim(APP_URL, '/') . '/')) {
        abort(413);
    }
    Session::flash('error', 'File terlalu besar, jadi tidak ada yang tersimpan. Pilih file sesuai batas ukuran di formulir, lalu kirim lagi.');
    redirect($back);
}

/**
 * Formulir POST dengan token CSRF yang kedaluwarsa: kembalikan pengguna ke
 * formulirnya dengan isian tetap utuh (kecuali password), bukan layar error.
 */
function csrf_expired(): never
{
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    $sameOrigin = str_starts_with($back, rtrim(APP_URL, '/') . '/');

    if (wants_json() || !$sameOrigin || session_status() !== PHP_SESSION_ACTIVE) {
        abort(419);
    }

    $old = array_filter(
        $_POST,
        static fn ($v, $k) => is_string($v) && !str_contains((string) $k, 'password') && $k !== 'csrf_token',
        ARRAY_FILTER_USE_BOTH
    );
    Session::flash('old', $old);
    Session::flash('error', 'Sesi formulir kedaluwarsa demi keamanan. Isian Anda sudah dipulihkan, silakan kirim ulang.');
    redirect($back);
}

/**
 * Batasi percobaan: true bila $key sudah mencapai $max kali dalam $windowSec detik di $bucket.
 * Bila belum, percobaan ini dicatat. Key disimpan sebagai hash (IP/email tidak tersimpan mentah).
 */
function rate_limited(string $bucket, string $key, int $max, int $windowSec): bool
{
    $hash = hash('sha256', strtolower(trim($key)));
    try {
        $count = db()->prepare('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND key_hash = ? AND created_at > NOW() - INTERVAL ? SECOND');
        $count->execute([$bucket, $hash, $windowSec]);
        if ((int) $count->fetchColumn() >= $max) {
            return true;
        }
        db()->prepare('INSERT INTO rate_limits (bucket, key_hash) VALUES (?, ?)')->execute([$bucket, $hash]);
        if (random_int(1, 100) === 1) { // bersihkan baris lama sesekali; jendela terpanjang 1 jam
            db()->exec('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
        }
    } catch (PDOException $e) {
        // Tabel belum dimigrasi: jangan kunci semua orang, cukup catat.
        error_log('rate_limited: ' . $e->getMessage());
    }
    return false;
}

// shortcut: REMOTE_ADDR saja (X-Forwarded-For bisa dipalsukan); di balik reverse proxy aktifkan mod_remoteip.
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Tipe file diambil dari isi file (finfo), bukan dari nama/ekstensi kiriman pengguna.
const PROOF_TYPES  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
const AVATAR_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const AVATAR_MAX_MB = 2;

/**
 * Simpan file upload ke $base/$subdir dengan nama acak. Path hasil relatif ke $base.
 *
 * @param array<string,string> $types mime => ekstensi yang diizinkan
 * @return array{path: ?string, error: ?string}
 */
function store_upload(?array $file, string $base, string $subdir, array $types, int $maxMb): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => 'Pilih file dulu.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > $maxMb * 1024 * 1024) {
        return ['path' => null, 'error' => "Ukuran file melebihi {$maxMb} MB."];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['path' => null, 'error' => 'Upload gagal. Coba lagi.'];
    }
    $ext = $types[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])] ?? null;
    if ($ext === null) {
        $formats = preg_replace('/, (?=[^,]*$)/', ', atau ', strtoupper(implode(', ', array_unique($types))));
        return ['path' => null, 'error' => "Format harus {$formats}."];
    }

    $dir = $base . '/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        return ['path' => null, 'error' => 'Folder upload tidak dapat dibuat.'];
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['path' => null, 'error' => 'File gagal disimpan di server.'];
    }
    return ['path' => $subdir . '/' . $name, 'error' => null];
}

/** Bukti transfer: storage/payment-proofs, di luar web root. */
function store_payment_proof(?array $file): array
{
    return store_upload($file, ROOT_PATH . '/storage', 'payment-proofs', PROOF_TYPES, MAX_UPLOAD_MB);
}

/** Foto profil: publik di public/uploads/avatars. */
function store_avatar(?array $file): array
{
    return store_upload($file, ROOT_PATH . '/public/uploads', 'avatars', AVATAR_TYPES, AVATAR_MAX_MB);
}

/** Hapus avatar lama — hanya nama buatan sistem di uploads/avatars. */
function delete_avatar(?string $path): void
{
    if ($path && preg_match('#^avatars/[0-9a-f-]+\.(jpg|png|webp)$#', $path) && is_file(ROOT_PATH . '/public/uploads/' . $path)) {
        @unlink(ROOT_PATH . '/public/uploads/' . $path);
    }
}

/** Path absolut file privat (bukti transfer / hasil desain), atau null bila path tidak sah / file hilang. */
function private_file(?string $path): ?string
{
    if (!$path || !preg_match('#^(payment-proofs|deliverables)/[0-9a-f-]+\.(jpg|png|webp|pdf|zip|mp4)$#', $path)) {
        return null;
    }
    $full = ROOT_PATH . '/storage/' . $path;
    return is_file($full) ? $full : null;
}

/**
 * Kirim file privat ke browser yang sudah lolos cek akses.
 * Dengan $downloadName file diunduh (attachment) memakai nama itu; tanpa itu dibuka di tab.
 */
function send_private_file(?string $path, ?string $downloadName = null): never
{
    $full = private_file($path) ?? abort(404, 'File tidak ditemukan.');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $ext = pathinfo($full, PATHINFO_EXTENSION);
    $disposition = 'inline; filename="' . basename($full) . '"';
    if ($downloadName !== null) {
        $name  = pathinfo($downloadName, PATHINFO_FILENAME) . '.' . $ext; // ekstensi ikut isi file sebenarnya
        $ascii = preg_replace('/[^A-Za-z0-9._ ()-]/', '_', $name);
        $disposition = 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name);
    }
    header('Content-Type: ' . array_search($ext, PROOF_TYPES + DELIVERABLE_TYPES, true));
    header('Content-Length: ' . filesize($full));
    header('Content-Disposition: ' . $disposition);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($full);
    exit;
}

// Hasil desain dan bahan dari klien: file kerja (AI/PSD/Figma dll.) dikirim di dalam ZIP.
const DELIVERABLE_TYPES  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf', 'application/zip' => 'zip', 'video/mp4' => 'mp4'];
const DELIVERABLE_MAX_MB = 25;
const CLIENT_FILES_MAX   = 20; // bahan dari klien per pesanan, supaya satu akun tidak bisa memenuhi disk server

function store_deliverable(?array $file): array
{
    return store_upload($file, ROOT_PATH . '/storage', 'deliverables', DELIVERABLE_TYPES, DELIVERABLE_MAX_MB);
}

/** Nama file kiriman pengguna yang aman untuk disimpan & ditampilkan. */
function clean_file_name(string $name): string
{
    $name = preg_replace('/[^\pL\pN ._()-]+/u', '_', basename(str_replace('\\', '/', $name)));
    return mb_substr(trim($name, ' .'), 0, 150) ?: 'file';
}

// Klien melihat file hasil sejak hasil dikirim untuk ditinjau.
const CLIENT_FILE_STATUSES = ['client_review', 'completed'];

/** Klien boleh mengunduh: pesanannya sendiri, dan filenya kiriman sendiri atau hasil yang sudah dikirim untuk ditinjau. */
function client_can_download(array $file, int $clientId): bool
{
    return (int) $file['user_id'] === $clientId
        && ((int) $file['uploaded_by'] === $clientId || in_array($file['status'], CLIENT_FILE_STATUSES, true));
}

/** File sebuah pesanan, terbaru dulu: hasil desain, atau bahan dari klien (pengunggahnya pemilik pesanan). */
function order_files(int $orderId, bool $fromClient = false): array
{
    $stmt = db()->prepare('
        SELECT f.*, u.name AS uploader_name FROM order_files f
        JOIN orders o ON o.id = f.order_id
        LEFT JOIN users u ON u.id = f.uploaded_by
        WHERE f.order_id = ? AND (f.uploaded_by <=> o.user_id) = ? ORDER BY f.created_at DESC, f.id DESC
    ');
    $stmt->execute([$orderId, (int) $fromClient]);
    return $stmt->fetchAll();
}

/** Hasil hanya boleh dikirim ke klien bila tim sudah mengunggah file; bahan dari klien tidak dihitung. */
function missing_result_error(int $orderId): ?string
{
    return order_files($orderId) ? null : 'Belum ada file hasil. Designer perlu mengunggah minimal satu file sebelum hasil dikirim ke klien.';
}

/** Komentar sebuah pesanan, urut waktu (terlama dulu, seperti percakapan). */
function order_comments(int $orderId): array
{
    $stmt = db()->prepare('
        SELECT c.*, u.name AS author_name, u.role AS author_role, u.avatar AS author_avatar
        FROM order_comments c LEFT JOIN users u ON u.id = c.user_id
        WHERE c.order_id = ? ORDER BY c.created_at, c.id
    ');
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}
