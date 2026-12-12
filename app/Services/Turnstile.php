<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Http;

/** Verificación en el servidor del captcha Cloudflare Turnstile. */
final class Turnstile
{
    public static function enabled(): bool
    {
        return Env::get('TURNSTILE_SECRET_KEY') !== null;
    }

    public static function siteKey(): string
    {
        return (string) Env::get('TURNSTILE_SITE_KEY', '');
    }

    /** true si el captcha es válido o si no hay clave secreta configurada. */
    public static function verify(?string $token): bool
    {
        if (!self::enabled()) {
            return true;
        }
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query([
                    'secret' => Env::get('TURNSTILE_SECRET_KEY'),
                    'response' => $token,
                    'remoteip' => Http::clientIp(),
                ]),
                'timeout' => 8,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $resp = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
        $data = is_string($resp) ? json_decode($resp, true) : null;
        return is_array($data) && ($data['success'] ?? false) === true;
    }
}
