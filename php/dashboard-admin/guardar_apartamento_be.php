<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\Upload;
use App\Models\Apartamento;

/*
 * Crea o actualiza un apartamento con su imagen principal, PDF y galería.
 * Los archivos se validan por su tipo REAL (no por la extensión) y se guardan con nombre aleatorio.
 */
Auth::requireAdmin();
Http::requireMethod('POST');

$volver = static function (string $mensaje, bool $ok = false): never {
    Session::flash($ok ? 'admin_ok' : 'admin_error', $mensaje);
    Http::redirect('apartamentos.php');
};

function crearSlug(string $texto): string
{
    $texto = trim($texto);
    $sinTildes = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
    $texto = strtolower($sinTildes !== false ? $sinTildes : $texto);
    $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto) ?? '';
    $texto = trim(preg_replace('/[\s-]+/', '-', $texto) ?? '', '-');
    return $texto !== '' ? substr($texto, 0, 200) : 'apartamento-' . time();
}

$id = (int) ($_POST['id'] ?? 0) ?: null;
$titulo = mb_substr(trim((string) ($_POST['titulo'] ?? '')), 0, 100);
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$precio = (float) ($_POST['precio'] ?? 0);
$ubicacion = mb_substr(trim((string) ($_POST['ubicacion'] ?? '')), 0, 100);
$habitaciones = (int) ($_POST['habitaciones'] ?? 0);
$banos = (int) ($_POST['banos'] ?? 0);
$capacidad = (int) ($_POST['capacidad'] ?? 0);
$cama = max(0, (int) ($_POST['cama'] ?? 0));

$errores = [];
if ($titulo === '') $errores[] = 'El título es obligatorio';
if ($descripcion === '') $errores[] = 'La descripción es obligatoria';
if ($precio <= 0) $errores[] = 'El precio debe ser mayor a 0';
if ($ubicacion === '') $errores[] = 'La ubicación es obligatoria';
if ($habitaciones <= 0) $errores[] = 'El número de habitaciones debe ser mayor a 0';
if ($banos <= 0) $errores[] = 'El número de baños debe ser mayor a 0';
if ($capacidad <= 0) $errores[] = 'La capacidad debe ser mayor a 0';
if ($errores) {
    $volver(implode('. ', $errores) . '.');
}

$actual = $id ? Apartamento::find($id) : null;
if ($id && !$actual) {
    $volver('El apartamento no existe.');
}

// Slug único
$slug = crearSlug($titulo);
$base = $slug;
$st = pdo()->prepare('SELECT 1 FROM apartamentos WHERE slug = ? AND id <> ?');
for ($i = 1; ; $i++) {
    $st->execute([$slug, (int) $id]);
    if (!$st->fetchColumn()) {
        break;
    }
    $slug = $base . '-' . $i;
}

$servicios = is_array($_POST['servicios'] ?? null)
    ? json_encode(array_values(array_map(static fn($s) => mb_substr(trim((string) $s), 0, 80), $_POST['servicios'])), JSON_UNESCAPED_UNICODE)
    : null;

// Imagen principal y PDF
$nuevos = []; // archivos guardados en esta petición (se borran si algo falla)
try {
    $imagen = null;
    if (Upload::has('imagen')) {
        $imagen = Upload::store(Upload::files('imagen')[0], Apartamento::imagenesDir(), Upload::IMAGES, 15 * 1024 * 1024, 'main');
        $nuevos[] = [Apartamento::imagenesDir(), $imagen];
    } elseif (!$id) {
        $volver('Selecciona una imagen principal para el nuevo apartamento.');
    }

    $pdf = null;
    if (Upload::has('pdf')) {
        $pdf = Upload::store(Upload::files('pdf')[0], Apartamento::pdfDir(), Upload::PDF, 20 * 1024 * 1024, 'doc');
        $nuevos[] = [Apartamento::pdfDir(), $pdf];
    }

    $galeriaImg = [];
    foreach (Upload::files('imagenes_galeria') as $f) {
        $galeriaImg[] = $n = Upload::store($f, Apartamento::imagenesDir(), Upload::IMAGES, 15 * 1024 * 1024, 'gal');
        $nuevos[] = [Apartamento::imagenesDir(), $n];
    }
    $galeriaVid = [];
    foreach (Upload::files('videos_galeria') as $f) {
        $galeriaVid[] = $n = Upload::store($f, Apartamento::videosDir(), Upload::VIDEOS, 200 * 1024 * 1024, 'vid');
        $nuevos[] = [Apartamento::videosDir(), $n];
    }
} catch (RuntimeException $e) {
    foreach ($nuevos as [$dir, $n]) {
        Upload::deleteInside($dir, $n);
    }
    $volver('Archivo no válido: ' . $e->getMessage() . '. Imágenes: JPG, PNG, WEBP, GIF. Videos: MP4, WEBM, MOV. Documento: PDF.');
}

$pdo = pdo();
try {
    $pdo->beginTransaction();
    if ($id) {
        $sql = 'UPDATE apartamentos SET titulo = ?, slug = ?, descripcion = ?, precio = ?, ubicacion = ?, habitaciones = ?, banos = ?, capacidad = ?, cama = ?, servicios = ?';
        $params = [$titulo, $slug, $descripcion, $precio, $ubicacion, $habitaciones, $banos, $capacidad, $cama, $servicios];
        if ($imagen) {
            $sql .= ', imagen_principal = ?';
            $params[] = $imagen;
        }
        if ($pdf) {
            $sql .= ', pdf = ?';
            $params[] = $pdf;
        }
        $params[] = $id;
        $pdo->prepare($sql . ' WHERE id = ?')->execute($params);
        $apartamentoId = $id;
    } else {
        $pdo->prepare('INSERT INTO apartamentos (titulo, slug, descripcion, precio, ubicacion, habitaciones, banos, capacidad, cama, imagen_principal, servicios, pdf)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$titulo, $slug, $descripcion, $precio, $ubicacion, $habitaciones, $banos, $capacidad, $cama, $imagen, $servicios, $pdf]);
        $apartamentoId = (int) $pdo->lastInsertId();
    }

    $stGal = $pdo->prepare('INSERT INTO galeria_apartamentos (apartamento_id, tipo, ruta) VALUES (?, ?, ?)');
    foreach ($galeriaImg as $n) {
        $stGal->execute([$apartamentoId, 'imagen', $n]);
    }
    foreach ($galeriaVid as $n) {
        $stGal->execute([$apartamentoId, 'video', $n]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    foreach ($nuevos as [$dir, $n]) {
        Upload::deleteInside($dir, $n);
    }
    error_log('[apartamentos] ' . $e->getMessage());
    $volver(($e->errorInfo[1] ?? 0) === 1062
        ? 'Ya existe un apartamento con ese título. Modifica el título.'
        : 'Error al guardar el apartamento.');
}

// Al reemplazar, borrar los archivos anteriores
if ($actual && $imagen && !empty($actual['imagen_principal'])) {
    Upload::deleteInside(Apartamento::imagenesDir(), basename((string) $actual['imagen_principal']));
}
if ($actual && $pdf && !empty($actual['pdf'])) {
    Upload::deleteInside(Apartamento::pdfDir(), basename((string) $actual['pdf']));
}

$volver($id ? 'Apartamento actualizado exitosamente.' : 'Apartamento publicado exitosamente.', true);
