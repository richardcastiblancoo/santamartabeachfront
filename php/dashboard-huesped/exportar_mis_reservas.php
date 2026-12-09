<?php
declare(strict_types=1);

/*
 * Descarga el historial de reservas del huésped que inició sesión (CSV que abre Excel).
 * Solo exporta sus propias reservas: usuario_id = $_SESSION['id'].
 */

require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();

if (!isset($_SESSION['usuario'], $_SESSION['id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

include '../../auth/conexion_be.php';

$usuario_id = (int) $_SESSION['id'];

$stmt = $conn->prepare(
    "SELECT r.id, a.titulo,
            COALESCE(r.fecha_checkin, NULLIF(r.fecha_inicio, '0000-00-00')) AS llegada,
            COALESCE(r.fecha_checkout, NULLIF(r.fecha_fin, '0000-00-00')) AS salida,
            r.adultos, r.ninos, r.bebes, r.huespedes_nombres,
            COALESCE(NULLIF(r.precio_total, 0), r.total, 0) AS total,
            r.metodo_pago, r.estado, r.creado_en
     FROM reservas r
     JOIN apartamentos a ON r.apartamento_id = a.id
     WHERE r.usuario_id = ?
     ORDER BY r.creado_en DESC, r.id DESC"
);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$hoy = date('Y-m-d');

/** Evita que Excel interprete una celda como fórmula (=, +, -, @). */
$celda = static fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="mis-reservas-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel reconoce las tildes

$sep = ';'; // Excel en español usa punto y coma
fputcsv($out, ['N° reserva', 'Apartamento', 'Llegada', 'Salida', 'Noches', 'Adultos', 'Niños', 'Bebés', 'Acompañantes', 'Total (COP)', 'Método de pago', 'Estado', 'Reservado el'], $sep, '"', '');

foreach ($filas as $r) {
    $noches = ($r['llegada'] && $r['salida'])
        ? (int) (new DateTime($r['llegada']))->diff(new DateTime($r['salida']))->days
        : '';
    $estado = strtolower((string) $r['estado']);
    if ($estado === 'confirmada' && $r['salida'] && $r['salida'] < $hoy) {
        $estado = 'finalizada';
    }

    fputcsv($out, array_map($celda, [
        $r['id'],
        $r['titulo'],
        $r['llegada'] ?? '',
        $r['salida'] ?? '',
        $noches,
        $r['adultos'],
        $r['ninos'],
        $r['bebes'],
        $r['huespedes_nombres'] ?? '',
        number_format((float) $r['total'], 0, ',', '.'),
        ucfirst((string) $r['metodo_pago']),
        ucfirst($estado),
        $r['creado_en'],
    ]), $sep, '"', '');
}

fclose($out);
