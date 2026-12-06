<?php
date_default_timezone_set('America/Bogota'); // el php.ini local está en Europe/Berlin
session_start();

// Verificación de seguridad
if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'Admin') {
    header('Location: ../../auth/login.php');
    exit;
}

include '../../auth/conexion_be.php';

if ($conn->connect_error) {
    die('Error de conexión a la base de datos.');
}

// --- Indicadores ---
$contar = static function (mysqli $conn, string $sql): int {
    $res = $conn->query($sql);
    return $res ? (int) ($res->fetch_row()[0] ?? 0) : 0;
};
$total_reservas     = $contar($conn, "SELECT COUNT(*) FROM reservas");
$reservas_pend      = $contar($conn, "SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'");
$total_pqr          = $contar($conn, "SELECT COUNT(*) FROM pqr");
$pqr_pendientes     = $contar($conn, "SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'");
$total_usuarios     = $contar($conn, "SELECT COUNT(*) FROM usuarios WHERE rol != 'Admin'");
$total_sugerencias  = $contar($conn, "SELECT COUNT(*) FROM sugerencias");

// Apartamentos
$apartamentos_res = $conn->query("SELECT id, titulo, ubicacion, habitaciones, capacidad, precio, imagen_principal FROM apartamentos ORDER BY id LIMIT 6");

// Próximas llegadas (hoy en adelante, sin canceladas)
$llegadas_res = $conn->query("SELECT r.id, r.nombre_cliente, r.apellido_cliente, r.fecha_checkin, r.fecha_checkout, r.estado,
                                     r.adultos, r.ninos, r.bebes, a.titulo
                              FROM reservas r
                              JOIN apartamentos a ON a.id = r.apartamento_id
                              WHERE r.fecha_checkin >= CURDATE() AND r.estado IN ('pendiente', 'confirmada')
                              ORDER BY r.fecha_checkin ASC
                              LIMIT 5");

// PQR recientes
$pqr_res = $conn->query("SELECT p.id, p.tipo, p.asunto, p.mensaje, p.estado, p.fecha_creacion,
                                u.nombre, u.apellido, u.imagen AS usuario_imagen
                         FROM pqr p
                         JOIN usuarios u ON p.usuario_id = u.id
                         ORDER BY p.fecha_creacion DESC LIMIT 5");

// --- Utilidades de presentación ---
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Foto de un apartamento: versión WebP liviana si existe (las originales pesan varios MB)
$imgApt = static function (?string $file): string {
    $file = basename((string) $file);
    $base = pathinfo($file, PATHINFO_FILENAME);
    foreach (["$base-640.webp", "$base.webp"] as $opt) {
        if ($base !== '' && is_file(__DIR__ . '/../../assets/img/apartamentos/opt/' . $opt)) {
            return '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        }
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
};

// Foto de un usuario: la BD guarda "assets/img/usuarios/x.jpg" o solo "x.jpg"
$imgUsuario = static function (?string $img): string {
    $img = trim((string) $img);
    if ($img === '') return '';
    if (preg_match('#^https?://#i', $img)) return $img;
    return '/assets/img/usuarios/' . rawurlencode(basename($img));
};
$iniciales = static function (string $nombre, string $apellido = ''): string {
    $i = mb_strtoupper(mb_substr(trim($nombre), 0, 1) . mb_substr(trim($apellido), 0, 1));
    return $i !== '' ? $i : '?';
};

$MESES = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$MESES_L = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$fechaCorta = static function (string $f) use ($MESES): string {
    $t = strtotime($f);
    return $t ? date('j', $t) . ' ' . $MESES[(int) date('n', $t)] : '';
};
$hoyTexto = ucfirst($DIAS[(int) date('w')]) . ', ' . date('j') . ' de ' . $MESES_L[(int) date('n')] . ' de ' . date('Y');

$adminNombre = trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));
$adminFoto = $imgUsuario($_SESSION['imagen'] ?? '');

$ESTADO_RESERVA = [
    'pendiente'  => ['Por confirmar', 'bg-gold-400/15 text-gold-300 ring-gold-400/30'],
    'confirmada' => ['Confirmada', 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/30'],
];
$ESTADO_PQR = [
    'Pendiente'   => 'bg-red-500/10 text-red-300 ring-red-500/30',
    'En Progreso' => 'bg-gold-400/15 text-gold-300 ring-gold-400/30',
    'Resuelto'    => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/30',
];

// Comprimir la respuesta (el servidor local no tiene mod_deflate)
if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Panel de Administrador - Santamartabeachfront</title>
    <meta name="description" content="Panel de administración de Santamartabeachfront.">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <?php include __DIR__ . '/_admin_head.php'; ?>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">
    <div class="flex h-screen w-full">
        <?php $adminActivo = 'dashboard'; include __DIR__ . '/_admin_sidebar.php'; ?>

        <div class="flex flex-col flex-1 min-w-0">
            <header class="h-16 bg-[#0b0b0b]/85 backdrop-blur border-b border-[#2d2920] flex items-center justify-between px-4 md:px-8 sticky top-0 z-10">
                <div class="flex items-center gap-3">
                    <button type="button" id="mobile-menu-btn" onclick="adminMenu(true)" data-admin-menu class="md:hidden text-neutral-300 hover:text-gold-400 transition-colors" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
                        <span class="material-symbols-outlined" aria-hidden="true">menu</span>
                    </button>
                    <p class="text-sm font-semibold text-neutral-300 hidden sm:flex items-center gap-2">
                        <span class="material-symbols-outlined text-gold-400 text-xl" aria-hidden="true">schedule</span>
                        <?= $e($hoyTexto) ?>
                    </p>
                </div>
                <button type="button" id="start-tour" class="flex items-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">help</span>
                    Guía del panel
                </button>
            </header>

            <main class="flex-1 overflow-y-auto thin-scroll p-4 md:p-8 space-y-10 scroll-smooth" id="main">
                <!-- Saludo e indicadores -->
                <section id="dashboard-section" aria-labelledby="titulo-resumen">
                    <div class="mb-8 reveal" style="--d:0s">
                        <p class="text-[11px] uppercase tracking-[0.3em] text-gold-400 font-bold mb-2" id="saludo">Bienvenido</p>
                        <h1 id="titulo-resumen" class="font-serif text-3xl md:text-4xl font-bold text-white">
                            Hola, <span class="shine"><?= $e($_SESSION['nombre'] ?? 'Admin') ?></span>
                        </h1>
                        <span class="gold-line block w-14 h-0.5 bg-gold-400 mt-4" aria-hidden="true"></span>
                        <p class="text-neutral-400 text-sm mt-4">Así va Santamartabeachfront hoy.</p>
                    </div>

                    <?php
                    $kpis = [
                        ['href' => 'reservas.php', 'icon' => 'calendar_month', 'label' => 'Reservas totales', 'val' => $total_reservas,
                         'sub' => $reservas_pend . ' por confirmar', 'p' => $total_reservas ? $reservas_pend / $total_reservas : 0],
                        ['href' => 'reservas.php', 'icon' => 'pending_actions', 'label' => 'Por confirmar', 'val' => $reservas_pend,
                         'sub' => $reservas_pend > 0 ? 'Esperan tu revisión' : 'Todo al día', 'p' => $total_reservas ? $reservas_pend / $total_reservas : 0, 'alerta' => $reservas_pend > 0],
                        ['href' => 'pqr.php', 'icon' => 'contact_support', 'label' => 'PQR pendientes', 'val' => $pqr_pendientes,
                         'sub' => 'de ' . $total_pqr . ' en total', 'p' => $total_pqr ? $pqr_pendientes / $total_pqr : 0, 'alerta' => $pqr_pendientes > 0, 'rojo' => true],
                        ['href' => 'usuarios.php', 'icon' => 'group', 'label' => 'Huéspedes registrados', 'val' => $total_usuarios,
                         'sub' => $total_sugerencias . ' sugerencias recibidas', 'p' => 1],
                    ];
                    ?>
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                        <?php foreach ($kpis as $i => $k): ?>
                            <a href="<?= $k['href'] ?>" class="kpi reveal block bg-[#131313] p-4 sm:p-5 rounded-2xl border border-[#2d2920] focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400" style="--d:<?= 0.08 + $i * 0.08 ?>s">
                                <div class="flex justify-between items-start mb-5">
                                    <span class="kpi-icon size-11 rounded-xl flex items-center justify-center <?= !empty($k['rojo']) && $k['alerta'] ? 'bg-red-600/15 text-red-400' : 'bg-gold-400/10 text-gold-400' ?>">
                                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true"><?= $k['icon'] ?></span>
                                    </span>
                                    <?php if (!empty($k['alerta'])): ?>
                                        <span class="ping size-2.5 rounded-full mt-1 <?= !empty($k['rojo']) ? 'bg-red-500' : 'bg-gold-400' ?>" aria-hidden="true"></span>
                                    <?php else: ?>
                                        <span class="kpi-arrow material-symbols-outlined text-gold-400 text-xl" aria-hidden="true">arrow_forward</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-neutral-400 text-xs sm:text-sm font-medium leading-tight"><?= $k['label'] ?></p>
                                <p class="text-3xl sm:text-4xl font-extrabold text-white mt-1 tabular-nums" data-count="<?= (int) $k['val'] ?>"><?= (int) $k['val'] ?></p>
                                <div class="mt-4 h-1 rounded-full bg-[#2d2920] overflow-hidden" aria-hidden="true">
                                    <div class="kpi-bar h-full rounded-full <?= !empty($k['rojo']) ? 'bg-red-500' : 'bg-gold-400' ?>" style="--p:<?= round(max(0.04, min(1, $k['p'])), 3) ?>"></div>
                                </div>
                                <p class="text-xs text-neutral-400 mt-2"><?= $e($k['sub']) ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <div class="grid grid-cols-1 xl:grid-cols-5 gap-8">
                    <!-- Próximas llegadas -->
                    <section class="xl:col-span-3 reveal-group" id="arrivals-section" aria-labelledby="titulo-llegadas">
                        <div class="flex justify-between items-end mb-4 reveal">
                            <div>
                                <h2 id="titulo-llegadas" class="font-serif text-2xl font-bold text-white flex items-center gap-3">
                                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">flight_land</span>
                                    Próximas llegadas
                                </h2>
                                <span class="block w-10 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                            </div>
                            <a href="reservas.php" class="text-xs font-bold text-gold-300 hover:text-gold-200 flex items-center gap-1 group">Ver reservas <span class="material-symbols-outlined text-base transition-transform group-hover:translate-x-1" aria-hidden="true">arrow_forward</span></a>
                        </div>
                        <div class="bg-[#131313] rounded-2xl border border-[#2d2920] divide-y divide-[#2d2920] overflow-hidden reveal">
                            <?php if ($llegadas_res && $llegadas_res->num_rows > 0): ?>
                                <?php while ($l = $llegadas_res->fetch_assoc()):
                                    $dias = (int) floor((strtotime($l['fecha_checkin']) - strtotime(date('Y-m-d'))) / 86400);
                                    $cuando = $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Mañana' : 'En ' . $dias . ' días');
                                    $st = $ESTADO_RESERVA[$l['estado']] ?? ['—', 'bg-neutral-700/30 text-neutral-300 ring-neutral-600'];
                                    $pax = (int) $l['adultos'] + (int) $l['ninos'] + (int) $l['bebes'];
                                    $t = strtotime($l['fecha_checkin']);
                                ?>
                                    <a href="reservas.php" class="row-item flex items-center gap-4 p-4">
                                        <span class="w-14 shrink-0 rounded-xl border <?= $dias <= 1 ? 'border-gold-400 bg-gold-400/10' : 'border-[#2d2920] bg-[#1b1a17]' ?> text-center py-1.5">
                                            <span class="block text-xl font-extrabold text-white leading-none"><?= date('j', $t) ?></span>
                                            <span class="block text-[10px] uppercase tracking-wider text-gold-400 mt-1"><?= $MESES[(int) date('n', $t)] ?></span>
                                        </span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block font-bold text-sm text-white truncate"><?= $e(trim($l['nombre_cliente'] . ' ' . $l['apellido_cliente'])) ?></span>
                                            <span class="block text-xs text-neutral-400 truncate mt-0.5"><?= $e($l['titulo']) ?> · <?= $pax ?> <?= $pax === 1 ? 'huésped' : 'huéspedes' ?> · hasta el <?= $e($fechaCorta($l['fecha_checkout'])) ?></span>
                                        </span>
                                        <span class="flex flex-col items-end gap-1.5 shrink-0">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ring-1 <?= $st[1] ?>"><?= $st[0] ?></span>
                                            <span class="text-[11px] font-semibold <?= $dias <= 1 ? 'text-gold-300' : 'text-neutral-400' ?>"><?= $cuando ?></span>
                                        </span>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="p-10 text-center">
                                    <span class="material-symbols-outlined text-4xl text-gold-400/60" aria-hidden="true">calendar_month</span>
                                    <p class="text-sm text-neutral-400 mt-2">No hay llegadas programadas.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- Bandeja de PQR -->
                    <section class="xl:col-span-2" id="pqr-section" aria-labelledby="titulo-pqr">
                        <div class="flex justify-between items-end mb-4 reveal">
                            <div>
                                <h2 id="titulo-pqr" class="font-serif text-2xl font-bold text-white flex items-center gap-3">
                                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">mail</span>
                                    Bandeja de PQR
                                </h2>
                                <span class="block w-10 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                            </div>
                            <?php if ($pqr_pendientes > 0): ?>
                                <span class="flex items-center gap-2 bg-red-600/15 text-red-300 ring-1 ring-red-500/30 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                    <span class="ping size-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                                    <?= $pqr_pendientes ?> <?= $pqr_pendientes === 1 ? 'nueva' : 'nuevas' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="bg-[#131313] rounded-2xl border border-[#2d2920] divide-y divide-[#2d2920] overflow-hidden reveal">
                            <?php if ($pqr_res && $pqr_res->num_rows > 0): ?>
                                <?php while ($pqr = $pqr_res->fetch_assoc()):
                                    $foto = $imgUsuario($pqr['usuario_imagen']);
                                    $nombre = trim($pqr['nombre'] . ' ' . $pqr['apellido']);
                                    $stPqr = $ESTADO_PQR[$pqr['estado']] ?? 'bg-neutral-700/30 text-neutral-300 ring-neutral-600';
                                ?>
                                    <div class="row-item p-4 flex items-start gap-3">
                                        <?php if ($foto !== ''): ?>
                                            <img src="<?= $e($foto) ?>" alt="" width="40" height="40" loading="lazy" class="size-10 rounded-full object-cover ring-1 ring-[#2d2920] shrink-0">
                                        <?php else: ?>
                                            <span class="size-10 rounded-full bg-[#1b1a17] ring-1 ring-gold-400/40 text-gold-300 text-xs font-extrabold flex items-center justify-center shrink-0" aria-hidden="true"><?= $e($iniciales($pqr['nombre'], $pqr['apellido'])) ?></span>
                                        <?php endif; ?>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex justify-between items-baseline gap-2">
                                                <p class="font-bold text-sm text-white truncate"><?= $e($nombre) ?></p>
                                                <p class="text-[10px] text-neutral-400 font-semibold uppercase shrink-0"><?= $e($fechaCorta($pqr['fecha_creacion'])) ?> · <?= date('H:i', strtotime($pqr['fecha_creacion'])) ?></p>
                                            </div>
                                            <p class="text-xs font-semibold text-neutral-200 mt-0.5 truncate"><span class="text-gold-400"><?= $e($pqr['tipo']) ?>:</span> <?= $e($pqr['asunto']) ?></p>
                                            <p class="text-xs text-neutral-400 line-clamp-1 mt-0.5"><?= $e($pqr['mensaje']) ?></p>
                                            <div class="mt-2.5 flex items-center gap-2">
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ring-1 <?= $stPqr ?>"><?= $e($pqr['estado']) ?></span>
                                                <button type="button" class="js-responder ml-auto text-[11px] font-bold bg-gold-400 text-black px-3 py-1.5 rounded-lg hover:bg-gold-300 active:scale-95 transition flex items-center gap-1"
                                                    data-id="<?= (int) $pqr['id'] ?>" data-nombre="<?= $e($nombre) ?>" data-asunto="<?= $e($pqr['asunto']) ?>">
                                                    <span class="material-symbols-outlined text-sm" aria-hidden="true">send</span> Responder
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="p-10 text-center">
                                    <span class="material-symbols-outlined text-4xl text-gold-400/60" aria-hidden="true">inbox</span>
                                    <p class="text-sm text-neutral-400 mt-2">Bandeja al día, no hay PQR.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <a href="pqr.php" class="mt-3 text-xs font-bold text-gold-300 hover:text-gold-200 inline-flex items-center gap-1 group">Ver todas las PQR <span class="material-symbols-outlined text-base transition-transform group-hover:translate-x-1" aria-hidden="true">arrow_forward</span></a>
                    </section>
                </div>

                <!-- Apartamentos -->
                <section class="pb-16" id="apartments-section" aria-labelledby="titulo-apt">
                    <div class="flex justify-between items-end mb-4 reveal">
                        <div>
                            <h2 id="titulo-apt" class="font-serif text-2xl font-bold text-white flex items-center gap-3">
                                <span class="material-symbols-outlined text-gold-400" aria-hidden="true">apartment</span>
                                Apartamentos
                            </h2>
                            <span class="block w-10 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                        </div>
                        <a href="apartamentos.php" class="text-xs font-bold text-gold-300 hover:text-gold-200 flex items-center gap-1 group">Gestionar <span class="material-symbols-outlined text-base transition-transform group-hover:translate-x-1" aria-hidden="true">arrow_forward</span></a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        <?php if ($apartamentos_res && $apartamentos_res->num_rows > 0): $n = 0; ?>
                            <?php while ($apt = $apartamentos_res->fetch_assoc()): $img = $imgApt($apt['imagen_principal']); ?>
                                <article class="apt-card reveal bg-[#131313] rounded-2xl border border-[#2d2920] overflow-hidden flex" style="--d:<?= 0.06 * $n++ ?>s">
                                    <div class="relative w-32 shrink-0 overflow-hidden bg-[#1b1a17]">
                                        <img src="<?= $e($img) ?>" alt="" width="128" height="128" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                        <span class="absolute top-2 left-2 flex items-center gap-1 text-[10px] font-bold text-emerald-300 bg-black/75 ring-1 ring-emerald-400/40 px-2 py-0.5 rounded-full">
                                            <span class="size-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>Activo
                                        </span>
                                    </div>
                                    <div class="flex-1 min-w-0 p-4 flex flex-col">
                                        <h3 class="font-bold text-white leading-snug line-clamp-2"><?= $e($apt['titulo']) ?></h3>
                                        <p class="text-[11px] text-neutral-400 mt-1 flex items-center gap-1 truncate">
                                            <span class="material-symbols-outlined text-sm text-gold-400" aria-hidden="true">location_on</span><?= $e($apt['ubicacion']) ?>
                                        </p>
                                        <p class="text-[11px] text-neutral-400 mt-1 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm text-gold-400" aria-hidden="true">bed</span><?= (int) $apt['habitaciones'] ?> hab · <?= $e($apt['capacidad']) ?> pax
                                        </p>
                                        <div class="mt-auto pt-3 flex items-center justify-between">
                                            <span class="text-sm font-extrabold text-gold-300">$<?= number_format((float) $apt['precio'], 0, ',', '.') ?><span class="text-[10px] font-medium text-neutral-400"> /noche</span></span>
                                            <button type="button" class="js-ver text-[11px] font-bold text-neutral-300 hover:text-gold-300 flex items-center gap-1 transition-colors" data-id="<?= (int) $apt['id'] ?>" data-img="<?= $e($img) ?>">
                                                <span class="material-symbols-outlined text-base" aria-hidden="true">visibility</span> Ver
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-full text-center py-10 text-neutral-400 bg-[#131313] rounded-2xl border border-[#2d2920]">
                                No hay apartamentos registrados.
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Ver apartamento -->
    <div id="viewModal" class="modal fixed inset-0 z-50 items-center justify-center p-4 bg-black/75 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="view_titulo">
        <div class="modal-card bg-[#131313] border border-[#2d2920] rounded-2xl overflow-hidden shadow-2xl shadow-black w-full max-w-2xl max-h-[90vh] flex flex-col">
            <div class="relative h-56 sm:h-64 w-full bg-[#1b1a17] shrink-0">
                <img id="view_img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/30" aria-hidden="true"></div>
                <button type="button" onclick="closeModal('viewModal')" class="absolute top-3 right-3 size-9 rounded-full bg-black/60 text-white hover:bg-gold-400 hover:text-black flex items-center justify-center transition-colors" aria-label="Cerrar">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
                </button>
            </div>
            <div class="p-6 overflow-y-auto thin-scroll">
                <h3 class="font-serif text-2xl font-bold text-white" id="view_titulo"></h3>
                <span class="block w-10 h-0.5 bg-gold-400 my-3" aria-hidden="true"></span>
                <p class="text-sm text-neutral-400 mb-4 flex items-center gap-1">
                    <span class="material-symbols-outlined text-base text-gold-400" aria-hidden="true">location_on</span> <span id="view_ubicacion"></span>
                </p>
                <p id="view_descripcion" class="text-sm text-neutral-300 leading-relaxed whitespace-pre-line"></p>
            </div>
            <div class="flex justify-between items-center px-6 py-4 border-t border-[#2d2920] bg-[#0f0f0f] shrink-0">
                <div class="text-2xl font-extrabold text-gold-300" id="view_precio"></div>
                <a href="apartamentos.php" class="px-4 py-2 bg-gold-400 hover:bg-gold-300 text-black text-sm font-bold rounded-lg transition-colors">Gestionar</a>
            </div>
        </div>
    </div>

    <!-- Responder PQR -->
    <div id="responseModal" class="modal fixed inset-0 z-50 items-center justify-center p-4 bg-black/75 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="resp_titulo">
        <div class="modal-card bg-[#131313] border border-[#2d2920] rounded-2xl overflow-hidden shadow-2xl shadow-black w-full max-w-lg">
            <form id="responseForm" action="responder_pqr_be.php" method="POST">
                <input type="hidden" name="pqr_id" id="modal_pqr_id">
                <div class="p-6">
                    <div class="flex justify-between items-start">
                        <h3 id="resp_titulo" class="font-serif text-xl font-bold text-white">Responder PQR</h3>
                        <button type="button" onclick="closeModal('responseModal')" class="text-neutral-400 hover:text-gold-400 transition-colors" aria-label="Cerrar">
                            <span class="material-symbols-outlined" aria-hidden="true">close</span>
                        </button>
                    </div>
                    <span class="block w-10 h-0.5 bg-gold-400 my-3" aria-hidden="true"></span>
                    <p class="text-sm text-neutral-400">Para <span id="modal_user_name" class="font-bold text-white"></span></p>
                    <p class="text-xs text-gold-300 mt-1 mb-4 truncate" id="modal_asunto"></p>
                    <label for="resp_mensaje" class="block text-xs font-bold text-neutral-300 mb-1.5">Respuesta</label>
                    <textarea id="resp_mensaje" name="mensaje" rows="4" class="w-full rounded-lg bg-[#1b1a17] border-[#2d2920] text-white text-sm placeholder:text-neutral-400 focus:border-gold-400 focus:ring-gold-400" placeholder="Escribe tu respuesta aquí..." required></textarea>
                    <label for="resp_estado" class="block text-xs font-bold text-neutral-300 mt-4 mb-1.5">Nuevo estado</label>
                    <select id="resp_estado" name="estado" class="w-full rounded-lg bg-[#1b1a17] border-[#2d2920] text-white text-sm focus:border-gold-400 focus:ring-gold-400">
                        <option value="En Progreso">En progreso</option>
                        <option value="Resuelto">Resuelto</option>
                    </select>
                </div>
                <div class="px-6 py-4 bg-[#0f0f0f] border-t border-[#2d2920] flex justify-end gap-2">
                    <button type="button" onclick="closeModal('responseModal')" class="px-4 py-2 text-sm font-bold text-neutral-400 hover:text-white transition-colors">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-gold-400 hover:bg-gold-300 text-black text-sm font-bold rounded-lg transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">send</span> Enviar respuesta
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ---------- Ventanas emergentes ----------
        let ultimoFoco = null;
        function openModal(id) {
            ultimoFoco = document.activeElement;
            const m = document.getElementById(id);
            m.classList.add('open');
            const f = m.querySelector('textarea') || m.querySelector('button');
            setTimeout(() => f && f.focus({ preventScroll: true }), 50);
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('open');
            if (ultimoFoco) ultimoFoco.focus({ preventScroll: true });
        }
        document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); }));
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.modal.open').forEach(m => closeModal(m.id));
        });

        const precioCOP = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
        document.querySelectorAll('.js-ver').forEach(btn => btn.addEventListener('click', async () => {
            document.getElementById('view_img').src = btn.dataset.img;
            ['view_titulo', 'view_ubicacion', 'view_descripcion', 'view_precio'].forEach(id => document.getElementById(id).textContent = '…');
            openModal('viewModal');
            try {
                const r = await fetch('get_apartamento.php?id=' + encodeURIComponent(btn.dataset.id));
                const d = await r.json();
                if (d.error) throw new Error(d.error);
                document.getElementById('view_titulo').textContent = d.titulo;
                document.getElementById('view_ubicacion').textContent = d.ubicacion;
                document.getElementById('view_descripcion').textContent = d.descripcion;
                document.getElementById('view_precio').textContent = precioCOP.format(+d.precio || 0) + ' / noche';
            } catch (err) {
                document.getElementById('view_titulo').textContent = 'No se pudo cargar el apartamento';
                ['view_ubicacion', 'view_descripcion', 'view_precio'].forEach(id => document.getElementById(id).textContent = '');
            }
        }));

        document.querySelectorAll('.js-responder').forEach(btn => btn.addEventListener('click', () => {
            document.getElementById('modal_pqr_id').value = btn.dataset.id;
            document.getElementById('modal_user_name').textContent = btn.dataset.nombre;
            document.getElementById('modal_asunto').textContent = btn.dataset.asunto;
            openModal('responseModal');
        }));

        // ---------- Saludo según la hora ----------
        (function () {
            const h = new Date().getHours();
            document.getElementById('saludo').textContent = h < 12 ? 'Buenos días' : (h < 19 ? 'Buenas tardes' : 'Buenas noches');
        })();

        // ---------- Entrada de los bloques y conteo de los números ----------
        (function () {
            const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const contar = el => {
                const fin = +el.dataset.count || 0;
                if (reduce || fin === 0) return;
                const dur = 1100, t0 = performance.now();
                const paso = t => {
                    const p = Math.min(1, (t - t0) / dur);
                    el.textContent = Math.round(fin * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(paso);
                };
                el.textContent = '0';
                requestAnimationFrame(paso);
            };
            const mostrar = el => {
                el.classList.add('in');
                el.querySelectorAll('[data-count]').forEach(contar);
            };
            const els = document.querySelectorAll('.reveal');
            if (!('IntersectionObserver' in window)) { els.forEach(mostrar); return; }
            const io = new IntersectionObserver(entries => entries.forEach(en => {
                if (en.isIntersecting) { mostrar(en.target); io.unobserve(en.target); }
            }), { root: document.getElementById('main'), threshold: 0.12 });
            els.forEach(el => io.observe(el));
        })();

        // ---------- Tutorial: la librería se descarga solo al abrirlo ----------
        let tourLib = null;
        function loadTourLib() {
            if (tourLib) return tourLib;
            tourLib = new Promise((resolve, reject) => {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css';
                document.head.prepend(css);
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js';
                s.onload = resolve;
                s.onerror = () => { tourLib = null; reject(); };
                document.head.appendChild(s);
            });
            return tourLib;
        }
        document.getElementById('start-tour').addEventListener('click', async () => {
            try { await loadTourLib(); } catch (e) { return; }
            if (innerWidth < 768) adminMenu(false);
            window.driver.js.driver({
                showProgress: true,
                nextBtnText: 'Siguiente',
                prevBtnText: 'Anterior',
                doneBtnText: 'Listo',
                progressText: '{{current}} de {{total}}',
                steps: [
                    { element: '#dashboard-section', popover: { title: 'Resumen', description: 'Los indicadores principales. Toca una tarjeta para ir a esa sección.', side: 'bottom', align: 'start' } },
                    { element: '#arrivals-section', popover: { title: 'Próximas llegadas', description: 'Los huéspedes que llegan pronto y si su reserva ya está confirmada.', side: 'top', align: 'start' } },
                    { element: '#pqr-section', popover: { title: 'Bandeja de PQR', description: 'Responde preguntas, quejas y reclamos directamente desde aquí.', side: 'top', align: 'start' } },
                    { element: '#apartments-section', popover: { title: 'Apartamentos', description: 'Vista rápida de tus apartamentos, su precio y su estado.', side: 'top', align: 'start' } },
                    { element: '#sidebar', popover: { title: 'Menú', description: 'Desde aquí llegas a reservas, usuarios, PQR, sugerencias y configuración.', side: 'right', align: 'start' } }
                ]
            }).drive();
        });
    </script>
</body>

</html>
