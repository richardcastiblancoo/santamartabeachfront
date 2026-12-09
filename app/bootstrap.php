<?php
declare(strict_types=1);

/**
 * Arranque común de toda la aplicación.
 *
 * Cada página o endpoint PHP lo carga en su primera línea:
 *   require_once __DIR__ . '/../app/bootstrap.php';   (ajustar la ruta relativa)
 *
 * Hace, en este orden:
 *  1. Carga el .env y define constantes de rutas.
 *  2. Registra el autoloader PSR-4 (App\ => app/).
 *  3. Configura errores (nunca se muestran al visitante en producción).
 *  4. Envía cabeceras de seguridad HTTP.
 *  5. Inicia la sesión con cookies seguras.
 *  6. Verifica el token CSRF en toda petición que cambie datos (POST, PUT, PATCH, DELETE).
 *  7. Inyecta el token CSRF y el script que lo añade a formularios y fetch() en las páginas HTML.
 */

if (defined('APP_BOOTSTRAPPED')) {
    return;
}
define('APP_BOOTSTRAPPED', true);

// Este archivo nunca se sirve directamente
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('America/Bogota');

define('APP_ROOT', dirname(__DIR__));         // raíz del proyecto (htdocs)
define('APP_DIR', __DIR__);                    // carpeta app/
define('STORAGE_DIR', APP_ROOT . '/storage');  // archivos privados (no públicos)

// ---------- Autoloader PSR-4: App\Algo\Clase => app/Algo/Clase.php ----------
spl_autoload_register(static function (string $clase): void {
    if (str_starts_with($clase, 'App\\')) {
        $ruta = APP_DIR . '/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($ruta)) {
            require $ruta;
        }
    }
});

require_once APP_DIR . '/helpers.php';

App\Core\Env::load(APP_ROOT . '/.env');

// ---------- Errores ----------
$appDebug = App\Core\Env::bool('APP_DEBUG', false);
error_reporting(E_ALL);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // los errores SQL lanzan excepción

set_exception_handler(static function (Throwable $e) use ($appDebug): void {
    error_log('[app] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (App\Core\Http::wantsJson()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['success' => false, 'message' => $appDebug ? $e->getMessage() : 'Error interno del servidor']);
    } else {
        echo $appDebug ? '<pre>' . e((string) $e) . '</pre>' : 'Ocurrió un error. Inténtalo de nuevo más tarde.';
    }
});

// ---------- Cabeceras, sesión y CSRF ----------
if (PHP_SAPI !== 'cli') {
    // Compresión gzip (el servidor local no tiene mod_deflate). Va antes del inyector CSRF
    // para que este trabaje sobre el HTML sin comprimir.
    if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
        ob_start('ob_gzhandler');
    }
    App\Core\Http::securityHeaders();
    App\Core\Session::start();
    App\Core\Csrf::protect();
    App\Core\Csrf::injectIntoHtml();
}
