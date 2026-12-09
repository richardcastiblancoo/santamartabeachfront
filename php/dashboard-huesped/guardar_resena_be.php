<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;

/*
 * Guarda una reseña. Solo puede reseñar quien tiene una estadía CONFIRMADA y ya TERMINADA
 * en ese apartamento, y una reseña por cada estadía (evita reseñas falsas o repetidas).
 * Responde JSON a fetch() (página del apartamento) y redirige en formularios normales (panel).
 */
Auth::requireLogin();
Http::requireMethod('POST');

$responder = static function (string $codigo, string $mensaje = ''): never {
    if (Http::wantsJson()) {
        Http::json(['success' => $codigo === 'res_ok', 'message' => $mensaje]);
    }
    Http::redirect('huesped.php?aviso=' . rawurlencode($codigo));
};

$usuarioId = (int) Auth::id();
$apartamentoId = (int) ($_POST['id_apartamento'] ?? 0);
$calificacion = (int) ($_POST['calificacion'] ?? 0);
$comentario = mb_substr(trim((string) ($_POST['comentario'] ?? '')), 0, 2000);

if ($apartamentoId <= 0) {
    $responder('falta', 'Falta el apartamento');
}
if ($calificacion < 1 || $calificacion > 5) {
    $responder('estrellas', 'Selecciona de 1 a 5 estrellas');
}

// Estadías terminadas del usuario en este apartamento (por cuenta o por su correo)
$st = pdo()->prepare(
    "SELECT COUNT(*) FROM reservas
     WHERE apartamento_id = ? AND estado IN ('confirmada', 'finalizada') AND fecha_checkout <= CURDATE()
       AND (usuario_id = ? OR LOWER(email_cliente) = LOWER(?))"
);
$st->execute([$apartamentoId, $usuarioId, (string) ($_SESSION['email'] ?? '')]);
$estadias = (int) $st->fetchColumn();

$st = pdo()->prepare('SELECT COUNT(*) FROM resenas WHERE apartamento_id = ? AND usuario_id = ?');
$st->execute([$apartamentoId, $usuarioId]);
$resenas = (int) $st->fetchColumn();

if ($estadias === 0) {
    $responder('error', 'Solo puedes reseñar un apartamento después de tu estadía');
}
if ($resenas >= $estadias) {
    $responder('error', 'Ya dejaste una reseña por tu estadía');
}

pdo()->prepare('INSERT INTO resenas (apartamento_id, usuario_id, calificacion, comentario) VALUES (?, ?, ?, ?)')
    ->execute([$apartamentoId, $usuarioId, $calificacion, $comentario]);

$responder('res_ok');
