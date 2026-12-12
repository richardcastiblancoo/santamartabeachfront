<?php

/*
 * Funciones globales cortas usadas en las vistas (mismos nombres que en el sitio anterior,
 * para que el HTML generado sea idéntico).
 */

use Illuminate\Http\Request;

if (! function_exists('v')) {
    /** Versión de un archivo de public/ para evitar caché vieja: /js/x.js?v=<?= v('js/x.js') ?> */
    function v(string $ruta): int
    {
        return @filemtime(public_path($ruta)) ?: 1;
    }
}

if (! function_exists('flash_alert')) {
    /** Muestra (y consume) los mensajes flash indicados como avisos HTML. */
    function flash_alert(string ...$keys): string
    {
        $html = '';
        foreach ($keys as $k) {
            $msg = session()->pull('_flash_msg.'.$k);
            if ($msg !== null && $msg !== '') {
                $ok = str_ends_with($k, '_ok');
                $html .= '<p role="alert" style="margin:0 0 12px;padding:12px 16px;border-radius:12px;font-size:14px;line-height:1.4;'
                    .($ok ? 'background:#0f2a1c;border:1px solid #2f8f5b;color:#b8f0cf' : 'background:#2a1414;border:1px solid #a14040;color:#ffd1d1')
                    .'">'.e($msg).'</p>';
            }
        }

        return $html;
    }
}

if (! function_exists('flash_msg')) {
    /** Guarda un mensaje de un solo uso para mostrarlo con flash_alert() tras una redirección. */
    function flash_msg(string $key, string $mensaje): void
    {
        session()->put('_flash_msg.'.$key, $mensaje);
    }
}

if (! function_exists('page_data')) {
    /**
     * Entrega datos de PHP a JavaScript sin <script> en línea (la CSP no lo permite):
     * después de esta llamada, window[$global] contiene $value para los scripts siguientes.
     */
    function page_data(string $global, mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);

        return '<script type="application/json" data-global="'.htmlspecialchars($global, ENT_QUOTES).'">'.$json.'</script>'
            .'<script src="/js/core/page-data.js?v='.v('js/core/page-data.js').'"></script>';
    }
}

if (! function_exists('quiere_json')) {
    /** ¿La petición espera JSON (fetch/AJAX)? Mismo criterio que el sitio anterior. */
    function quiere_json(?Request $request = null): bool
    {
        $r = $request ?? request();

        return str_contains((string) $r->header('Accept'), 'application/json')
            || str_contains((string) $r->header('Content-Type'), 'application/json')
            || strtolower((string) $r->header('X-Requested-With')) === 'xmlhttprequest'
            || $r->header('Sec-Fetch-Mode') === 'cors'
            || $r->header('Sec-Fetch-Dest') === 'empty';
    }
}

if (! function_exists('respuesta_error')) {
    /** Error para fetch (JSON) o navegación (página simple), igual que el sitio anterior. */
    function respuesta_error(int $status, string $mensaje, array $cabeceras = []): \Symfony\Component\HttpFoundation\Response
    {
        if (quiere_json()) {
            return response()->json(['success' => false, 'message' => $mensaje], $status, $cabeceras + ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
        }

        return response('<!DOCTYPE html><meta charset="utf-8"><title>'.e($mensaje).'</title>'
            .'<p style="font-family:system-ui;padding:2rem">'.e($mensaje).' <a href="/">Volver al inicio</a></p>', $status, $cabeceras + ['Content-Type' => 'text/html; charset=utf-8']);
    }
}

if (! function_exists('limitar')) {
    /**
     * Límite de intentos: si se superó, devuelve la respuesta 429; si no, cuenta el intento y devuelve null.
     * Uso: if ($r = limitar('clave', 5, 3600)) { return $r; }
     */
    function limitar(string $clave, int $max, int $ventanaSegundos): ?\Symfony\Component\HttpFoundation\Response
    {
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($clave, $max)) {
            $seg = \Illuminate\Support\Facades\RateLimiter::availableIn($clave);
            $min = (int) ceil($seg / 60);

            return respuesta_error(429, "Demasiados intentos. Espera $min minuto(s) e inténtalo de nuevo.", ['Retry-After' => (string) $seg]);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($clave, $ventanaSegundos);

        return null;
    }
}

if (! function_exists('js')) {
    /** Codifica un valor para insertarlo de forma segura dentro de un <script> o un atributo data-args. */
    function js(mixed $valor): string
    {
        return json_encode($valor, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}

if (! function_exists('campo_csrf')) {
    /** Campo oculto con el token CSRF (mismo nombre que usa js/seguridad.js). */
    function campo_csrf(): string
    {
        return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">';
    }
}
