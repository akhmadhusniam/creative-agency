<?php
// ============================================================
//  bin/owner.php — siapkan (atau pulihkan) akun owner dari server
//  Pakai: php bin/owner.php email@anda.com "Nama Anda"
//  Tambahkan --reset-2fa bila HP dan kode pemulihan 2FA hilang.
//  Mencetak link sekali pakai (1 jam) untuk membuat password sendiri,
//  jadi password tidak pernah tertulis di riwayat terminal.
// ============================================================
PHP_SAPI === 'cli' || exit(1);

require dirname(__DIR__) . '/config/app.php';
require ROOT_PATH . '/app/helpers/Http.php';
require ROOT_PATH . '/config/database.php';
require ROOT_PATH . '/app/models/User.php';

$reset2fa = in_array('--reset-2fa', $argv, true);
$argv     = array_values(array_diff($argv, ['--reset-2fa']));
$email = strtolower(trim($argv[1] ?? ''));
$name  = trim($argv[2] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || $name === '' || mb_strlen($name) > 100) {
    fwrite(STDERR, "Pakai: php bin/owner.php email@anda.com \"Nama Anda\" [--reset-2fa]\n");
    exit(1);
}

$users = new User();
$id    = (int) db()->query('SELECT id FROM users WHERE role = "owner" ORDER BY id LIMIT 1')->fetchColumn();
if (!$id) {
    fwrite(STDERR, "Akun owner tidak ada. Pastikan install.sql sudah diimpor.\n");
    exit(1);
}
$other = $users->findByEmail($email);
if ($other && (int) $other['id'] !== $id) {
    fwrite(STDERR, "Email itu sudah dipakai akun lain.\n");
    exit(1);
}

$token = bin2hex(random_bytes(32));
$users->update($id, ['email' => $email, 'name' => $name, 'is_active' => 1]);
if ($reset2fa) {
    $users->clearTwoFactor($id);
    $users->update($id, ['password' => '!']); // password lama tidak boleh cukup untuk memasang 2FA baru
    echo "2FA lama dimatikan. Pasang lagi saat login.\n";
}
$users->setResetToken($id, $token, date('Y-m-d H:i:s', strtotime('+1 hour')));

echo "Akun owner: {$email}\nBuat password lewat link ini (berlaku 1 jam, jangan dibagikan):\n"
    . APP_URL . '/reset-password?token=' . $token . "\n";
