<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;

/** Inicio y cierre de sesión, con los mismos datos de sesión que usaba el sitio anterior. */
class Sesion
{
    /** Inicia la sesión de un usuario ya verificado (contraseña, Google o Clerk). */
    public static function iniciar(Usuario $u): void
    {
        session()->regenerate(); // evita fijación de sesión
        session()->regenerateToken(); // nuevo token CSRF tras autenticarse
        Auth::login($u);
        session()->put([
            'id' => (int) $u->id,
            'usuario' => (string) $u->usuario,
            'nombre' => (string) $u->nombre,
            'apellido' => (string) $u->apellido,
            'email' => (string) $u->email,
            'imagen' => $u->imagen,
            'rol' => (string) $u->rol,
            'tema' => $u->tema ?? '#13a4ec',
        ]);
    }

    public static function cerrar(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    /** Página de inicio según el rol. */
    public static function inicioPara(?string $rol): string
    {
        return strcasecmp((string) $rol, Usuario::ROL_ADMIN) === 0
            ? '/php/dashboard-admin/dashboard.php'
            : '/php/dashboard-huesped/huesped.php';
    }
}
