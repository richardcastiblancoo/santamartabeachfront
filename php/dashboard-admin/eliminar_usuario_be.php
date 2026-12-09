<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\Upload;
use App\Models\Usuario;

Auth::requireAdmin();
Http::requireMethod('POST'); // borrar nunca por GET (un enlace no puede borrar datos)

$id = (int) ($_POST['id'] ?? 0);
if ($id === Auth::id()) {
    Session::flash('admin_error', 'No puedes eliminar tu propia cuenta mientras estás conectado.');
    Http::redirect('usuarios.php');
}

$usuario = $id > 0 ? Usuario::find($id) : null;
if (!$usuario) {
    Session::flash('admin_error', 'El usuario no existe.');
    Http::redirect('usuarios.php');
}

Usuario::deleteCascade($id);
if ($foto = Usuario::photoFile($usuario['imagen'])) {
    Upload::deleteInside(APP_ROOT . '/assets/img/usuarios', $foto);
}

Session::flash('admin_ok', 'Usuario eliminado de forma permanente.');
Http::redirect('usuarios.php');
