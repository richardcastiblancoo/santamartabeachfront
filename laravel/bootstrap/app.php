<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\InyectarCsrf;
use App\Http\Middleware\ValidarCsrf;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // CSRF: acepta el campo csrf_token que ya usan los formularios del sitio
        $middleware->web(replace: [PreventRequestForgery::class => ValidarCsrf::class]);
        // Mismas cabeceras de seguridad y token CSRF en el <head> que el sitio anterior
        $middleware->web(append: [InyectarCsrf::class, CabecerasSeguridad::class]);
        // Laravel no necesita el cifrado de esta cookie del sitio anterior
        $middleware->encryptCookies(except: ['lang']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Mismos mensajes de error que el sitio anterior (JSON para fetch, página simple para navegación)
        // (Laravel convierte el fallo de CSRF en un error 419 antes de llegar aquí)
        $exceptions->render(fn (HttpException $e) => $e->getPrevious() instanceof TokenMismatchException
            ? respuesta_error(403, 'La sesión expiró o el formulario no es válido. Recarga la página e inténtalo de nuevo.')
            : null);
        $exceptions->render(fn (PostTooLargeException $e) => respuesta_error(413, 'El archivo enviado es demasiado grande'));
        $exceptions->render(fn (MethodNotAllowedHttpException $e) => respuesta_error(405, 'Método no permitido', $e->getHeaders()));
        $exceptions->shouldRenderJsonWhen(fn ($request) => quiere_json($request));
    })->create();
