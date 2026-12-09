<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

// Leer el JSON recibido
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['orden']) && is_array($data['orden'])) {
    $orden = $data['orden'];

    // Preparar la consulta
    $pdo = pdo();
    $sql = "UPDATE galeria_apartamentos SET orden = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);

    if ($stmt) {
        $success = true;
        // Todo el nuevo orden se guarda junto o no se guarda
        $pdo->beginTransaction();
        try {
            foreach ($orden as $item) {
                $id = intval($item['id']);
                $posicion = intval($item['posicion']);

                if (!$stmt->execute([$posicion, $id])) {
                    $success = false;
                    break;
                }
            }
            $success ? $pdo->commit() : $pdo->rollBack();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Orden actualizado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el orden']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error en la preparación de la consulta']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
}
?>
