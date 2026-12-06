<?php
session_start();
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
$asunto = trim((string) ($_POST['asunto'] ?? ''));
$mensaje = trim((string) ($_POST['mensaje'] ?? ''));

if ($asunto === '' || $mensaje === '' || $tipo === '') {
    volver('falta');
}

$stmt = $conn->prepare("INSERT INTO pqr (usuario_id, tipo, asunto, mensaje) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isss", $usuario_id, $tipo, $asunto, $mensaje);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

volver($ok ? 'pqr_ok' : 'error');
