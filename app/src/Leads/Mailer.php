<?php
declare(strict_types=1);

namespace App\Leads;

use App\Config;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoi d'e-mails. Les identifiants SMTP restent côté serveur (.env) et ne sont jamais
 * exposés au navigateur. Transports : smtp | mail | log.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $text, ?string $html = null, ?array $replyTo = null): void
    {
        $transport = Config::get('MAIL_TRANSPORT', 'log');
        if ($transport === 'log') {
            log_line('mail', 'À: ' . $to . ' | ' . $subject . "\n" . $text . "\n" . str_repeat('─', 60));
            return;
        }
        $m = new PHPMailer(true);
        $m->CharSet = PHPMailer::CHARSET_UTF8;
        $m->Encoding = PHPMailer::ENCODING_QUOTED_PRINTABLE;
        if ($transport === 'smtp') {
            $m->isSMTP();
            $m->Host = (string) Config::get('SMTP_HOST');
            $m->Port = (int) Config::get('SMTP_PORT', '587');
            $secure = Config::get('SMTP_SECURE', 'tls');
            $m->SMTPSecure = $secure === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            if (Config::get('SMTP_USER')) {
                $m->SMTPAuth = true;
                $m->Username = (string) Config::get('SMTP_USER');
                $m->Password = (string) Config::get('SMTP_PASSWORD');
            }
            $m->Timeout = 15;
        } else {
            $m->isMail();
        }
        $m->setFrom((string) Config::get('MAIL_FROM', 'site@c-claire.fr'), (string) Config::get('MAIL_FROM_NAME', 'Site de Claire KREMER'));
        $m->addAddress($to);
        if ($replyTo) {
            $m->addReplyTo($replyTo[0], $replyTo[1] ?? '');
        }
        $m->Subject = $subject;
        if ($html) {
            $m->isHTML(true);
            $m->Body = $html;
            $m->AltBody = $text;
        } else {
            $m->Body = $text;
        }
        $m->send();
    }
}
