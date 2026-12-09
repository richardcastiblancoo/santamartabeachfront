<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

/*
 * Devuelve las traducciones de un idioma en JSON: /lang/i18n.php?l=en
 * Lo usa js/i18n.js para cambiar de idioma sin recargar la página.
 * El navegador lo guarda en caché; si cambia include/i18n.php, cambia el ETag.
 */

require __DIR__ . '/../include/i18n.php';

$lang = strtolower((string) ($_GET['l'] ?? I18N_DEFAULT));
if (!in_array($lang, I18N_LANGS, true)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":"unknown language"}';
    exit;
}

$source = __DIR__ . '/../include/i18n.php';
$etag   = '"' . $lang . '-' . filemtime($source) . '"';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=86400');
header('ETag: ' . $etag);
header('X-Robots-Tag: noindex');

if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}

echo json_encode(i18n_strings()[$lang], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
