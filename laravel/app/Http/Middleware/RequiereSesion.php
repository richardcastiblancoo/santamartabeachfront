<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Exige sesión iniciada; si no, redirige al login (o 401 en peticiones fetch y formularios). */
class RequiereSesion
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if (quiere_json($request) || ! $request->isMethod('GET')) {
                return respuesta_error(401, 'Debes iniciar sesión');
            }

            return redirect('/auth/login.php');
        }

        return $next($request);
    }
}
