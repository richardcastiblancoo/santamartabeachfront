<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();

// Vuelve al panel con un código que muestra la alerta animada
function volver($codigo) {
    header('Location: huesped.php?aviso=' . $codigo);
    exit();
}

if (!isset($_SESSION['id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: huesped.php");
    exit();
}

$usuario_id = (int) $_SESSION['id'];
$mensaje = mb_substr(trim((string) ($_POST['mensaje'] ?? '')), 0, 3000);
App\Core\RateLimiter::throttle('sugerencia:' . $usuario_id, 10, 3600);

if ($mensaje === '') {
    volver('falta');
}

$ok = pdo()->prepare('INSERT INTO sugerencias (usuario_id, mensaje) VALUES (?, ?)')
    ->execute([$usuario_id, $mensaje]);

volver($ok ? 'sug_ok' : 'error');
