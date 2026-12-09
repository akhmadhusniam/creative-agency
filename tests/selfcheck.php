<?php
// ============================================================
//  tests/selfcheck.php — cek cepat logika keamanan, tanpa DB.
//  Jalankan: php tests/selfcheck.php   (exit code 0 = semua lolos)
// ============================================================

$root = dirname(__DIR__);
require $root . '/app/helpers/Totp.php';
require $root . '/app/helpers/RecoveryCodes.php';
require $root . '/app/helpers/RolePermission.php';
require $root . '/app/helpers/Validator.php';

$checks = 0;
function check(bool $ok, string $what): void
{
    global $checks;
    $checks++;
    if (!$ok) {
        fwrite(STDERR, "GAGAL: $what\n");
        exit(1);
    }
}

// --- TOTP: vektor uji resmi RFC 6238 (SHA1, secret "12345678901234567890"), 6 digit terakhir ---
$secret = Totp::base32Encode('12345678901234567890');
check(Totp::base32Decode($secret) === '12345678901234567890', 'base32 bolak-balik');
foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $time => $code) {
    check(Totp::code($secret, intdiv($time, 30)) === $code, "TOTP pada t=$time");
}
check(Totp::verify($secret, Totp::code($secret)), 'kode saat ini diterima');
check(!Totp::verify($secret, Totp::code($secret, intdiv(time(), 30) + 5)), 'kode jauh di masa depan ditolak');
check(!Totp::verify($secret, 'abc123'), 'kode bukan angka ditolak');
$nowSlice = intdiv(time(), 30);
check(Totp::matchSlice($secret, Totp::code($secret, $nowSlice - 1)) === $nowSlice - 1, 'matchSlice mengembalikan slice yang cocok');
// --- Recovery code: cocok sekali, lalu hangus ---
$codes  = RecoveryCodes::generate(3);
$stored = RecoveryCodes::hash($codes);
$first  = RecoveryCodes::verify(strtolower($codes[0]), $stored);
check($first !== false, 'recovery code diterima (tanpa peduli huruf besar/kecil)');
check(RecoveryCodes::verify($codes[0], $first['json']) === false, 'recovery code tidak bisa dipakai dua kali');
check(RecoveryCodes::verify($codes[1], $first['json']) !== false, 'recovery code lain tetap berlaku');
check(RecoveryCodes::verify('XXXX-XXXX', $stored) === false, 'recovery code palsu ditolak');

// --- Hak akses per role ---
$as = fn(string $role) => ['id' => 1, 'role' => $role];
check(RolePermission::can('manage_users', $as('owner')), 'owner bisa semua');
check(RolePermission::can('manage_users', $as('admin')), 'admin kelola user');
check(RolePermission::can('approve_payments', $as('admin')), 'admin mewarisi izin finance');
check(!RolePermission::can('manage_users', $as('manager')), 'manager tidak kelola user');
check(!RolePermission::can('approve_payments', $as('designer')), 'designer tidak approve pembayaran');
check(!RolePermission::can('view_all_orders', $as('client')), 'klien tidak lihat semua pesanan');
check(!RolePermission::can('manage_users', $as('hacker')), 'role tak dikenal ditolak');

// --- Transisi status pesanan oleh manager ---
check(!in_array('confirmed', managerStatusOptions('pending'), true), 'manager tidak bisa melewati konfirmasi pembayaran');
foreach (ORDER_STATUSES as $st) {
    check(!in_array('completed', managerStatusOptions($st), true) || $st === 'completed', "manager tidak bisa set selesai dari $st");
    check(in_array($st, managerStatusOptions($st), true), "status $st tetap bisa disimpan tanpa diubah");
}
check(managerStatusOptions('cancelled') === ['cancelled'], 'pesanan batal tidak bisa dibuka lagi');
check(in_array('revision', managerStatusOptions('in_progress'), true), 'manager bisa minta revisi');

echo "OK: $checks cek lolos\n";
