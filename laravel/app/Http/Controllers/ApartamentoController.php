<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ficha pública de un apartamento: /apartamento/{slug} o /php/reserva-apartamento/apartamento.php?id= */
class ApartamentoController extends Controller
{
    public function show(Request $request, ?string $slug = null)
    {
        $isEmbed = $request->query('embed') === '1';

        // Obtener el ID del apartamento por ID o por slug
        $id_apartamento = 0;
        if ($request->query->has('id')) {
            $id_apartamento = intval($request->query('id'));
        } else {
            $slug ??= $request->query('slug');
            if (is_string($slug)) {
                $id_apartamento = (int) (DB::table('apartamentos')->where('slug', mb_substr($slug, 0, 255))->value('id') ?? 0);
            }
        }

        $apartamento = null;
        $resenas = [];
        $resenas_total = 0;
        $resenas_fecha_col = 'fecha_creacion';
        $puede_resenar = false;
        $rangos_ocupados = [];
        $imagenes_galeria = [];
        $videos_galeria = [];

        if ($id_apartamento > 0) {
            // 1. Datos del apartamento y promedio de calificaciones
            $fila = DB::selectOne(
                'SELECT a.*, COALESCE(AVG(r.calificacion), 0) as promedio_calificacion, COUNT(r.id) as total_resenas
                 FROM apartamentos a
                 LEFT JOIN resenas r ON a.id = r.apartamento_id
                 WHERE a.id = ?
                 GROUP BY a.id', [$id_apartamento]);
            $apartamento = $fila ? (array) $fila : null;
        }

        if ($apartamento) {
            // 2. Reseñas
            $resenas = array_map(fn ($r) => (array) $r, DB::select(
                'SELECT r.*, u.nombre, u.apellido, u.imagen
                 FROM resenas r
                 LEFT JOIN usuarios u ON r.usuario_id = u.id
                 WHERE r.apartamento_id = ?
                 ORDER BY r.id DESC', [$id_apartamento]));
            $resenas_total = count($resenas);

            // 3. ¿Puede reseñar? (tuvo una reserva confirmada que ya terminó)
            if ($email = session('email')) {
                $puede_resenar = DB::table('reservas')
                    ->where('email_cliente', $email)
                    ->where('apartamento_id', $id_apartamento)
                    ->where('fecha_checkout', '<', date('Y-m-d'))
                    ->where('estado', 'confirmada')
                    ->exists();
            }

            // 4. Rangos ocupados para el calendario (el día de salida queda disponible)
            $ocupadas = DB::select(
                "SELECT fecha_checkin, fecha_checkout FROM reservas
                 WHERE apartamento_id = ? AND estado <> 'cancelada' AND fecha_checkout > CURDATE()", [$id_apartamento]);
            foreach ($ocupadas as $row) {
                $from = $row->fecha_checkin;
                $to = $row->fecha_checkout;
                if (! $from || ! $to) {
                    continue;
                }
                try {
                    $toMinus = (new \DateTime($to))->modify('-1 day')->format('Y-m-d');
                    if ($toMinus >= $from) {
                        $rangos_ocupados[] = ['from' => $from, 'to' => $toMinus];
                    }
                } catch (\Exception) {
                    continue;
                }
            }

            // 5. Galería (imágenes y videos)
            foreach (DB::table('galeria_apartamentos')->where('apartamento_id', $id_apartamento)->orderBy('orden')->get(['ruta', 'tipo']) as $row) {
                if ($row->tipo === 'video') {
                    $videos_galeria[] = $row->ruta;
                } else {
                    $imagenes_galeria[] = $row->ruta;
                }
            }
        }

        // Idioma inicial (?lang=xx o cookie "lang"); el cambio lo hace js/apartamento-main.js sin recargar
        $lang = i18n_detect();

        return response()->view('reserva.apartamento', compact(
            'isEmbed', 'id_apartamento', 'apartamento', 'resenas', 'resenas_total', 'resenas_fecha_col',
            'puede_resenar', 'rangos_ocupados', 'imagenes_galeria', 'videos_galeria', 'lang'
        ), $apartamento ? 200 : 404) // apartamento inexistente: 404 real para que Google no lo indexe
            ->header('Content-Language', $lang);
    }
}
