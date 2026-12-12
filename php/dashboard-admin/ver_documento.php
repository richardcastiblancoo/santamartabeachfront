<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Models\Reserva;

/*
 * Muestra un documento de identidad de una reserva. Solo para administradores.
 * Los documentos están en storage/documentos, carpeta que el servidor web nunca sirve directamente.
 */
Auth::requireAdmin();

$archivo = basename((string) ($_GET['f'] ?? ''));
if (!preg_match('/^[A-Za-z0-9_.-]{1,120}$/', $archivo)) {
    Http::abort(404, 'Documento no encontrado');
}

// Solo se entregan documentos que de verdad pertenecen a alguna reserva
$st = pdo()->prepare('SELECT 1 FROM reservas WHERE FIND_IN_SET(?, REPLACE(documento_ruta, \' \', \'\')) > 0 LIMIT 1');
$st->execute([$archivo]);
if (!$st->fetchColumn()) {
    Http::abort(404, 'Documento no encontrado');
}

$ruta = Reserva::documentosDir() . '/' . $archivo;
if (!is_file($ruta)) {
    Http::abort(404, 'Documento no encontrado');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta) ?: 'application/octet-stream';
$permitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'application/pdf'];
if (!in_array($mime, $permitidos, true)) {
    // Archivos antiguos de tipo desconocido: se descargan, nunca se muestran en el navegador
    $mime = 'application/octet-stream';
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($ruta));
header('Content-Disposition: ' . ($mime === 'application/octet-stream' ? 'attachment' : 'inline') . '; filename="' . $archivo . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
readfile($ruta);
