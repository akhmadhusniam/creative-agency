<?php
// ============================================================
//  app/helpers/Validator.php
// ============================================================

class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(array $fields): static
    {
        foreach ($fields as $f) {
            if (empty(trim($this->data[$f] ?? ''))) {
                $label = ucwords(str_replace('_', ' ', $f));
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
            $label = ucwords(str_replace('_', ' ', $field));
            $this->errors[$field][] = "$label minimal $min karakter.";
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

function formatRupiah(float $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

const ORDER_STATUSES   = ['pending', 'confirmed', 'in_progress', 'revision', 'completed', 'cancelled'];
const ORDER_PRIORITIES = ['low', 'medium', 'high', 'urgent'];
const ORDER_STATUS_LABELS = [
    'pending'     => 'Menunggu pembayaran',
    'confirmed'   => 'Siap dikerjakan',
    'in_progress' => 'Dikerjakan',
    'revision'    => 'Revisi',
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

const STAFF_ROLES = ['designer', 'manager', 'finance', 'admin', 'owner'];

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
    if (mb_strlen((string) ($in['department'] ?? '')) > 100) {
        return 'Divisi maksimal 100 karakter.';
    }
    $date = (string) ($in['hire_date'] ?? '');
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) {
        return 'Tanggal mulai kerja tidak valid.';
    }
    return null;
}

/**
 * Status yang boleh dipilih manager lewat form edit, dari status sekarang.
 * "Siap dikerjakan" hanya lewat konfirmasi finance, "Selesai" hanya lewat tombol Setujui.
 */
function managerStatusOptions(string $current): array
{
    return match ($current) {
        'pending'     => ['pending', 'cancelled'],
        'confirmed'   => ['confirmed', 'in_progress', 'cancelled'],
        'in_progress' => ['in_progress', 'revision', 'cancelled'],
        'revision'    => ['revision', 'in_progress', 'cancelled'],
        default       => [$current], // completed / cancelled: final
    };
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
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        csrf_expired();
    }
}

