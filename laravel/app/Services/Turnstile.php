<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Verificación en el servidor del captcha Cloudflare Turnstile. */
class Turnstile
{
    public static function enabled(): bool
    {
        return (string) config('services.turnstile.secret_key') !== '';
    }

    public static function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    /** true si el captcha es válido o si no hay clave secreta configurada. */
    public static function verify(mixed $token, string $ip): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }
        try {
            $r = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (\Throwable) {
            return false;
        }

        return ($r->json('success') ?? false) === true;
    }
}
