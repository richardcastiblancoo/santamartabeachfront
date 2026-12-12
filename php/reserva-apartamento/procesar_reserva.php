<?php
declare(strict_types=1);

/**
 * Procesa una solicitud de reserva (formulario de reservar.php y de la reserva exprés del huésped).
 *
 * Seguridad:
 *  - Token CSRF (lo verifica app/bootstrap.php) y límite de solicitudes por IP.
 *  - Fechas validadas y disponibilidad comprobada dentro de una transacción (sin dobles reservas).
 *  - El PRECIO se calcula aquí con el precio de la base de datos; nunca se confía en el navegador.
 *  - Documentos de identidad: solo JPG/PNG/WEBP/PDF reales, nombre aleatorio y guardados en
 *    storage/documentos (carpeta privada, solo el administrador los ve a través de ver_documento.php).
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once APP_DIR . '/Services/reserva_mailer.php';
require_once APP_DIR . '/Views/reserva/campos.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Upload;
use App\Models\Reserva;
use App\Services\Turnstile;

Http::requireMethod('POST');

$id_apartamento = (int) ($_POST['id_apartamento'] ?? 0);
$isEmbed = ($_POST['embed'] ?? '') === '1';

$volver = static function (string $error) use ($id_apartamento, $isEmbed): never {
    $q = http_build_query([
        'id' => $id_apartamento, 'error' => $error,
        'checkin' => (string) ($_POST['checkin'] ?? ''), 'checkout' => (string) ($_POST['checkout'] ?? ''),
        'adults' => (int) ($_POST['adults'] ?? 1), 'children' => (int) ($_POST['children'] ?? 0), 'infants' => (int) ($_POST['infants'] ?? 0),
    ]);
    Http::redirect($isEmbed ? "../dashboard-huesped/vista_reserva_express.php?$q" : "reservar.php?$q");
};

// Máximo 5 solicitudes de reserva por IP cada hora
RateLimiter::throttle('reserva:' . Http::clientIp(), 5, 3600);

// Formulario público (reservar.php): aceptar la política y pasar el captcha de Cloudflare.
// La reserva exprés del huésped (embed) exige sesión iniciada y no los lleva.
if (!$isEmbed) {
    if (($_POST['acepta_politicas'] ?? '') !== '1') {
        $volver('politicas');
    }
    if (!Turnstile::verify($_POST['cf-turnstile-response'] ?? null)) {
        $volver('captcha');
    }
}

// 1. Datos básicos
$checkin = (string) ($_POST['checkin'] ?? '');
$checkout = (string) ($_POST['checkout'] ?? '');
$adults = max(1, min(30, (int) ($_POST['adults'] ?? 1)));
$children = max(0, min(30, (int) ($_POST['children'] ?? 0)));
$infants = max(0, min(10, (int) ($_POST['infants'] ?? 0)));
$guideDog = (int) (($_POST['guideDog'] ?? '0') === '1' || ($_POST['guideDog'] ?? '') === 'true');

$nombre = mb_substr(trim((string) ($_POST['nombre'] ?? '')), 0, 100);
$apellido = mb_substr(trim((string) ($_POST['apellido'] ?? '')), 0, 100);
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

if ($nombre === '' || $apellido === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $volver('datos');
}

$fechas = Reserva::parseFechas($checkin, $checkout);
if ($fechas === null) {
    $volver('fechas');
}
[, , $noches] = $fechas;

$form = rf_leer_formulario();
$metodo_pago = $form['metodo_pago'];
$telefono = $form['telefono'];
$identificacion = $form['identificacion'];
$banco_detalle = $form['banco_detalle'];
$cuenta_banco = $form['cuenta_devolucion'];

$lista_huespedes = is_array($_POST['huespedes'] ?? null) ? array_slice($_POST['huespedes'], 0, 30) : [];
$huespedes_nombres = mb_substr(implode(', ', array_filter(array_map(
    static fn($n) => mb_substr(trim((string) $n), 0, 80),
    $lista_huespedes
))), 0, 2000);

// 2. Apartamento y precio REAL desde la base de datos
$st = pdo()->prepare('SELECT id, titulo, precio FROM apartamentos WHERE id = ?');
$st->execute([$id_apartamento]);
$apto = $st->fetch();
if (!$apto) {
    $volver('apartamento');
}
$total_price = Reserva::calcularTotal((float) $apto['precio'], $noches);

// 3. Validar documentos ANTES de guardar nada
$archivos = Upload::files('documento_id');
if (count($archivos) > Reserva::MAX_DOCUMENTOS) {
    $volver('documentos');
}

$documentos_subidos = [];
$pdo = pdo();
try {
    $pdo->beginTransaction();

    // 4. Disponibilidad con bloqueo (evita que dos personas reserven las mismas fechas a la vez)
    $pdo->prepare('SELECT id FROM apartamentos WHERE id = ? FOR UPDATE')->execute([$id_apartamento]);
    if (Reserva::haySolapamiento($id_apartamento, $checkin, $checkout, true)) {
        $pdo->rollBack();
        $volver('fechas');
    }

    foreach ($archivos as $archivo) {
        $documentos_subidos[] = Upload::store($archivo, Reserva::documentosDir(), Upload::DOCUMENTS, 8 * 1024 * 1024, 'doc');
    }

    // 5. Guardar la reserva
    $usuario_id = Auth::id();
    $pdo->prepare(
        'INSERT INTO reservas (usuario_id, fecha_inicio, fecha_fin, total, apartamento_id, nombre_cliente, apellido_cliente,
            email_cliente, telefono, identificacion, huespedes_nombres, documento_ruta, cuenta_devolucion, banco_detalle,
            fecha_checkin, fecha_checkout, adultos, ninos, bebes, perro_guia, precio_total, estado, metodo_pago)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $usuario_id, $checkin, $checkout, $total_price, $id_apartamento, $nombre, $apellido,
        $email, $telefono, $identificacion, $huespedes_nombres, implode(',', $documentos_subidos), $cuenta_banco, $banco_detalle,
        $checkin, $checkout, $adults, $children, $infants, $guideDog, $total_price, 'pendiente', $metodo_pago,
    ]);
    $id_reserva = (int) $pdo->lastInsertId();
    $pdo->commit();
} catch (RuntimeException $e) {
    // Error de archivo (tipo o tamaño no permitido): deshacer todo y borrar lo subido
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($documentos_subidos as $doc) {
        Upload::deleteInside(Reserva::documentosDir(), $doc);
    }
    Session::flash('reserva_error', $e->getMessage());
    $volver('documentos');
}

// 6. Correos
$datosReservaCorreo = [
    'id_reserva' => $id_reserva,
    'nombre' => $nombre,
    'apellido' => $apellido,
    'email' => $email,
    'telefono' => $telefono,
    'identificacion' => $identificacion,
    'huespedes_nombres' => $huespedes_nombres,
    'cuenta_banco' => $cuenta_banco,
    'banco_detalle' => $banco_detalle,
    'checkin' => $checkin,
    'checkout' => $checkout,
    'guideDog' => $guideDog,
    'total_price' => $total_price,
    'metodo_pago' => $metodo_pago,
    'nombre_apartamento' => $apto['titulo'],
    'whatsapp' => $form['whatsapp'],
    'extra' => $form['extra'],
    'banco' => $form['banco'],
    'devolucion' => $form['devolucion'],
];
$rutasAdjuntas = array_map(static fn(string $f): string => Reserva::documentosDir() . '/' . $f, $documentos_subidos);

if (!enviarCorreoNuevaReservaHuesped($datosReservaCorreo)) {
    error_log('No se pudo enviar el correo inicial al huésped de la reserva #' . $id_reserva);
}
if (!enviarCorreoNuevaReservaAdmin($datosReservaCorreo, $rutasAdjuntas)) {
    error_log('No se pudo enviar el correo al administrador de la reserva #' . $id_reserva);
}

// La página de confirmación solo muestra reservas creadas en esta sesión (evita ver reservas ajenas cambiando el id)
$_SESSION['reservas_creadas'] = array_slice(array_merge($_SESSION['reservas_creadas'] ?? [], [$id_reserva]), -20);

Http::redirect('reserva_exitosa.php?' . http_build_query(['id' => $id_reserva] + ($isEmbed ? ['embed' => 1] : [])));
