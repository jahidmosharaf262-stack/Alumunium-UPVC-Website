<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Config;

/** Sends plain-text email through SMTP when it is set up, otherwise through the server's own mail(). */
final class Mailer
{
    /** False when no email can leave this website: no SMTP, and only a test computer or a server without mail(). */
    public static function ready(): bool
    {
        return Settings::get('smtp_host') !== '' || (!self::local() && function_exists('mail'));
    }

    private static function local(): bool
    {
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    }

    public static function send(string $to, string $subject, string $body, ?string &$error = null): bool
    {
        $error = null;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'The address to send to is not correct.';
            return false;
        }
        $host = Settings::get('smtp_host');
        $site = (string) parse_url(Settings::get('site_url'), PHP_URL_HOST);
        $from = Settings::get('mail_from') ?: (filter_var(Settings::get('smtp_user'), FILTER_VALIDATE_EMAIL) ? Settings::get('smtp_user') : 'noreply@' . $site);
        $name = '=?UTF-8?B?' . base64_encode(self::line(Settings::get('business_name'))) . '?=';
        $subj = '=?UTF-8?B?' . base64_encode(self::line($subject)) . '?=';
        $head = ["From: $name <$from>", 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $site . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64'];
        $data = chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body))));
        try {
            if ($host !== '') {
                self::smtp($host, $from, $to, implode("\r\n", ["To: <$to>", "Subject: $subj", ...$head]) . "\r\n\r\n" . $data);
                return true;
            }
            if (self::local()) {
                $error = 'This is a local test computer, so email is not sent. It works after you go live, or when SMTP is filled in.';
                return false;
            }
            if (@mail($to, $subj, $data, implode("\r\n", $head), '-f' . $from)) {
                return true;
            }
            $error = 'The server did not accept the email. Please fill in the SMTP settings.';
        } catch (\Throwable $e) {
            $error = $e instanceof UserError ? $e->getMessage() : 'The email server could not be reached. Please check the SMTP settings.';
        }
        error_log('Email not sent: ' . $error);
        return false;
    }

    private static function line(string $s): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $s));
    }

    private static function smtp(string $host, string $from, string $to, string $message): void
    {
        $sec = Settings::get('smtp_security');
        $port = (int) Settings::get('smtp_port') ?: 465;
        $fp = @stream_socket_client(($sec === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $no, $msg, 8);
        if (!$fp) {
            throw new UserError('Could not connect to the email server. Please check the SMTP host, port and security.');
        }
        stream_set_timeout($fp, 8);
        $say = static function (?string $cmd, array $ok, string $problem) use ($fp): string {
            if ($cmd !== null) {
                fwrite($fp, $cmd . "\r\n");
            }
            $all = '';
            do {
                $l = (string) fgets($fp, 1024);
                $all .= $l;
            } while (isset($l[3]) && $l[3] === '-');
            if (!in_array((int) substr($all, 0, 3), $ok, true)) {
                throw new UserError($problem);
            }
            return $all;
        };
        try {
            $me = parse_url(Settings::get('site_url'), PHP_URL_HOST) ?: 'localhost';
            $say(null, [220], 'The email server did not answer as expected.');
            $say("EHLO $me", [250], 'The email server did not accept the connection.');
            if ($sec === 'tls') {
                $say('STARTTLS', [220], 'The email server does not support TLS on this port.');
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new UserError('A secure connection to the email server could not be made.');
                }
                $say("EHLO $me", [250], 'The email server did not accept the connection.');
            }
            if (Settings::get('smtp_user') !== '') {
                $bad = 'The email server did not accept the username or password.';
                $say('AUTH LOGIN', [334], $bad);
                $say(base64_encode(Settings::get('smtp_user')), [334], $bad);
                $say(base64_encode(Config::decrypt(Settings::get('smtp_pass'))), [235], $bad);
            }
            $say("MAIL FROM:<$from>", [250], 'The email server did not accept the "from" address.');
            $say("RCPT TO:<$to>", [250, 251], 'The email server did not accept the address to send to.');
            $say('DATA', [354], 'The email server did not accept the message.');
            $say(preg_replace('/^\./m', '..', $message) . "\r\n.", [250], 'The email server did not accept the message.');
            fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }
}
