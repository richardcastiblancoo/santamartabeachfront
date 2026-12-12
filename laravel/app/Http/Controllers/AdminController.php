<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Models\Usuario;
use App\Support\Subida;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Panel de administración: páginas y acciones (mismas URLs y respuestas que el sitio anterior). */
class AdminController extends Controller
{
    /** Filas de una consulta como arreglos (igual que fetchAll() del sitio anterior). */
    private static function filas(string $sql, array $params = []): array
    {
        return array_map(fn ($r) => (array) $r, DB::select($sql, $params));
    }

    /** Valores como texto (como los devolvía mysqli) para que el JSON que recibe el JS no cambie. */
    private static function comoTexto(array $fila): array
    {
        return array_map(static fn ($v) => $v === null ? null : (string) $v, $fila);
    }

    /** JSON con las mismas opciones de antes; sin Content-Type propio si antes tampoco lo tenía. */
    private static function json(mixed $datos, int $flags = 0, bool $tipoJson = false, int $status = 200)
    {
        $r = response(json_encode($datos, $flags), $status);

        return $tipoJson ? $r->header('Content-Type', 'application/json; charset=utf-8') : $r;
    }

    // ---------- Carpetas de archivos de los apartamentos ----------

    private static function imagenesDir(): string
    {
        return public_path('assets/img/apartamentos');
    }

    private static function videosDir(): string
    {
        return public_path('assets/video/apartamentos');
    }

    private static function pdfDir(): string
    {
        return public_path('assets/pdf');
    }

    private static function usuariosDir(): string
    {
        return public_path('assets/img/usuarios');
    }

    // =====================================================================
    // Páginas
    // =====================================================================

    public function dashboard()
    {
        // Verificación de seguridad (como antes: el rol debe ser exactamente "Admin")
        if (session('rol') !== 'Admin') {
            return redirect('/auth/login.php');
        }

        $contar = static fn (string $sql): int => (int) DB::scalar($sql);

        return view('admin.dashboard', [
            'total_reservas' => $contar('SELECT COUNT(*) FROM reservas'),
            'reservas_pend' => $contar("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'"),
            'total_pqr' => $contar('SELECT COUNT(*) FROM pqr'),
            'pqr_pendientes' => $contar("SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'"),
            'total_usuarios' => $contar("SELECT COUNT(*) FROM usuarios WHERE rol != 'Admin'"),
            'total_sugerencias' => $contar('SELECT COUNT(*) FROM sugerencias'),
            'apartamentos' => self::filas('SELECT id, titulo, ubicacion, habitaciones, capacidad, precio, imagen_principal FROM apartamentos ORDER BY id LIMIT 6'),
            // Próximas llegadas (hoy en adelante, sin canceladas)
            'llegadas' => self::filas("SELECT r.id, r.nombre_cliente, r.apellido_cliente, r.fecha_checkin, r.fecha_checkout, r.estado,
                                              r.adultos, r.ninos, r.bebes, a.titulo
                                       FROM reservas r
                                       JOIN apartamentos a ON a.id = r.apartamento_id
                                       WHERE r.fecha_checkin >= CURDATE() AND r.estado IN ('pendiente', 'confirmada')
                                       ORDER BY r.fecha_checkin ASC
                                       LIMIT 5"),
            // PQR recientes
            'pqrs' => self::filas('SELECT p.id, p.tipo, p.asunto, p.mensaje, p.estado, p.fecha_creacion,
                                          u.nombre, u.apellido, u.imagen AS usuario_imagen
                                   FROM pqr p
                                   JOIN usuarios u ON p.usuario_id = u.id
                                   ORDER BY p.fecha_creacion DESC LIMIT 5'),
        ]);
    }

    public function apartamentos()
    {
        return view('admin.apartamentos', ['apartamentos' => self::filas('SELECT * FROM apartamentos ORDER BY fecha_creacion DESC')]);
    }

    public function reservas(Request $request)
    {
        $contar = static fn (string $sql): int => (int) DB::scalar($sql);
        $datos = [
            'total_res' => $contar('SELECT COUNT(*) FROM reservas'),
            'pendientes' => $contar("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'"),
            'confirmadas' => $contar("SELECT COUNT(*) FROM reservas WHERE estado = 'confirmada'"),
            'canceladas' => $contar("SELECT COUNT(*) FROM reservas WHERE estado = 'cancelada'"),
            'finalizadas' => $contar("SELECT COUNT(*) FROM reservas WHERE estado = 'finalizada'"),
        ];

        // 20 por página, con búsqueda en todas
        $por_pagina = 20;
        $q = trim((string) $request->query('q', ''));
        $where = '';
        $params = [];
        if ($q !== '') {
            $like = '%'.$q.'%';
            $where = "WHERE (r.nombre_cliente LIKE ? OR r.apellido_cliente LIKE ? OR CONCAT(r.nombre_cliente, ' ', r.apellido_cliente) LIKE ?
                             OR r.email_cliente LIKE ? OR a.titulo LIKE ? OR r.estado LIKE ? OR r.id = ?)";
            $params = [$like, $like, $like, $like, $like, $like, (int) preg_replace('/\D/', '', $q)];
        }

        $total_filtrado = (int) DB::scalar("SELECT COUNT(*) FROM reservas r LEFT JOIN apartamentos a ON r.apartamento_id = a.id $where", $params);
        $total_paginas = max(1, (int) ceil($total_filtrado / $por_pagina));
        $pagina = min($total_paginas, max(1, (int) $request->query('p', 1)));
        $offset = ($pagina - 1) * $por_pagina;

        $reservas = self::filas("SELECT r.*, a.titulo as apto_nombre, a.imagen_principal
                FROM reservas r
                LEFT JOIN apartamentos a ON r.apartamento_id = a.id
                $where
                ORDER BY r.creado_en DESC, r.id DESC
                LIMIT ? OFFSET ?", array_merge($params, [$por_pagina, $offset]));

        return view('admin.reservas', $datos + compact('por_pagina', 'q', 'total_filtrado', 'total_paginas', 'pagina', 'offset', 'reservas'));
    }

    public function usuarios(Request $request)
    {
        $limit = 11;
        $role_filter = (string) $request->query('role', 'all');
        if (! in_array($role_filter, ['all', 'guest', 'admin'], true)) {
            $role_filter = 'all';
        }
        $search_query = trim((string) $request->query('search', ''));

        $total_rows = Usuario::contarLista($search_query, $role_filter);
        $total_pages = max(1, (int) ceil($total_rows / $limit));
        $page = min(max(1, (int) $request->query('page', 1)), $total_pages);
        $offset = ($page - 1) * $limit;
        $usuarios = Usuario::buscarLista($search_query, $role_filter, $limit, $offset);

        // Contadores para las pestañas
        $total_users = Usuario::contarLista('', 'all');
        $total_guests = Usuario::contarLista('', 'guest');
        $total_admins = Usuario::contarLista('', 'admin');

        return view('admin.usuarios', compact(
            'limit', 'role_filter', 'search_query', 'total_rows', 'total_pages', 'page', 'offset', 'usuarios', 'total_users', 'total_guests', 'total_admins'
        ));
    }

    public function pqr()
    {
        // Todas las PQR con el usuario y la última respuesta (valores como texto, para que el JSON de verDetallePQR() no cambie)
        $pqrs = array_map([self::class, 'comoTexto'], self::filas(
            'SELECT pqr.*, usuarios.nombre, usuarios.apellido, usuarios.imagen, usuarios.email,
                (SELECT mensaje FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_mensaje,
                (SELECT archivo FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_archivo,
                (SELECT fecha_respuesta FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_fecha
             FROM pqr
             JOIN usuarios ON pqr.usuario_id = usuarios.id
             ORDER BY pqr.fecha_creacion DESC'));

        return view('admin.pqr', [
            'pqrs' => $pqrs,
            'total_pqr' => DB::scalar('SELECT COUNT(*) FROM pqr'),
            'nuevas_pqr' => DB::scalar("SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'"),
            'progreso_pqr' => DB::scalar("SELECT COUNT(*) FROM pqr WHERE estado = 'En Progreso'"),
            'resueltas_pqr' => DB::scalar("SELECT COUNT(*) FROM pqr WHERE estado = 'Resuelto'"),
        ]);
    }

    public function sugerencias(Request $request)
    {
        $sugerencias_por_pagina = 20;
        $pagina_actual = $request->query->has('p') ? (int) $request->query('p') : 1;
        if ($pagina_actual < 1) {
            $pagina_actual = 1;
        }
        $offset = ($pagina_actual - 1) * $sugerencias_por_pagina;

        $total_sugerencias = (int) DB::scalar('SELECT COUNT(*) FROM sugerencias');
        $total_paginas = ceil($total_sugerencias / $sugerencias_por_pagina);

        return view('admin.sugerencia', [
            'sugerencias_por_pagina' => $sugerencias_por_pagina,
            'pagina_actual' => $pagina_actual,
            'offset' => $offset,
            'total_sugerencias' => $total_sugerencias,
            'total_paginas' => $total_paginas,
            'total_reservas' => DB::scalar('SELECT COUNT(*) FROM reservas'),
            'total_pqr' => DB::scalar('SELECT COUNT(*) FROM pqr'),
            'pqr_pendientes' => DB::scalar("SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'"),
            'total_usuarios' => DB::scalar("SELECT COUNT(*) FROM usuarios WHERE rol != 'Admin'"),
            'sugerencias' => self::filas('SELECT s.*, u.nombre, u.apellido, u.imagen as usuario_imagen
                                          FROM sugerencias s
                                          JOIN usuarios u ON s.usuario_id = u.id
                                          ORDER BY s.fecha_creacion DESC
                                          LIMIT ?, ?', [$offset, $sugerencias_por_pagina]),
        ]);
    }

    public function configuracion()
    {
        return view('admin.configuracion');
    }

    // =====================================================================
    // Consultas para el JavaScript del panel
    // =====================================================================

    /** PQR pendientes para la campana de avisos (valores como texto, igual que antes). */
    public function notificaciones()
    {
        $notifications = array_map([self::class, 'comoTexto'], self::filas(
            "SELECT pqr.*, usuarios.nombre, usuarios.apellido, usuarios.imagen, usuarios.email
             FROM pqr
             JOIN usuarios ON pqr.usuario_id = usuarios.id
             WHERE pqr.estado = 'Pendiente'
             ORDER BY pqr.fecha_creacion DESC
             LIMIT 5"));

        return self::json([
            'success' => true,
            'count' => (string) DB::scalar("SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'"),
            'notifications' => $notifications,
        ]);
    }

    public function respuestasPqr(Request $request)
    {
        if (! $request->query->has('pqr_id')) {
            return self::json([]);
        }
        $filas = self::filas('SELECT r.id, r.pqr_id, r.admin_id, r.mensaje, r.archivo, r.fecha_respuesta, u.nombre, u.apellido, u.imagen
                FROM respuestas_pqr r
                LEFT JOIN usuarios u ON r.admin_id = u.id
                WHERE r.pqr_id = ?
                ORDER BY r.fecha_respuesta ASC', [(int) $request->query('pqr_id')]);

        return self::json($filas, JSON_UNESCAPED_UNICODE, true);
    }

    public function obtenerApartamento(Request $request)
    {
        if (! $request->query->has('id')) {
            return self::json(['error' => 'ID no proporcionado']);
        }
        $fila = DB::selectOne('SELECT * FROM apartamentos WHERE id = ?', [(int) $request->query('id')]);

        return self::json($fila ? (array) $fila : ['error' => 'Apartamento no encontrado']);
    }

    public function obtenerGaleria(Request $request)
    {
        if (! $request->query->has('id')) {
            return response('');
        }

        return self::json(self::filas('SELECT id, tipo, ruta, orden FROM galeria_apartamentos WHERE apartamento_id = ? ORDER BY orden ASC', [intval($request->query('id'))]));
    }

    /** Búsqueda en vivo de usuarios: devuelve las filas de la tabla en HTML. */
    public function buscarUsuarios(Request $request)
    {
        $search = (string) $request->input('search', '');
        $role = in_array($request->input('role', 'all'), ['all', 'guest', 'admin'], true) ? (string) $request->input('role') : 'all';
        $usuarios = Usuario::buscarLista($search, $role, 20);

        $html = '';
        if (! $usuarios) {
            $html = '<tr><td colspan="7" class="px-6 py-4 text-center text-text-secondary">No se encontraron usuarios.</td></tr>';
        }
        foreach ($usuarios as $row) {
            $html .= view('admin.usuario_fila', ['row' => $row])->render();
        }

        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * Muestra un documento de identidad de una reserva. Solo para administradores.
     * Los documentos están en storage/documentos, carpeta que el servidor web nunca sirve directamente.
     */
    public function verDocumento(Request $request)
    {
        $archivo = basename((string) $request->query('f', ''));
        if (! preg_match('/^[A-Za-z0-9_.-]{1,120}$/', $archivo)) {
            return respuesta_error(404, 'Documento no encontrado');
        }
        // Solo se entregan documentos que de verdad pertenecen a alguna reserva
        if (! DB::scalar("SELECT 1 FROM reservas WHERE FIND_IN_SET(?, REPLACE(documento_ruta, ' ', '')) > 0 LIMIT 1", [$archivo])) {
            return respuesta_error(404, 'Documento no encontrado');
        }
        $ruta = Reserva::documentosDir().'/'.$archivo;
        if (! is_file($ruta)) {
            return respuesta_error(404, 'Documento no encontrado');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($ruta) ?: 'application/octet-stream';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'application/pdf'], true)) {
            // Archivos antiguos de tipo desconocido: se descargan, nunca se muestran en el navegador
            $mime = 'application/octet-stream';
        }

        return response(file_get_contents($ruta), 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) filesize($ruta),
            'Content-Disposition' => ($mime === 'application/octet-stream' ? 'attachment' : 'inline').'; filename="'.$archivo.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    // =====================================================================
    // Acciones
    // =====================================================================

    /** Cambia el estado de una reserva y avisa al huésped por correo (confirmada o cancelada). */
    public function estadoReserva(Request $request)
    {
        // Como antes: si el rol no es exactamente "Admin" se niega el acceso
        if (session('rol') !== 'Admin') {
            return self::json(['success' => false, 'message' => 'Acceso denegado']);
        }
        if (! $request->isMethod('POST')) {
            return self::json(['success' => false, 'message' => 'Método no permitido']);
        }

        $id = intval($request->input('id', 0));
        // Estado en minúsculas, como en el ENUM de la base de datos
        $estado = strtolower((string) $request->input('estado', ''));
        if ($id <= 0 || empty($estado)) {
            return self::json(['success' => false, 'message' => 'Datos incompletos']);
        }
        if (! in_array($estado, ['pendiente', 'confirmada', 'cancelada', 'finalizada'])) {
            return self::json(['success' => false, 'message' => 'Estado inválido']);
        }

        $reserva = DB::selectOne('SELECT r.id, r.estado, r.nombre_cliente, r.apellido_cliente, r.email_cliente, r.telefono,
                   r.fecha_checkin, r.fecha_checkout, r.precio_total, a.titulo AS nombre_apartamento
            FROM reservas r
            LEFT JOIN apartamentos a ON r.apartamento_id = a.id
            WHERE r.id = ?
            LIMIT 1', [$id]);
        if (! $reserva) {
            return self::json(['success' => false, 'message' => 'Reserva no encontrada']);
        }
        $reserva = (array) $reserva;
        if ($reserva['estado'] === $estado) {
            return self::json(['success' => true, 'message' => 'La reserva ya tenía ese estado']);
        }

        DB::update('UPDATE reservas SET estado = ? WHERE id = ?', [$estado, $id]);

        $correoEnviado = true;
        if (in_array($estado, ['confirmada', 'cancelada'], true)) {
            $correoEnviado = enviarCorreoEstadoReservaHuesped($reserva, $estado);
            if (! $correoEnviado) {
                Log::error('No se pudo enviar el correo de estado para la reserva #'.$id);
            }
        }

        return self::json(['success' => true, 'message' => $correoEnviado
            ? 'Estado actualizado'
            : 'Estado actualizado, pero no se pudo enviar el correo al huésped']);
    }

    /** Responde una PQR (con adjunto opcional) y cambia su estado. */
    public function responderPqr(Request $request)
    {
        // Con fetch() se responde en JSON; si no, se vuelve a pqr.php con ?aviso=
        $esFetch = $request->header('X-Requested-With') === 'fetch';
        $responder = function (string $codigo, array $extra = []) use ($esFetch) {
            if ($esFetch) {
                return response(json_encode(['ok' => $codigo === 'resp_ok', 'codigo' => $codigo] + $extra))
                    ->header('Content-Type', 'application/json; charset=utf-8');
            }

            return redirect('/php/dashboard-admin/pqr.php?aviso='.$codigo);
        };

        if (! $request->isMethod('POST')) {
            return redirect('/php/dashboard-admin/pqr.php');
        }

        $pqr_id = (int) $request->input('pqr_id', 0);
        $mensaje = trim((string) $request->input('mensaje', ''));
        $estado = (string) $request->input('estado', '');

        if ($mensaje === '') {
            return $responder('resp_vacia');
        }
        if (! in_array($estado, ['Pendiente', 'En Progreso', 'Resuelto'], true)) {
            $estado = 'En Progreso';
        }
        if (DB::scalar('SELECT id FROM pqr WHERE id = ?', [$pqr_id]) === null) {
            return $responder('pqr_no_existe');
        }

        // Archivo adjunto opcional (PDF, JPG o PNG, máximo 5 MB)
        $archivo_path = null;
        $f = Subida::archivos($request, 'adjunto')[0] ?? null;
        if ($f) {
            $err = $f->getError();
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($err === UPLOAD_ERR_OK && $f->getSize() > 5 * 1024 * 1024)) {
                return $responder('adjunto_grande');
            }
            if ($err !== UPLOAD_ERR_OK) {
                return $responder('adjunto_error');
            }
            // Tipo REAL del archivo (no la extensión que manda el navegador)
            $tipos = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f->getRealPath()) ?: '';
            if (! isset($tipos[$mime])) {
                return $responder('adjunto_tipo');
            }
            $nuevo_nombre = 'pqr_'.$pqr_id.'_'.bin2hex(random_bytes(8)).'.'.$tipos[$mime];
            try {
                $f->move(public_path('assets/archivos/pqr'), $nuevo_nombre);
            } catch (\Throwable) {
                return $responder('adjunto_error');
            }
            $archivo_path = 'assets/archivos/pqr/'.$nuevo_nombre;
        }

        if (! DB::insert('INSERT INTO respuestas_pqr (pqr_id, admin_id, mensaje, archivo) VALUES (?, ?, ?, ?)', [$pqr_id, (int) Auth::id(), $mensaje, $archivo_path])) {
            return $responder('error');
        }
        DB::update('UPDATE pqr SET estado = ? WHERE id = ?', [$estado, $pqr_id]);

        return $responder('resp_ok', ['pqr_id' => $pqr_id, 'estado' => $estado]);
    }

    // ---------- Apartamentos ----------

    private function volverApartamentos(string $mensaje, bool $ok = false)
    {
        flash_msg($ok ? 'admin_ok' : 'admin_error', $mensaje);

        return redirect('/php/dashboard-admin/apartamentos.php');
    }

    private static function crearSlug(string $texto): string
    {
        $texto = trim($texto);
        $sinTildes = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = strtolower($sinTildes !== false ? $sinTildes : $texto);
        $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto) ?? '';
        $texto = trim(preg_replace('/[\s-]+/', '-', $texto) ?? '', '-');

        return $texto !== '' ? substr($texto, 0, 200) : 'apartamento-'.time();
    }

    /**
     * Crea o actualiza un apartamento con su imagen principal, PDF y galería.
     * Los archivos se validan por su tipo REAL (no por la extensión) y se guardan con nombre aleatorio.
     */
    public function guardarApartamento(Request $request)
    {
        $id = (int) $request->input('id', 0) ?: null;
        $titulo = mb_substr(trim((string) $request->input('titulo', '')), 0, 100);
        $descripcion = trim((string) $request->input('descripcion', ''));
        $precio = (float) $request->input('precio', 0);
        $ubicacion = mb_substr(trim((string) $request->input('ubicacion', '')), 0, 100);
        $habitaciones = (int) $request->input('habitaciones', 0);
        $banos = (int) $request->input('banos', 0);
        $capacidad = (int) $request->input('capacidad', 0);
        $cama = max(0, (int) $request->input('cama', 0));

        $errores = [];
        if ($titulo === '') {
            $errores[] = 'El título es obligatorio';
        }
        if ($descripcion === '') {
            $errores[] = 'La descripción es obligatoria';
        }
        if ($precio <= 0) {
            $errores[] = 'El precio debe ser mayor a 0';
        }
        if ($ubicacion === '') {
            $errores[] = 'La ubicación es obligatoria';
        }
        if ($habitaciones <= 0) {
            $errores[] = 'El número de habitaciones debe ser mayor a 0';
        }
        if ($banos <= 0) {
            $errores[] = 'El número de baños debe ser mayor a 0';
        }
        if ($capacidad <= 0) {
            $errores[] = 'La capacidad debe ser mayor a 0';
        }
        if ($errores) {
            return $this->volverApartamentos(implode('. ', $errores).'.');
        }

        $actual = $id ? DB::selectOne('SELECT * FROM apartamentos WHERE id = ?', [$id]) : null;
        if ($id && ! $actual) {
            return $this->volverApartamentos('El apartamento no existe.');
        }
        $actual = $actual ? (array) $actual : null;

        // Slug único
        $slug = self::crearSlug($titulo);
        $base = $slug;
        for ($i = 1; DB::scalar('SELECT 1 FROM apartamentos WHERE slug = ? AND id <> ?', [$slug, (int) $id]); $i++) {
            $slug = $base.'-'.$i;
        }

        $servicios = is_array($request->input('servicios'))
            ? json_encode(array_values(array_map(static fn ($s) => mb_substr(trim((string) $s), 0, 80), $request->input('servicios'))), JSON_UNESCAPED_UNICODE)
            : null;

        // Imagen principal, PDF y galería
        $nuevos = []; // archivos guardados en esta petición (se borran si algo falla)
        try {
            $imagen = null;
            if ($f = Subida::archivos($request, 'imagen')) {
                $imagen = Subida::guardar($f[0], self::imagenesDir(), Subida::IMAGES, 15 * 1024 * 1024, 'main');
                $nuevos[] = [self::imagenesDir(), $imagen];
            } elseif (! $id) {
                return $this->volverApartamentos('Selecciona una imagen principal para el nuevo apartamento.');
            }

            $pdf = null;
            if ($f = Subida::archivos($request, 'pdf')) {
                $pdf = Subida::guardar($f[0], self::pdfDir(), Subida::PDF, 20 * 1024 * 1024, 'doc');
                $nuevos[] = [self::pdfDir(), $pdf];
            }

            $galeriaImg = [];
            foreach (Subida::archivos($request, 'imagenes_galeria') as $f) {
                $galeriaImg[] = $n = Subida::guardar($f, self::imagenesDir(), Subida::IMAGES, 15 * 1024 * 1024, 'gal');
                $nuevos[] = [self::imagenesDir(), $n];
            }
            $galeriaVid = [];
            foreach (Subida::archivos($request, 'videos_galeria') as $f) {
                $galeriaVid[] = $n = Subida::guardar($f, self::videosDir(), Subida::VIDEOS, 200 * 1024 * 1024, 'vid');
                $nuevos[] = [self::videosDir(), $n];
            }
        } catch (RuntimeException $e) {
            foreach ($nuevos as [$dir, $n]) {
                Subida::borrarDentro($dir, $n);
            }

            return $this->volverApartamentos('Archivo no válido: '.$e->getMessage().'. Imágenes: JPG, PNG, WEBP, GIF. Videos: MP4, WEBM, MOV. Documento: PDF.');
        }

        try {
            DB::transaction(function () use ($id, $titulo, $slug, $descripcion, $precio, $ubicacion, $habitaciones, $banos, $capacidad, $cama, $servicios, $imagen, $pdf, $galeriaImg, $galeriaVid) {
                if ($id) {
                    $sql = 'UPDATE apartamentos SET titulo = ?, slug = ?, descripcion = ?, precio = ?, ubicacion = ?, habitaciones = ?, banos = ?, capacidad = ?, cama = ?, servicios = ?';
                    $params = [$titulo, $slug, $descripcion, $precio, $ubicacion, $habitaciones, $banos, $capacidad, $cama, $servicios];
                    if ($imagen) {
                        $sql .= ', imagen_principal = ?';
                        $params[] = $imagen;
                    }
                    if ($pdf) {
                        $sql .= ', pdf = ?';
                        $params[] = $pdf;
                    }
                    $params[] = $id;
                    DB::update($sql.' WHERE id = ?', $params);
                    $apartamentoId = $id;
                } else {
                    DB::insert('INSERT INTO apartamentos (titulo, slug, descripcion, precio, ubicacion, habitaciones, banos, capacidad, cama, imagen_principal, servicios, pdf)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$titulo, $slug, $descripcion, $precio, $ubicacion, $habitaciones, $banos, $capacidad, $cama, $imagen, $servicios, $pdf]);
                    $apartamentoId = (int) DB::getPdo()->lastInsertId();
                }
                foreach ($galeriaImg as $n) {
                    DB::insert('INSERT INTO galeria_apartamentos (apartamento_id, tipo, ruta) VALUES (?, ?, ?)', [$apartamentoId, 'imagen', $n]);
                }
                foreach ($galeriaVid as $n) {
                    DB::insert('INSERT INTO galeria_apartamentos (apartamento_id, tipo, ruta) VALUES (?, ?, ?)', [$apartamentoId, 'video', $n]);
                }
            });
        } catch (QueryException $e) {
            foreach ($nuevos as [$dir, $n]) {
                Subida::borrarDentro($dir, $n);
            }
            Log::error('[apartamentos] '.$e->getMessage());

            return $this->volverApartamentos(($e->errorInfo[1] ?? 0) === 1062
                ? 'Ya existe un apartamento con ese título. Modifica el título.'
                : 'Error al guardar el apartamento.');
        }

        // Al reemplazar, borrar los archivos anteriores
        if ($actual && $imagen && ! empty($actual['imagen_principal'])) {
            Subida::borrarDentro(self::imagenesDir(), basename((string) $actual['imagen_principal']));
        }
        if ($actual && $pdf && ! empty($actual['pdf'])) {
            Subida::borrarDentro(self::pdfDir(), basename((string) $actual['pdf']));
        }

        return $this->volverApartamentos($id ? 'Apartamento actualizado exitosamente.' : 'Apartamento publicado exitosamente.', true);
    }

    /** Borra el archivo de un elemento de la galería (solo dentro de su carpeta). */
    private static function borrarArchivoGaleria(string $tipo, ?string $ruta): void
    {
        if ($ruta) {
            Subida::borrarDentro($tipo === 'video' ? self::videosDir() : self::imagenesDir(), basename($ruta));
        }
    }

    /** Borra el apartamento, su galería y sus archivos. */
    public function eliminarApartamento(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $apto = $id > 0 ? DB::selectOne('SELECT * FROM apartamentos WHERE id = ?', [$id]) : null;
        if (! $apto) {
            return $this->volverApartamentos('El apartamento no existe.');
        }
        $galeria = DB::select('SELECT tipo, ruta FROM galeria_apartamentos WHERE apartamento_id = ?', [$id]);
        DB::delete('DELETE FROM apartamentos WHERE id = ?', [$id]); // la galería se borra en cascada

        foreach ($galeria as $g) {
            self::borrarArchivoGaleria((string) $g->tipo, $g->ruta);
        }
        if (! empty($apto->imagen_principal)) {
            Subida::borrarDentro(self::imagenesDir(), basename((string) $apto->imagen_principal));
        }
        if (! empty($apto->pdf)) {
            Subida::borrarDentro(self::pdfDir(), basename((string) $apto->pdf));
        }

        return $this->volverApartamentos('Apartamento eliminado exitosamente.', true);
    }

    public function eliminarMultimedia(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['success' => false, 'message' => 'ID no proporcionado'], 400, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
        }
        $fila = DB::selectOne('SELECT tipo, ruta FROM galeria_apartamentos WHERE id = ?', [$id]);
        if ($fila) {
            DB::delete('DELETE FROM galeria_apartamentos WHERE id = ?', [$id]);
            self::borrarArchivoGaleria((string) $fila->tipo, $fila->ruta);
        }

        return response()->json($fila ? ['success' => true] : ['success' => false, 'message' => 'Archivo no encontrado'], 200, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
    }

    /** Nuevo orden de la galería (todo se guarda junto o no se guarda). */
    public function ordenGaleria(Request $request)
    {
        $data = json_decode($request->getContent(), true);
        if (! isset($data['orden']) || ! is_array($data['orden'])) {
            return self::json(['success' => false, 'message' => 'Datos inválidos']);
        }
        DB::transaction(function () use ($data) {
            foreach ($data['orden'] as $item) {
                DB::update('UPDATE galeria_apartamentos SET orden = ? WHERE id = ?', [intval($item['posicion']), intval($item['id'])]);
            }
        });

        return self::json(['success' => true, 'message' => 'Orden actualizado correctamente']);
    }

    // ---------- Usuarios ----------

    private function volverUsuarios(string $clave, string $mensaje)
    {
        flash_msg($clave, $mensaje);

        return redirect('/php/dashboard-admin/usuarios.php');
    }

    private static function datosUsuario(Request $request): array
    {
        return [
            'nombre' => trim((string) $request->input('nombre', '')),
            'apellido' => trim((string) $request->input('apellido', '')),
            'usuario' => trim((string) $request->input('usuario', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'password' => (string) $request->input('password', ''),
        ];
    }

    public function guardarUsuario(Request $request)
    {
        $datos = self::datosUsuario($request);
        $rol = Usuario::normalizarRol($request->input('rol', ''));

        $error = Usuario::validar($datos, true);
        if ($error === null && Usuario::existeUsuarioOEmail($datos['usuario'], $datos['email'])) {
            $error = 'El usuario o correo electrónico ya están registrados.';
        }

        $imagen = null;
        if ($error === null && ($f = Subida::archivos($request, 'imagen'))) {
            try {
                $imagen = 'assets/img/usuarios/'.Subida::guardar($f[0], self::usuariosDir(), Subida::IMAGES, 5 * 1024 * 1024, 'user');
            } catch (RuntimeException $e) {
                $error = 'Imagen: '.$e->getMessage();
            }
        }
        if ($error !== null) {
            return $this->volverUsuarios('admin_error', $error);
        }

        DB::insert('INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, imagen, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
            [$datos['nombre'], $datos['apellido'], $datos['usuario'], $datos['email'], password_hash($datos['password'], PASSWORD_DEFAULT), $rol, $imagen]);

        return $this->volverUsuarios('admin_ok', 'Usuario registrado exitosamente.');
    }

    public function editarUsuario(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $actual = $id > 0 ? Usuario::find($id) : null;
        if (! $actual) {
            return $this->volverUsuarios('admin_error', 'El usuario no existe.');
        }

        $datos = self::datosUsuario($request); // la contraseña es opcional al editar
        $rol = Usuario::normalizarRol($request->input('rol', ''));

        $error = Usuario::validar($datos, false);
        if ($error === null && Usuario::existeUsuarioOEmail($datos['usuario'], $datos['email'], $id)) {
            $error = 'El usuario o correo electrónico ya están registrados por otro usuario.';
        }
        // Un administrador no puede quitarse a sí mismo el rol (evita quedarse sin acceso)
        if ($error === null && $id === Auth::id() && $rol !== 'Admin') {
            $error = 'No puedes quitarte el rol de administrador a ti mismo.';
        }

        $imagen = $actual->imagen;
        if ($error === null && ($f = Subida::archivos($request, 'imagen'))) {
            try {
                $archivo = Subida::guardar($f[0], self::usuariosDir(), Subida::IMAGES, 5 * 1024 * 1024, 'user');
                if ($actual->imagen) {
                    Subida::borrarDentro(self::usuariosDir(), basename($actual->imagen));
                }
                $imagen = 'assets/img/usuarios/'.$archivo;
            } catch (RuntimeException $e) {
                $error = 'Imagen: '.$e->getMessage();
            }
        }
        if ($error !== null) {
            return $this->volverUsuarios('admin_error', $error);
        }

        DB::update('UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, rol = ?, imagen = ? WHERE id = ?',
            [$datos['nombre'], $datos['apellido'], $datos['usuario'], $datos['email'], $rol, $imagen, $id]);
        if ($datos['password'] !== '') {
            $actual->cambiarPassword($datos['password']);
        }

        if ($id === Auth::id()) {
            session()->put(['nombre' => $datos['nombre'], 'apellido' => $datos['apellido'], 'usuario' => $datos['usuario'],
                'email' => $datos['email'], 'rol' => $rol, 'imagen' => $imagen]);
        }

        return $this->volverUsuarios('admin_ok', 'Usuario actualizado exitosamente.');
    }

    public function eliminarUsuario(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id === Auth::id()) {
            return $this->volverUsuarios('admin_error', 'No puedes eliminar tu propia cuenta mientras estás conectado.');
        }
        $usuario = $id > 0 ? Usuario::find($id) : null;
        if (! $usuario) {
            return $this->volverUsuarios('admin_error', 'El usuario no existe.');
        }

        Usuario::borrarConTodo($id);
        if ($usuario->imagen) {
            Subida::borrarDentro(self::usuariosDir(), basename($usuario->imagen));
        }

        return $this->volverUsuarios('admin_ok', 'Usuario eliminado de forma permanente.');
    }

    // ---------- Perfil del administrador (configuración) ----------

    public function actualizarPerfil(Request $request)
    {
        $volver = fn (string $codigo) => redirect('/php/dashboard-admin/configuracion.php?aviso='.$codigo);
        if (! $request->isMethod('POST')) {
            return redirect('/php/dashboard-admin/configuracion.php');
        }

        $id_usuario = (int) Auth::id();
        $dir_fotos = self::usuariosDir().'/';

        // Borra la foto anterior del usuario (la BD guarda "x.jpg" o "assets/img/usuarios/x.jpg")
        $borrarFotoVieja = static function () use ($dir_fotos): void {
            $vieja = basename((string) session('imagen', ''));
            if ($vieja !== '' && is_file($dir_fotos.$vieja)) {
                @unlink($dir_fotos.$vieja);
            }
        };
        // Correo y hash actuales (para exigir la contraseña actual en cambios sensibles)
        $datosActuales = static function () use ($id_usuario): ?array {
            $fila = DB::selectOne('SELECT email, password, google_id, clerk_id FROM usuarios WHERE id = ?', [$id_usuario]);

            return $fila ? (array) $fila : null;
        };

        // ---------- Perfil (datos y foto) ----------
        if ($request->request->has('update_profile')) {
            $nombre = trim((string) $request->input('nombre', ''));
            $apellido = trim((string) $request->input('apellido', ''));
            $email = trim((string) $request->input('email', ''));
            if ($nombre === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $volver('perfil_datos');
            }

            $actual = $datosActuales();
            if (! $actual) {
                return $volver('error');
            }
            // Cuentas de Google/Apple: el correo lo administra el proveedor y no se cambia aquí
            if (! empty($actual['google_id']) || ! empty($actual['clerk_id'])) {
                $email = (string) $actual['email'];
            }
            // Cambiar el correo exige la contraseña actual (igual que cambiar la contraseña)
            if (strcasecmp($email, (string) $actual['email']) !== 0
                && ! password_verify((string) $request->input('current_password', ''), (string) $actual['password'])) {
                return $volver('pass_actual');
            }
            if (DB::scalar('SELECT 1 FROM usuarios WHERE email = ? AND id != ?', [$email, $id_usuario]) !== null) {
                return $volver('email_dup');
            }

            $codigo = 'perfil_ok';
            if ($fotos = Subida::archivos($request, 'imagen')) {
                $f = $fotos[0];
                $err = $f->getError();
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($err === UPLOAD_ERR_OK && $f->getSize() > 5 * 1024 * 1024)) {
                    return $volver('foto_grande');
                }
                try {
                    $nueva = Subida::guardar($f, self::usuariosDir(), Subida::IMAGES, 5 * 1024 * 1024, 'user');
                } catch (RuntimeException $e) {
                    $msg = $e->getMessage();
                    if (str_starts_with($msg, 'Tipo de archivo') || str_starts_with($msg, 'La imagen')) {
                        return $volver('foto_tipo');
                    }

                    return $volver(str_contains($msg, 'tamaño') || str_contains($msg, 'demasiado grande') ? 'foto_grande' : 'error');
                }
                $borrarFotoVieja();
                DB::update('UPDATE usuarios SET imagen = ? WHERE id = ?', [$nueva, $id_usuario]);
                session()->put('imagen', $nueva);
                $codigo = 'foto_ok';
            } elseif ($request->input('borrar_imagen', '') === '1') {
                $borrarFotoVieja();
                DB::update('UPDATE usuarios SET imagen = NULL WHERE id = ?', [$id_usuario]);
                session()->put('imagen', null);
                $codigo = 'foto_borrada';
            }

            DB::update('UPDATE usuarios SET nombre = ?, apellido = ?, email = ? WHERE id = ?', [$nombre, $apellido, $email, $id_usuario]);
            session()->put(['nombre' => $nombre, 'apellido' => $apellido, 'email' => $email]);

            return $volver($codigo);
        }

        // ---------- Nombre de usuario ----------
        if ($request->request->has('update_username')) {
            $new_username = trim((string) $request->input('new_username', ''));
            if ($new_username === '') {
                return $volver('user_vacio');
            }
            if (DB::scalar('SELECT 1 FROM usuarios WHERE usuario = ? AND id != ?', [$new_username, $id_usuario]) !== null) {
                return $volver('user_dup');
            }
            DB::update('UPDATE usuarios SET usuario = ? WHERE id = ?', [$new_username, $id_usuario]);
            session()->put('usuario', $new_username);

            return $volver('user_ok');
        }

        // ---------- Tema (ya no se usa en el diseño negro y dorado, se conserva por compatibilidad) ----------
        if ($request->request->has('update_theme')) {
            $theme_color = (string) $request->input('theme_color', '');
            if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $theme_color)) {
                DB::update('UPDATE usuarios SET tema = ? WHERE id = ?', [$theme_color, $id_usuario]);
                session()->put('tema', $theme_color);
            }

            return $volver('perfil_ok');
        }

        // ---------- Contraseña ----------
        if ($request->request->has('update_password')) {
            $current_pass = (string) $request->input('current_password', '');
            $new_pass = (string) $request->input('new_password', '');
            if ($new_pass !== (string) $request->input('confirm_password', '')) {
                return $volver('pass_no_coincide');
            }
            if (strlen($new_pass) < 8) {
                return $volver('pass_corta');
            }
            if (Usuario::errorPassword($new_pass) !== null) {
                return $volver('pass_debil');
            }
            $row = $datosActuales();
            if (! $row || ! password_verify($current_pass, (string) $row['password'])) {
                return $volver('pass_actual');
            }

            Usuario::find($id_usuario)->cambiarPassword($new_pass); // también invalida enlaces de recuperación pendientes
            session()->regenerate(); // nuevo ID de sesión tras cambiar la contraseña

            return $volver('pass_ok');
        }

        return redirect('/php/dashboard-admin/configuracion.php');
    }
}
