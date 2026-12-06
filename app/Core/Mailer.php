<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    /** Uses PHP mail(), which works on cPanel. Replace the body with an SMTP client for other hosts. */
    public static function send(string $to, string $subject, string $body): bool
    {
        $headers = 'From: ' . config('app.mail.from') . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";
        $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        if (!$ok) {
            app_log('error', 'Mail delivery failed', ['subject' => $subject]);
        }
        return $ok;
    }
}
