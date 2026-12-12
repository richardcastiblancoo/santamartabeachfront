<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Exige sesión de administrador (sin sesión: login o 401; con otro rol: 403). */
class RequiereAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if (quiere_json($request) || ! $request->isMethod('GET')) {
                return respuesta_error(401, 'Debes iniciar sesión');
            }

            return redirect('/auth/login.php');
        }
        if (strcasecmp((string) session('rol', ''), 'Admin') !== 0) {
            return respuesta_error(403, 'No tienes permiso para hacer esto');
        }

        return $next($request);
    }
}
