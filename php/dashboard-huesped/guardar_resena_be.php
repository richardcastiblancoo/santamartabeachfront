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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: huesped.php");
    exit();
}

$usuario_id = (int) $_SESSION['id'];
$apartamento_id = intval($_POST['id_apartamento'] ?? 0);
$calificacion = intval($_POST['calificacion'] ?? 0);
$comentario = trim((string) ($_POST['comentario'] ?? ''));

if ($apartamento_id <= 0) {
    volver('falta');
}
if ($calificacion < 1 || $calificacion > 5) {
    volver('estrellas');
}

$stmt = $conn->prepare("INSERT INTO resenas (apartamento_id, usuario_id, calificacion, comentario) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $apartamento_id, $usuario_id, $calificacion, $comentario);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

volver($ok ? 'res_ok' : 'error');
