<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'admin')) {
    echo json_encode(['success' => false]);
    exit();
}

$pdo = pdo();

// Contar PQRs pendientes (Nuevas). Se devuelve como texto, igual que antes con mysqli.
$count = (string) $pdo->query("SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'")->fetchColumn();

// Obtener las últimas 5 PQRs pendientes para el dropdown
$sql_latest = "SELECT pqr.*, usuarios.nombre, usuarios.apellido, usuarios.imagen, usuarios.email
               FROM pqr
               JOIN usuarios ON pqr.usuario_id = usuarios.id
               WHERE pqr.estado = 'Pendiente'
               ORDER BY pqr.fecha_creacion DESC
               LIMIT 5";

// Valores como texto (mysqli->query los devolvía así) para que el JSON no cambie
$notifications = array_map(
    static fn(array $r): array => array_map(static fn($v) => $v === null ? null : (string) $v, $r),
    $pdo->query($sql_latest)->fetchAll()
);

echo json_encode([
    'success' => true,
    'count' => $count,
    'notifications' => $notifications
]);
?>