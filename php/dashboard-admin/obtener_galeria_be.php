<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $sql = "SELECT id, tipo, ruta, orden FROM galeria_apartamentos WHERE apartamento_id = ? ORDER BY orden ASC";
    $stmt = pdo()->prepare($sql);
    $stmt->execute([$id]);
    $galeria = $stmt->fetchAll();

    echo json_encode($galeria);
}
?>