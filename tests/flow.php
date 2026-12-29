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
function http(string $who, string $path, ?array $post = null, string $from = ""): array
{
    global $port, $cookies; // $cookies: header Set-Cookie dari jawaban terakhir
    static $sessions = [];
    $ch = $sessions[$who] ??= curl_init();
    $location = $cookies = '';
    curl_reset($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => str_starts_with($path, 'http') ? $path : "http://127.0.0.1:$port$path",
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$location, &$cookies) {
            $cookies .= stripos($line, 'Set-Cookie:') === 0 ? $line : '';
            if (stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, 9));
            }
            return strlen($line);
        },
    ]);
    if ($from !== "") {
        curl_setopt($ch, CURLOPT_REFERER, "http://127.0.0.1:$port$from"); // seperti browser
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $body = (string) curl_exec($ch);
    $GLOBALS['curlError'] = curl_error($ch);
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $location, $body];
}

/** Kirim formulir yang memang tampil di $page, lalu kembalikan halaman tujuan redirect-nya. */
function submit(string $who, string $page, string $action, array $fields, ?string $expect): string
{
    [$code, , $html] = http($who, $page);
    check($code === 200, "$who membuka $page (HTTP $code)");
    check(str_contains($html, $action . '"'), "$who melihat formulir $action di $page");
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m);
    [$code, $location, $body] = http($who, $action, ['csrf_token' => $m[1] ?? ''] + $fields, $page);
    check(in_array($code, [302, 303], true), "$who mengirim $action (HTTP $code) " . $GLOBALS['curlError']);
    $body = http($who, $location)[2];
    if ($expect !== null) {
        check(str_contains($body, $expect), "$who mengirim $action, seharusnya muncul: $expect");
    }
    return $body;
}

/** Jalankan skrip CLI dengan environment server uji. */
function run_cli(array $cmd): string
{
    global $tmp, $env;
    $p = proc_open($cmd, [1 => ['pipe', 'w']], $pipes, $tmp, $env);
    $out = stream_get_contents($pipes[1]);
    check(proc_close($p) === 0, basename($cmd[1]) . ' berjalan');
    return $out;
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
$pdo->exec('SET SESSION sql_mode = "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION"'); // XAMPP longgar, server Linux ketat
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
mkdir("$tmp/sessions");
file_put_contents("$tmp/router.php", '<?php if (is_file(__DIR__ . "/public" . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH))) return false;
$_SERVER["SCRIPT_NAME"] = "/index.php"; require __DIR__ . "/public/index.php";');
$png = "$tmp/bukti.png";
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

$env = [];
$sendmail = PHP_OS_FAMILY === 'Windows' ? 'more' : 'cat'; // email dibaca dari storage/mail-log, tidak dikirim
/** Nyalakan server uji dan arahkan request berikutnya ke sana. */
function start_server(string $twofa, array $extra = []): void
{
    global $servers, $port, $env, $tmp, $sendmail;
    $free = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($free, false), ':'), 1);
    fclose($free);
    $env = $extra + ['APP_ENV' => 'development', 'APP_URL' => "http://127.0.0.1:$port", 'DB_NAME' => TEST_DB, 'TWOFA_ENABLED' => $twofa, 'SMTP_HOST' => ''] + getenv()
        + ['DB_HOST' => '127.0.0.1']; // bukan localhost: di Linux itu socket, yang tidak ada bila MariaDB di container
    $servers[] = proc_open([PHP_BINARY, '-d', "sendmail_path=$sendmail", '-d', "session.save_path=\"$tmp/sessions\"",
        '-d', 'post_max_size=100K', '-d', 'display_errors=0', '-d', 'log_errors=1', '-S', "127.0.0.1:$port", '-t', "$tmp/public", "$tmp/router.php"],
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
check((int) $one('SELECT related_entity_id FROM notifications WHERE user_id = ? AND title = "Pembayaran dikonfirmasi" AND related_entity_type = "order"', [$rina]) === $order, 'kabar pembayaran membuka pesanannya');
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

// ── Form admin mengabari klien dan designer, sama seperti jalur manager ──
submit('cs', '/admin/orders/create', '/admin/orders/store', $form, 'dibuat. Tagihan menunggu');
$id = (int) $one('SELECT MAX(id) FROM orders');
$save = function (string $to, string $designer = 'designer') use ($pdo, $ids, $id): void {
    $pdo->exec('DELETE FROM notifications');
    submit('owner', "/admin/orders/$id/edit", "/admin/orders/$id/update", ['assigned_to' => $ids[$designer], 'manager_id' => $ids['manager'], 'priority' => 'medium',
        'deadline_date' => '', 'max_revisions' => '1', 'status' => $to], 'berhasil diperbarui');
};
$pdo->exec("UPDATE orders SET status = 'in_progress' WHERE id = $id");
$save('in_progress');
check((int) $one('SELECT COUNT(*) FROM notifications') === 0, 'simpan tanpa perubahan tidak mengirim kabar');
// Tanpa file hasil, pesanan tidak bisa dikirim ke klien; bahan dari klien tidak dihitung sebagai hasil.
$addFile = fn(int $by, string $name) => $pdo->prepare('INSERT INTO order_files (order_id, uploaded_by, path, original_name, size_bytes) VALUES (?, ?, ?, ?, 1)')->execute([$id, $by, "deliverables/$name.png", "$name.png"]);
$addFile($rina, 'bahan');
submit('manager', "/manager/orders/$id/edit", "/manager/orders/$id/approve", ['action' => 'approve'], 'Belum ada file hasil');
submit('owner', "/admin/orders/$id/edit", "/admin/orders/$id/update", ['assigned_to' => $ids['designer'], 'manager_id' => $ids['manager'], 'priority' => 'medium',
    'deadline_date' => '', 'max_revisions' => '1', 'status' => 'client_review'], 'Belum ada file hasil');
check($one('SELECT status FROM orders WHERE id = ?', [$id]) === 'in_progress' && !$notified($rina, 'Hasil siap ditinjau'), 'pesanan tanpa hasil tidak terkirim dan klien tidak dikabari');
check(!str_contains(http('manager', "/manager/orders/$id/edit")[2], 'value="approve"') && !str_contains(http('owner', "/admin/orders/$id/edit")[2], 'value="client_review"'), 'pilihan kirim ke klien tidak ditawarkan tanpa hasil');
$addFile($ids['designer'], 'hasil');
check(str_contains(http('manager', "/manager/orders/$id/edit")[2], 'value="approve"') && str_contains(http('owner', "/admin/orders/$id/edit")[2], 'value="client_review"'), 'pilihan kirim ke klien muncul setelah ada hasil');
$save('client_review');
check($notified($rina, 'Hasil siap ditinjau') && $notified($ids['designer'], 'Lolos review'), 'admin mengirim hasil: klien dan designer dikabari');
$save('completed');
check($notified($rina, 'Order selesai') && $notified($ids['designer'], 'Order selesai'), 'admin menandai selesai: klien dan designer dikabari');
$pdo->exec("UPDATE orders SET status = 'in_progress' WHERE id = $id");
$save('revision', 'designer2');
check($notified($ids['designer2'], 'Tugas baru ditugaskan') && $notified($ids['designer2'], 'Perlu revisi') && !$notified($ids['designer'], 'Perlu revisi'), 'designer pengganti dikabari, yang lama tidak');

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

submit('rina', '/dashboard/profile', '/dashboard/profile', ['name' => 'Rina Uji', 'phone' => '0812'], 'berhasil diperbarui');
submit('rina', '/dashboard/profile', '/dashboard/profile', ['name' => 'Rina Uji', 'phone' => ''], 'berhasil diperbarui');
check(!$one('SELECT phone FROM users WHERE id = ?', [$rina]), 'nomor HP bisa dikosongkan');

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
// ── Panel admin: yang disimpan benar-benar tersimpan dan tampil ──
// Staf: dibuat tanpa password, masuk lewat link undangan, lalu dinonaktifkan.
$staff = ['name' => 'Sari Staf', 'email' => 'sari@uji.test', 'role' => 'cs', 'department' => 'Layanan', 'hire_date' => '2026-01-05'];
submit('owner', '/admin/users/create', '/admin/users/store', ['email' => 'cs@uji.test'] + $staff, 'Email sudah terdaftar');
$html = submit('owner', '/admin/users/create', '/admin/users/store', $staff, 'Link atur password untuk Sari Staf');
check((bool) preg_match('/reset-password\?token=([a-f0-9]+)/', $html, $m), 'link undangan tampil');
submit('sari', "/reset-password?token=$m[1]", '/reset-password', ['token' => $m[1], 'password' => PASSWORD, 'password_confirm' => PASSWORD], 'Password berhasil diubah');
login('sari', 'sari@uji.test', '/admin/orders');
check(str_ends_with(http('sari2', "/reset-password?token=$m[1]")[1], '/forgot-password'), 'link undangan hanya sekali pakai');
$sari = (int) $one('SELECT id FROM users WHERE email = "sari@uji.test" AND department = "Layanan" AND hire_date = "2026-01-05"');
check($sari > 0, 'divisi dan tanggal mulai kerja tersimpan');
submit('owner', '/admin/users', "/admin/users/$sari/toggle", [], 'Sari Staf dinonaktifkan');
check(http('sari', '/admin/orders')[0] === 302, 'staf nonaktif langsung keluar');
submit('sari', '/login', '/login', ['email' => 'sari@uji.test', 'password' => PASSWORD], 'dinonaktifkan');
submit('owner', '/admin/users', "/admin/users/$sari/toggle", [], 'diaktifkan kembali');
submit('owner', "/admin/users/$sari/edit", "/admin/users/$sari/update", ['role' => 'finance', 'department' => '', 'hire_date' => ''], 'diperbarui');
login('sari', 'sari@uji.test', '/finance/dashboard');

// Portfolio: draft tidak bocor, sampul tersimpan, diganti, lalu ikut terhapus.
$covers = fn() => count(glob("$tmp/public/uploads/portfolio/*"));
$work3 = ['title' => 'Karya Uji Alur', 'slug' => '', 'description' => 'Sampul untuk pengujian.', 'year' => '2026', 'category_id' => '', 'sort_order' => '1'];
$cover = fn() => new CURLFile($png, 'image/png', 'sampul.png');
submit('owner', '/admin/portfolio/create', '/admin/portfolio', ['year' => '26'] + $work3, 'Tahun harus berupa angka');
submit('owner', '/admin/portfolio/create', '/admin/portfolio', ['duration' => str_repeat('x', 51), 'cover_image' => $cover()] + $work3, 'maksimal 50 karakter');
file_put_contents("$tmp/palsu.png", '<?php echo 1;');
submit('owner', '/admin/portfolio/create', '/admin/portfolio', ['cover_image' => new CURLFile("$tmp/palsu.png", 'image/png', 'palsu.png')] + $work3, 'tidak dikenali sebagai gambar');
check($covers() === 0, 'kiriman yang ditolak tidak meninggalkan file');
submit('owner', '/admin/portfolio/create', '/admin/portfolio', ['cover_image' => $cover()] + $work3, 'berhasil ditambahkan');
$pid = (int) $one('SELECT id FROM portfolio WHERE slug = "karya-uji-alur" AND is_published = 0');
check($pid > 0 && $covers() === 1, 'karya tersimpan sebagai draft beserta sampulnya');
check(http('tamu', '/portfolio/karya-uji-alur')[0] === 404 && !str_contains(http('tamu', '/portfolio')[2], 'Karya Uji Alur'), 'draft tidak terlihat publik');
submit('owner', '/admin/portfolio', "/admin/portfolio/$pid/toggle", [], 'dipublikasikan');
check(str_contains(http('tamu', '/portfolio/karya-uji-alur')[2], 'Karya Uji Alur'), 'karya yang dipublikasikan terbuka untuk umum');
submit('owner', "/admin/portfolio/$pid/edit", "/admin/portfolio/$pid/update", ['title' => 'Karya Diganti', 'slug' => 'karya-uji-alur', 'is_published' => '1', 'cover_image' => $cover()] + $work3, 'berhasil disimpan');
check(str_contains(http('tamu', '/portfolio')[2], 'Karya Diganti') && $covers() === 1, 'perubahan tampil dan sampul lama terhapus');
submit('owner', '/admin/portfolio', "/admin/portfolio/$pid/delete", [], 'berhasil dihapus');
check(http('tamu', '/portfolio/karya-uji-alur')[0] === 404 && $covers() === 0, 'karya dan sampulnya terhapus');

// Layanan: harga dan isi paket tampil; paket yang disembunyikan tidak kembali tampil karena isian salah.
$pack = ['category_id' => $one('SELECT MIN(id) FROM service_categories'), 'name' => 'Paket Uji Alur', 'short_desc' => 'Paket untuk pengujian.', 'price_type' => 'fixed',
    'price' => '1234000', 'delivery_days' => '5', 'sort_order' => '9', 'features' => "Fitur satu\r\nFitur dua", 'is_active' => '1'];
submit('owner', '/admin/services/create', '/admin/services/store', ['price' => '1.234.000'] + $pack, 'tanpa titik atau koma');
submit('owner', '/admin/services/create', '/admin/services/store', $pack, 'Layanan ditambahkan');
$html = http('tamu', '/services/paket-uji-alur')[2];
check(str_contains($html, '1.234.000') && str_contains($html, 'Fitur dua'), 'harga dan isi paket tampil di halaman publik');
$sid = (int) $one('SELECT id FROM services WHERE slug = "paket-uji-alur"');
unset($pack['is_active']);
$html = submit('owner', "/admin/services/$sid/edit", "/admin/services/$sid/update", ['price' => 'x'] + $pack, 'Harga harus angka bulat');
check(!preg_match('/name="is_active"[^>]*checked/', $html), 'pilihan "sembunyikan" tidak hilang saat isian lain salah');
submit('owner', "/admin/services/$sid/edit", "/admin/services/$sid/update", ['price' => '2000000'] + $pack, 'Perubahan layanan disimpan');
check(http('tamu', '/services/paket-uji-alur')[0] === 404 && (int) $one('SELECT price FROM services WHERE id = ?', [$sid]) === 2000000, 'paket tersembunyi dan harga baru tersimpan');

// Pengaturan: kontak yang salah ditolak tanpa menyimpan sebagian; rekening yang diganti tercatat.
$set = ['site_name' => 'BTMD', 'site_email' => 'halo@uji.test', 'site_phone' => '0812 1111 2222', 'site_whatsapp' => '0812-1111-2222', 'site_instagram' => 'https://instagram.com/uji', 'payment_info' => 'Bank Uji 123 a.n. BTMD'];
foreach ([['site_email' => ''], ['site_whatsapp' => ''], ['site_instagram' => 'javascript:alert(1)']] as $bad) {
    $html = submit('owner', '/admin/settings', '/admin/settings', $bad + ['site_name' => 'Nama Baru'] + $set, null);
    check(str_contains($html, 'Nama Baru') && !str_contains($html, 'berhasil disimpan'), 'pengaturan ditolak dan isian tidak hilang: ' . key($bad));
    check(!$one('SELECT COUNT(*) FROM settings WHERE value = "Nama Baru"'), 'tidak ada pengaturan yang tersimpan sebagian');
}
submit('owner', '/admin/settings', '/admin/settings', $set, 'Pengaturan berhasil disimpan');
$html = http('tamu', '/contact')[2];
check(str_contains($html, 'halo@uji.test') && str_contains($html, 'wa.me/6281211112222'), 'kontak baru tampil di situs');
check((int) $one('SELECT COUNT(*) FROM audit_logs WHERE action = "update_payment_info"') === 1, 'penggantian rekening tercatat');

// ── Halaman publik: satu <main>, dan tidak ada file dari server lain ──
foreach (['/', '/services', '/services/' . $one('SELECT slug FROM services WHERE is_active = 1 LIMIT 1'), '/portfolio', '/about', '/contact', '/terms', '/privacy', '/login', '/register', '/forgot-password', '/tidak-ada'] as $path) {
    $html = http('pengunjung', $path)[2];
    check(preg_match_all('/<main[ >]/', $html) === 1 && substr_count($html, '</main>') === 1, "$path punya satu <main>");
    check(!preg_match('#<(?:script|img|iframe)[^>]+src="(?:https?:)?//(?!127\.0\.0\.1)|<link[^>]+rel="(?:stylesheet|preload|preconnect)"[^>]+href="(?:https?:)?//(?!127\.0\.0\.1)#', $html), "$path tidak memuat file dari server lain");
}
check(http('tamu', '/fonts/bricolage-v10-latin.woff2')[0] === 200 && http('tamu', '/fonts/instrument-v4-latin.woff2')[0] === 200, 'file huruf tersedia');

// ── Data klien: salinan dan penghapusan sesuai /privacy ────
$data = "/admin/clients/$rina";
check(http('cs', $data)[0] === 403 && http('manager', "$data/export")[0] === 403, 'hanya admin dan owner yang membuka data klien');
check(http('owner', "/admin/clients/{$ids['designer']}")[0] === 404, 'akun staf tidak terbuka lewat halaman klien');
check(str_contains(http('owner', '/admin/clients?q=rina%40uji')[2], $data) && !str_contains(http('owner', '/admin/clients?q=%25')[2], $data), 'pencarian klien, tanda % dicari apa adanya');
submit('dewi', '/contact', '/contact', ['name' => 'Dewi Uji', 'email' => 'dewi@uji.test', 'subject' => 'Tanya', 'body' => 'Pesan milik klien lain.'], null);
$pdo->exec("UPDATE orders SET status = 'in_progress' WHERE id = {$review['baru']}");
submit('rina', "/dashboard/orders/{$review['baru']}", "/dashboard/orders/{$review['baru']}/files", ['file' => new CURLFile($png, 'image/png', 'Rina Uji.png')], 'terkirim ke tim kami');
submit('rina', '/dashboard/profile', '/dashboard/profile', ['name' => 'Rina Uji', 'phone' => '0812', 'avatar' => new CURLFile($png, 'image/png', 'foto.png')], 'berhasil diperbarui');
$avatar = "$tmp/public/uploads/" . $one('SELECT avatar FROM users WHERE id = ?', [$rina]);
check(is_file($avatar), 'foto klien tersimpan');

$json = json_decode(http('owner', "$data/export")[2], true);
check($json['profile']['email'] === 'rina@uji.test' && count($json['orders']) === (int) $one('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$rina]), 'salinan memuat profil dan semua pesanan');
check(count($json['messages']) === 1 && count($json['reviews']) === 1 && str_contains(json_encode($json['orders']), 'Sudah bagus, terima kasih.'), 'salinan memuat pesan, ulasan, dan komentar');
check(!str_contains(json_encode($json), 'dewi@uji.test') && !str_contains(json_encode($json), '$2y$'), 'salinan tidak memuat klien lain atau password');

[, , $html] = http('owner', $data);
check(str_contains($html, 'pesanan berjalan') && !str_contains($html, "$data/erase"), 'formulir hapus tidak ada selama pesanan berjalan');
preg_match('/name="csrf_token" value="([^"]+)"/', http('owner', '/admin/users/create')[2], $m);
http('owner', "$data/erase", ['csrf_token' => $m[1], 'confirm_email' => 'rina@uji.test']);
check($one('SELECT email FROM users WHERE id = ?', [$rina]) === 'rina@uji.test' && is_file($avatar), 'permintaan langsung juga ditolak selama pesanan berjalan');
$pdo->exec("UPDATE orders SET status = 'completed' WHERE user_id = $rina AND status <> 'cancelled'");
submit('owner', $data, "$data/erase", ['confirm_email' => 'dewi@uji.test'], 'Tidak ada data yang dihapus');
$paid = $one('SELECT CONCAT(amount, status, invoice_number, proof_path) FROM payments WHERE id = ?', [$payment]);
submit('owner', $data, "$data/erase", ['confirm_email' => 'Rina@uji.test '], 'Data klien dihapus');

// Sisir semua kolom teks, supaya tabel baru yang lupa dibersihkan ikut ketahuan.
$columns = $pdo->query('SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND data_type IN ("varchar", "text", "longtext", "mediumtext")')->fetchAll(PDO::FETCH_NUM);
$found = array_filter($columns, fn($c) => (int) $one("SELECT COUNT(*) FROM `$c[0]` WHERE `$c[1]` LIKE '%rina@uji%' OR `$c[1]` LIKE '%Rina Uji%' OR `$c[1]` LIKE '%Logo kedai%'") > 0);
check(count($columns) > 40 && $found === [], 'tidak ada sisa data klien di: ' . json_encode(array_values($found)));
check((int) $one('SELECT COUNT(*) FROM audit_logs WHERE user_id = ? AND (ip_address IS NOT NULL OR user_agent IS NOT NULL)', [$rina]) === 0, 'IP dan browser klien hilang dari audit log');
clearstatcache(); // filenya dihapus oleh proses server, bukan proses ini
check(!is_file($avatar), 'foto terhapus dari disk');
check(glob("$tmp/storage/deliverables/*") === [], 'file pesanan terhapus dari disk');
check($one('SELECT CONCAT(amount, status, invoice_number, proof_path) FROM payments WHERE id = ?', [$payment]) === $paid && http('finance', "/finance/payments/$payment/proof")[0] === 200, 'pembayaran lunas dan buktinya tetap ada');
check(http('finance', "/finance/invoice/$payment")[0] === 200 && http('owner', "/admin/orders/$order/edit")[0] === 200, 'invoice dan pesanan lama tetap bisa dibuka');
check(http('rina', '/dashboard')[0] === 302 && http('owner', $data)[0] === 404, 'klien keluar dan tidak lagi terdaftar');
submit('rina', '/login', '/login', ['email' => 'rina@uji.test', 'password' => PASSWORD . '2'], 'Email atau password salah');
check((int) $one('SELECT COUNT(*) FROM messages WHERE email = "dewi@uji.test"') === 1 && (int) $one('SELECT is_active FROM users WHERE email = "dewi@uji.test"') === 1, 'klien lain tidak tersentuh');

// Pesan dari orang tanpa akun dihapus dari Pesan Masuk, beserta notifikasi yang memuat namanya.
submit('tamu', '/contact', '/contact', ['name' => 'Tono Tamu', 'email' => 'tono@uji.test', 'subject' => 'Tanya', 'body' => 'Mohon hapus data saya.'], null);
$tono = (int) $one('SELECT id FROM messages WHERE email = "tono@uji.test"');
$traces = fn() => (int) $one('SELECT COUNT(*) FROM notifications WHERE message LIKE "Tono Tamu%"');
check($tono > 0 && $traces() > 0, 'pesan tamu tersimpan dan dikabarkan');
http('cs', "/admin/messages/$tono/delete", ['csrf_token' => 'palsu']);
http('designer', "/admin/messages/$tono/delete", []);
check((int) $one('SELECT COUNT(*) FROM messages WHERE id = ?', [$tono]) === 1, 'hapus pesan butuh token dan hak akses');
$others = (int) $one('SELECT COUNT(*) FROM messages');
submit('cs', "/admin/messages/$tono", "/admin/messages/$tono/delete", [], 'Pesan dihapus');
check((int) $one('SELECT COUNT(*) FROM messages') === $others - 1 && $traces() === 0, 'hanya pesan itu dan notifikasinya yang terhapus');
check(http('cs', "/admin/messages/$tono")[0] === 404, 'pesan yang dihapus tidak bisa dibuka');

// ── Staf mengganti password sendiri ──
login('designer-hp', 'designer@uji.test', '/designer/dashboard');
$new = ['password' => PASSWORD . '9', 'password_confirm' => PASSWORD . '9'];
submit('designer', '/account/password', '/account/password', ['current_password' => 'salah'] + $new, 'Password saat ini salah');
submit('designer', '/account/password', '/account/password', ['current_password' => PASSWORD, 'password_confirm' => 'beda'] + $new, 'Konfirmasi password tidak cocok');
check(http('designer-hp', '/designer/dashboard')[0] === 200, 'percobaan gagal tidak mengubah password');
submit('designer', '/account/password', '/account/password', ['current_password' => PASSWORD] + $new, 'Password diganti');
check(http('designer', '/designer/dashboard')[0] === 200 && http('designer-hp', '/designer/dashboard')[0] === 302, 'hanya perangkat lain yang keluar');
foreach (['owner', 'manager', 'finance', 'cs'] as $who) {
    check(str_contains(http($who, '/account/password')[2], 'aria-current="page"'), "$who membuka Ganti Password dari menu");
}
check(http('dewi', '/account/password')[0] === 403 || http('dewi', '/account/password')[0] === 302, 'halaman itu khusus staf');

// ── Daftar pesanan dan tagihan: cari, saring, dan batas 200 ──
$target = $pdo->query('SELECT o.order_code, o.status, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.status = "completed" ORDER BY o.id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
foreach (['owner' => '/admin/orders', 'manager' => '/manager/orders', 'finance' => '/finance/payments'] as $who => $path) {
    $list = fn(string $q) => substr(strstr(http($who, "$path?$q")[2], '<main'), 0);
    check(str_contains($list('q=' . $target['order_code']), ">{$target['order_code']}</b>"), "$who menemukan pesanan lewat kodenya");
    check(!str_contains($list('q=%25'), '</tbody>') && http($who, "$path?q[]=x&status[]=x")[0] === 200, "$who: tanda % dicari apa adanya, isian aneh tidak merusak halaman");
}
check(!str_contains(http('owner', '/admin/orders?status=cancelled')[2], ">{$target['order_code']}</b>"), 'filter status menyaring pesanan');
$pdo->exec("INSERT INTO orders (order_code, user_id, service_id, status, subtotal, total, created_at) SELECT CONCAT('UJI-', seq), {$ids['client2']}, $service, 'pending', 1000, 1000, '2020-01-01' + INTERVAL seq DAY FROM seq_1_to_210");
$pdo->exec("INSERT INTO payments (order_id, amount, status, created_at) SELECT id, total, 'pending', created_at FROM orders WHERE order_code LIKE 'UJI-%'");
$html = http('owner', '/admin/orders')[2];
check(str_contains($html, '200 terbaru') && !str_contains($html, '>UJI-1</b>'), 'daftar panjang dibatasi 200 terbaru');
check(str_contains(http('owner', '/admin/orders?q=UJI-1')[2], '>UJI-1</b>') && str_contains(http('manager', '/manager/orders?q=UJI-1')[2], '>UJI-1</b>'), 'pesanan lama tetap ditemukan lewat pencarian');
$html = http('finance', '/finance/payments')[2];
check(str_contains($html, '<h3>UJI-1</h3>') && !str_contains($html, '<b>UJI-1</b>'), 'tagihan lama yang belum dibayar tetap ada di antrean finance');
$pdo->exec("DELETE FROM orders WHERE order_code LIKE 'UJI-%'");

// ── File melebihi post_max_size: pesan yang jelas, bukan "sesi kedaluwarsa" ──
$big = "$tmp/besar.png";
file_put_contents($big, str_repeat('x', 150000));
login('klien2', 'client2@uji.test', '/dashboard');
$html = submit('klien2', '/dashboard/profile', '/dashboard/profile', ['name' => 'Uji client2', 'avatar' => new CURLFile($big, 'image/png', 'besar.png')], null);
check(str_contains($html, 'File terlalu besar') && !str_contains($html, 'kedaluwarsa'), 'file terlalu besar dijelaskan');

// ── Email gagal terkirim: staf diberi tahu, pendaftar tidak disuruh menunggu email ──
start_server('0', ['SMTP_HOST' => '127.0.0.1', 'SMTP_PORT' => '1']);
$failed = fn(int $user, string $type) => (int) $one('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = "Email gagal terkirim" AND related_entity_type = ?', [$user, $type]);
$boss = (int) $one('SELECT id FROM users WHERE role = "owner"');
check($failed($boss, 'order') === 0, 'belum ada laporan email gagal selama email jalan');
submit('cs', '/admin/orders/create', '/admin/orders/store', ['client_name' => 'Uji client2', 'client_email' => 'client2@uji.test'] + $form, 'dibuat. Tagihan menunggu');
check($failed($ids['cs'], 'order') === 1 && $failed($boss, 'order') === 1, 'CS dan owner tahu email tagihan gagal terkirim');
submit('wulan', '/register', '/register', ['name' => 'Wulan Uji', 'email' => 'wulan@uji.test', 'password' => PASSWORD, 'password_confirm' => PASSWORD], 'email verifikasinya gagal terkirim');
check($failed($boss, 'client') === 1 && $failed($ids['cs'], 'client') === 0, 'owner tahu email verifikasi gagal terkirim');
$wulan = (int) $one('SELECT id FROM users WHERE email = "wulan@uji.test"');
check(str_contains(http('owner', '/admin/clients')[2], "/admin/clients/$wulan"), 'laporan itu membuka data klien yang ada');
submit('wulan', '/forgot-password', '/forgot-password', ['email' => 'wulan@uji.test'], 'Jika email terdaftar');
check($failed($boss, 'client') === 2, 'email reset yang gagal juga dilaporkan');
submit('owner', "/admin/clients/$wulan", "/admin/clients/$wulan/erase", ['confirm_email' => 'wulan@uji.test'], 'Data klien dihapus');
check((int) $one('SELECT COUNT(*) FROM notifications WHERE message LIKE "%Wulan Uji%"') === 0, 'laporan email gagal ikut terhapus bersama data klien');

// ── Masa login: mundur saat dipakai, tidak oleh polling lonceng ──
http('designer', '/designer/dashboard');
check((bool) preg_match('/ca_session=[^;]+;.*Max-Age=7200/i', $cookies), 'membuka halaman memperpanjang masa login');
check(http('designer', '/notifications/unread')[0] === 200 && $cookies === '', 'polling lonceng tidak memperpanjang masa login');
$age = function (int $seconds) use ($tmp, $ids): int { // mundurkan aktivitas terakhir milik designer
    $n = 0;
    foreach (glob("$tmp/sessions/sess_*") as $f) {
        $s = file_get_contents($f);
        if (preg_match('/user_id\|(i:|s:\d+:")' . $ids['designer'] . '\b/', $s)) {
            file_put_contents($f, preg_replace_callback('/last_active\|i:(\d+)/', fn($m) => 'last_active|i:' . ($m[1] - $seconds), $s, -1, $n));
        }
    }
    return $n;
};
check($age(7000) === 1 && http('designer', '/designer/dashboard')[0] === 200, 'belum 2 jam diam: tetap masuk');
check($age(7000) === 1 && http('designer', '/designer/dashboard')[0] === 200, 'hitungan 2 jam dimulai lagi setelah ada aktivitas');
check($age(7300) === 1 && http('designer', '/notifications/unread')[0] === 302, 'lebih dari 2 jam diam: sesi berakhir');
check(http('designer', '/designer/dashboard')[0] === 302 && str_contains(http('designer', '/login')[2], 'lama tidak aktif'), 'halaman login menjelaskan sebabnya');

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

// HP hilang: owner mereset 2FA. Password lama ikut mati, jadi pencuri password tidak bisa memasang 2FA-nya sendiri.
$html = submit('owner-2fa', '/login', '/login', ['email' => 'owner@uji.test', 'password' => PASSWORD], null);
$html = http('owner-2fa', '/admin/2fa/setup')[2];
preg_match('/class="secret">([A-Z2-7]+)</', $html, $m);
submit('owner-2fa', '/admin/2fa/setup', '/admin/2fa/setup', ['code' => Totp::code($m[1], intdiv(time(), 30))], null);
$d2 = $ids['designer2'];
check(!str_contains(http('owner-2fa', '/admin/users/' . $one('SELECT id FROM users WHERE role = "owner"') . '/edit')[2], '/reset-2fa'), 'owner tidak bisa mereset 2FA sendiri dari panel');
$html = submit('owner-2fa', "/admin/users/$d2/edit", "/admin/users/$d2/reset-2fa", [], 'Link atur password untuk');
preg_match('/reset-password\?token=([a-f0-9]+)/', $html, $m);
check(http('kode-b', '/designer/dashboard')[0] === 302, 'sesi lama keluar setelah 2FA direset');
submit('kode-d', '/login', '/login', $ask, 'Email atau password salah');
submit('kode-d', "/reset-password?token=$m[1]", '/reset-password', ['token' => $m[1], 'password' => PASSWORD, 'password_confirm' => PASSWORD], 'Password berhasil diubah');
login('kode-d', 'designer2@uji.test', '/designer/dashboard');
$cli = fn(string $arg) => run_cli([PHP_BINARY, "$tmp/bin/owner.php", 'owner@uji.test', 'Uji Owner', ...($arg ? [$arg] : [])]);
$cli('');
check((int) $one('SELECT twofa_enabled FROM users WHERE role = "owner"') === 1, 'owner.php biasa tidak menyentuh 2FA');
$cli('--reset-2fa');
check((int) $one('SELECT twofa_enabled FROM users WHERE role = "owner"') === 0, 'owner.php --reset-2fa mematikan 2FA lama');

$pdo->exec('DELETE FROM rate_limits'); // semua login uji berasal dari satu IP
// Lima kali salah mengunci akun, juga untuk password yang benar.
for ($i = 0; $i < 5; $i++) {
    submit('penebak', '/login', '/login', ['email' => 'client2@uji.test', 'password' => 'salah'], 'Email atau password salah');
}
submit('penebak', '/login', '/login', ['email' => 'client2@uji.test', 'password' => PASSWORD], 'Akun dikunci sementara');

$log = preg_replace('/PHP Warning:\s+(PHP Request Startup: )?POST Content-Length[^\n]*/', '', file_get_contents("$tmp/server.log")); // dari uji file terlalu besar
check(!preg_match('/PHP (Warning|Notice|Deprecated|Fatal)[^\n]*/', $log, $m), 'log server bersih: ' . ($m[0] ?? ''));

echo "OK: $checks cek alur lolos\n";
