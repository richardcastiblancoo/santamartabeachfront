<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Subida segura de archivos.
 *  - Comprueba el tipo REAL del archivo (finfo), no la extensión ni el tipo que manda el navegador.
 *  - Lista blanca de tipos por uso (imagen, documento, video).
 *  - Nombre aleatorio generado en el servidor (nunca el nombre original).
 *  - Para imágenes verifica que de verdad se puedan decodificar.
 */
final class Upload
{
    public const IMAGES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif',
    ];
    public const DOCUMENTS = self::IMAGES + ['application/pdf' => 'pdf'];
    public const PDF = ['application/pdf' => 'pdf'];
    public const VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    /**
     * @param array  $file      Un elemento de $_FILES (o uno normalizado de files()).
     * @param string $destDir   Carpeta destino absoluta.
     * @param array  $allowed   Mapa mime => extensión permitido.
     * @param int    $maxBytes  Tamaño máximo.
     * @param string $prefix    Prefijo del nombre generado.
     * @return string Nombre del archivo guardado (sin carpeta).
     */
    public static function store(array $file, string $destDir, array $allowed, int $maxBytes, string $prefix = 'f'): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo es demasiado grande',
                UPLOAD_ERR_NO_FILE => 'No se envió ningún archivo',
                default => 'Error al subir el archivo',
            });
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) {
            throw new RuntimeException('Archivo no válido');
        }
        $size = (int) filesize($tmp);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('El archivo supera el tamaño máximo de ' . round($maxBytes / 1048576, 1) . ' MB');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Tipo de archivo no permitido');
        }
        if (str_starts_with($mime, 'image/') && $mime !== 'image/avif' && @getimagesize($tmp) === false) {
            throw new RuntimeException('La imagen está dañada o no es válida');
        }

        if (!is_dir($destDir) && !mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            throw new RuntimeException('No se pudo crear la carpeta de destino');
        }
        $prefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'f';
        $name = $prefix . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $name)) {
            throw new RuntimeException('No se pudo guardar el archivo');
        }
        return $name;
    }

    /** Convierte $_FILES['campo'] con múltiples archivos (name[]) en una lista de archivos. */
    public static function files(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || !isset($f['name'])) {
            return [];
        }
        if (!is_array($f['name'])) {
            return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$f];
        }
        $out = [];
        foreach (array_keys($f['name']) as $i) {
            if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }

    public static function has(string $field): bool
    {
        return self::files($field) !== [];
    }

    /**
     * Borra un archivo solo si está dentro de la carpeta base indicada
     * (evita borrar archivos arbitrarios con rutas tipo ../../).
     */
    public static function deleteInside(string $baseDir, string $relativePath): bool
    {
        $base = realpath($baseDir);
        $full = realpath(rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\'));
        if ($base === false || $full === false || !is_file($full)) {
            return false;
        }
        if (!str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
            return false;
        }
        return @unlink($full);
    }
}
