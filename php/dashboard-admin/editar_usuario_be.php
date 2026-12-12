<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\Upload;
use App\Models\Usuario;

Auth::requireAdmin();
Http::requireMethod('POST');

$id = (int) ($_POST['id'] ?? 0);
$actual = $id > 0 ? Usuario::find($id) : null;
if (!$actual) {
    Session::flash('admin_error', 'El usuario no existe.');
    Http::redirect('usuarios.php');
}

$datos = [
    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
    'apellido' => trim((string) ($_POST['apellido'] ?? '')),
    'usuario' => trim((string) ($_POST['usuario'] ?? '')),
    'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
    'password' => (string) ($_POST['password'] ?? ''), // opcional al editar
];
$rol = Usuario::normalizeRole($_POST['rol'] ?? '');

$error = Usuario::validate($datos, false);
if ($error === null && Usuario::existsUsuarioOrEmail($datos['usuario'], $datos['email'], $id)) {
    $error = 'El usuario o correo electrónico ya están registrados por otro usuario.';
}
// Un administrador no puede quitarse a sí mismo el rol (evita quedarse sin acceso)
if ($error === null && $id === Auth::id() && $rol !== 'Admin') {
    $error = 'No puedes quitarte el rol de administrador a ti mismo.';
}

$imagen = $actual['imagen'];
if ($error === null && Upload::has('imagen')) {
    try {
        $archivo = Upload::store(Upload::files('imagen')[0], APP_ROOT . '/assets/img/usuarios', Upload::IMAGES, 5 * 1024 * 1024, 'user');
        if ($old = Usuario::photoFile($actual['imagen'])) {
            Upload::deleteInside(APP_ROOT . '/assets/img/usuarios', $old);
        }
        $imagen = 'assets/img/usuarios/' . $archivo;
    } catch (RuntimeException $e) {
        $error = 'Imagen: ' . $e->getMessage();
    }
}

if ($error !== null) {
    Session::flash('admin_error', $error);
    Http::redirect('usuarios.php');
}

pdo()->prepare('UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, rol = ?, imagen = ? WHERE id = ?')
    ->execute([$datos['nombre'], $datos['apellido'], $datos['usuario'], $datos['email'], $rol, $imagen, $id]);
if ($datos['password'] !== '') {
    Usuario::updatePassword($id, $datos['password']);
}

if ($id === Auth::id()) {
    $_SESSION['nombre'] = $datos['nombre'];
    $_SESSION['apellido'] = $datos['apellido'];
    $_SESSION['usuario'] = $datos['usuario'];
    $_SESSION['email'] = $datos['email'];
    $_SESSION['rol'] = $rol;
    $_SESSION['imagen'] = $imagen;
}

Session::flash('admin_ok', 'Usuario actualizado exitosamente.');
Http::redirect('usuarios.php');
