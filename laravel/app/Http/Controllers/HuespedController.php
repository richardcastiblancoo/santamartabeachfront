<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\Subida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Panel del huésped: reservas, reserva exprés, PQR, reseñas, sugerencias y perfil. */
class HuespedController extends Controller
{
    /** Filas de una consulta como arreglos (igual que fetchAll() del sitio anterior). */
    private static function filas(string $sql, array $params = []): array
    {
        return array_map(fn ($r) => (array) $r, DB::select($sql, $params));
    }

    public function panel()
    {
        $usuario_id = (int) Auth::id();

        // Apartamentos publicados
        $apartamentos = self::filas('SELECT * FROM apartamentos ORDER BY fecha_creacion DESC');

        // ¿Cuenta de Google/Apple?
        $user_data_check = (array) (DB::selectOne('SELECT google_id, clerk_id, is_verified FROM usuarios WHERE id = ?', [$usuario_id]) ?? []);
        $is_google_user = ! empty($user_data_check['google_id']) || ! empty($user_data_check['clerk_id']);
        $is_verified = ! empty($user_data_check['is_verified']) && $user_data_check['is_verified'] == 1;
        // Si es usuario de Google, se asume verificado para efectos visuales
        if ($is_google_user) {
            $is_verified = true;
        }

        // PQR del usuario
        $pqr_list = self::filas('SELECT * FROM pqr WHERE usuario_id = ? ORDER BY fecha_creacion DESC', [$usuario_id]);
        $num_pqr_activas = count(array_filter($pqr_list, fn ($p) => $p['estado'] != 'Resuelto'));

        // 1. Guardar en su cuenta las reservas que hizo con el mismo correo (antes no se guardaba el usuario).
        //    Solo con correo verificado (o Google), para que nadie reclame reservas de un correo ajeno.
        $email_usuario = trim((string) session('email', ''));
        if ($is_verified && $email_usuario !== '') {
            DB::update('UPDATE reservas SET usuario_id = ? WHERE usuario_id IS NULL AND LOWER(email_cliente) = LOWER(?)', [$usuario_id, $email_usuario]);
        }

        // 2. Todas sus reservas, de la más reciente a la más antigua
        //    (las fechas reales están en fecha_checkin/checkout; fecha_inicio/fin solo en datos antiguos)
        $fecha_actual = date('Y-m-d');
        $reservas_todas = self::filas(
            "SELECT r.*, a.titulo, a.ubicacion, a.imagen_principal,
                    COALESCE(r.fecha_checkin, NULLIF(r.fecha_inicio, '0000-00-00')) AS f_in,
                    COALESCE(r.fecha_checkout, NULLIF(r.fecha_fin, '0000-00-00')) AS f_out,
                    COALESCE(NULLIF(r.precio_total, 0), r.total, 0) AS monto
             FROM reservas r
             JOIN apartamentos a ON r.apartamento_id = a.id
             WHERE r.usuario_id = ?
             ORDER BY r.creado_en DESC, r.id DESC", [$usuario_id]);

        return view('huesped.huesped', compact(
            'apartamentos', 'is_google_user', 'is_verified', 'pqr_list', 'num_pqr_activas', 'reservas_todas', 'fecha_actual'
        ));
    }

    /** Formulario de reserva dentro del panel (sin captcha: el huésped ya inició sesión). */
    public function reservaExpress(Request $request)
    {
        $id_apartamento = intval($request->query('id', 0));
        if ($id_apartamento <= 0) {
            return response('ID de apartamento no válido.');
        }

        $apt = DB::selectOne('SELECT * FROM apartamentos WHERE id = ?', [$id_apartamento]);
        if (! $apt) {
            return response('Apartamento no encontrado.');
        }
        $apt = (array) $apt;

        // Rangos ocupados (el día de salida queda libre)
        $rangos_ocupados = [];
        foreach (DB::select("SELECT fecha_checkin, fecha_checkout FROM reservas WHERE apartamento_id = ? AND estado <> 'cancelada' AND fecha_checkout > CURDATE()", [$id_apartamento]) as $row) {
            try {
                $toMinus = (new \DateTime($row->fecha_checkout))->modify('-1 day')->format('Y-m-d');
                if ($toMinus >= $row->fecha_checkin) {
                    $rangos_ocupados[] = ['from' => $row->fecha_checkin, 'to' => $toMinus];
                }
            } catch (\Exception) {
            }
        }

        // Datos del usuario conectado
        $nombre = session('nombre', '');
        $apellido = session('apellido', '');
        $email = session('email', '');
        $telefono = '';
        // Teléfono de la última reserva (si existe), sin indicativo: el formulario lo pide aparte
        $ultimo = DB::selectOne("SELECT telefono FROM reservas WHERE usuario_id = ? AND telefono IS NOT NULL AND telefono <> '' ORDER BY id DESC LIMIT 1", [Auth::id()]);
        if ($ultimo) {
            $telefono = preg_replace('/^\+\d{1,3}\s?/', '', (string) $ultimo->telefono);
        }

        return view('huesped.vista_reserva_express', compact('apt', 'id_apartamento', 'rangos_ocupados', 'nombre', 'apellido', 'email', 'telefono'));
    }

    /** Últimas 5 respuestas de los administradores a las PQR del usuario (campana de avisos). */
    public function notificaciones()
    {
        $uid = (int) Auth::id();
        $notifications = self::filas(
            'SELECT r.id, r.pqr_id, r.mensaje, r.archivo, r.fecha_respuesta, u.nombre, u.apellido, u.imagen, p.asunto
             FROM respuestas_pqr r
             JOIN pqr p ON r.pqr_id = p.id
             JOIN usuarios u ON r.admin_id = u.id
             WHERE p.usuario_id = ?
             AND r.admin_id <> ?
             ORDER BY r.fecha_respuesta DESC
             LIMIT 5', [$uid, $uid]);

        return response(json_encode(['success' => true, 'count' => count($notifications), 'notifications' => $notifications]))
            ->header('Content-Type', 'application/json; charset=utf-8');
    }

    /** Detalle de una PQR propia con sus respuestas (valores como texto, igual que antes). */
    public function detallePqr(Request $request)
    {
        $comoTexto = static fn (array $fila): array => array_map(static fn ($v) => $v === null ? null : (string) $v, $fila);

        if (! $request->query->has('id')) {
            $datos = ['error' => 'ID no proporcionado'];
        } else {
            $pqr_id = intval($request->query('id'));
            $pqr = DB::selectOne('SELECT * FROM pqr WHERE id = ? AND usuario_id = ?', [$pqr_id, (int) Auth::id()]);
            if ($pqr) {
                $respuestas = array_map($comoTexto, self::filas(
                    'SELECT r.*, u.nombre, u.apellido, u.imagen
                     FROM respuestas_pqr r
                     JOIN usuarios u ON r.admin_id = u.id
                     WHERE r.pqr_id = ?
                     ORDER BY r.fecha_respuesta ASC', [$pqr_id]));
                $datos = ['pqr' => $comoTexto((array) $pqr), 'respuestas' => $respuestas];
            } else {
                $datos = ['error' => 'PQR no encontrada o acceso denegado'];
            }
        }

        return response(json_encode($datos));
    }

    /** Historial de reservas del huésped en CSV (abre en Excel). Solo sus propias reservas. */
    public function exportar()
    {
        $filas = self::filas(
            "SELECT r.id, a.titulo,
                    COALESCE(r.fecha_checkin, NULLIF(r.fecha_inicio, '0000-00-00')) AS llegada,
                    COALESCE(r.fecha_checkout, NULLIF(r.fecha_fin, '0000-00-00')) AS salida,
                    r.adultos, r.ninos, r.bebes, r.huespedes_nombres,
                    COALESCE(NULLIF(r.precio_total, 0), r.total, 0) AS total,
                    r.metodo_pago, r.estado, r.creado_en
             FROM reservas r
             JOIN apartamentos a ON r.apartamento_id = a.id
             WHERE r.usuario_id = ?
             ORDER BY r.creado_en DESC, r.id DESC", [(int) Auth::id()]);

        $hoy = date('Y-m-d');
        // Evita que Excel interprete una celda como fórmula (=, +, -, @)
        $celda = static fn ($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;

        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel reconoce las tildes
        $sep = ';'; // Excel en español usa punto y coma
        fputcsv($out, ['N° reserva', 'Apartamento', 'Llegada', 'Salida', 'Noches', 'Adultos', 'Niños', 'Bebés', 'Acompañantes', 'Total (COP)', 'Método de pago', 'Estado', 'Reservado el'], $sep, '"', '');
        foreach ($filas as $r) {
            $noches = ($r['llegada'] && $r['salida'])
                ? (int) (new \DateTime($r['llegada']))->diff(new \DateTime($r['salida']))->days
                : '';
            $estado = strtolower((string) $r['estado']);
            if ($estado === 'confirmada' && $r['salida'] && $r['salida'] < $hoy) {
                $estado = 'finalizada';
            }
            fputcsv($out, array_map($celda, [
                $r['id'], $r['titulo'], $r['llegada'] ?? '', $r['salida'] ?? '', $noches,
                $r['adultos'], $r['ninos'], $r['bebes'], $r['huespedes_nombres'] ?? '',
                number_format((float) $r['total'], 0, ',', '.'),
                ucfirst((string) $r['metodo_pago']), ucfirst($estado), $r['creado_en'],
            ]), $sep, '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="mis-reservas-'.date('Y-m-d').'.csv"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Vuelve al panel con un código que muestra la alerta animada. */
    private function aviso(string $codigo)
    {
        return redirect('/php/dashboard-huesped/huesped.php?aviso='.$codigo);
    }

    public function guardarPqr(Request $request)
    {
        $usuario_id = (int) Auth::id();
        $tipo = trim((string) $request->input('tipo', ''));
        $asunto = mb_substr(trim((string) $request->input('asunto', '')), 0, 100);
        $mensaje = mb_substr(trim((string) $request->input('mensaje', '')), 0, 5000);

        // Máximo 10 solicitudes por hora por usuario
        if ($r = limitar('pqr:'.$usuario_id, 10, 3600)) {
            return $r;
        }
        if ($asunto === '' || $mensaje === '' || ! in_array($tipo, ['Petición', 'Queja', 'Reclamo', 'Sugerencia'], true)) {
            return $this->aviso('falta');
        }

        $ok = DB::insert('INSERT INTO pqr (usuario_id, tipo, asunto, mensaje) VALUES (?, ?, ?, ?)', [$usuario_id, $tipo, $asunto, $mensaje]);

        return $this->aviso($ok ? 'pqr_ok' : 'error');
    }

    public function guardarSugerencia(Request $request)
    {
        $usuario_id = (int) Auth::id();
        $mensaje = mb_substr(trim((string) $request->input('mensaje', '')), 0, 3000);
        if ($r = limitar('sugerencia:'.$usuario_id, 10, 3600)) {
            return $r;
        }
        if ($mensaje === '') {
            return $this->aviso('falta');
        }

        $ok = DB::insert('INSERT INTO sugerencias (usuario_id, mensaje) VALUES (?, ?)', [$usuario_id, $mensaje]);

        return $this->aviso($ok ? 'sug_ok' : 'error');
    }

    /**
     * Guarda una reseña. Solo puede reseñar quien tiene una estadía CONFIRMADA y ya TERMINADA
     * en ese apartamento, y una reseña por cada estadía (evita reseñas falsas o repetidas).
     * Responde JSON a fetch() (página del apartamento) y redirige en formularios normales (panel).
     */
    public function guardarResena(Request $request)
    {
        $responder = function (string $codigo, string $mensaje = '') use ($request) {
            if (quiere_json($request)) {
                return response()->json(['success' => $codigo === 'res_ok', 'message' => $mensaje], 200, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
            }

            return redirect('/php/dashboard-huesped/huesped.php?aviso='.rawurlencode($codigo));
        };

        $usuarioId = (int) Auth::id();
        $apartamentoId = (int) $request->input('id_apartamento', 0);
        $calificacion = (int) $request->input('calificacion', 0);
        $comentario = mb_substr(trim((string) $request->input('comentario', '')), 0, 2000);

        if ($apartamentoId <= 0) {
            return $responder('falta', 'Falta el apartamento');
        }
        if ($calificacion < 1 || $calificacion > 5) {
            return $responder('estrellas', 'Selecciona de 1 a 5 estrellas');
        }

        // Estadías terminadas del usuario en este apartamento (por cuenta o por su correo)
        $estadias = (int) DB::selectOne(
            "SELECT COUNT(*) AS c FROM reservas
             WHERE apartamento_id = ? AND estado IN ('confirmada', 'finalizada') AND fecha_checkout <= CURDATE()
               AND (usuario_id = ? OR LOWER(email_cliente) = LOWER(?))",
            [$apartamentoId, $usuarioId, (string) session('email', '')])->c;
        $resenas = (int) DB::selectOne('SELECT COUNT(*) AS c FROM resenas WHERE apartamento_id = ? AND usuario_id = ?', [$apartamentoId, $usuarioId])->c;

        if ($estadias === 0) {
            return $responder('error', 'Solo puedes reseñar un apartamento después de tu estadía');
        }
        if ($resenas >= $estadias) {
            return $responder('error', 'Ya dejaste una reseña por tu estadía');
        }

        DB::insert('INSERT INTO resenas (apartamento_id, usuario_id, calificacion, comentario) VALUES (?, ?, ?, ?)', [$apartamentoId, $usuarioId, $calificacion, $comentario]);

        return $responder('res_ok');
    }

    /**
     * Actualiza el perfil del huésped conectado.
     * - Cambiar correo o contraseña exige la contraseña actual (salvo cuentas de Google/Apple sin contraseña propia).
     * - Las cuentas de Google/Apple no pueden cambiar el correo (lo administra el proveedor).
     * - Al cambiar el correo, la cuenta vuelve a "sin verificar".
     */
    public function actualizarPerfil(Request $request)
    {
        $volver = fn (string $codigo) => redirect('/php/dashboard-huesped/huesped.php?perfil='.rawurlencode($codigo));

        $actual = Usuario::find((int) Auth::id());
        if (! $actual) {
            \App\Support\Sesion::cerrar();

            return redirect('/auth/login.php');
        }
        $id = (int) $actual->id;
        $esSocial = ! empty($actual->google_id) || ! empty($actual->clerk_id);

        $nombre = trim((string) $request->input('nombre', ''));
        $apellido = trim((string) $request->input('apellido', ''));
        $usuario = trim((string) $request->input('usuario', ''));
        $email = $esSocial ? (string) $actual->email : mb_strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $passwordActual = (string) $request->input('current_password', '');

        if (Usuario::validar(['nombre' => $nombre, 'apellido' => $apellido ?: '-', 'usuario' => $usuario, 'email' => $email, 'password' => ''], false) !== null) {
            return $volver('datos');
        }
        if ($password !== '' && Usuario::errorPassword($password) !== null) {
            return $volver('pass_debil');
        }
        if (Usuario::existeUsuarioOEmail($usuario, $email, $id)) {
            return $volver('dup');
        }

        $cambiaEmail = strcasecmp($email, (string) $actual->email) !== 0;
        if (($cambiaEmail || $password !== '') && ! $esSocial && ! password_verify($passwordActual, (string) $actual->password)) {
            return $volver('pass_actual');
        }

        $imagen = $actual->imagen;
        $fotoNueva = false;
        $archivos = Subida::archivos($request, 'imagen');
        if ($archivos) {
            $dir = public_path('assets/img/usuarios');
            try {
                $archivo = Subida::guardar($archivos[0], $dir, Subida::IMAGES, 5 * 1024 * 1024, 'user');
                if ($actual->imagen) {
                    Subida::borrarDentro($dir, basename($actual->imagen));
                }
                $imagen = 'assets/img/usuarios/'.$archivo;
                $fotoNueva = true;
            } catch (RuntimeException $e) {
                return $volver(str_contains($e->getMessage(), 'grande') || str_contains($e->getMessage(), 'tamaño') ? 'grande' : 'tipo');
            }
        }

        DB::update('UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, imagen = ?'.($cambiaEmail ? ', is_verified = 0' : '').' WHERE id = ?',
            [$nombre, $apellido, $usuario, $email, $imagen, $id]);
        if ($password !== '') {
            $actual->cambiarPassword($password);
        }

        session()->put(['nombre' => $nombre, 'apellido' => $apellido, 'usuario' => $usuario, 'email' => $email, 'imagen' => $imagen]);

        return $volver($fotoNueva ? 'foto' : 'ok');
    }
}
