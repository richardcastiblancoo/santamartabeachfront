<?php
declare(strict_types=1);

/*
 * Avatar por defecto: un círculo dorado con las iniciales, generado aquí mismo en SVG.
 * Reemplaza a servicios externos (ui-avatars, liara) para no enviarles los nombres de los usuarios.
 * Uso: /php/avatar.php?name=Nombre%20Apellido
 */
$nombre = trim(preg_replace('/\s+/u', ' ', (string) ($_GET['name'] ?? '')) ?? '');
$iniciales = '';
foreach (array_slice(explode(' ', $nombre), 0, 2) as $parte) {
    if ($parte !== '') {
        $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
    }
}
$iniciales = htmlspecialchars($iniciales !== '' ? $iniciales : '?', ENT_QUOTES | ENT_XML1, 'UTF-8');

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=604800');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" fill="#d4af37"/><text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,Arial,sans-serif" font-size="52" font-weight="700" fill="#0b0b0b">$iniciales</text></svg>
SVG;
