<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Correo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Registro de huéspedes y verificación del correo. */
class RegistroController extends Controller
{
    public function form()
    {
        return view('auth.registro');
    }

    public function registrar(Request $request)
    {
        // Máximo 5 registros por IP cada hora
        if ($r = limitar('registro:'.$request->ip(), 5, 3600)) {
            return $r;
        }

        $datos = [
            'nombre' => trim((string) $request->input('nombre', '')),
            'apellido' => trim((string) $request->input('apellido', '')),
            'usuario' => trim((string) $request->input('usuario', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'password' => (string) $request->input('password', ''),
        ];

        $error = Usuario::validar($datos, true);
        if ($error === null && Usuario::existeUsuarioOEmail($datos['usuario'], $datos['email'])) {
            $error = 'Ese usuario o correo no está disponible. Si ya tienes cuenta, inicia sesión o recupera tu contraseña.';
        }
        if ($error !== null) {
            flash_msg('registro_error', $error);

            return redirect('/auth/registro.php');
        }

        $token = bin2hex(random_bytes(32));
        $u = new Usuario;
        $u->forceFill([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'usuario' => $datos['usuario'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'rol' => Usuario::ROL_HUESPED,
            'token' => hash('sha256', $token),
            'is_verified' => false,
        ])->save();

        $enlace = Correo::url('auth/verificar_email.php?token='.$token);
        $nombre = e($datos['nombre']);
        $enviado = Correo::enviar(
            $datos['email'],
            'Verifica tu cuenta - Santamartabeachfront',
            "<p>Hola $nombre,</p><p>Gracias por registrarte en Santamartabeachfront. Para completar tu registro, verifica tu correo:</p>"
            .'<p><a href="'.e($enlace).'">Verificar mi correo</a></p><p>Si no te registraste, ignora este mensaje.</p>'
        );

        flash_msg('login_ok', $enviado
            ? 'Cuenta creada. Revisa tu correo para verificarla y luego inicia sesión.'
            : 'Cuenta creada. Ya puedes iniciar sesión (no pudimos enviar el correo de verificación).');

        return redirect('/auth/login.php');
    }

    public function verificar(Request $request)
    {
        if ($r = limitar('verificar:'.$request->ip(), 30, 3600)) {
            return $r;
        }

        $token = (string) $request->query('token', '');
        if (! preg_match('/^[a-f0-9]{64,128}$/', $token)) {
            flash_msg('login_error', 'El enlace de verificación no es válido.');

            return redirect('/auth/login.php');
        }

        // Los tokens nuevos se guardan como hash SHA-256; los antiguos (100 caracteres) en texto plano.
        $u = Usuario::query()->whereIn('token', [hash('sha256', $token), $token])->first();
        if (! $u) {
            flash_msg('login_error', 'El enlace de verificación no es válido o ya se usó.');

            return redirect('/auth/login.php');
        }

        // Token de un solo uso
        $u->forceFill(['is_verified' => true, 'token' => null])->save();
        session()->forget('show_verify_alert');

        flash_msg('login_ok', '¡Cuenta verificada! Ya puedes iniciar sesión.');

        return redirect('/auth/login.php');
    }
}
