<?php
declare(strict_types=1);

/**
 * Funciones globales cortas usadas en vistas y endpoints.
 */

if (!function_exists('e')) {
    /** Escapa texto para HTML (contenido y atributos). Úsalo en TODO echo de datos. */
    function e(mixed $valor): string
    {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('js')) {
    /** Codifica un valor para insertarlo de forma segura dentro de un <script>. */
    function js(mixed $valor): string
    {
        return json_encode($valor, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}

if (!function_exists('csrf_field')) {
    /** Campo oculto con el token CSRF para formularios HTML. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(App\Core\Csrf::token()) . '">';
    }
}

if (!function_exists('flash_alert')) {
    /** Muestra (y consume) los mensajes flash indicados como avisos HTML. */
    function flash_alert(string ...$keys): string
    {
        $html = '';
        foreach ($keys as $k) {
            $msg = App\Core\Session::flash($k);
            if ($msg !== null && $msg !== '') {
                $ok = str_ends_with($k, '_ok');
                $html .= '<p role="alert" style="margin:0 0 12px;padding:12px 16px;border-radius:12px;font-size:14px;line-height:1.4;'
                    . ($ok ? 'background:#0f2a1c;border:1px solid #2f8f5b;color:#b8f0cf' : 'background:#2a1414;border:1px solid #a14040;color:#ffd1d1')
                    . '">' . e($msg) . '</p>';
            }
        }
        return $html;
    }
}

if (!function_exists('page_data')) {
    /**
     * Entrega datos de PHP a JavaScript sin <script> en línea (la CSP no lo permite):
     * después de esta llamada, window[$global] contiene $value para los scripts siguientes.
     */
    function page_data(string $global, mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
        $v = @filemtime(APP_ROOT . '/js/core/page-data.js') ?: 1;
        return '<script type="application/json" data-global="' . htmlspecialchars($global, ENT_QUOTES) . '">' . $json . '</script>'
            . '<script src="/js/core/page-data.js?v=' . $v . '"></script>';
    }
}

if (!function_exists('pdo')) {
    /** Conexión PDO compartida (una por petición). */
    function pdo(): PDO
    {
        return App\Core\Database::pdo();
    }
}
