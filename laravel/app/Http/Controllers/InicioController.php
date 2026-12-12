<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/** Página principal (un solo archivo para los 5 idiomas). */
class InicioController extends Controller
{
    public function index()
    {
        // Idioma: ?lang=xx → cookie "lang" → español
        $lang = i18n_lang(i18n_detect());

        $apartamentos = array_map(fn ($r) => (array) $r, DB::select(
            'SELECT a.*, COALESCE(AVG(r.calificacion), 0) AS promedio_calificacion, COUNT(r.id) AS total_resenas
             FROM apartamentos a
             LEFT JOIN resenas r ON a.id = r.apartamento_id
             GROUP BY a.id
             ORDER BY a.fecha_creacion DESC LIMIT 6'
        ));

        // Las 3 primeras fotos de la galería de cada apartamento
        $galerias = [];
        foreach ($apartamentos as $a) {
            $galerias[(int) $a['id']] = DB::table('galeria_apartamentos')
                ->where('apartamento_id', $a['id'])->where('tipo', 'imagen')
                ->orderBy('orden')->limit(3)->pluck('ruta')->all();
        }

        return response()
            ->view('inicio', compact('lang', 'apartamentos', 'galerias'))
            ->header('Vary', 'Cookie')
            ->header('Content-Language', $lang);
    }
}
