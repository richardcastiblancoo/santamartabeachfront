<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();
include '../../auth/conexion_be.php';

if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'admin')) {
    echo json_encode([]);
    exit();
}

if (!isset($_GET['pqr_id'])) {
    echo json_encode([]);
    exit();
}

$st = pdo()->prepare('SELECT r.id, r.pqr_id, r.admin_id, r.mensaje, r.archivo, r.fecha_respuesta, u.nombre, u.apellido, u.imagen
        FROM respuestas_pqr r
        LEFT JOIN usuarios u ON r.admin_id = u.id
        WHERE r.pqr_id = ?
        ORDER BY r.fecha_respuesta ASC');
$st->execute([(int) $_GET['pqr_id']]);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
