<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Clerk;
use App\Services\Turnstile;
use App\Support\Sesion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Inicio y cierre de sesión con usuario y contraseña. */
class LoginController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $usuario = trim((string) $request->input('usuario', ''));
        $password = (string) $request->input('password', '');

        $volver = function (string $mensaje) {
            flash_msg('login_error', $mensaje);

            return redirect('/auth/login.php');
        };

        if ($usuario === '' || $password === '' || mb_strlen($usuario) > 100 || strlen($password) > 1024) {
            return $volver('Usuario o contraseña incorrectos.');
        }

        // Máximo 5 intentos fallidos por usuario+IP y 20 por IP cada 15 minutos (frena la fuerza bruta)
        $claveUsuario = 'login:'.mb_strtolower($usuario).'|'.$request->ip();
        $claveIp = 'login-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($claveUsuario, 5) || RateLimiter::tooManyAttempts($claveIp, 20)) {
            $min = (int) ceil(max(RateLimiter::availableIn($claveUsuario), 60) / 60);

            return $volver("Demasiados intentos fallidos. Espera $min minuto(s) e inténtalo de nuevo.");
        }

        if (! Turnstile::verify($request->input('cf-turnstile-response'), $request->ip())) {
            return $volver('Confirma que no eres un robot e inténtalo de nuevo.');
        }

        $u = Usuario::buscarParaLogin($usuario);

        // La verificación se hace siempre (con un hash ficticio si no existe el usuario)
        // para que el tiempo de respuesta no revele qué usuarios existen.
        $hash = $u?->password ?? '$2y$12$JbedulqZoSZLwti/5eB1C.8R.zHuNwLhZK19QXDIITu5hjNrGm.We';
        $ok = password_verify($password, (string) $hash) && $u !== null;

        if (! $ok) {
            RateLimiter::hit($claveUsuario, 900);
            RateLimiter::hit($claveIp, 900);

            return $volver('Usuario o contraseña incorrectos.');
        }

        RateLimiter::clear($claveUsuario);

        // Actualizar el hash si hay un algoritmo o coste más nuevo
        if (Hash::needsRehash((string) $u->password)) {
            $u->forceFill(['password' => Hash::make($password)])->save();
        }

        $mostrarAvisoVerificar = empty($u->google_id) && empty($u->clerk_id) && ! $u->is_verified;

        Sesion::iniciar($u);
        if ($mostrarAvisoVerificar) {
            session()->put('show_verify_alert', true);
        }

        return redirect(Sesion::inicioPara($u->rol));
    }

    public function logout(Request $request)
    {
        $conClerk = (bool) session('auth_clerk');
        Sesion::cerrar();

        if (! $conClerk || ! Clerk::configurado()) {
            return redirect('/auth/login.php');
        }

        // Entró con Google / Apple: cerrar también la sesión de Clerk en este navegador
        return response()->view('auth.cerrar_sesion')->header('Cache-Control', 'no-store');
    }
}
