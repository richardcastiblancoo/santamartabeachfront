<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Models\Apartamento;

Auth::requireAdmin();
Http::requireMethod('POST');

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    Http::json(['success' => false, 'message' => 'ID no proporcionado'], 400);
}

Http::json(Apartamento::deleteMedia($id)
    ? ['success' => true]
    : ['success' => false, 'message' => 'Archivo no encontrado'], 200);
