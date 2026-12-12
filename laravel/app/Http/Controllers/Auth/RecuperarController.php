<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Correo;
use Illuminate\Http\Request;

/** Recuperación de contraseña por correo. */
class RecuperarController extends Controller
{
    public function form()
    {
        return view('auth.recuperar_password');
    }

    public function enviarEnlace(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_msg('recuperar_error', 'Escribe un correo electrónico válido.');

            return redirect('/auth/recuperar_password.php');
        }

        // Máximo 5 solicitudes por IP y 3 por correo cada hora (evita spam de correos)
        if ($r = limitar('reset-ip:'.$request->ip(), 5, 3600) ?? limitar('reset-email:'.$email, 3, 3600)) {
            return $r;
        }

        $u = Usuario::query()->where('email', $email)->first();
        if ($u) {
            $token = bin2hex(random_bytes(32));
            $u->forceFill([
                'reset_token_hash' => hash('sha256', $token),
                'reset_token_expires_at' => now()->addHour(),
            ])->save();

            // El enlace usa APP_URL (no la cabecera Host, que el cliente puede falsificar)
            $link = Correo::url('auth/restablecer_password.php?'.http_build_query(['token' => $token, 'email' => $email]));
            Correo::enviar(
                $email,
                'Recuperación de contraseña - Santamartabeachfront',
                '<p>Hola '.e($u->nombre ?: $u->usuario).',</p>'
                .'<p>Recibimos una solicitud para restablecer tu contraseña. Haz clic en el enlace (vence en 1 hora):</p>'
                .'<p><a href="'.e($link).'">Restablecer mi contraseña</a></p>'
                .'<p>Si no lo pediste, ignora este correo: tu contraseña no cambiará.</p>'
            );
        }

        // Misma respuesta exista o no el correo (no revela qué correos están registrados)
        flash_msg('recuperar_ok', 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña. Revisa también la carpeta de spam.');

        return redirect('/auth/recuperar_password.php');
    }

    public function formRestablecer(Request $request)
    {
        $token = (string) $request->query('token', '');
        $email = (string) $request->query('email', '');
        $error = '';
        $valid = false;

        if ($token !== '' && $email !== '') {
            $valid = self::buscarPorToken($email, $token) !== null;
            if (! $valid) {
                $error = 'El enlace es inválido o ha expirado.';
            }
        } else {
            $error = 'Faltan parámetros de recuperación.';
        }

        return view('auth.restablecer_password', compact('token', 'email', 'error', 'valid'));
    }

    public function actualizar(Request $request)
    {
        if ($r = limitar('update-pass:'.$request->ip(), 10, 3600)) {
            return $r;
        }

        $token = (string) $request->input('token', '');
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('confirm_password', '');
        $volver = '/auth/restablecer_password.php?'.http_build_query(['token' => $token, 'email' => $email]);

        if (! preg_match('/^[a-f0-9]{64}$/', $token) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_msg('login_error', 'El enlace de recuperación es inválido o ha expirado.');

            return redirect('/auth/login.php');
        }
        if ($password !== $confirm) {
            flash_msg('restablecer_error', 'Las contraseñas no coinciden.');

            return redirect($volver);
        }
        if ($err = Usuario::errorPassword($password)) {
            flash_msg('restablecer_error', $err);

            return redirect($volver);
        }

        $u = self::buscarPorToken($email, $token);
        if (! $u) {
            flash_msg('login_error', 'El enlace de recuperación es inválido o ha expirado.');

            return redirect('/auth/login.php');
        }

        // Cambia la contraseña y anula el token (un solo uso)
        $u->cambiarPassword($password);

        flash_msg('login_ok', 'Tu contraseña se actualizó. Ya puedes iniciar sesión.');

        return redirect('/auth/login.php');
    }

    private static function buscarPorToken(string $email, string $token): ?Usuario
    {
        return Usuario::query()
            ->where('email', $email)
            ->where('reset_token_hash', hash('sha256', $token))
            ->where('reset_token_expires_at', '>', now())
            ->first();
    }
}
