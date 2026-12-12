<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Subida segura de archivos (las mismas reglas que el sitio anterior).
 *  - Comprueba el tipo REAL del archivo (finfo), no la extensión ni el tipo que manda el navegador.
 *  - Lista blanca de tipos por uso (imagen, documento, video).
 *  - Nombre aleatorio generado en el servidor (nunca el nombre original).
 *  - Para imágenes verifica que de verdad se puedan decodificar.
 */
class Subida
{
    public const IMAGES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif',
    ];

    public const DOCUMENTS = self::IMAGES + ['application/pdf' => 'pdf'];

    public const PDF = ['application/pdf' => 'pdf'];

    public const VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    /**
     * Guarda el archivo con nombre aleatorio y devuelve ese nombre (sin carpeta).
     *
     * @throws RuntimeException con un mensaje para el usuario si el archivo no es válido
     */
    public static function guardar(UploadedFile $file, string $destDir, array $allowed, int $maxBytes, string $prefix = 'f'): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException(match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo es demasiado grande',
                UPLOAD_ERR_NO_FILE => 'No se envió ningún archivo',
                default => 'Error al subir el archivo',
            });
        }
        $tmp = (string) $file->getRealPath();
        $size = (int) filesize($tmp);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('El archivo supera el tamaño máximo de '.round($maxBytes / 1048576, 1).' MB');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if (! isset($allowed[$mime])) {
            throw new RuntimeException('Tipo de archivo no permitido');
        }
        if (str_starts_with($mime, 'image/') && $mime !== 'image/avif' && @getimagesize($tmp) === false) {
            throw new RuntimeException('La imagen está dañada o no es válida');
        }

        if (! is_dir($destDir) && ! mkdir($destDir, 0755, true) && ! is_dir($destDir)) {
            throw new RuntimeException('No se pudo crear la carpeta de destino');
        }
        $prefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'f';
        $name = $prefix.'_'.bin2hex(random_bytes(12)).'.'.$allowed[$mime];
        try {
            $file->move($destDir, $name);
        } catch (\Throwable) {
            throw new RuntimeException('No se pudo guardar el archivo');
        }

        return $name;
    }

    /** Archivos enviados en un campo (uno o varios: name[]), sin los vacíos. @return UploadedFile[] */
    public static function archivos(\Illuminate\Http\Request $request, string $campo): array
    {
        $f = $request->file($campo);
        $lista = is_array($f) ? $f : ($f ? [$f] : []);

        return array_values(array_filter($lista, fn ($x) => $x instanceof UploadedFile && $x->getError() !== UPLOAD_ERR_NO_FILE));
    }

    /**
     * Borra un archivo solo si está dentro de la carpeta base indicada
     * (evita borrar archivos arbitrarios con rutas tipo ../../).
     */
    public static function borrarDentro(string $baseDir, string $relativePath): bool
    {
        $base = realpath($baseDir);
        $full = realpath(rtrim($baseDir, '/\\').DIRECTORY_SEPARATOR.ltrim($relativePath, '/\\'));
        if ($base === false || $full === false || ! is_file($full)) {
            return false;
        }
        if (! str_starts_with($full, $base.DIRECTORY_SEPARATOR)) {
            return false;
        }

        return @unlink($full);
    }
}
