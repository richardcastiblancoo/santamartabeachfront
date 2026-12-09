<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = pdo()->prepare("SELECT * FROM apartamentos WHERE id = ?");
    $stmt->execute([$id]);

    if ($row = $stmt->fetch()) {
        echo json_encode($row);
    } else {
        echo json_encode(['error' => 'Apartamento no encontrado']);
    }
} else {
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>