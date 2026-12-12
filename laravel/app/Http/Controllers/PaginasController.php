<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Páginas informativas: gastronomía, galería, gracias, política, avatar y traducciones. */
class PaginasController extends Controller
{
    public function gastronomia()
    {
        return view('paginas.gastronomia');
    }

    public function galeria()
    {
        return view('paginas.bienvenidosantamarta');
    }

    public function gracias()
    {
        return view('paginas.gracias');
    }

    /** Política de privacidad y términos, en el idioma de la visita. */
    public function politica(Request $request)
    {
        $lang = i18n_detect();
        i18n_lang($lang);
        $L = require app_path("Lang/politica/{$lang}.php");

        $respuesta = response()->view('paginas.politica_privacidad', compact('lang', 'L'))
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Content-Language', $lang)
            ->header('Cache-Control', 'no-cache') // siempre revalida: los cambios se ven al instante
            ->header('Vary', 'Cookie');

        // Recordar la elección para el resto del sitio (mismo formato que js/i18n.js)
        if ($request->has('lang') && $request->cookie('lang') !== $lang) {
            $respuesta->cookie('lang', $lang, 525600, '/', null, null, false, false, 'Lax');
        }

        return $respuesta;
    }

    /**
     * Avatar por defecto: un círculo dorado con las iniciales, generado en SVG.
     * Reemplaza a servicios externos para no enviarles los nombres de los usuarios.
     */
    public function avatar(Request $request)
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) $request->query('name', '')) ?? '');
        $iniciales = '';
        foreach (array_slice(explode(' ', $nombre), 0, 2) as $parte) {
            if ($parte !== '') {
                $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
            }
        }
        $iniciales = htmlspecialchars($iniciales !== '' ? $iniciales : '?', ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" fill="#d4af37"/><text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,Arial,sans-serif" font-size="52" font-weight="700" fill="#0b0b0b">'.$iniciales.'</text></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    /**
     * Traducciones de un idioma en JSON: /lang/i18n.php?l=en
     * Lo usa js/i18n.js para cambiar de idioma sin recargar la página.
     */
    public function traducciones(Request $request)
    {
        $lang = strtolower((string) $request->query('l', I18N_DEFAULT));
        if (! in_array($lang, I18N_LANGS, true)) {
            return response('{"error":"unknown language"}', 404, ['Content-Type' => 'application/json; charset=utf-8']);
        }

        $etag = '"'.$lang.'-'.filemtime(app_path('Lang/i18n.php')).'"';
        $cabeceras = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
            'X-Robots-Tag' => 'noindex',
        ];
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304, $cabeceras);
        }

        return response(json_encode(i18n_strings()[$lang], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, $cabeceras);
    }
}
