<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\Upload;
use App\Models\Usuario;

/*
 * Actualiza el perfil del huésped conectado.
 * - Cambiar correo o contraseña exige la contraseña actual (salvo cuentas de Google/Apple sin contraseña propia).
 * - Las cuentas de Google/Apple no pueden cambiar el correo (lo administra el proveedor).
 * - Al cambiar el correo, la cuenta vuelve a "sin verificar".
 */
Auth::requireLogin();
Http::requireMethod('POST');

$volver = static function (string $codigo): never {
    Http::redirect('huesped.php?perfil=' . rawurlencode($codigo));
};

$id = (int) Auth::id();
$actual = Usuario::find($id);
if (!$actual) {
    Auth::logout();
    Http::redirect('/auth/login.php');
}
$esSocial = !empty($actual['google_id']) || !empty($actual['clerk_id']);

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$apellido = trim((string) ($_POST['apellido'] ?? ''));
$usuario = trim((string) ($_POST['usuario'] ?? ''));
$email = $esSocial ? (string) $actual['email'] : mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$passwordActual = (string) ($_POST['current_password'] ?? '');

if (Usuario::validate(['nombre' => $nombre, 'apellido' => $apellido ?: '-', 'usuario' => $usuario, 'email' => $email, 'password' => ''], false) !== null) {
    $volver('datos');
}
if ($password !== '' && Usuario::passwordError($password) !== null) {
    $volver('pass_debil');
}
if (Usuario::existsUsuarioOrEmail($usuario, $email, $id)) {
    $volver('dup');
}

$cambiaEmail = strcasecmp($email, (string) $actual['email']) !== 0;
if (($cambiaEmail || $password !== '') && !$esSocial && !password_verify($passwordActual, (string) $actual['password'])) {
    $volver('pass_actual');
}

$imagen = $actual['imagen'];
$fotoNueva = false;
if (Upload::has('imagen')) {
    try {
        $archivo = Upload::store(Upload::files('imagen')[0], APP_ROOT . '/assets/img/usuarios', Upload::IMAGES, 5 * 1024 * 1024, 'user');
        if ($old = Usuario::photoFile($actual['imagen'])) {
            Upload::deleteInside(APP_ROOT . '/assets/img/usuarios', $old);
        }
        $imagen = 'assets/img/usuarios/' . $archivo;
        $fotoNueva = true;
    } catch (RuntimeException $e) {
        $volver(str_contains($e->getMessage(), 'grande') || str_contains($e->getMessage(), 'tamaño') ? 'grande' : 'tipo');
    }
}

pdo()->prepare('UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, imagen = ?' . ($cambiaEmail ? ', is_verified = 0' : '') . ' WHERE id = ?')
    ->execute([$nombre, $apellido, $usuario, $email, $imagen, $id]);
if ($password !== '') {
    Usuario::updatePassword($id, $password);
}

$_SESSION['nombre'] = $nombre;
$_SESSION['apellido'] = $apellido;
$_SESSION['usuario'] = $usuario;
$_SESSION['email'] = $email;
$_SESSION['imagen'] = $imagen;

$volver($fotoNueva ? 'foto' : 'ok');
