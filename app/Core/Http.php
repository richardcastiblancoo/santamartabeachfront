<?php
declare(strict_types=1);

namespace App\Core;

/** Utilidades HTTP: cabeceras de seguridad, JSON, redirecciones seguras. */
final class Http
{
    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(self), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
        header('Content-Security-Policy: ' . self::contentSecurityPolicy());
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /**
     * CSP con la lista blanca de orígenes externos que usa el sitio (CDN de librerías,
     * Google Fonts, Clerk, Cloudflare). Sin 'unsafe-inline' en script-src: no se ejecuta
     * ningún <script> en línea ni atributos on*="...", así que un HTML inyectado no puede
     * correr JavaScript. Los eventos se enlazan con data-action (js/core/actions.js) y los
     * datos de PHP llegan como JSON (page_data()). Los estilos en línea siguen permitidos.
     */
    public static function contentSecurityPolicy(): string
    {
        $clerk = 'https://*.clerk.accounts.dev https://*.clerk.com';
        $clerkHost = self::clerkFrontendHost();
        if ($clerkHost !== null) {
            $clerk .= ' https://' . $clerkHost;
        }
        $cdn = 'https://cdn.jsdelivr.net https://unpkg.com https://npmcdn.com https://cdnjs.cloudflare.com';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' $cdn $clerk https://static.cloudflareinsights.com https://challenges.cloudflare.com https://www.googletagmanager.com",
            "style-src 'self' 'unsafe-inline' $cdn https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob:",
            "connect-src 'self' $cdn $clerk https://tiles.openfreemap.org https://clerk-telemetry.com https://cloudflareinsights.com https://www.google-analytics.com",
            "frame-src 'self' $clerk https://challenges.cloudflare.com https://www.google.com https://maps.google.com https://www.youtube.com",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' $clerk",
            "frame-ancestors 'self'",
        ]);
    }

    /** Dominio del Frontend API de Clerk, sacado de la clave pública (pk_live_<base64(host$)>). */
    private static function clerkFrontendHost(): ?string
    {
        $pk = Env::get('CLERK_PUBLISHABLE_KEY', '');
        if (!preg_match('/^pk_(?:test|live)_([A-Za-z0-9+\/=_-]+)$/', (string) $pk, $m)) {
            return null;
        }
        $host = rtrim((string) base64_decode(strtr($m[1], '-_', '+/'), true), '$');
        return preg_match('/^[a-z0-9.-]+$/i', $host) ? $host : null;
    }

    /** ¿La petición espera JSON (fetch/AJAX)? */
    public static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $ctype = $_SERVER['CONTENT_TYPE'] ?? '';
        return str_contains($accept, 'application/json')
            || str_contains($ctype, 'application/json')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'cors'
            || ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'empty';
    }

    public static function json(array $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Respuesta de error adecuada para fetch (JSON) o navegación (texto). */
    public static function abort(int $status, string $message): never
    {
        if (self::wantsJson()) {
            self::json(['success' => false, 'message' => $message], $status);
        }
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><meta charset="utf-8"><title>' . e($message) . '</title>'
            . '<p style="font-family:system-ui;padding:2rem">' . e($message) . ' <a href="/">Volver al inicio</a></p>';
        exit;
    }

    /**
     * Redirige solo a rutas internas (evita redirecciones abiertas).
     * Acepta rutas relativas ("dashboard.php") o absolutas del sitio ("/auth/login.php").
     */
    public static function redirect(string $url, int $status = 302): never
    {
        if (!self::isSafeRedirect($url)) {
            $url = '/';
        }
        header('Location: ' . $url, true, $status);
        exit;
    }

    public static function isSafeRedirect(string $url): bool
    {
        if ($url === '' || preg_match('~[\r\n\\\\]~', $url)) {
            return false;
        }
        if (str_starts_with($url, '//')) {
            return false;
        }
        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }
        if (isset($parts['scheme']) || isset($parts['host'])) {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            return isset($parts['host']) && strcasecmp($parts['host'], $host) === 0
                && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true);
        }
        return true;
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function requireMethod(string ...$methods): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $methods, true)) {
            header('Allow: ' . implode(', ', $methods));
            self::abort(405, 'Método no permitido');
        }
    }
}
