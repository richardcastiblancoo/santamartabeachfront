<?php
// Configuración de Clerk (inicio de sesión con Google y Apple).
// Las claves van en el archivo .env de la raíz del proyecto:
//   CLERK_PUBLISHABLE_KEY=pk_test_...
//   CLERK_SECRET_KEY=sk_test_...
require_once __DIR__ . '/../app/bootstrap.php';

// Lee una variable del .env. Se usa $_ENV (propio de cada petición) antes que getenv():
// en Apache para Windows varias peticiones comparten el proceso y, al terminar otra petición,
// PHP borra lo que se cargó con putenv(), así que getenv() a veces devolvía vacío.
function clerk_env(string $clave): string
{
    $v = $_ENV[$clave] ?? $_SERVER[$clave] ?? getenv($clave);
    return trim((string) $v);
}

function clerk_publishable_key(): string
{
    return clerk_env('CLERK_PUBLISHABLE_KEY');
}

function clerk_secret_key(): string
{
    return clerk_env('CLERK_SECRET_KEY');
}

// Dominio de la "Frontend API" de Clerk, que va codificado dentro de la clave pública
function clerk_frontend_api(): string
{
    $pk = clerk_publishable_key();
    if (!preg_match('/^pk_(test|live)_([A-Za-z0-9+\/=_-]+)$/', $pk, $m)) {
        return '';
    }
    $dominio = rtrim((string) base64_decode(strtr($m[2], '-_', '+/'), true), '$');
    return preg_match('/^[a-z0-9.-]+$/i', $dominio) ? $dominio : '';
}

function clerk_configurado(): bool
{
    return clerk_frontend_api() !== '' && clerk_secret_key() !== '';
}

// Etiqueta <script> que carga Clerk en el navegador
function clerk_script_tag(): string
{
    if (!clerk_configurado()) {
        return '';
    }
    $version = preg_replace('/[^0-9.]/', '', (clerk_env('CLERK_JS_VERSION') ?: '6')) ?: '6';
    $src = 'https://' . clerk_frontend_api() . '/npm/@clerk/clerk-js@' . $version . '/dist/clerk.browser.js';
    return '<script async crossorigin="anonymous" data-clerk-publishable-key="'
        . htmlspecialchars(clerk_publishable_key(), ENT_QUOTES) . '" src="' . htmlspecialchars($src, ENT_QUOTES) . '"></script>';
}
