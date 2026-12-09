<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();
include '../../auth/conexion_be.php';

// Vuelve al panel con un código que muestra la alerta animada
function volver($codigo) {
    header('Location: huesped.php?aviso=' . $codigo);
    exit();
}

if (!isset($_SESSION['usuario'], $_SESSION['id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: huesped.php");
    exit();
}

$usuario_id = (int) $_SESSION['id'];
$tipo = trim((string) ($_POST['tipo'] ?? ''));
$asunto = mb_substr(trim((string) ($_POST['asunto'] ?? '')), 0, 100);
$mensaje = mb_substr(trim((string) ($_POST['mensaje'] ?? '')), 0, 5000);

// Máximo 10 solicitudes por hora por usuario
App\Core\RateLimiter::throttle('pqr:' . $usuario_id, 10, 3600);

if ($asunto === '' || $mensaje === '' || !in_array($tipo, ['Petición', 'Queja', 'Reclamo', 'Sugerencia'], true)) {
    volver('falta');
}

$stmt = $conn->prepare("INSERT INTO pqr (usuario_id, tipo, asunto, mensaje) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $usuario_id, $tipo, $asunto, $mensaje);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

volver($ok ? 'pqr_ok' : 'error');
