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

    if (!headers_sent()) {
        http_response_code($status);
        header('X-Request-Id: ' . request_id());
        header('Cache-Control: no-store');
    }

    if (wants_json()) {
        json_response(['error' => [
            'status'     => $status,
            'message'    => $message,
            'request_id' => request_id(),
        ]], $status);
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
