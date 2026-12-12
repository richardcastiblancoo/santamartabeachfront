<?php

namespace App\Http\Middleware;

use App\Services\Clerk;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad HTTP (las mismas del sitio anterior).
 *
 * CSP con la lista blanca de orígenes externos que usa el sitio (CDN de librerías,
 * Google Fonts, Clerk, Cloudflare). Sin 'unsafe-inline' en script-src: no se ejecuta
 * ningún <script> en línea ni atributos on*="...". Los eventos se enlazan con data-action
 * (js/core/actions.js) y los datos de PHP llegan como JSON (page_data()).
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $h = $response->headers;
        $h->remove('X-Powered-By');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        if (! $h->has('Content-Security-Policy')) { // algunas respuestas (documentos) traen su propia CSP, más estricta
            $h->set('Content-Security-Policy', self::contentSecurityPolicy());
        }
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        header_remove('X-Powered-By');

        return $response;
    }

    public static function contentSecurityPolicy(): string
    {
        $clerk = 'https://*.clerk.accounts.dev https://*.clerk.com';
        if (($host = Clerk::frontendApi()) !== '') {
            $clerk .= ' https://'.$host;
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
}
