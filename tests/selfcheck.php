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
require $root . '/app/helpers/OrderState.php';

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
// --- Jatah revisi per pesanan ---
foreach (['0', '2', '20'] as $ok) {
    check(revisionLimitError($ok, 0) === null, "jatah revisi $ok diterima");
}
foreach (['', '-1', '2.5', '21', '99999999999999999999', 'dua', ['2'], null] as $bad) {
    check(revisionLimitError($bad, 0) !== null, 'jatah revisi ditolak: ' . json_encode($bad));
}
check(revisionLimitError('2', 2) === null, 'jatah revisi boleh sama dengan yang terpakai');
check(revisionLimitError('1', 2) !== null, 'jatah revisi tidak boleh di bawah yang terpakai');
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
// Customer service: pesan masuk, buat & lihat pesanan, lihat invoice — tidak mengubah pesanan/pembayaran/staf.
foreach (['handle_messages', 'view_orders', 'create_orders', 'view_invoices'] as $p) {
    check(RolePermission::can($p, $as('cs')), "cs boleh $p");
}
foreach (['manage_orders', 'approve_payments', 'view_all_payments', 'manage_users', 'manage_settings', 'view_all_dashboards', 'generate_invoices'] as $p) {
    check(!RolePermission::can($p, $as('cs')), "cs tidak boleh $p");
}
check(RolePermission::can('handle_messages', $as('admin')) && RolePermission::can('view_invoices', $as('admin')), 'admin tetap bisa pesan masuk & invoice');
check(!RolePermission::can('handle_messages', $as('manager')), 'manager tidak membuka pesan masuk');

// --- State machine status pesanan (OrderState) ---
foreach (OrderState::EVENTS as $event => [$sources, $target]) {
    check(in_array($target, ORDER_STATUSES, true) && !array_diff($sources, ORDER_STATUSES), "event $event hanya memakai status yang dikenal");
}
foreach (ORDER_STATUSES as $st) {
    check(!in_array('completed', OrderState::formOptions('manager', $st), true) || $st === 'completed', "manager tidak bisa set selesai dari $st lewat form");
    check(in_array($st, OrderState::formOptions('manager', $st), true), "status $st tetap bisa disimpan tanpa diubah");
    check(!in_array('confirmed', OrderState::formOptions('admin', $st), true) || $st === 'confirmed', "admin tidak bisa melewati finance dari $st");
    check(OrderState::formError('manager', $st, $st) === null, "simpan tanpa ganti status ($st) selalu sah");
}
check(OrderState::formOptions('manager', 'pending') === ['pending', 'cancelled'], 'manager tidak bisa melewati konfirmasi pembayaran');
check(OrderState::formOptions('manager', 'cancelled') === ['cancelled'], 'pesanan batal tidak bisa dibuka lagi');
check(OrderState::formOptions('admin', 'completed') === ['completed'], 'pesanan selesai final, juga untuk admin');
check(in_array('revision', OrderState::formOptions('manager', 'in_progress'), true), 'manager bisa minta revisi');
check(OrderState::formOptions('admin', 'in_progress') === ['in_progress', 'revision', 'client_review', 'cancelled'], 'admin dari dikerjakan: revisi, kirim ke klien, batal — tidak langsung selesai');
check(in_array('completed', OrderState::formOptions('admin', 'client_review'), true), 'admin bisa menyelesaikan bila klien setuju lewat WhatsApp');
check(OrderState::formOptions('designer', 'confirmed') === ['confirmed'], 'designer tidak punya dropdown status');
check(OrderState::formOptions('client', 'pending') === ['pending'], 'klien tidak bisa mengubah status');
check(OrderState::allows('start_work', 'revision', 'designer'), 'designer bisa mulai mengerjakan revisi');
check(!OrderState::allows('send_to_client', 'in_progress', 'designer'), 'designer tidak bisa menyetujui hasil sendiri');
check(OrderState::allows('complete', 'client_review', 'client'), 'klien bisa menyetujui hasil');
check(OrderState::allows('client_revision', 'client_review', 'client'), 'klien bisa minta revisi');
check(!OrderState::allows('complete', 'in_progress', 'client'), 'klien tidak bisa menyetujui sebelum manager mengirim hasil');
check(!OrderState::allows('client_revision', 'completed', 'client'), 'klien tidak bisa minta revisi setelah selesai');
check(!OrderState::allows('client_revision', 'client_review', 'manager'), 'revisi atas nama klien hanya oleh klien');
check(!OrderState::allows('cancel', 'client_review', 'client'), 'klien tidak bisa membatalkan');
check(OrderState::eventFor('client_review', 'revision') === 'client_revision', 'jalur client_review → revision dikenali');
check(!OrderState::allows('confirm_payment', 'pending', 'manager'), 'manager tidak bisa mengonfirmasi pembayaran');
check(OrderState::allows('confirm_payment', 'pending', 'finance'), 'finance bisa mengonfirmasi pembayaran');
check(!OrderState::allows('cancel', 'completed', 'owner'), 'pesanan selesai tidak bisa dibatalkan');
check(OrderState::eventFor('in_progress', 'revision') === 'request_revision', 'jalur in_progress → revision dikenali');
check(OrderState::eventFor('completed', 'pending') === null, 'tidak ada jalur mundur dari selesai');
check(str_contains((string) OrderState::formError('manager', 'pending', 'confirmed'), 'finance'), 'pesan error menjelaskan konfirmasi lewat finance');
check(str_contains((string) OrderState::formError('manager', 'cancelled', 'pending'), 'final'), 'pesan error menjelaskan status final');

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
check(staffChangeError('admin', 9, $des, 'cs', 0) === null, 'admin bisa memindah staf ke customer service');
$site = ['site_email' => 'halo@btmd.id', 'site_phone' => '0812', 'site_whatsapp' => '+62 812-3456-7890', 'site_instagram' => ''];
check(settingsError($site) === null && settingsError([]) === null, 'pengaturan yang benar atau tidak dikirim diterima');
foreach (['site_email' => 'halo', 'site_whatsapp' => '0812abc34567', 'site_phone' => '', 'site_instagram' => 'https://', 'site_meeting_url' => 'javascript://x.id/%0aalert(1)', 'about_founded' => '3000', 'about_lead' => str_repeat('a', 601)] as $k => $bad) {
    check(settingsError([$k => $bad] + $site) !== null, "pengaturan $k yang salah ditolak");
}
check(settingsError(['about_lead' => str_repeat("a\r\n", 300)]) === null, 'ganti baris dihitung satu karakter');
check(staffChangeError('owner', 1, $own, 'admin', 0) !== null, 'owner tidak bisa menurunkan role sendiri');
check(staffChangeError('owner', 1, $own, null, 0) !== null, 'tidak bisa menonaktifkan akun sendiri');
check(staffChangeError('owner', 1, $des, null, 3) !== null, 'designer dengan pesanan aktif tidak bisa dinonaktifkan');
check(staffChangeError('owner', 1, $des, 'finance', 1) !== null, 'designer dengan pesanan aktif tidak bisa pindah role');
check(staffChangeError('owner', 1, $des, 'designer', 3) === null, 'ubah divisi tetap boleh walau ada pesanan aktif');
check(staffChangeError('owner', 1, $des, 'client', 0) !== null, 'role client tidak bisa dipilih');
check(staffChangeError('owner', 1, ['id' => 7, 'role' => 'client', 'name' => 'K'], 'designer', 0) !== null, 'akun klien bukan akun staf');
check(staffFieldsError(['department' => 'Design', 'hire_date' => '2026-01-31']) === null, 'isian staf valid');
check(staffFieldsError(['department' => str_repeat('a', 50)]) === null && staffFieldsError(['department' => str_repeat('a', 51)]) !== null, 'divisi maksimal 50, sama dengan kolomnya');
check(staffFieldsError(['hire_date' => '2026-02-31']) !== null, 'tanggal mulai kerja tidak ada ditolak');

// --- Paket layanan ---
$svc = ['name' => 'Paket A', 'short_desc' => 'Ringkas', 'price_type' => 'fixed', 'price' => '750000', 'delivery_days' => '', 'sort_order' => '', 'features' => "Logo\r\n\r\n Revisi 2x "];
check(serviceFieldsError($svc) === null, 'paket valid diterima');
check(serviceFeatures($svc['features']) === ['Logo', 'Revisi 2x'], 'fitur per baris, baris kosong dibuang');
foreach (['750.000', '-1', '0', '', '10000000000'] as $bad) {
    check(serviceFieldsError(['price' => $bad] + $svc) !== null, "harga ditolak: '$bad'");
}
check(serviceFieldsError(['price_type' => 'custom', 'price' => ''] + $svc) === null, 'paket sesuai brief tidak butuh harga');
check(serviceFieldsError(['price_type' => 'gratis'] + $svc) !== null, 'jenis harga di luar daftar ditolak');
check(serviceFieldsError(['delivery_days' => '256'] + $svc) !== null && serviceFieldsError(['sort_order' => '256'] + $svc) !== null, 'angka di luar batas kolom ditolak');
check(serviceFieldsError(['features' => " \n "] + $svc) !== null && serviceFieldsError(['features' => str_repeat('x', 151)] + $svc) !== null, 'isi paket kosong atau terlalu panjang ditolak');
check(!RolePermission::can('manage_services', $as('cs')) && !RolePermission::can('manage_services', $as('manager')), 'hanya admin/owner mengelola layanan');

// --- File privat (bukti transfer, hasil desain): hanya nama buatan sistem di folder yang dikenal ---
define('ROOT_PATH', sys_get_temp_dir() . '/btmd-selfcheck-' . bin2hex(random_bytes(4)));
require $root . '/app/helpers/Http.php';
mkdir(ROOT_PATH . '/storage/payment-proofs', 0777, true);
mkdir(ROOT_PATH . '/storage/deliverables', 0777, true);
file_put_contents(ROOT_PATH . '/storage/payment-proofs/20261211-ab12.pdf', '%PDF');
file_put_contents(ROOT_PATH . '/storage/deliverables/20261211-cd34.zip', 'PK');
file_put_contents(ROOT_PATH . '/storage/secret.txt', 'x');
check(private_file('payment-proofs/20261211-ab12.pdf') !== null, 'bukti yang sah ditemukan');
check(private_file('deliverables/20261211-cd34.zip') !== null, 'file hasil yang sah ditemukan');
foreach ([null, '', 'payment-proofs/../secret.txt', '../storage/secret.txt', 'payment-proofs/x.php', 'payment-proofs/20261211-ab12.pdf/',
          'payment-proofs/missing-00.pdf', 'deliverables/../secret.txt', 'avatars/20261211-ab12.png', 'deliverables/20261211-cd34.svg'] as $bad) {
    check(private_file($bad) === null, 'path file privat ditolak: ' . var_export($bad, true));
}
array_map('unlink', [ROOT_PATH . '/storage/payment-proofs/20261211-ab12.pdf', ROOT_PATH . '/storage/deliverables/20261211-cd34.zip', ROOT_PATH . '/storage/secret.txt']);
rmdir(ROOT_PATH . '/storage/payment-proofs'); rmdir(ROOT_PATH . '/storage/deliverables'); rmdir(ROOT_PATH . '/storage'); rmdir(ROOT_PATH);

// --- Unduhan klien: kiriman sendiri kapan saja, hasil desain hanya setelah dikirim untuk ditinjau ---
$file = ['user_id' => 9, 'uploaded_by' => 2, 'status' => 'in_progress'];
check(!client_can_download($file, 9), 'hasil yang belum dikirim tidak bisa diunduh klien');
check(client_can_download(['status' => 'client_review'] + $file, 9), 'hasil yang sudah dikirim bisa diunduh klien');
check(client_can_download(['uploaded_by' => 9] + $file, 9), 'klien bisa mengunduh bahan kirimannya sendiri');
check(!client_can_download(['status' => 'completed'] + $file, 8) && !client_can_download(['uploaded_by' => 8] + $file, 8), 'klien lain ditolak');
check(!client_can_download(['uploaded_by' => null] + $file, 9), 'file tanpa pengunggah bukan bahan klien');

// --- Nama file kiriman pengguna: tanpa folder, tanpa karakter berbahaya ---
check(clean_file_name('Logo Final (v2).zip') === 'Logo Final (v2).zip', 'nama file wajar dipertahankan');
check(clean_file_name('../../etc/passwd') === 'passwd', 'folder di nama file dibuang');
check(clean_file_name('C:\\Users\\a\\desain.pdf') === 'desain.pdf', 'path Windows di nama file dibuang');
check(clean_file_name('a"b<c>.png') === 'a_b_c_.png', 'tanda kutip & tag diganti');
check(clean_file_name('...') === 'file' && clean_file_name('') === 'file', 'nama kosong jadi "file"');
check(mb_strlen(clean_file_name(str_repeat('x', 300) . '.zip')) === 150, 'nama dipotong 150 karakter');

// --- Nomor WhatsApp untuk wa.me ---
require $root . '/app/helpers/Site.php';
foreach (['0812-3456-7890', '+62 812 3456 7890', '6281234567890'] as $phone) {
    check(wa_number($phone) === '6281234567890', "nomor WA dinormalkan: $phone");
}

// --- Batas panjang isian = lebar kolom (mode SQL ketat menolak yang lebih) ---
$v = (new Validator(['name' => str_repeat('é', 101), 'phone' => str_repeat('1', 30)]))->maxLength(['name' => 100, 'phone' => 30, 'body' => 10]);
check($v->errors() === ['name' => ['Nama maksimal 100 karakter.']], 'maxLength per karakter, batas pas lolos, field kosong lolos');

// --- Tim di halaman Tentang ---
check(site_team('') === [] && site_team(" \r\n | Peran\n") === [], 'tim kosong & baris tanpa nama dilewati');
check(site_team("Ayu | Desainer | UI/UX\r\nBima") === [['Ayu', 'Desainer', 'UI/UX'], ['Bima', '', '']], 'baris tim dipisah tanda |');

// --- Tautan "Mulai Proyek" ---
defined('APP_URL') || define('APP_URL', '');
check(str_ends_with(site_start_project_url(null, 'motion'), '/contact?intent=project&category=motion#form-konsultasi'), 'kategori ikut di tautan, anchor tetap di akhir');
check(str_ends_with(site_start_project_url('a b'), '&service=a%20b#form-konsultasi'), 'slug paket di-encode');

// --- Pengembalian dana ---
$refund = ['refund_amount' => '500', 'refund_date' => '2026-12-26', 'refund_note' => 'Sketsa sudah jadi'];
check(refundError($refund, 1000, '2026-12-26') === null, 'refund sebagian dengan rincian');
check(refundError(['refund_amount' => '1000', 'refund_note' => ''] + $refund, 1000, '2026-12-26') === null, 'refund penuh tanpa rincian');
foreach ([['refund_amount' => '1001'], ['refund_amount' => '0'], ['refund_amount' => 'abc'], ['refund_note' => ' '], ['refund_date' => '2026-12-27'], ['refund_date' => '2026-02-30']] as $bad) {
    check(refundError($bad + $refund, 1000, '2026-12-26') !== null, 'refund ditolak: ' . json_encode($bad));
}

// --- Tanggal: bulan berbahasa Indonesia ---
check(tgl('d M Y', '2026-12-14 10:00:00') === '14 Des 2026', 'tgl Desember');
check(tgl('M Y', '2026-05-01') === 'Mei 2026' && tgl('M', '2026-08-01') === 'Agu' && tgl('M', '2026-10-01') === 'Okt', 'tgl Mei/Agu/Okt');

echo "OK: $checks cek lolos\n";
