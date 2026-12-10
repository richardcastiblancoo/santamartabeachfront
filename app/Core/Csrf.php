<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protección CSRF automática.
 *
 * - Toda petición POST/PUT/PATCH/DELETE debe traer el token de la sesión, en el campo
 *   "csrf_token" o en la cabecera "X-CSRF-Token". Si no, se rechaza con 403 (Apache convierte 419 en 500).
 * - En las respuestas HTML se inyecta <meta name="csrf-token"> y /js/seguridad.js, que añade
 *   el token a todos los formularios y a las peticiones fetch()/XMLHttpRequest del mismo origen.
 * - Además se comprueba que Origin/Referer (si vienen) sean del propio sitio.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function protect(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        if (!self::sameOrigin()) {
            Http::abort(403, 'Origen de la petición no permitido');
        }

        $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || $sent === '' || !hash_equals(self::token(), $sent)) {
            // Formulario enviado sin datos: probablemente superó post_max_size
            if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::postMaxBytes()) {
                Http::abort(413, 'El archivo enviado es demasiado grande');
            }
            Http::abort(403, 'La sesión expiró o el formulario no es válido. Recarga la página e inténtalo de nuevo.');
        }
        unset($_POST['csrf_token']);
    }

    /** post_max_size en bytes ("8M" → 8388608). */
    private static function postMaxBytes(): int
    {
        $v = trim((string) ini_get('post_max_size'));
        $n = (int) $v;
        return match (strtoupper(substr($v, -1))) {
            'G' => $n * 1024 ** 3,
            'M' => $n * 1024 ** 2,
            'K' => $n * 1024,
            default => $n,
        } ?: PHP_INT_MAX;
    }

    private static function sameOrigin(): bool
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && $origin !== 'null') {
            return strcasecmp((string) parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : ''), $host) === 0;
        }
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            $h = (string) parse_url($referer, PHP_URL_HOST);
            $p = parse_url($referer, PHP_URL_PORT);
            return strcasecmp($h . ($p ? ':' . $p : ''), $host) === 0;
        }
        return true; // sin Origin ni Referer: decide el token
    }

    /** Añade el token y el script a cualquier respuesta HTML que tenga </head>. */
    public static function injectIntoHtml(): void
    {
        $token = self::token();
        ob_start(static function (string $html) use ($token): string {
            foreach (headers_list() as $h) {
                if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
                    return $html;
                }
            }
            $pos = stripos($html, '</head>');
            if ($pos === false) {
                return $html;
            }
            $tag = '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES) . '">'
                . '<script src="/js/seguridad.js?v=' . (@filemtime(APP_ROOT . '/js/seguridad.js') ?: 1) . '"></script>'
                . '<script type="module" src="/js/core/actions.js?v=' . (@filemtime(APP_ROOT . '/js/core/actions.js') ?: 1) . '"></script>';
            return substr_replace($html, $tag, $pos, 0);
        });
    }
}
