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

// --- Konfirmasi pembayaran manual ---
$ok = ['payment_method' => 'Transfer bank', 'paid_date' => '2026-12-09', 'notes' => ''];
check(paymentApprovalError($ok, '2026-12-09') === null, 'konfirmasi pembayaran valid diterima');
check(paymentApprovalError(['payment_method' => 'Bitcoin'] + $ok, '2026-12-09') !== null, 'metode di luar daftar ditolak');
check(paymentApprovalError(['paid_date' => '2026-12-10'] + $ok, '2026-12-09') !== null, 'tanggal masa depan ditolak');
check(paymentApprovalError(['paid_date' => '2026-02-30'] + $ok, '2026-12-09') !== null, 'tanggal tidak ada ditolak');
check(paymentApprovalError(['paid_date' => ''] + $ok, '2026-12-09') !== null, 'tanggal kosong ditolak');

// --- Kelola staf ---
$des = ['id' => 2, 'role' => 'designer', 'name' => 'Rizki'];
$adm = ['id' => 5, 'role' => 'admin', 'name' => 'Admin B'];
$own = ['id' => 1, 'role' => 'owner', 'name' => 'Owner'];
check(staffChangeError('admin', 9, $des, 'manager', 0) === null, 'admin bisa memindah role designer');
check(staffChangeError('admin', 9, $des, 'admin', 0) !== null, 'admin tidak bisa mengangkat admin');
check(staffChangeError('admin', 9, $adm, null, 0) !== null, 'admin tidak bisa menonaktifkan admin lain');
check(staffChangeError('admin', 9, $own, 'owner', 0) !== null, 'admin tidak bisa mengubah owner');
check(staffChangeError('owner', 1, $des, 'admin', 0) === null, 'owner bisa mengangkat admin');
check(staffChangeError('owner', 1, $own, 'admin', 0) !== null, 'owner tidak bisa menurunkan role sendiri');
check(staffChangeError('owner', 1, $own, null, 0) !== null, 'tidak bisa menonaktifkan akun sendiri');
check(staffChangeError('owner', 1, $des, null, 3) !== null, 'designer dengan pesanan aktif tidak bisa dinonaktifkan');
check(staffChangeError('owner', 1, $des, 'finance', 1) !== null, 'designer dengan pesanan aktif tidak bisa pindah role');
check(staffChangeError('owner', 1, $des, 'designer', 3) === null, 'ubah divisi tetap boleh walau ada pesanan aktif');
check(staffChangeError('owner', 1, $des, 'client', 0) !== null, 'role client tidak bisa dipilih');
check(staffChangeError('owner', 1, ['id' => 7, 'role' => 'client', 'name' => 'K'], 'designer', 0) !== null, 'akun klien bukan akun staf');
check(staffFieldsError(['department' => 'Design', 'hire_date' => '2026-01-31']) === null, 'isian staf valid');
check(staffFieldsError(['hire_date' => '2026-02-31']) !== null, 'tanggal mulai kerja tidak ada ditolak');

echo "OK: $checks cek lolos\n";
