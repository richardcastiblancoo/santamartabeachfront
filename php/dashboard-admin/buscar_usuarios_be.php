<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Models\Usuario;

Auth::requireAdmin();
Http::requireMethod('POST');

$search = (string) ($_POST['search'] ?? '');
$role = in_array($_POST['role'] ?? 'all', ['all', 'guest', 'admin'], true) ? (string) $_POST['role'] : 'all';

$usuarios = Usuario::search($search, $role, 20);

header('Content-Type: text/html; charset=utf-8');
if (!$usuarios) {
    echo '<tr><td colspan="7" class="px-6 py-4 text-center text-text-secondary">No se encontraron usuarios.</td></tr>';
    exit;
}
foreach ($usuarios as $row) {
    include APP_DIR . '/Views/admin/usuario_fila.php';
}
