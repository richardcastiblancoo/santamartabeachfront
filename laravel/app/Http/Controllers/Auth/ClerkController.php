<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Clerk;
use App\Support\Sesion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Inicio de sesión con Google y Apple (Clerk). */
class ClerkController extends Controller
{
    /** Página a la que vuelve Clerk después de Google / Apple: termina el inicio de sesión. */
    public function sso()
    {
        if (! Clerk::configurado()) {
            return redirect('/auth/login.php');
        }

        return response()->view('auth.clerk_sso')->header('Cache-Control', 'no-store');
    }

    /**
     * Recibe el token de sesión de Clerk, lo verifica, busca o crea el usuario
     * en la tabla usuarios e inicia la sesión.
     */
    public function login(Request $request)
    {
        if (! Clerk::configurado()) {
            return $this->salir('sin_configurar', 503);
        }

        $entrada = json_decode((string) $request->getContent(), true);
        $token = is_array($entrada) ? (string) ($entrada['token'] ?? '') : '';

        $origenes = array_filter(array_map('trim', explode(',', (string) env('CLERK_AUTHORIZED_PARTIES', ''))));
        $origenes[] = $request->getSchemeAndHttpHost();

        // ---------- 1. Verificar el token ----------
        [$claims, $error] = Clerk::verificarToken($token, $origenes);
        if ($error !== null) {
            return $this->salir($error, $error === 'clerk_no_disponible' ? 502 : 401);
        }
        $clerkId = (string) $claims['sub'];

        // ---------- 2. Datos del usuario en Clerk ----------
        $cu = Clerk::api('/users/'.$clerkId);
        if (! $cu) {
            return $this->salir('clerk_no_disponible', 502);
        }
        $email = '';
        foreach (($cu['email_addresses'] ?? []) as $e) {
            if (($e['id'] ?? '') === ($cu['primary_email_address_id'] ?? null) && ($e['verification']['status'] ?? '') === 'verified') {
                $email = strtolower(trim((string) $e['email_address']));
            }
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->salir('sin_email', 400);
        }
        if (strlen($email) > 50) {
            return $this->salir('email_largo', 400);
        }
        $nombre = mb_substr(trim((string) ($cu['first_name'] ?? '')) ?: ucfirst(strtok($email, '@')), 0, 50);
        $apellido = mb_substr(trim((string) ($cu['last_name'] ?? '')), 0, 50);
        $fotoUrl = ! empty($cu['has_image']) ? (string) ($cu['image_url'] ?? '') : '';

        // ---------- 3. Buscar o crear el usuario local ----------
        $u = Usuario::query()->where('clerk_id', $clerkId)->first();

        if (! $u) {
            // Cuenta que ya existía con el mismo correo (verificado por Google o Apple): se vincula
            $u = Usuario::query()->where('email', $email)->first();

            if ($u) {
                // Si la cuenta local nunca verificó su correo, pudo crearla otra persona con este correo:
                // se cambia su contraseña por una aleatoria para que solo el dueño real tenga acceso.
                if (! $u->is_verified) {
                    $u->forceFill(['password' => Hash::make(bin2hex(random_bytes(24))), 'reset_token_hash' => null, 'token' => null]);
                }
                $u->forceFill(['clerk_id' => $clerkId, 'is_verified' => true])->save();
            } else {
                // Usuario nuevo: huésped, ya verificado, con un nombre de usuario único
                $base = substr(preg_replace('/[^a-z0-9._-]/', '', strtolower(strtok($email, '@'))) ?: 'huesped', 0, 40);
                $usuario = $base;
                for ($i = 1; Usuario::query()->where('usuario', $usuario)->exists(); $i++) {
                    $usuario = $base.$i;
                }

                $u = new Usuario;
                $u->forceFill([
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'usuario' => $usuario,
                    'email' => $email,
                    'password' => Hash::make(bin2hex(random_bytes(24))), // no se usa: entra con Google o Apple
                    'rol' => Usuario::ROL_HUESPED,
                    'clerk_id' => $clerkId,
                    'is_verified' => true,
                ])->save();
                $u->refresh();
            }
        }

        // Si no tiene foto, usar la de Google o Apple
        if (empty($u->imagen) && $fotoUrl !== '' && ($foto = $this->guardarFoto($fotoUrl, (int) $u->id))) {
            $u->forceFill(['imagen' => $foto])->save();
        }

        // ---------- 4. Iniciar la sesión (igual que el login normal) ----------
        Sesion::iniciar($u);
        session()->put('auth_clerk', true);

        return $this->salir('ok', 200, ['redirect' => Sesion::inicioPara($u->rol)]);
    }

    private function salir(string $codigo, int $http = 400, array $extra = [])
    {
        if ($codigo !== 'ok') {
            Log::warning('[clerk] inicio de sesión fallido: '.$codigo);
        }

        return response()->json(['ok' => $codigo === 'ok', 'codigo' => $codigo] + $extra, $http, ['Cache-Control' => 'no-store']);
    }

    /** Descarga la foto del proveedor a assets/img/usuarios (así se ve igual que las demás). */
    private function guardarFoto(string $url, int $id): ?string
    {
        if (! preg_match('~^https://~', $url)) {
            return null;
        }
        try {
            $r = Http::timeout(10)->get($url);
        } catch (\Throwable) {
            return null;
        }
        $bin = $r->body();
        if ($r->status() !== 200 || $bin === '' || strlen($bin) >= 5 * 1024 * 1024) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
        if (! $ext) {
            return null;
        }
        $dir = public_path('assets/img/usuarios');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $archivo = 'user_'.$id.'_'.bin2hex(random_bytes(8)).'.'.$ext;

        return file_put_contents($dir.'/'.$archivo, $bin) ? 'assets/img/usuarios/'.$archivo : null;
    }
}
