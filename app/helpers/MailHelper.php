<?php
// ============================================================
//  app/helpers/MailHelper.php
//  Pengiriman email transaksional (verifikasi akun, reset password)
//
//  Default: PHP native mail() — tidak butuh dependency tambahan,
//  cocok untuk arsitektur no-framework proyek ini. Kalau nanti
//  butuh deliverability lebih baik (SMTP asli, DKIM, dsb), ganti
//  isi method send() di bawah untuk pakai PHPMailer/SMTP tanpa
//  mengubah pemanggil di AuthController.
// ============================================================

class MailHelper
{
    /**
     * Kirim email verifikasi akun setelah registrasi.
     */
    public static function sendVerification(string $toEmail, string $toName, string $token): bool
    {
        $link = APP_URL . '/verify-email?token=' . urlencode($token);

        $subject = 'Verifikasi Akun — ' . APP_NAME;
        $body = self::layout(
            'Verifikasi Email Anda',
            "Halo " . e($toName) . ",<br><br>" .
            "Terima kasih sudah mendaftar di " . e(APP_NAME) . ". Klik tombol di bawah untuk memverifikasi email Anda:",
            $link,
            'Verifikasi Email',
            'Link ini hanya bisa dipakai sekali. Jika Anda tidak merasa mendaftar, jangan klik tombolnya dan abaikan email ini.'
        );

        return self::send($toEmail, $toName, $subject, $body);
    }

    /**
     * Kirim email link reset password.
     */
    public static function sendReset(string $toEmail, string $toName, string $token): bool
    {
        $link = APP_URL . '/reset-password?token=' . urlencode($token);

        $subject = 'Reset Password — ' . APP_NAME;
        $body = self::layout(
            'Reset Password',
            "Halo " . e($toName) . ",<br><br>" .
            "Kami menerima permintaan untuk mereset password akun Anda. Klik tombol di bawah untuk membuat password baru:",
            $link,
            'Reset Password',
            'Link ini berlaku selama 1 jam. Jika Anda tidak meminta reset password, abaikan email ini — password Anda tetap aman.'
        );

        return self::send($toEmail, $toName, $subject, $body);
    }

    /**
     * Salinan notifikasi in-app untuk klien (status pesanan, hasil siap, komentar, pembayaran).
     */
    public static function sendNotification(string $toEmail, string $toName, string $title, string $message, string $link): bool
    {
        $body = self::layout(
            e($title),
            'Halo ' . e($toName) . ',<br><br>' . nl2br(e($message)),
            e($link),
            'Lihat di dashboard',
            'Email ini dikirim otomatis karena ada pembaruan pada akun Anda di ' . e(APP_NAME) . '.'
        );
        return self::send($toEmail, $toName, $title . ' — ' . APP_NAME, $body);
    }

    /**
     * Kirim email HTML: lewat SMTP bila SMTP_HOST diisi, selain itu mail() bawaan PHP.
     */
    private static function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        // Alamat dari DB/form masuk ke header & perintah SMTP — tolak yang tidak valid (mencegah injeksi CRLF).
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $fromEmail = MAIL_FROM;

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'From: ' . self::encodeHeader(MAIL_FROM_NAME) . " <{$fromEmail}>",
            "Reply-To: {$fromEmail}",
        ];
        $encodedSubject = self::encodeHeader($subject);
        $encodedBody    = chunk_split(base64_encode($htmlBody)); // base64: aman dari batas panjang baris & titik di awal baris SMTP

        // Di local development, log ke file supaya isi email bisa dicek tanpa mail server.
        if (APP_DEBUG) {
            self::logToFile($toEmail, $subject, $htmlBody);
        }

        if (SMTP_HOST !== '') {
            $message = implode("\r\n", array_merge([
                'Date: ' . date('r'),
                'To: ' . self::encodeHeader($toName) . " <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost') . '>',
            ], $headers)) . "\r\n\r\n" . $encodedBody;
            return self::smtpSend($fromEmail, $toEmail, $message);
        }

        $sent = @mail($toEmail, $encodedSubject, $encodedBody, implode("\r\n", $headers));
        return $sent || APP_DEBUG; // development tanpa mail server: salinan di storage/mail-log sudah cukup
    }

    /**
     * Klien SMTP minimal: SSL langsung (465) atau STARTTLS (587), AUTH LOGIN, satu penerima.
     */
    private static function smtpSend(string $from, string $to, string $message): bool
    {
        $secure = strtolower(SMTP_SECURE);
        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT;
        $fp = @stream_socket_client($remote, $errno, $errstr, 10);
        if (!$fp) {
            error_log("[MailHelper] SMTP tidak terhubung ke {$remote}: {$errstr}");
            return false;
        }
        stream_set_timeout($fp, 15);
        $host = parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost';

        // Satu langkah = kirim perintah (null = baca sapaan awal), cek kode balasan. $label saja yang
        // masuk log, supaya username/password (base64) tidak pernah tercatat.
        $step = static function (string $label, ?string $cmd, array $expect) use ($fp): bool {
            if ($cmd !== null) {
                fwrite($fp, $cmd . "\r\n");
            }
            $reply = '';
            while (($line = fgets($fp, 515)) !== false) {
                $reply .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') { // baris terakhir balasan multi-baris: "250 ..." bukan "250-..."
                    break;
                }
            }
            if (!in_array((int) substr($reply, 0, 3), $expect, true)) {
                error_log("[MailHelper] SMTP gagal pada {$label}: " . trim($reply));
                return false;
            }
            return true;
        };

        $ok = $step('sapaan', null, [220]) && $step('EHLO', "EHLO {$host}", [250]);
        if ($ok && $secure === 'tls') {
            $ok = $step('STARTTLS', 'STARTTLS', [220])
                && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
                && $step('EHLO', "EHLO {$host}", [250]);
        }
        if ($ok && SMTP_USER !== '') {
            $ok = $step('AUTH', 'AUTH LOGIN', [334])
                && $step('AUTH user', base64_encode(SMTP_USER), [334])
                && $step('AUTH password', base64_encode(SMTP_PASS), [235]);
        }
        $ok = $ok
            && $step('MAIL FROM', "MAIL FROM:<{$from}>", [250])
            && $step('RCPT TO', "RCPT TO:<{$to}>", [250, 251])
            && $step('DATA', 'DATA', [354])
            && $step('isi pesan', $message . "\r\n.", [250]);

        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return $ok;
    }

    private static function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }

    /**
     * Simpan salinan email ke storage/mail-log saat mode development,
     * supaya bisa dicek isinya tanpa perlu mail server aktif.
     */
    private static function logToFile(string $to, string $subject, string $body): void
    {
        $dir = ROOT_PATH . '/storage/mail-log';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = $dir . '/' . date('Y-m-d_His') . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $to) . '.html';
        @file_put_contents($file, "Subject: {$subject}\nTo: {$to}\n\n{$body}");
    }

    /**
     * Template HTML email sederhana, konsisten dengan warna brand di halaman auth.
     */
    private static function layout(string $heading, string $intro, string $ctaUrl, string $ctaLabel, string $footnote): string
    {
        $siteName = e(APP_NAME);
        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#FBFBF8;font-family:Arial,Helvetica,sans-serif;">
  <div style="max-width:480px;margin:0 auto;padding:32px 16px;">
    <div style="text-align:center;font-weight:800;font-size:20px;letter-spacing:-0.02em;margin-bottom:24px;">
      {$siteName}
    </div>
    <div style="background:#FFFFFF;border:1px solid #DFE3DE;border-radius:10px;padding:32px;">
      <h1 style="font-size:18px;margin:0 0 16px;">{$heading}</h1>
      <p style="font-size:14px;color:#0C3B2B;line-height:1.6;margin:0 0 24px;">{$intro}</p>
      <div style="text-align:center;margin:0 0 24px;">
        <a href="{$ctaUrl}" style="display:inline-block;background:#0C3B2B;color:#FFFFFF;text-decoration:none;padding:12px 28px;border-radius:6px;font-weight:700;font-size:14px;">{$ctaLabel}</a>
      </div>
      <p style="font-size:12.5px;color:#50605A;line-height:1.6;margin:0;">{$footnote}</p>
      <p style="font-size:12px;color:#50605A;word-break:break-all;margin:16px 0 0;">
        Atau salin link ini: {$ctaUrl}
      </p>
    </div>
  </div>
</body>
</html>
HTML;
    }
}
