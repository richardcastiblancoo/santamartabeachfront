<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Añade a toda página HTML (justo antes de </head>) el token CSRF y los scripts
 * js/seguridad.js (que lo pone en formularios y fetch) y js/core/actions.js,
 * igual que hacía el sitio anterior.
 */
class InyectarCsrf
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $tipo = (string) $response->headers->get('Content-Type', 'text/html');
        if (! str_contains($tipo, 'text/html') || $response->isRedirection() || ! method_exists($response, 'getContent')) {
            return $response;
        }
        $html = $response->getContent();
        if (! is_string($html) || ($pos = stripos($html, '</head>')) === false) {
            return $response;
        }

        $tag = '<meta name="csrf-token" content="'.htmlspecialchars(csrf_token(), ENT_QUOTES).'">'
            .'<script src="/js/seguridad.js?v='.v('js/seguridad.js').'"></script>'
            .'<script type="module" src="/js/core/actions.js?v='.v('js/core/actions.js').'"></script>';
        $response->setContent(substr_replace($html, $tag, $pos, 0));

        return $response;
    }
}
