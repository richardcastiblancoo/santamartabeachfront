<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Upload;

/** Apartamentos y su galería multimedia. */
final class Apartamento
{
    public static function imagenesDir(): string
    {
        return APP_ROOT . '/assets/img/apartamentos';
    }

    public static function videosDir(): string
    {
        return APP_ROOT . '/assets/video/apartamentos';
    }

    public static function pdfDir(): string
    {
        return APP_ROOT . '/assets/pdf';
    }

    public static function find(int $id): ?array
    {
        $st = pdo()->prepare('SELECT * FROM apartamentos WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Borra el archivo de un elemento de la galería (solo dentro de su carpeta). */
    private static function deleteMediaFile(string $tipo, ?string $ruta): void
    {
        if (!$ruta) {
            return;
        }
        $dir = $tipo === 'video' ? self::videosDir() : self::imagenesDir();
        Upload::deleteInside($dir, basename($ruta));
    }

    public static function deleteMedia(int $id): bool
    {
        $st = pdo()->prepare('SELECT tipo, ruta FROM galeria_apartamentos WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            return false;
        }
        pdo()->prepare('DELETE FROM galeria_apartamentos WHERE id = ?')->execute([$id]);
        self::deleteMediaFile((string) $row['tipo'], $row['ruta']);
        return true;
    }

    /** Borra el apartamento, su galería y sus archivos. */
    public static function delete(int $id): bool
    {
        $apto = self::find($id);
        if (!$apto) {
            return false;
        }
        $st = pdo()->prepare('SELECT tipo, ruta FROM galeria_apartamentos WHERE apartamento_id = ?');
        $st->execute([$id]);
        $galeria = $st->fetchAll();

        pdo()->prepare('DELETE FROM apartamentos WHERE id = ?')->execute([$id]); // la galería se borra en cascada

        foreach ($galeria as $g) {
            self::deleteMediaFile((string) $g['tipo'], $g['ruta']);
        }
        if (!empty($apto['imagen_principal'])) {
            Upload::deleteInside(self::imagenesDir(), basename((string) $apto['imagen_principal']));
        }
        if (!empty($apto['pdf'])) {
            Upload::deleteInside(self::pdfDir(), basename((string) $apto['pdf']));
        }
        return true;
    }
}
