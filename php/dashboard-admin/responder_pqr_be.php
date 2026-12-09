<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();
include '../../auth/conexion_be.php';

// Si la petición viene del formulario con fetch, se responde en JSON; si no, se vuelve a pqr.php con ?aviso=
$es_fetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

function responder(string $codigo, array $extra = []): void
{
    global $es_fetch;
    if ($es_fetch) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $codigo === 'resp_ok', 'codigo' => $codigo] + $extra);
    } else {
        header('Location: pqr.php?aviso=' . $codigo);
    }
    exit;
}

if (!isset($_SESSION['usuario']) || !in_array($_SESSION['rol'] ?? '', ['Admin', 'admin'], true)) {
    if ($es_fetch) {
        http_response_code(401);
        responder('sesion');
    }
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pqr.php");
    exit;
}

$pqr_id = (int) ($_POST['pqr_id'] ?? 0);
$mensaje = trim((string) ($_POST['mensaje'] ?? ''));
$estado = (string) ($_POST['estado'] ?? '');
$admin_id = (int) $_SESSION['id'];

if ($mensaje === '') {
    responder('resp_vacia');
}
if (!in_array($estado, ['Pendiente', 'En Progreso', 'Resuelto'], true)) {
    $estado = 'En Progreso';
}

$stmt = $conn->prepare("SELECT id FROM pqr WHERE id = ?");
$stmt->bind_param('i', $pqr_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    responder('pqr_no_existe');
}
$stmt->close();

// Archivo adjunto opcional (PDF, JPG o PNG, máximo 5 MB)
$archivo_path = null;
if (isset($_FILES['adjunto']) && $_FILES['adjunto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['adjunto'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 5 * 1024 * 1024) {
        responder('adjunto_grande');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        responder('adjunto_error');
    }
    // Tipo REAL del archivo (no la extensión que manda el navegador)
    $tipos = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!isset($tipos[$mime]) || !is_uploaded_file($f['tmp_name'])) {
        responder('adjunto_tipo');
    }
    $ext = $tipos[$mime];
    $destino = __DIR__ . '/../../assets/archivos/pqr/';
    if (!is_dir($destino)) {
        mkdir($destino, 0755, true);
    }
    $nuevo_nombre = 'pqr_' . $pqr_id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $destino . $nuevo_nombre)) {
        responder('adjunto_error');
    }
    $archivo_path = 'assets/archivos/pqr/' . $nuevo_nombre;
}

$stmt = $conn->prepare("INSERT INTO respuestas_pqr (pqr_id, admin_id, mensaje, archivo) VALUES (?, ?, ?, ?)");
$stmt->bind_param('iiss', $pqr_id, $admin_id, $mensaje, $archivo_path);
if (!$stmt->execute()) {
    responder('error');
}
$stmt->close();

$stmt = $conn->prepare("UPDATE pqr SET estado = ? WHERE id = ?");
$stmt->bind_param('si', $estado, $pqr_id);
$stmt->execute();
$stmt->close();

responder('resp_ok', ['pqr_id' => $pqr_id, 'estado' => $estado]);
