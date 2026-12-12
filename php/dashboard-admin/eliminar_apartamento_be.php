<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Models\Apartamento;

Auth::requireAdmin();
Http::requireMethod('POST'); // borrar nunca por GET

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0 || !Apartamento::delete($id)) {
    Session::flash('admin_error', 'El apartamento no existe.');
    Http::redirect('apartamentos.php');
}

Session::flash('admin_ok', 'Apartamento eliminado exitosamente.');
Http::redirect('apartamentos.php');
