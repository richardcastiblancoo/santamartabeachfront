<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use PHPMailer\PHPMailer\PHPMailer;

require_once APP_ROOT . '/vendor/phpmailer/src/Exception.php';
require_once APP_ROOT . '/vendor/phpmailer/src/PHPMailer.php';
require_once APP_ROOT . '/vendor/phpmailer/src/SMTP.php';

/**
 * Envío de correo por SMTP. La configuración sale del .env (SMTP_*, MAIL_*);
 * nunca hay contraseñas escritas en el código.
 */
final class Mailer
{
    public static function configured(): bool
    {
        return Env::get('SMTP_HOST') !== null && Env::get('SMTP_USER') !== null && Env::get('SMTP_PASS') !== null;
    }

    public static function create(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) Env::get('SMTP_HOST', '');
        $mail->SMTPAuth = true;
        $mail->Username = (string) Env::get('SMTP_USER', '');
        $mail->Password = (string) Env::get('SMTP_PASS', '');
        $port = (int) Env::get('SMTP_PORT', '465');
        $mail->Port = $port;
        $mail->SMTPSecure = $port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 15;
        $mail->setFrom(self::fromAddress(), (string) Env::get('MAIL_FROM_NAME', 'Santamartabeachfront'));
        $mail->isHTML(true);
        return $mail;
    }

    public static function fromAddress(): string
    {
        return (string) Env::get('MAIL_FROM_ADDRESS', (string) Env::get('SMTP_USER', ''));
    }

    /**
     * Envía un correo sencillo. Devuelve false (y lo registra en el log) si falla.
     * $html ya debe venir escapado; $text es la versión de texto plano.
     */
    public static function send(string $to, string $subject, string $html, string $text = ''): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !self::configured()) {
            error_log('[mail] no enviado a ' . $to . ': ' . (self::configured() ? 'correo inválido' : 'SMTP sin configurar'));
            return false;
        }
        try {
            $mail = self::create();
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text !== '' ? $text : trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $html)));
            return $mail->send();
        } catch (\Throwable $e) {
            error_log('[mail] error enviando a ' . $to . ': ' . $e->getMessage());
            return false;
        }
    }

    /** URL absoluta del sitio (APP_URL del .env; nunca la cabecera Host, que la controla el cliente). */
    public static function url(string $path): string
    {
        return rtrim((string) Env::get('APP_URL', 'http://localhost'), '/') . '/' . ltrim($path, '/');
    }
}
