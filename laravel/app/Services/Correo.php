<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Envío de correos sencillos por SMTP (configuración en .env: MAIL_*). */
class Correo
{
    public static function configurado(): bool
    {
        return config('mail.default') !== 'smtp'
            || (config('mail.mailers.smtp.host') && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password'));
    }

    /**
     * Envía un correo HTML. Devuelve false (y lo registra en el log) si falla.
     * $html ya debe venir escapado.
     */
    public static function enviar(string $para, string $asunto, string $html, string $texto = ''): bool
    {
        if (! filter_var($para, FILTER_VALIDATE_EMAIL) || ! self::configurado()) {
            Log::warning('[mail] no enviado a '.$para.': '.(self::configurado() ? 'correo inválido' : 'SMTP sin configurar'));

            return false;
        }
        $texto = $texto !== '' ? $texto : trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $html)));
        try {
            Mail::send([], [], function ($m) use ($para, $asunto, $html, $texto) {
                $m->to($para)->subject($asunto)->html($html)->text($texto);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('[mail] error enviando a '.$para.': '.$e->getMessage());

            return false;
        }
    }

    /** URL absoluta del sitio (APP_URL; nunca la cabecera Host, que la controla el cliente). */
    public static function url(string $ruta): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($ruta, '/');
    }
}
