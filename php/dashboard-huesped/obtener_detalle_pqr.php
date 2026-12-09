<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

/** Valores como texto (igual que devolvía mysqli_query), para que el JSON no cambie. */
$comoTexto = static fn(array $fila): array => array_map(
    static fn($v) => $v === null ? null : (string) $v,
    $fila
);

if (isset($_GET['id'])) {
    $pqr_id = intval($_GET['id']);
    $usuario_id = (int) $_SESSION['id'];

    // Verificar que la PQR pertenece al usuario
    $stPqr = pdo()->prepare('SELECT * FROM pqr WHERE id = ? AND usuario_id = ?');
    $stPqr->execute([$pqr_id, $usuario_id]);
    $pqr = $stPqr->fetch();

    if ($pqr) {
        // Obtener respuestas
        $stResp = pdo()->prepare(
            'SELECT r.*, u.nombre, u.apellido, u.imagen
             FROM respuestas_pqr r
             JOIN usuarios u ON r.admin_id = u.id
             WHERE r.pqr_id = ?
             ORDER BY r.fecha_respuesta ASC'
        );
        $stResp->execute([$pqr_id]);
        $respuestas = array_map($comoTexto, $stResp->fetchAll());

        echo json_encode([
            'pqr' => $comoTexto($pqr),
            'respuestas' => $respuestas
        ]);
    } else {
        echo json_encode(['error' => 'PQR no encontrada o acceso denegado']);
    }
} else {
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>