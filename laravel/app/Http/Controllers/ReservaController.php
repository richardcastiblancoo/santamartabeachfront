<?php

namespace App\Http\Controllers;

use App\Models\Apartamento;
use App\Models\Reserva;
use App\Services\Turnstile;
use App\Support\Subida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Reservar un apartamento: formulario, procesamiento y confirmación. */
class ReservaController extends Controller
{
    /** Formulario de reserva (paso siguiente a elegir fechas en la ficha del apartamento). */
    public function form(Request $request)
    {
        $isEmbed = $request->query('embed') === '1';

        $id_apartamento = intval($request->query('id', 0));
        $checkin = (string) $request->query('checkin', '');
        $checkout = (string) $request->query('checkout', '');
        $adults = intval($request->query('adults', 1));
        $children = intval($request->query('children', 0));
        $infants = intval($request->query('infants', 0));
        $guideDog = $request->query('guideDog') === 'true';

        // Validar datos mínimos: fechas reales, check-in desde hoy y check-out posterior
        $fechas = Reserva::parseFechas($checkin, $checkout);
        if ($id_apartamento <= 0 || $fechas === null) {
            // Fechas vencidas o inválidas: volver al apartamento para elegir otras
            return redirect($id_apartamento > 0 ? '/php/reserva-apartamento/apartamento.php?id='.$id_apartamento : '/');
        }
        $adults = max(1, min(30, $adults));
        $children = max(0, min(30, $children));
        $infants = max(0, min(10, $infants));

        $fila = DB::selectOne(
            'SELECT a.*, COALESCE(AVG(r.calificacion), 0) as promedio_calificacion, COUNT(r.id) as total_resenas
             FROM apartamentos a
             LEFT JOIN resenas r ON a.id = r.apartamento_id
             WHERE a.id = ?
             GROUP BY a.id', [$id_apartamento]);
        if (! $fila) {
            return respuesta_error(404, 'Apartamento no encontrado.');
        }
        $apartamento = (array) $fila;

        return view('reserva.reservar', compact(
            'isEmbed', 'id_apartamento', 'checkin', 'checkout', 'adults', 'children', 'infants', 'guideDog', 'fechas', 'apartamento'
        ));
    }

    /**
     * Procesa una solicitud de reserva (formulario público y reserva exprés del huésped).
     *  - Fechas validadas y disponibilidad comprobada dentro de una transacción (sin dobles reservas).
     *  - El PRECIO se calcula aquí con el precio de la base de datos; nunca se confía en el navegador.
     *  - Documentos de identidad: solo JPG/PNG/WEBP/PDF reales, nombre aleatorio, en storage/documentos (privado).
     */
    public function procesar(Request $request)
    {
        $id_apartamento = (int) $request->input('id_apartamento', 0);
        $isEmbed = $request->input('embed', '') === '1';

        $volver = function (string $error) use ($request, $id_apartamento, $isEmbed) {
            $q = http_build_query([
                'id' => $id_apartamento, 'error' => $error,
                'checkin' => (string) $request->input('checkin', ''), 'checkout' => (string) $request->input('checkout', ''),
                'adults' => (int) $request->input('adults', 1), 'children' => (int) $request->input('children', 0), 'infants' => (int) $request->input('infants', 0),
            ]);

            return redirect($isEmbed ? "/php/dashboard-huesped/vista_reserva_express.php?$q" : "/php/reserva-apartamento/reservar.php?$q");
        };

        // Máximo 5 solicitudes de reserva por IP cada hora
        if ($r = limitar('reserva:'.$request->ip(), 5, 3600)) {
            return $r;
        }

        // Formulario público: aceptar la política y pasar el captcha de Cloudflare.
        // La reserva exprés del huésped (embed) exige sesión iniciada y no los lleva.
        if (! $isEmbed) {
            if ($request->input('acepta_politicas', '') !== '1') {
                return $volver('politicas');
            }
            if (! Turnstile::verify($request->input('cf-turnstile-response'), $request->ip())) {
                return $volver('captcha');
            }
        }

        // 1. Datos básicos
        $checkin = (string) $request->input('checkin', '');
        $checkout = (string) $request->input('checkout', '');
        $adults = max(1, min(30, (int) $request->input('adults', 1)));
        $children = max(0, min(30, (int) $request->input('children', 0)));
        $infants = max(0, min(10, (int) $request->input('infants', 0)));
        $guideDog = (int) ($request->input('guideDog', '0') === '1' || $request->input('guideDog', '') === 'true');

        $nombre = mb_substr(trim((string) $request->input('nombre', '')), 0, 100);
        $apellido = mb_substr(trim((string) $request->input('apellido', '')), 0, 100);
        $email = mb_strtolower(trim((string) $request->input('email', '')));

        if ($nombre === '' || $apellido === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            return $volver('datos');
        }

        $fechas = Reserva::parseFechas($checkin, $checkout);
        if ($fechas === null) {
            return $volver('fechas');
        }
        [, , $noches] = $fechas;

        $form = rf_leer_formulario();

        $lista = is_array($request->input('huespedes')) ? array_slice($request->input('huespedes'), 0, 30) : [];
        $huespedes_nombres = mb_substr(implode(', ', array_filter(array_map(
            static fn ($n) => mb_substr(trim((string) $n), 0, 80),
            $lista
        ))), 0, 2000);

        // 2. Apartamento y precio REAL desde la base de datos
        $apto = Apartamento::query()->find($id_apartamento, ['id', 'titulo', 'precio']);
        if (! $apto) {
            return $volver('apartamento');
        }
        $total_price = Reserva::calcularTotal((float) $apto->precio, $noches);

        // 3. Validar la cantidad de documentos ANTES de guardar nada
        $archivos = Subida::archivos($request, 'documento_id');
        if (count($archivos) > Reserva::MAX_DOCUMENTOS) {
            return $volver('documentos');
        }

        $documentos = [];
        try {
            $id_reserva = DB::transaction(function () use (
                $id_apartamento, $checkin, $checkout, $archivos, &$documentos, $total_price, $nombre, $apellido, $email,
                $form, $huespedes_nombres, $adults, $children, $infants, $guideDog
            ) {
                // 4. Disponibilidad con bloqueo (evita que dos personas reserven las mismas fechas a la vez)
                DB::table('apartamentos')->where('id', $id_apartamento)->lockForUpdate()->first();
                if (Reserva::haySolapamiento($id_apartamento, $checkin, $checkout, true)) {
                    return null;
                }

                foreach ($archivos as $archivo) {
                    $documentos[] = Subida::guardar($archivo, Reserva::documentosDir(), Subida::DOCUMENTS, 8 * 1024 * 1024, 'doc');
                }

                // 5. Guardar la reserva
                return DB::table('reservas')->insertGetId([
                    'usuario_id' => Auth::id(),
                    'fecha_inicio' => $checkin,
                    'fecha_fin' => $checkout,
                    'total' => $total_price,
                    'apartamento_id' => $id_apartamento,
                    'nombre_cliente' => $nombre,
                    'apellido_cliente' => $apellido,
                    'email_cliente' => $email,
                    'telefono' => $form['telefono'],
                    'identificacion' => $form['identificacion'],
                    'huespedes_nombres' => $huespedes_nombres,
                    'documento_ruta' => implode(',', $documentos),
                    'cuenta_devolucion' => $form['cuenta_devolucion'],
                    'banco_detalle' => $form['banco_detalle'],
                    'fecha_checkin' => $checkin,
                    'fecha_checkout' => $checkout,
                    'adultos' => $adults,
                    'ninos' => $children,
                    'bebes' => $infants,
                    'perro_guia' => $guideDog,
                    'precio_total' => $total_price,
                    'estado' => 'pendiente',
                    'metodo_pago' => $form['metodo_pago'],
                ]);
            });
        } catch (RuntimeException $e) {
            // Error de archivo (tipo o tamaño no permitido): se deshizo todo; borrar lo subido
            foreach ($documentos as $doc) {
                Subida::borrarDentro(Reserva::documentosDir(), $doc);
            }
            flash_msg('reserva_error', $e->getMessage());

            return $volver('documentos');
        }
        if ($id_reserva === null) {
            return $volver('fechas');
        }
        $id_reserva = (int) $id_reserva;

        // 6. Correos
        $datosCorreo = [
            'id_reserva' => $id_reserva,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'telefono' => $form['telefono'],
            'identificacion' => $form['identificacion'],
            'huespedes_nombres' => $huespedes_nombres,
            'cuenta_banco' => $form['cuenta_devolucion'],
            'banco_detalle' => $form['banco_detalle'],
            'checkin' => $checkin,
            'checkout' => $checkout,
            'guideDog' => $guideDog,
            'total_price' => $total_price,
            'metodo_pago' => $form['metodo_pago'],
            'nombre_apartamento' => $apto->titulo,
            'whatsapp' => $form['whatsapp'],
            'extra' => $form['extra'],
            'banco' => $form['banco'],
            'devolucion' => $form['devolucion'],
        ];
        $adjuntos = array_map(static fn (string $f): string => Reserva::documentosDir().'/'.$f, $documentos);

        if (! enviarCorreoNuevaReservaHuesped($datosCorreo)) {
            Log::error('No se pudo enviar el correo inicial al huésped de la reserva #'.$id_reserva);
        }
        if (! enviarCorreoNuevaReservaAdmin($datosCorreo, $adjuntos)) {
            Log::error('No se pudo enviar el correo al administrador de la reserva #'.$id_reserva);
        }

        // La confirmación solo muestra reservas creadas en esta sesión (evita ver reservas ajenas cambiando el id)
        session()->put('reservas_creadas', array_slice(array_merge(session('reservas_creadas', []), [$id_reserva]), -20));

        return redirect('/php/reserva-apartamento/reserva_exitosa.php?'.http_build_query(['id' => $id_reserva] + ($isEmbed ? ['embed' => 1] : [])));
    }

    /** Confirmación: solo de una reserva creada en esta sesión, del usuario conectado o para el administrador. */
    public function exitosa(Request $request)
    {
        $isEmbed = $request->query('embed') === '1';
        $id_reserva = intval($request->query('id', 0));

        $reserva = null;
        if ($id_reserva > 0) {
            $fila = DB::selectOne('SELECT r.*, a.titulo FROM reservas r JOIN apartamentos a ON r.apartamento_id = a.id WHERE r.id = ? LIMIT 1', [$id_reserva]);
            $fila = $fila ? (array) $fila : null;
            $propia = in_array($id_reserva, session('reservas_creadas', []), true)
                || ($fila && Auth::id() !== null && (int) $fila['usuario_id'] === Auth::id())
                || (Auth::user()?->esAdmin() ?? false);
            $reserva = $propia ? $fila : null;
        }

        return view('reserva.reserva_exitosa', compact('isEmbed', 'id_reserva', 'reserva'));
    }
}
