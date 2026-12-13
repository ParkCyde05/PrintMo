<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Plain-text email for the notifications (Module 3, "email notifications").
 * config mail.mode: 'off' (default), 'file' (each email is an .eml file in
 * storage/mail, for demos without an email account) or 'mail' (PHP mail(),
 * as the server's PHP is set up to send).
 */
final class MailService
{
    public static function enabled(): bool
    {
        return in_array(Config::get('mail.mode', 'off'), ['file', 'mail'], true);
    }

    /** True if the email was written or handed to the server. Never throws: a failed email must not break the page. */
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string) Config::get('mail.from', 'PrintMo <no-reply@printmo.test>');
        try {
            if (Config::get('mail.mode') === 'file') {
                $dir = BASE_PATH . '/storage/mail';
                if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
                    return false;
                }
                $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
                return file_put_contents($file, self::message($to, $from, $subject, $body, date(DATE_RFC2822))) !== false;
            }
            if (Config::get('mail.mode') === 'mail') {
                return mail($to, self::subject($subject), str_replace("\n", "\r\n", $body), [
                    'From' => self::header($from), 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8',
                ]);
            }
        } catch (\Throwable $e) {
            error_log('Email to ' . $to . ' failed: ' . $e->getMessage());
        }
        return false;
    }

    /** The whole email as an .eml file holds it. Line breaks are removed from header values, so none can add a header. */
    public static function message(string $to, string $from, string $subject, string $body, string $date): string
    {
        return 'To: ' . self::header($to) . "\r\n"
            . 'From: ' . self::header($from) . "\r\n"
            . 'Subject: ' . self::subject($subject) . "\r\n"
            . 'Date: ' . self::header($date) . "\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
            . str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body));
    }

    private static function subject(string $subject): string
    {
        return mb_encode_mimeheader(self::header($subject), 'UTF-8', 'B');
    }

    private static function header(string $value): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $value));
    }
}
