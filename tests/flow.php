<?php
// ============================================================
//  tests/flow.php — alur pesanan ujung ke ujung lewat HTTP:
//  pesan masuk → pesanan → bayar → kerja → revisi → selesai → ulasan.
//  Memakai salinan kode dan database sendiri (btmd_flowtest), jadi data
//  dan file situs tidak tersentuh. Butuh MariaDB; user dari DB_USER/DB_PASS.
//  Jalankan: php tests/flow.php   (exit code 0 = semua lolos)
// ============================================================

const TEST_DB = 'btmd_flowtest';
const PASSWORD = 'Uji-Alur-123';
$root = dirname(__DIR__);
$tmp  = str_replace('\\', '/', sys_get_temp_dir()) . '/btmd-flow-' . bin2hex(random_bytes(4));
$port = 0;
$checks = 0;

function check(bool $ok, string $what): void
{
    global $checks, $tmp;
    $checks++;
    if (!$ok) {
        fwrite(STDERR, "GAGAL: $what\n" . implode('', array_slice(@file("$tmp/server.log") ?: [], -5)));
        if (getenv('CI')) {
            echo "::error::Gagal: $what\n"; // terbaca di ringkasan run tanpa membuka log
        }
        exit(1); // pembersihan ada di shutdown function
    }
}

function copy_dir(string $from, string $to): void
{
    mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..', 'uploads']) as $f) {
        is_dir("$from/$f") ? copy_dir("$from/$f", "$to/$f") : copy("$from/$f", "$to/$f");
    }
}

function remove_dir(string $dir): void
{
    foreach (array_diff(@scandir($dir) ?: [], ['.', '..']) as $f) {
        is_dir("$dir/$f") ? remove_dir("$dir/$f") : unlink("$dir/$f");
    }
    @rmdir($dir);
}

/** Satu request sebagai $who (cookie per orang). Mengembalikan [status, lokasi redirect, isi]. */
function http(string $who, string $path, ?array $post = null): array
{
    global $port;
    static $sessions = [];
    $ch = $sessions[$who] ??= curl_init();
    $location = '';
    curl_reset($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => str_starts_with($path, 'http') ? $path : "http://127.0.0.1:$port$path",
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$location) {
            if (stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, 9));
            }
            return strlen($line);
        },
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $body = (string) curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $location, $body];
}

/** Kirim formulir yang memang tampil di $page, lalu kembalikan halaman tujuan redirect-nya. */
function submit(string $who, string $page, string $action, array $fields, ?string $expect): string
{
    [$code, , $html] = http($who, $page);
    check($code === 200, "$who membuka $page (HTTP $code)");
    check(str_contains($html, $action . '"'), "$who melihat formulir $action di $page");
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m);
    [$code, $location, $body] = http($who, $action, ['csrf_token' => $m[1] ?? ''] + $fields);
    check(in_array($code, [302, 303], true), "$who mengirim $action (HTTP $code)");
    $body = http($who, $location)[2];
    if ($expect !== null) {
        check(str_contains($body, $expect), "$who mengirim $action, seharusnya muncul: $expect");
    }
    return $body;
}

function login(string $who, string $email, string $home): void
{
    submit($who, '/login', '/login', ['email' => $email, 'password' => PASSWORD], null);
    check(http($who, $home)[0] === 200, "$who masuk ke $home");
}

// ── Siapkan database, salinan kode, dan server ─────────────
$pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';charset=utf8mb4',
    getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]);
$servers = [];
register_shutdown_function(function () use (&$servers, $pdo, $tmp) {
    foreach ($servers as $server) {
        proc_terminate($server);
        proc_close($server);
    }
    usleep(300000); // Windows melepas kunci server.log sesaat setelah proses mati
    $pdo->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
    remove_dir($tmp);
});

$sql = str_replace('creative_agency', TEST_DB, file_get_contents("$root/install.sql"));
$pdo->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
$stmt = $pdo->query($sql);
while ($stmt->nextRowset()) {
}
$stmt = null;
$pdo->exec('USE ' . TEST_DB);
$one = fn(string $q, array $p = []) => (function () use ($pdo, $q, $p) { $s = $pdo->prepare($q); $s->execute($p); return $s->fetchColumn(); })();

$hash = password_hash(PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
$pdo->prepare('UPDATE users SET email = "owner@uji.test", password = ? WHERE role = "owner"')->execute([$hash]);
$ids = [];
foreach (['designer', 'manager', 'finance', 'cs', 'designer2' => 'designer', 'client2' => 'client'] as $key => $role) {
    $key = is_int($key) ? $role : $key;
    $pdo->prepare('INSERT INTO users (name, email, password, role, is_active, is_verified) VALUES (?, ?, ?, ?, 1, 1)')
        ->execute(["Uji $key", "$key@uji.test", $hash, $role]);
    $ids[$key] = (int) $pdo->lastInsertId();
}
$notified = fn(int $user, string $title) => (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ?', [$user, $title]) > 0;

foreach (['app', 'bin', 'config', 'public'] as $dir) {
    copy_dir("$root/$dir", "$tmp/$dir");
}
mkdir("$tmp/storage");
file_put_contents("$tmp/router.php", '<?php if (is_file(__DIR__ . "/public" . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH))) return false;
$_SERVER["SCRIPT_NAME"] = "/index.php"; require __DIR__ . "/public/index.php";');
$png = "$tmp/bukti.png";
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

$env = [];
$sendmail = PHP_OS_FAMILY === 'Windows' ? 'more' : 'cat'; // email dibaca dari storage/mail-log, tidak dikirim
/** Nyalakan server uji dan arahkan request berikutnya ke sana. */
function start_server(string $twofa): void
{
    global $servers, $port, $env, $tmp, $sendmail;
    $free = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($free, false), ':'), 1);
    fclose($free);
    $env = ['APP_ENV' => 'development', 'APP_URL' => "http://127.0.0.1:$port", 'DB_NAME' => TEST_DB, 'TWOFA_ENABLED' => $twofa, 'SMTP_HOST' => ''] + getenv()
        + ['DB_HOST' => '127.0.0.1']; // bukan localhost: di Linux itu socket, yang tidak ada bila MariaDB di container
    $servers[] = proc_open([PHP_BINARY, '-d', "sendmail_path=$sendmail", '-S', "127.0.0.1:$port", '-t', "$tmp/public", "$tmp/router.php"],
        [1 => ['file', "$tmp/server.log", 'a'], 2 => ['file', "$tmp/server.log", 'a']], $pipes, $tmp, $env);
    for ($i = 0; $i < 50 && http('tamu', '/')[0] !== 200; $i++) {
        usleep(100000);
    }
}
start_server('0');
check(http('tamu', '/')[0] === 200, 'situs uji menyala dan tersambung ke database');

// ── Pesan masuk → pesanan ──────────────────────────────────
submit('tamu', '/contact', '/contact', ['name' => 'Rina Uji', 'email' => 'rina@uji.test', 'subject' => 'Logo kedai', 'body' => 'Butuh logo untuk kedai kopi.'], null);
$message = (int) $one('SELECT id FROM messages WHERE email = "rina@uji.test"');
check($message > 0 && $notified($ids['cs'], 'Pesan masuk baru'), 'pesan kontak tersimpan dan CS diberi tahu');

login('cs', 'cs@uji.test', '/admin/messages');
check(str_contains(http('cs', "/admin/messages/$message")[2], '/admin/orders/create'), 'CS bisa membuat pesanan dari pesan');
$service = (int) $one('SELECT MIN(id) FROM services WHERE is_active = 1');
$form = ['client_name' => 'Rina Uji', 'client_email' => 'rina@uji.test', 'client_phone' => '', 'service_id' => $service, 'total' => '750000', 'deadline_date' => '',
    'priority' => 'medium', 'max_revisions' => '1', 'brief' => 'Logo kedai', 'assigned_to' => $ids['designer'], 'manager_id' => $ids['manager']];
submit('cs', "/admin/orders/create?message=$message", '/admin/orders/store', ['total' => '0'] + $form, 'Total harga harus lebih dari 0');
submit('cs', '/admin/orders/create', '/admin/orders/store', $form, 'dibuat. Tagihan menunggu');
$order   = (int) $one('SELECT MAX(id) FROM orders');
$payment = (int) $one('SELECT id FROM payments WHERE order_id = ?', [$order]);
$rina    = (int) $one('SELECT user_id FROM orders WHERE id = ?', [$order]);
$status  = fn() => $one('SELECT status FROM orders WHERE id = ?', [$order]);

// ── Klien membuat password lewat email, lalu membayar ──────
submit('rina', '/forgot-password', '/forgot-password', ['email' => 'rina@uji.test'], null);
$mail = implode('', array_map('file_get_contents', glob("$tmp/storage/mail-log/*rina*")));
check((bool) preg_match('/reset-password\?token=([a-f0-9]+)/', $mail, $m), 'email berisi link buat password');
submit('rina', "/reset-password?token=$m[1]", '/reset-password', ['token' => $m[1], 'password' => PASSWORD, 'password_confirm' => PASSWORD], 'Password berhasil diubah');
login('rina', 'rina@uji.test', '/dashboard');
$page = "/dashboard/orders/$order";
submit('rina', $page, "$page/proof", ['proof' => new CURLFile($png, 'image/png', 'bukti.png')], 'Bukti transfer terkirim');

login('finance', 'finance@uji.test', '/finance/dashboard');
check(http('finance', "/finance/payments/$payment/proof")[0] === 200, 'finance membuka bukti transfer');
submit('finance', '/finance/payments', "/finance/payments/$payment/fail", ['notes' => 'nominal kurang'], 'ditandai gagal');
check($notified($rina, 'Pembayaran belum bisa dikonfirmasi'), 'klien diberi tahu saat pembayaran ditandai gagal');
submit('rina', $page, "$page/proof", ['proof' => new CURLFile($png, 'image/png', 'bukti2.png')], 'Bukti transfer terkirim');
$pay = ['payment_method' => 'Transfer bank', 'paid_date' => date('Y-m-d'), 'notes' => ''];
submit('finance', '/finance/payments', "/finance/payments/$payment/approve", $pay, 'disetujui, invoice');
check($status() === 'confirmed', 'pesanan siap dikerjakan setelah lunas');
check($notified($ids['designer'], 'Siap dikerjakan') && $notified($ids['manager'], 'Siap dikerjakan'), 'designer dan manager diberi tahu setelah lunas');
check(http('rina', "$page/invoice")[0] === 200 && http('finance', "/finance/invoice/$payment")[0] === 200, 'invoice bisa dibuka');

// ── Pengerjaan, review, dan revisi ─────────────────────────
login('designer', 'designer@uji.test', '/designer/dashboard');
check(str_contains(http('designer', '/designer/pending')[2], "/designer/orders/$order"), 'pesanan siap dikerjakan ada di daftar Perlu Dikerjakan');
$work = "/designer/orders/$order";
submit('designer', $work, "$work/status", ['status' => 'in_progress'], 'sedang dikerjakan');
submit('designer', $work, "$work/files", ['file' => new CURLFile($png, 'image/png', 'logo.png')], 'terunggah');
$file = (int) $one('SELECT MAX(id) FROM order_files');
check(http('rina', "/files/$file")[0] === 404, 'klien belum bisa mengunduh sebelum lolos review');
submit('designer', $work, "$work/submit", [], 'Manager sudah diberi tahu');

login('manager', 'manager@uji.test', '/manager/dashboard');
$edit = "/manager/orders/$order/edit";
submit('manager', $edit, "/manager/orders/$order/approve", ['action' => 'approve'], 'dikirim ke klien');
check(http('rina', "/files/$file")[2] === file_get_contents($png), 'klien mengunduh file yang sama persis');
submit('rina', $page, "$page/review", ['action' => 'revision', 'note' => 'Warna logo dibuat lebih gelap.'], 'Permintaan revisi terkirim');
submit('designer', $work, "$work/status", ['status' => 'in_progress'], 'sedang dikerjakan');
submit('manager', $edit, "/manager/orders/$order/approve", ['action' => 'approve'], 'dikirim ke klien');
submit('rina', $page, "$page/review", ['action' => 'revision', 'note' => 'Revisi kedua melebihi jatah.'], 'Jatah revisi untuk pesanan ini sudah habis');
submit('rina', $page, "/orders/$order/comments", ['body' => 'Sudah bagus, terima kasih.'], 'Komentar terkirim');
submit('rina', $page, "$page/review", ['action' => 'approve'], 'Pesanan selesai');
check($status() === 'completed', 'pesanan selesai setelah klien setuju');

// ── Ulasan tampil di beranda hanya setelah dipilih admin ───
$review = 'Hasilnya rapi dan sesuai dengan brief kami.';
submit('rina', $page, "$page/testimonial", ['rating' => '5', 'content' => $review, 'client_title' => 'Pemilik kedai', 'consent_public' => '1'], 'Terima kasih atas ulasannya');
check(!str_contains(http('tamu', '/')[2], $review), 'ulasan belum tampil sebelum dipilih admin');
login('owner', 'owner@uji.test', '/admin/dashboard');
$testimonial = (int) $one('SELECT id FROM testimonials WHERE order_id = ?', [$order]);
submit('owner', '/admin/testimonials', "/admin/testimonials/$testimonial/toggle", [], null);
check(str_contains(http('tamu', '/')[2], $review), 'ulasan tampil di beranda');

// ── Pembatalan dikabarkan ke klien dan designer ────────────
foreach (['owner' => 'admin', 'manager' => 'manager'] as $who => $area) {
    $pdo->exec('DELETE FROM notifications');
    submit('cs', '/admin/orders/create', '/admin/orders/store', $form, 'dibuat. Tagihan menunggu');
    $id = (int) $one('SELECT MAX(id) FROM orders');
    submit($who, "/$area/orders/$id/edit", "/$area/orders/$id/update", ['assigned_to' => $ids['designer'], 'manager_id' => $ids['manager'], 'priority' => 'medium',
        'deadline_date' => '', 'max_revisions' => '1', 'status' => 'cancelled'], 'berhasil diperbarui');
    check($notified($rina, 'Pesanan dibatalkan') && $notified($ids['designer'], 'Pesanan dibatalkan'), "pembatalan oleh $who dikabarkan");
}

// ── Pesanan lunas yang dibatalkan: dana kembali, laporan bersih ──
submit('cs', '/admin/orders/create', '/admin/orders/store', $form, 'dibuat. Tagihan menunggu');
$cancelled = (int) $one('SELECT MAX(id) FROM orders');
$refund    = (int) $one('SELECT id FROM payments WHERE order_id = ?', [$cancelled]);
submit('finance', '/finance/payments', "/finance/payments/$refund/approve", $pay, 'disetujui, invoice');
check(!str_contains(http('finance', '/finance/payments')[2], "/finance/payments/$refund/refund"), 'dana hanya bisa dikembalikan setelah pesanan dibatalkan');
submit('manager', "/manager/orders/$cancelled/edit", "/manager/orders/$cancelled/update", ['assigned_to' => $ids['designer'], 'manager_id' => $ids['manager'],
    'priority' => 'medium', 'deadline_date' => '', 'status' => 'cancelled'], 'berhasil diperbarui');
check($notified($ids['finance'], 'Perlu pengembalian dana'), 'finance diberi tahu saat pesanan lunas dibatalkan');
$back = ['refund_amount' => '500000', 'refund_date' => date('Y-m-d'), 'refund_note' => 'Sketsa awal Rp 250.000 sudah dikerjakan.'];
submit('finance', '/finance/payments', "/finance/payments/$refund/refund", ['refund_amount' => '750001'] + $back, 'tidak boleh lebih dari');
submit('finance', '/finance/payments', "/finance/payments/$refund/refund", ['refund_note' => ''] + $back, 'Tulis rincian');
submit('finance', '/finance/payments', "/finance/payments/$refund/refund", $back, 'Pengembalian dana');
check($one('SELECT status FROM payments WHERE id = ?', [$refund]) === 'refunded' && $notified($rina, 'Dana dikembalikan'), 'pengembalian tercatat dan klien diberi tahu');
$html = http('rina', "/dashboard/orders/$cancelled")[2];
check(str_contains($html, 'Rp 500.000') && str_contains($html, 'Sketsa awal'), 'klien melihat nominal dan rincian pengembalian');
check(str_contains(http('rina', "/dashboard/orders/$cancelled/invoice")[2], 'Rp 500.000'), 'invoice memuat pengembalian dana');
foreach (['/finance/dashboard', '/finance/reports'] as $path) {
    check(str_contains(http('finance', $path)[2], 'Rp 1.000.000'), "$path menghitung pendapatan bersih (750.000 + 250.000)");
}
check(str_contains(http('manager', '/manager/analytics')[2], 'Rp 1.000.000'), 'analytics manager menghitung pendapatan bersih');

// ── Tugas harian: ingatkan setelah 14 hari, selesaikan 7 hari kemudian ──
$daily = function () use ($tmp, $env, $sendmail): void {
    $p = proc_open([PHP_BINARY, '-d', "sendmail_path=$sendmail", "$tmp/bin/daily.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $io, $tmp, $env);
    $out = stream_get_contents($io[1]) . stream_get_contents($io[2]);
    check(proc_close($p) === 0 && !str_contains($out, 'PHP '), "bin/daily.php berjalan: $out");
};
$review = [];
foreach (['baru' => 13, 'diam' => 15, 'menjawab' => 15] as $key => $days) {
    submit('cs', '/admin/orders/create', '/admin/orders/store', $form, 'dibuat. Tagihan menunggu');
    $review[$key] = (int) $one('SELECT MAX(id) FROM orders');
    $pdo->exec("UPDATE orders SET status = 'client_review', updated_at = NOW() - INTERVAL $days DAY WHERE id = {$review[$key]}");
}
submit('rina', "/dashboard/orders/{$review['menjawab']}", "/orders/{$review['menjawab']}/comments", ['body' => 'Saya cek dulu minggu ini.'], 'Komentar terkirim');
$pdo->exec('DELETE FROM notifications');
$reminded = fn(string $key) => (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = "Hasil menunggu persetujuan Anda" AND related_entity_id = ?', [$rina, $review[$key]]);
$daily();
$daily();
check($reminded('diam') === 1, 'klien yang diam diingatkan tepat sekali');
check($reminded('baru') === 0 && $reminded('menjawab') === 0, 'belum 14 hari atau sudah berkomentar: tidak diingatkan');
check($one('SELECT status FROM orders WHERE id = ?', [$review['diam']]) === 'client_review', 'pesanan belum selesai tepat setelah pengingat');
$pdo->exec("UPDATE orders SET review_reminded_at = NOW() - INTERVAL 8 DAY WHERE id = {$review['diam']}");
$daily();
check($one('SELECT status FROM orders WHERE id = ?', [$review['diam']]) === 'completed' && $notified($rina, 'Pesanan ditandai selesai') && $notified($ids['manager'], 'Pesanan ditandai selesai'),
    'pesanan selesai 7 hari setelah pengingat, klien dan manager diberi tahu');
check((int) $one('SELECT COUNT(*) FROM orders WHERE id IN (?, ?) AND status = "client_review"', [$review['baru'], $review['menjawab']]) === 2, 'pesanan lain tetap menunggu klien');
$pdo->exec("UPDATE orders SET review_reminded_at = NOW() - INTERVAL 8 DAY WHERE id = {$review['baru']}");
submit('rina', "/dashboard/orders/{$review['baru']}", "/dashboard/orders/{$review['baru']}/review", ['action' => 'revision', 'note' => 'Tolong rapikan jarak hurufnya.'], 'Permintaan revisi terkirim');
check($one('SELECT review_reminded_at FROM orders WHERE id = ?', [$review['baru']]) === null, 'pengingat diulang dari awal setelah revisi');

// ── Pendaftaran dan sesi ─────────────────────────────
$new = ['name' => 'Dewi Uji', 'email' => 'dewi@uji.test', 'phone' => '', 'password' => PASSWORD, 'password_confirm' => PASSWORD];
submit('dewi', '/register', '/register', ['email' => 'rina@uji.test'] + $new, 'Lupa password');
submit('dewi', '/register', '/register', $new, 'Cek email Anda');
submit('dewi', '/login', '/login', ['email' => 'dewi@uji.test', 'password' => PASSWORD], 'belum diverifikasi');
$token = $one('SELECT verify_token FROM users WHERE email = "dewi@uji.test"');
check(str_contains(implode('', array_map('file_get_contents', glob("$tmp/storage/mail-log/*dewi*"))), $token), 'email verifikasi berisi link-nya');
http('dewi', "/verify-email?token=$token");
login('dewi', 'dewi@uji.test', '/dashboard');

// Link pesanan dari email: setelah masuk, klien mendarat di pesanan itu; link staf tidak diikuti.
check(str_ends_with(http('rina-hp', $page)[1], '/login'), 'klien yang belum masuk diarahkan ke login');
$html = submit('rina-hp', '/login', '/login', ['email' => 'rina@uji.test', 'password' => PASSWORD], null);
check(str_contains($html, "$page/invoice"), 'setelah masuk, klien langsung ke pesanan yang dituju');
http('rina-tablet', '/admin/orders');
submit('rina-tablet', '/login', '/login', ['email' => 'rina@uji.test', 'password' => PASSWORD], 'Halo, Rina');

// Ganti password mengeluarkan perangkat lain, tetapi bukan perangkat yang dipakai mengganti.
submit('rina', '/dashboard/profile', '/dashboard/profile', ['name' => 'Rina Uji', 'phone' => '', 'current_password' => PASSWORD, 'password' => PASSWORD . '2'], 'berhasil diperbarui');
check(http('rina', $page)[0] === 200, 'perangkat yang mengganti password tetap masuk');
check(http('rina-hp', $page)[0] === 302 && http('rina-tablet', '/dashboard')[0] === 302, 'perangkat lain keluar setelah password diganti');

// ── Akses: orang luar ditolak, semua halaman staf terbuka ──
login('client2', 'client2@uji.test', '/dashboard');
login('designer2', 'designer2@uji.test', '/designer/dashboard');
foreach ([$page, "$page/invoice", "$page/proof", "/files/$file"] as $path) {
    check(http('client2', $path)[0] === 404, "klien lain ditolak di $path");
}
check(http('designer2', $work)[0] === 403 && http('designer2', "/files/$file")[0] === 404, 'designer lain ditolak');
check(str_ends_with(http("tamu", "/admin/orders")[1], "/login"), 'tamu diarahkan ke login');
foreach (['/admin/settings', '/admin/users', '/admin/portfolio', '/finance/payments', '/manager/orders'] as $path) {
    check(http('cs', $path)[0] !== 200, "CS tidak bisa membuka $path");
}
$user = $ids['designer'];
$work2 = (int) $one('SELECT MIN(id) FROM portfolio') ?: null;
$pages = [
    'cs'       => ['/admin/orders', "/admin/orders/$order/edit", '/admin/messages', "/admin/messages/$message", '/notifications', "/finance/invoice/$payment"],
    'owner'    => ['/admin/orders', "/admin/orders/$order/edit", '/admin/users', '/admin/users/create', "/admin/users/$user/edit", '/admin/services', '/admin/services/create',
        "/admin/services/$service/edit", '/admin/portfolio', '/admin/portfolio/create', ...($work2 ? ["/admin/portfolio/$work2/edit"] : []), '/admin/settings', '/admin/audit-logs'],
    'manager'  => ['/manager/orders', $edit, '/manager/team', '/manager/analytics'],
    'finance'  => ['/finance/payments', '/finance/reports'],
    'designer' => [$work, '/designer/pending', '/notifications'],
    'rina'     => ['/dashboard/orders', $page, '/dashboard/profile', '/notifications'],
];
foreach ($pages as $who => $paths) {
    foreach ($paths as $path) {
        [$code, , $html] = http($who, $path);
        check($code === 200 && !preg_match('/<b>(Warning|Notice|Deprecated|Fatal error)<\/b>/', $html), "$who membuka $path tanpa error (HTTP $code)");
    }
}
// ── 2FA menyala: kode aplikasi, kode pemulihan, dan wajib untuk owner ──
require "$root/app/helpers/Totp.php";
start_server('1');
submit('kode', '/login', '/login', ['email' => 'designer2@uji.test', 'password' => PASSWORD], null);
$html = http('kode', '/admin/2fa/setup')[2];
check(preg_match('/class="secret">([A-Z2-7]+)</', $html, $m) && preg_match_all('/<code>([^<]+)<\/code>/', $html, $codes) === 8, 'setup 2FA menampilkan secret dan 8 kode');
$code = Totp::code($m[1], intdiv(time(), 30));
submit('kode', '/admin/2fa/setup', '/admin/2fa/setup', ['code' => $code], null);
$ask = ['email' => 'designer2@uji.test', 'password' => PASSWORD];
submit('kode-b', '/login', '/login', $ask, 'Verifikasi Dua Faktor');
check(http('kode-b', '/designer/dashboard')[0] !== 200, 'password saja tidak cukup saat 2FA aktif');
submit('kode-b', '/admin/2fa', '/admin/2fa', ['code' => $code], 'Kode 2FA tidak valid'); // sudah terpakai saat setup
submit('kode-b', '/admin/2fa', '/admin/2fa', ['code' => $codes[1][0]], null);
check(http('kode-b', '/designer/dashboard')[0] === 200, 'kode pemulihan bisa dipakai masuk');
submit('kode-c', '/login', '/login', $ask, 'Verifikasi Dua Faktor');
submit('kode-c', '/admin/2fa', '/admin/2fa', ['code' => $codes[1][0]], 'Kode 2FA tidak valid');
submit('bos', '/login', '/login', ['email' => 'owner@uji.test', 'password' => PASSWORD], 'Aktifkan Verifikasi Dua Faktor');
check(http('bos', '/admin/dashboard')[0] !== 200, 'owner tidak bisa masuk panel sebelum memasang 2FA');

// Lima kali salah mengunci akun, juga untuk password yang benar.
for ($i = 0; $i < 5; $i++) {
    submit('penebak', '/login', '/login', ['email' => 'client2@uji.test', 'password' => 'salah'], 'Email atau password salah');
}
submit('penebak', '/login', '/login', ['email' => 'client2@uji.test', 'password' => PASSWORD], 'Akun dikunci sementara');

$log = file_get_contents("$tmp/server.log");
check(!preg_match('/PHP (Warning|Notice|Deprecated|Fatal)[^\n]*/', $log, $m), 'log server bersih: ' . ($m[0] ?? ''));

echo "OK: $checks cek alur lolos\n";
