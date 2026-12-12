<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * Protección CSRF de Laravel, aceptando también el nombre de campo que ya usan
 * los formularios y js/seguridad.js del sitio (csrf_token / X-CSRF-Token).
 * Además rechaza peticiones cuyo Origin sea de otro sitio.
 */
class ValidarCsrf extends PreventRequestForgery
{
    protected function tokensMatch($request)
    {
        return $this->origenPermitido($request) && parent::tokensMatch($request);
    }

    protected function getTokenFromRequest($request)
    {
        $token = $request->input('csrf_token');

        return is_string($token) && $token !== '' ? $token : parent::getTokenFromRequest($request);
    }

    private function origenPermitido($request): bool
    {
        $host = $request->getHttpHost();
        foreach (['Origin', 'Referer'] as $cabecera) {
            $url = (string) $request->header($cabecera, '');
            if ($url !== '' && $url !== 'null') {
                $h = (string) parse_url($url, PHP_URL_HOST);
                $p = parse_url($url, PHP_URL_PORT);

                return strcasecmp($h.($p ? ':'.$p : ''), $host) === 0;
            }
        }

        return true; // sin Origin ni Referer: decide el token
    }
}
