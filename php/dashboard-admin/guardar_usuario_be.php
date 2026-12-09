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

$datos = [
    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
    'apellido' => trim((string) ($_POST['apellido'] ?? '')),
    'usuario' => trim((string) ($_POST['usuario'] ?? '')),
    'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
    'password' => (string) ($_POST['password'] ?? ''),
];
$rol = Usuario::normalizeRole($_POST['rol'] ?? '');

$error = Usuario::validate($datos, true);
if ($error === null && Usuario::existsUsuarioOrEmail($datos['usuario'], $datos['email'])) {
    $error = 'El usuario o correo electrónico ya están registrados.';
}

$imagen = null;
if ($error === null && Upload::has('imagen')) {
    try {
        $archivo = Upload::store(Upload::files('imagen')[0], APP_ROOT . '/assets/img/usuarios', Upload::IMAGES, 5 * 1024 * 1024, 'user');
        $imagen = 'assets/img/usuarios/' . $archivo;
    } catch (RuntimeException $e) {
        $error = 'Imagen: ' . $e->getMessage();
    }
}

if ($error !== null) {
    Session::flash('admin_error', $error);
    Http::redirect('usuarios.php');
}

pdo()->prepare('INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, imagen, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)')
    ->execute([$datos['nombre'], $datos['apellido'], $datos['usuario'], $datos['email'], password_hash($datos['password'], PASSWORD_DEFAULT), $rol, $imagen]);

Session::flash('admin_ok', 'Usuario registrado exitosamente.');
Http::redirect('usuarios.php');
