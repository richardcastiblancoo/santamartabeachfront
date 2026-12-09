<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;

/*
 * Solicitud de un servicio desde el panel del huésped. Se guarda como PQR de tipo "Petición"
 * para que el administrador la vea y la responda en su panel.
 */
Auth::requireLogin();
Http::requireMethod('POST');

$usuarioId = (int) Auth::id();
RateLimiter::throttle('servicio:' . $usuarioId, 10, 3600);

$servicio = mb_substr(trim(preg_replace('/[\r\n]+/', ' ', (string) ($_POST['servicio'] ?? '')) ?? ''), 0, 60);
$mensaje = mb_substr(trim((string) ($_POST['mensaje'] ?? '')), 0, 3000);

if ($servicio === '') {
    Http::redirect('huesped.php?aviso=falta');
}

pdo()->prepare("INSERT INTO pqr (usuario_id, tipo, asunto, mensaje, estado) VALUES (?, 'Petición', ?, ?, 'Pendiente')")
    ->execute([
        $usuarioId,
        mb_substr('Solicitud de Servicio: ' . $servicio, 0, 100),
        "El usuario ha solicitado el servicio de: $servicio\n\nDetalles:\n$mensaje",
    ]);

Http::redirect('huesped.php?aviso=pqr_ok');
