<?php
// ============================================================
//  app/helpers/Validator.php
// ============================================================

class Validator
{
    private const LABELS = [
        'name' => 'Nama', 'phone' => 'Nomor telepon', 'subject' => 'Layanan', 'body' => 'Pesan',
        'title' => 'Judul', 'description' => 'Deskripsi', 'company' => 'Perusahaan',
        'password_confirm' => 'Konfirmasi password',
    ];

    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    private static function label(string $field): string
    {
        return self::LABELS[$field] ?? ucwords(str_replace('_', ' ', $field));
    }

    public function required(array $fields): static
    {
        foreach ($fields as $f) {
            if (empty(trim($this->data[$f] ?? ''))) {
                $label = self::label($f);
                $this->errors[$f][] = "$label wajib diisi.";
            }
        }
        return $this;
    }

    public function email(string $field): static
    {
        $val = $this->data[$field] ?? '';
        if ($val && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = 'Format email tidak valid.';
        }
        return $this;
    }

    public function minLength(string $field, int $min): static
    {
        $val = $this->data[$field] ?? '';
        if ($val && mb_strlen($val) < $min) {
            $label = self::label($field);
            $this->errors[$field][] = "$label minimal $min karakter.";
        }
        return $this;
    }

    /** @param array<string,int> $limits field => jumlah karakter; samakan dengan lebar kolom di database */
    public function maxLength(array $limits): static
    {
        foreach ($limits as $field => $max) {
            if (mb_strlen(trim($this->data[$field] ?? '')) > $max) {
                $label = self::label($field);
                $this->errors[$field][] = "$label maksimal $max karakter.";
            }
        }
        return $this;
    }

    public function match(string $field, string $fieldConfirm, string $msg = ''): static
    {
        if (($this->data[$field] ?? '') !== ($this->data[$fieldConfirm] ?? '')) {
            $this->errors[$field][] = $msg ?: 'Nilai tidak cocok.';
        }
        return $this;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}

// ============================================================
//  Global helper functions
// ============================================================

function redirect(string $url): never
{
    // Post/Redirect/Get: setelah POST pakai 303 agar browser memuat tujuan dengan GET.
    $status = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302;
    header('Location: ' . $url, true, $status);
    exit;
}

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** date() dengan singkatan bulan Indonesia; $when berupa string tanggal/waktu dari DB. */
function tgl(string $format, string $when): string
{
    return strtr(date($format, strtotime($when)), ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']);
}

function formatRupiah(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

const ORDER_STATUSES   = ['pending', 'confirmed', 'in_progress', 'revision', 'client_review', 'completed', 'cancelled'];
const ORDER_PRIORITIES = ['low', 'medium', 'high', 'urgent'];
const ORDER_STATUS_LABELS = [
    'pending'     => 'Menunggu pembayaran',
    'confirmed'   => 'Siap dikerjakan',
    'in_progress' => 'Dikerjakan',
    'revision'    => 'Revisi',
    'client_review' => 'Menunggu persetujuan klien',
    'completed'   => 'Selesai',
    'cancelled'   => 'Dibatalkan',
];
const ORDER_PRIORITY_LABELS = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'urgent' => 'Mendesak'];

const PAYMENT_STATUSES = ['pending', 'paid', 'expired', 'failed', 'refunded'];
const PAYMENT_STATUS_LABELS = [
    'pending'  => 'Menunggu',
    'paid'     => 'Lunas',
    'expired'  => 'Kedaluwarsa',
    'failed'   => 'Gagal',
    'refunded' => 'Dikembalikan',
];
const PAYMENT_METHODS = ['Transfer bank', 'QRIS', 'E-wallet', 'Tunai'];

/**
 * Validasi form konfirmasi pembayaran manual (metode, tanggal uang diterima, catatan).
 * $today disuntikkan supaya bisa diuji. Mengembalikan pesan error pertama, atau null.
 */
function paymentApprovalError(array $in, string $today): ?string
{
    if (!in_array($in['payment_method'] ?? '', PAYMENT_METHODS, true)) {
        return 'Pilih metode pembayaran.';
    }
    $date   = (string) ($in['paid_date'] ?? '');
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return 'Tanggal diterima tidak valid.';
    }
    if ($date > $today) {
        return 'Tanggal diterima tidak boleh di masa depan.';
    }
    if (mb_strlen((string) ($in['notes'] ?? '')) > 1000) {
        return 'Catatan maksimal 1000 karakter.';
    }
    return null;
}

/** Aturan mencatat pengembalian dana; rincian wajib bila dana tidak kembali penuh (dijanjikan di /terms). */
function refundError(array $in, float $paid, string $today): ?string
{
    $amount = $in['refund_amount'] ?? '';
    if (!is_numeric($amount) || (float) $amount <= 0) {
        return 'Jumlah pengembalian harus lebih dari 0.';
    }
    if ((float) $amount > $paid) {
        return 'Jumlah pengembalian tidak boleh lebih dari ' . formatRupiah($paid) . '.';
    }
    $date   = (string) ($in['refund_date'] ?? '');
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > $today) {
        return 'Tanggal transfer tidak valid atau di masa depan.';
    }
    $note = trim((string) ($in['refund_note'] ?? ''));
    if ($note === '' && (float) $amount < $paid) {
        return 'Tulis rincian potongannya, karena dana tidak kembali penuh.';
    }
    return mb_strlen($note) > 1000 ? 'Rincian maksimal 1000 karakter.' : null;
}

const STAFF_ROLES = ['designer', 'manager', 'finance', 'cs', 'admin', 'owner'];

/**
 * Aturan kelola akun staf (ganti role / nonaktifkan / buat / link atur password).
 * $newRole null = nonaktifkan; sama dengan role sekarang = tidak ganti role.
 * $activeOrders = pesanan belum selesai yang dipegang target (designer atau manager).
 */
function staffChangeError(string $actorRole, int $actorId, array $target, ?string $newRole, int $activeOrders): ?string
{
    if (!in_array($target['role'], STAFF_ROLES, true)) {
        return 'Akun ini bukan akun staf.';
    }
    if ($newRole !== null && !in_array($newRole, STAFF_ROLES, true)) {
        return 'Role tidak valid.';
    }
    $privileged = ['admin', 'owner'];
    if ($actorRole !== 'owner' && (in_array($target['role'], $privileged, true) || in_array($newRole, $privileged, true))) {
        return 'Hanya owner yang dapat mengelola akun admin atau owner.';
    }
    $leaves = $newRole !== $target['role']; // dinonaktifkan atau pindah role
    if ($leaves && (int) ($target['id'] ?? 0) === $actorId) {
        return 'Anda tidak dapat menonaktifkan atau mengubah role akun sendiri.';
    }
    if ($leaves && $activeOrders > 0) {
        return "{$target['name']} masih memegang {$activeOrders} pesanan aktif — alihkan dulu ke staf lain.";
    }
    return null;
}

/** Validasi isian divisi & tanggal mulai kerja staf. */
function staffFieldsError(array $in): ?string
{
    if (mb_strlen((string) ($in['department'] ?? '')) > 50) {
        return 'Divisi maksimal 50 karakter.';
    }
    $date = (string) ($in['hire_date'] ?? '');
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) {
        return 'Tanggal mulai kerja tidak valid.';
    }
    return null;
}

/** Validasi pengaturan situs (nilai sudah di-trim); hanya memeriksa isian yang dikirim. */
function settingsError(array $in): ?string
{
    // Dikosongkan = situs kembali menampilkan kontak contoh, jadi wajib diisi.
    foreach (['site_name' => 'Nama situs', 'site_email' => 'Email', 'site_phone' => 'Telepon', 'site_whatsapp' => 'Nomor WhatsApp'] as $key => $label) {
        if (($in[$key] ?? 'x') === '') {
            return "$label wajib diisi.";
        }
    }
    if (isset($in['site_email']) && !filter_var($in['site_email'], FILTER_VALIDATE_EMAIL)) {
        return 'Email tidak valid.';
    }
    if (isset($in['site_whatsapp'])) {
        $digits = preg_replace('/[\s()+.\-]/', '', $in['site_whatsapp']);
        if (!ctype_digit($digits) || strlen($digits) < 9 || strlen($digits) > 15) {
            return 'Nomor WhatsApp harus 9 sampai 15 angka, misalnya 6281234567890.';
        }
    }
    foreach (['site_meeting_url' => 'Link meeting', 'site_instagram' => 'Link Instagram', 'site_linkedin' => 'Link LinkedIn'] as $key => $label) {
        $url = $in[$key] ?? '';
        if ($url !== '' && (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL))) {
            return "$label harus berupa alamat lengkap yang diawali https://.";
        }
    }
    $year = $in['about_founded'] ?? '';
    if ($year !== '' && (!ctype_digit($year) || (int) $year < 1900 || (int) $year > (int) date('Y'))) {
        return 'Tahun berdiri tidak valid.';
    }
    $limits = ['site_name' => 100, 'about_city' => 60, 'about_heading' => 120, 'about_lead' => 600, 'about_team' => 2000, 'payment_info' => 1000];
    foreach ($limits as $key => $max) {
        // Browser menghitung ganti baris sebagai satu karakter.
        if (mb_strlen(str_replace("\r\n", "\n", $in[$key] ?? '')) > $max) {
            return "Salah satu isian terlalu panjang (maks. $max karakter).";
        }
    }
    return null;
}

const SERVICE_PRICE_TYPES = ['fixed' => 'Harga tetap', 'starting_from' => 'Mulai dari', 'custom' => 'Sesuai brief (tanpa harga)'];

/** Isian "termasuk dalam paket": satu baris = satu fitur, baris kosong dibuang. */
function serviceFeatures(string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $text)), static fn(string $line): bool => $line !== ''));
}

/** Validasi form paket layanan (nilai sudah di-trim). Mengembalikan pesan error pertama, atau null. */
function serviceFieldsError(array $in): ?string
{
    $name = $in['name'] ?? '';
    if ($name === '' || mb_strlen($name) > 120) {
        return 'Nama paket wajib diisi (maks. 120 karakter).';
    }
    $desc = $in['short_desc'] ?? '';
    if ($desc === '' || mb_strlen($desc) > 255) {
        return 'Deskripsi singkat wajib diisi (maks. 255 karakter).';
    }
    $type = $in['price_type'] ?? '';
    if (!isset(SERVICE_PRICE_TYPES[$type])) {
        return 'Jenis harga tidak valid.';
    }
    // ctype_digit, bukan is_numeric: "750.000" akan terbaca 750 rupiah.
    $price = $in['price'] ?? '';
    if ($type !== 'custom' && (!ctype_digit($price) || (int) $price < 1 || (int) $price >= 1e10)) {
        return 'Harga harus angka bulat lebih dari 0, tanpa titik atau koma.';
    }
    $days = $in['delivery_days'] ?? '';
    if ($days !== '' && (!ctype_digit($days) || (int) $days < 1 || (int) $days > 255)) {
        return 'Waktu pengerjaan harus 1 sampai 255 hari, atau kosongkan.';
    }
    $sort = $in['sort_order'] ?? '';
    if ($sort !== '' && (!ctype_digit($sort) || (int) $sort > 255)) {
        return 'Urutan tampil harus 0 sampai 255.';
    }
    $features = serviceFeatures($in['features'] ?? '');
    if (!$features) {
        return 'Isi minimal satu hal yang termasuk dalam paket.';
    }
    if (max(array_map('mb_strlen', $features)) > 150) {
        return 'Tiap baris isi paket maksimal 150 karakter.';
    }
    return null;
}

/**
 * Validasi form ubah pesanan (dipakai admin & manager).
 * Mengembalikan pesan error pertama, atau null bila valid. Butuh model User.
 */
function orderUpdateError(array $in): ?string
{
    if (!in_array($in['status'] ?? '', ORDER_STATUSES, true)) {
        return 'Status tidak valid.';
    }
    if (!in_array($in['priority'] ?? '', ORDER_PRIORITIES, true)) {
        return 'Prioritas tidak valid.';
    }

    $deadline = (string) ($in['deadline_date'] ?? '');
    $parsed   = DateTime::createFromFormat('!Y-m-d', $deadline);
    if ($deadline !== '' && (!$parsed || $parsed->format('Y-m-d') !== $deadline)) {
        return 'Format deadline tidak valid.';
    }

    $users = new User();
    if (!empty($in['assigned_to']) && !$users->isActiveWithRole((int) $in['assigned_to'], 'designer')) {
        return 'Designer tidak tersedia.';
    }
    if (!empty($in['manager_id']) && !$users->isActiveWithRole((int) $in['manager_id'], 'manager')) {
        return 'Manager tidak valid.';
    }

    return null;
}

const REVISIONS_MAX = 20;

/** Validasi jatah revisi pesanan; $used = revisi yang sudah dipakai klien. */
function revisionLimitError(mixed $limit, int $used): ?string
{
    if (!is_string($limit) || !ctype_digit($limit) || (int) $limit > REVISIONS_MAX) {
        return 'Jatah revisi harus angka 0 sampai ' . REVISIONS_MAX . '.';
    }
    if ((int) $limit < $used) {
        return "Klien sudah memakai {$used} revisi, jadi jatahnya tidak bisa kurang dari itu.";
    }
    return null;
}

const LIST_LIMIT = 200; // baris terbanyak di satu daftar; yang lebih lama dicari lewat kotak pencarian

/** Kata kunci dari ?q= beserta pola LIKE-nya (% dan _ dicari apa adanya). */
function search_query(): array
{
    $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    return [$search, '%' . addcslashes($search, '%_\\') . '%'];
}

/** "12 pesanan", atau "200 terbaru" bila daftarnya terpotong. */
function list_count(array $rows, string $noun): string
{
    return count($rows) === LIST_LIMIT ? LIST_LIMIT . ' terbaru, cari untuk yang lebih lama' : count($rows) . ' ' . $noun;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void
{
    if ($_POST === [] && $_FILES === [] && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
        upload_too_large();
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        csrf_expired();
    }
}

