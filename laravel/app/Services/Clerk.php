<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Clerk: inicio de sesión con Google y Apple. */
class Clerk
{
    public static function publishableKey(): string
    {
        return trim((string) config('services.clerk.publishable_key'));
    }

    public static function secretKey(): string
    {
        return trim((string) config('services.clerk.secret_key'));
    }

    /** Dominio de la "Frontend API" de Clerk, que va codificado dentro de la clave pública. */
    public static function frontendApi(): string
    {
        if (! preg_match('/^pk_(test|live)_([A-Za-z0-9+\/=_-]+)$/', self::publishableKey(), $m)) {
            return '';
        }
        $dominio = rtrim((string) base64_decode(strtr($m[2], '-_', '+/'), true), '$');

        return preg_match('/^[a-z0-9.-]+$/i', $dominio) ? $dominio : '';
    }

    public static function configurado(): bool
    {
        return self::frontendApi() !== '' && self::secretKey() !== '';
    }

    /** Etiqueta <script> que carga Clerk en el navegador. */
    public static function scriptTag(): string
    {
        if (! self::configurado()) {
            return '';
        }
        $version = preg_replace('/[^0-9.]/', '', (string) (env('CLERK_JS_VERSION') ?: '6')) ?: '6';
        $src = 'https://'.self::frontendApi().'/npm/@clerk/clerk-js@'.$version.'/dist/clerk.browser.js';

        return '<script async crossorigin="anonymous" data-clerk-publishable-key="'
            .htmlspecialchars(self::publishableKey(), ENT_QUOTES).'" src="'.htmlspecialchars($src, ENT_QUOTES).'"></script>';
    }

    /** GET a la API de Clerk. */
    public static function api(string $ruta): ?array
    {
        try {
            $r = Http::withToken(self::secretKey())->acceptJson()->timeout(10)->get('https://api.clerk.com/v1'.$ruta);
        } catch (\Throwable) {
            return null;
        }

        return $r->status() === 200 && is_array($r->json()) ? $r->json() : null;
    }

    /** Claves públicas de Clerk (1 hora en caché; se renuevan si llega un kid desconocido). */
    public static function jwks(bool $forzar = false): array
    {
        $clave = 'clerk_jwks_'.md5(self::secretKey());
        if (! $forzar && is_array($c = Cache::get($clave))) {
            return $c;
        }
        $claves = [];
        foreach ((self::api('/jwks')['keys'] ?? []) as $k) {
            if (! empty($k['kid']) && ($pem = self::jwkAPem($k))) {
                $claves[$k['kid']] = $pem;
            }
        }
        if ($claves) {
            Cache::put($clave, $claves, 3600);
        }

        return $claves;
    }

    public static function b64urlDecode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/').str_repeat('=', (4 - strlen($s) % 4) % 4));
    }

    /**
     * Verifica un token de sesión de Clerk (JWT RS256).
     * Devuelve [claims, null] si es válido, o [null, código de error].
     *
     * @param  string[]  $origenes  orígenes permitidos para el claim azp
     */
    public static function verificarToken(string $token, array $origenes): array
    {
        if (! preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token)) {
            return [null, 'token_invalido'];
        }
        [$h64, $p64, $s64] = explode('.', $token);
        $cabecera = json_decode(self::b64urlDecode($h64), true);
        $claims = json_decode(self::b64urlDecode($p64), true);
        if (! is_array($cabecera) || ! is_array($claims) || ($cabecera['alg'] ?? '') !== 'RS256' || empty($cabecera['kid'])) {
            return [null, 'token_invalido'];
        }

        $claves = self::jwks();
        if (! isset($claves[$cabecera['kid']])) {
            $claves = self::jwks(true);
        }
        if (! isset($claves[$cabecera['kid']])) {
            return [null, 'clerk_no_disponible'];
        }
        if (openssl_verify($h64.'.'.$p64, self::b64urlDecode($s64), $claves[$cabecera['kid']], OPENSSL_ALGO_SHA256) !== 1) {
            return [null, 'token_invalido'];
        }

        $ahora = time();
        $margen = 10;
        if (($claims['exp'] ?? 0) < $ahora - $margen || ($claims['nbf'] ?? 0) > $ahora + $margen) {
            return [null, 'token_vencido'];
        }
        if (($claims['iss'] ?? '') !== 'https://'.self::frontendApi()) {
            return [null, 'token_invalido'];
        }
        // El token debe haberse emitido para este sitio (azp = origen de la página)
        if (! empty($claims['azp']) && ! in_array($claims['azp'], $origenes, true)) {
            return [null, 'token_invalido'];
        }
        if (! preg_match('/^user_[A-Za-z0-9]+$/', (string) ($claims['sub'] ?? ''))) {
            return [null, 'token_invalido'];
        }

        return [$claims, null];
    }

    /** Convierte una clave RSA en formato JWK (n, e) a PEM para openssl_verify. */
    private static function jwkAPem(array $jwk): ?string
    {
        if (($jwk['kty'] ?? '') !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
            return null;
        }
        $largo = static function (int $n): string {
            if ($n < 0x80) {
                return chr($n);
            }
            $b = ltrim(pack('N', $n), "\0");

            return chr(0x80 | strlen($b)).$b;
        };
        $entero = static function (string $bytes) use ($largo): string {
            if (ord($bytes[0]) & 0x80) {
                $bytes = "\0".$bytes;
            }

            return "\x02".$largo(strlen($bytes)).$bytes;
        };
        $rsa = $entero(self::b64urlDecode($jwk['n'])).$entero(self::b64urlDecode($jwk['e']));
        $rsa = "\x30".$largo(strlen($rsa)).$rsa;
        $bits = "\x03".$largo(strlen($rsa) + 1)."\0".$rsa;
        $alg = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $der = "\x30".$largo(strlen($alg.$bits)).$alg.$bits;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }
}
