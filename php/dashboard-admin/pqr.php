<?php
session_start();

// Comprimir la respuesta (el servidor local no tiene mod_deflate)
if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}
include '../../auth/conexion_be.php';

// Obtener todas las PQR con información del usuario y la última respuesta
$sql = "SELECT pqr.*, usuarios.nombre, usuarios.apellido, usuarios.imagen, usuarios.email,
        (SELECT mensaje FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_mensaje,
        (SELECT archivo FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_archivo,
        (SELECT fecha_respuesta FROM respuestas_pqr WHERE pqr_id = pqr.id ORDER BY id DESC LIMIT 1) as respuesta_fecha
        FROM pqr 
        JOIN usuarios ON pqr.usuario_id = usuarios.id 
        ORDER BY pqr.fecha_creacion DESC";
$result = mysqli_query($conn, $sql);

// Contadores
$total_sql = "SELECT COUNT(*) as count FROM pqr";
$total_res = mysqli_query($conn, $total_sql);
$total_pqr = mysqli_fetch_assoc($total_res)['count'];

$nuevas_sql = "SELECT COUNT(*) as count FROM pqr WHERE estado = 'Pendiente'";
$nuevas_res = mysqli_query($conn, $nuevas_sql);
$nuevas_pqr = mysqli_fetch_assoc($nuevas_res)['count'];

$progreso_sql = "SELECT COUNT(*) as count FROM pqr WHERE estado = 'En Progreso'";
$progreso_res = mysqli_query($conn, $progreso_sql);
$progreso_pqr = mysqli_fetch_assoc($progreso_res)['count'];

$resueltas_sql = "SELECT COUNT(*) as count FROM pqr WHERE estado = 'Resuelto'";
$resueltas_res = mysqli_query($conn, $resueltas_sql);
$resueltas_pqr = mysqli_fetch_assoc($resueltas_res)['count'];
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Panel Admin. (Gestión de PQR)</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <?php include __DIR__ . '/_admin_head.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">
    <div class="flex h-screen w-full">
        <?php $adminActivo = 'pqr'; include __DIR__ . '/_admin_sidebar.php'; ?>
        <div class="flex flex-col flex-1 min-w-0">
            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-4">
                    <button onclick="adminMenu(true)" data-admin-menu aria-label="Abrir menú" class="md:hidden text-text-secondary hover:text-primary">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                    <h2 class="text-lg font-bold text-white hidden sm:block">Gestión de PQR</h2>
                </div>
                <div class="flex items-center gap-4 flex-1 justify-end">
                    <button id="start-tour-btn" class="group flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold">
                        <span class="material-symbols-outlined text-[19px] transition-transform group-hover:rotate-12">help</span>
                        <span class="hidden sm:inline">Guía del Panel</span>
                    </button>
                    <div class="flex items-center gap-2 relative">
                        <!-- Dropdown de Notificaciones 
                        <button id="notification-btn" class="relative size-10 flex items-center justify-center rounded-full hover:bg-[#1b1a17] text-text-secondary transition-colors" onclick="toggleNotifications()">
                            <span class="material-symbols-outlined">notifications</span>
                            <span id="notification-badge" class="absolute top-2.5 right-2.5 size-2 bg-red-500 rounded-full border border-[#2d2920] hidden"></span>
                        </button>
                        -->
                        <!-- Dropdown de Notificaciones -->
                        <div id="notification-dropdown" class="absolute top-12 right-0 w-80 bg-[#1b1a17] rounded-xl shadow-xl border border-[#2d2920] hidden z-50 overflow-hidden">
                            <div class="p-3 border-b border-[#2d2920] flex justify-between items-center">
                                <h3 class="font-bold text-sm text-white">Notificaciones</h3>
                                <span class="text-xs text-primary font-medium cursor-pointer hover:underline" onclick="markAllRead()">Marcar leídas</span>
                            </div>
                            <div id="notification-list" class="max-h-[300px] overflow-y-auto">
                                <!-- Items insertados vía JS -->
                            </div>
                            <div class="p-2 border-t border-[#2d2920] text-center">
                                <a href="#" class="text-xs text-text-secondary hover:text-primary transition-colors">Ver todas las notificaciones</a>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <main class="flex-1 overflow-y-auto p-4 md:p-6 space-y-6 scroll-smooth bg-background-dark">
                <div class="flex flex-col lg:flex-row h-[calc(100vh-8rem)] gap-6">
                    <div class="lg:w-2/5 xl:w-1/3 flex flex-col bg-card-dark rounded-xl border border-[#2d2920] shadow-sm overflow-hidden h-full">
                        <div class="p-4 border-b border-[#2d2920]">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-lg font-bold text-white">Bandeja de Entrada</h2>
                                <button onclick="location.reload()" class="bg-primary hover:bg-primary-hover text-black px-3 py-1.5 rounded-lg text-xs font-bold transition-colors shadow-sm flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">refresh</span>
                                    Refrescar
                                </button>
                            </div>
                            <!-- Cambiar estado a eliminado -->
                            <div class="flex gap-2 mb-4 overflow-x-auto pb-2 scrollbar-hide">
                                <button onclick="filterPQR('all', this)" class="filter-tab px-3 py-1.5 rounded-full text-xs font-semibold bg-primary text-black whitespace-nowrap transition-colors">Todas (<?php echo $total_pqr; ?>)</button>
                                <button onclick="filterPQR('Pendiente', this)" class="filter-tab px-3 py-1.5 rounded-full text-xs font-semibold text-text-secondary bg-[#1b1a17] hover:bg-[#2d2920] whitespace-nowrap transition-colors">Nuevas (<?php echo $nuevas_pqr; ?>)</button>
                                <button onclick="filterPQR('En Progreso', this)" class="filter-tab px-3 py-1.5 rounded-full text-xs font-semibold text-text-secondary bg-[#1b1a17] hover:bg-[#2d2920] whitespace-nowrap transition-colors">En Progreso (<?php echo $progreso_pqr; ?>)</button>
                                <button onclick="filterPQR('Resuelto', this)" class="filter-tab px-3 py-1.5 rounded-full text-xs font-semibold text-text-secondary bg-[#1b1a17] hover:bg-[#2d2920] whitespace-nowrap transition-colors">Resueltas (<?php echo $resueltas_pqr; ?>)</button>
                            </div>
                        </div>
                        <div class="flex-1 overflow-y-auto divide-y divide-[#2d2920]">
                            <?php
                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $imagen_usuario = !empty($row['imagen'])
                                        ? (strpos($row['imagen'], 'assets/') === 0 ? '../../' . $row['imagen'] : '../../assets/img/usuarios/' . $row['imagen'])
                                        : 'https://ui-avatars.com/api/?name=' . urlencode($row['nombre'] . ' ' . $row['apellido']) . '&background=random';
                                    $estado_color = '';
                                    $estado_dot = '';

                                    if ($row['estado'] == 'Pendiente') {
                                        $estado_color = 'text-red-400';
                                        $estado_dot = 'bg-red-500';
                                        $bg_class = 'hover:bg-background-light dark:hover:bg-[#1b1a17] border-transparent'; // Por defecto
                                        // Si quieres resaltar las nuevas, podrías usar lógica adicional aquí
                                    } elseif ($row['estado'] == 'En Progreso') {
                                        $estado_color = 'text-gold-300 dark:text-gold-300';
                                        $estado_dot = 'bg-gold-400';
                                        $bg_class = 'hover:bg-background-light dark:hover:bg-[#1b1a17] border-transparent';
                                    } else {
                                        $estado_color = 'text-green-400 dark:text-green-400';
                                        $estado_dot = 'bg-green-500';
                                        $bg_class = 'hover:bg-background-light dark:hover:bg-[#1b1a17] border-transparent opacity-60';
                                    }

                                    // Cálculo de tiempo relativo
                                    $fecha_pqr = strtotime($row['fecha_creacion']);
                                    $ahora = time();
                                    $diferencia = $ahora - $fecha_pqr;

                                    if ($diferencia < 60) {
                                        $tiempo = "Hace instantes";
                                    } elseif ($diferencia < 3600) {
                                        $tiempo = "Hace " . floor($diferencia / 60) . " min";
                                    } elseif ($diferencia < 86400) {
                                        $tiempo = "Hace " . floor($diferencia / 3600) . " h";
                                    } else {
                                        $tiempo = date('d M', $fecha_pqr);
                                    }

                                    echo '
                                    <div class="pqr-item p-4 cursor-pointer border-l-4 transition-colors ' . $bg_class . '" data-status="' . $row['estado'] . '" data-id="' . (int) $row['id'] . '" onclick="verDetallePQR(' . htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') . ')">
                                        <div class="flex justify-between items-start mb-1">
                                            <div class="flex items-center gap-2">
                                                <span class="w-2 h-2 rounded-full ' . $estado_dot . '"></span>
                                                <span class="text-xs font-bold ' . $estado_color . ' uppercase">PQR #' . $row['id'] . '</span>
                                                <span class="text-[10px] font-medium bg-[#2d2920] text-neutral-300 px-1.5 py-0.5 rounded border border-[#2d2920] ml-1">' . htmlspecialchars($row['tipo'] ?? 'Petición') . '</span>
                                            </div>
                                            <span class="text-xs text-text-secondary">' . $tiempo . '</span>
                                        </div>
                                        <h3 class="text-sm font-bold text-white mb-1 line-clamp-1">' . htmlspecialchars($row['asunto']) . '</h3>
                                        <p class="text-xs text-text-secondary mb-2 line-clamp-2">' . htmlspecialchars($row['mensaje']) . '</p>
                                        <div class="flex items-center gap-2">
                                            <div class="w-5 h-5 rounded-full bg-cover bg-center" style="background-image: url(\'' . $imagen_usuario . '\');"></div>
                                            <span class="text-xs text-neutral-300">' . htmlspecialchars($row['nombre'] . ' ' . $row['apellido']) . '</span>
                                        </div>
                                    </div>
                                    ';
                                }
                            } else {
                                echo '<div class="p-8 text-center text-text-secondary">No hay solicitudes registradas.</div>';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col bg-card-dark rounded-xl border border-[#2d2920] shadow-sm overflow-hidden h-full">
                        <!-- Header estático eliminado -->
                        <div class="flex-1 overflow-y-auto p-6 space-y-6 flex items-center justify-center" id="detalle-pqr-placeholder">
                            <div class="text-center text-text-secondary">
                                <span class="material-symbols-outlined text-4xl mb-2 opacity-50">inbox</span>
                                <p>Selecciona una PQR para ver la conversación completa.</p>
                            </div>
                        </div>

                        <!-- Conversación -->
                        <div class="flex-1 overflow-y-auto p-6 space-y-6 bg-[#0f0f0f]" id="conversacion-container" style="display: none;">
                            <!-- El contenido inicial de la PQR se moverá aquí dinámicamente -->
                            <div id="mensaje-inicial-container"></div>

                            <!-- Las respuestas se cargarán aquí -->
                            <div id="respuestas-list" class="space-y-6 pt-6 border-t border-[#2d2920]"></div>
                        </div>

                        <div class="p-6 border-t border-[#2d2920] bg-[#0f0f0f]/30 hidden" id="respuesta-pqr-container">
                            <form action="responder_pqr_be.php" method="POST" enctype="multipart/form-data" id="form-respuesta">
                                <input type="hidden" name="pqr_id" id="respuesta-pqr-id">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-white mb-2">Responder al usuario</label>
                                    <div class="relative">
                                        <textarea name="mensaje" class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary/50 focus:border-primary text-white min-h-[120px] resize-none" placeholder="Escribe tu respuesta aquí..." required></textarea>
                                        <div class="absolute bottom-2 left-2 flex gap-1 items-center">
                                            <label class="cursor-pointer p-1.5 text-text-secondary hover:text-primary hover:bg-[#2d2920] rounded transition-colors" title="Adjuntar archivo (PDF, JPG, PNG)">
                                                <span class="material-symbols-outlined text-xl">attach_file</span>
                                                <input type="file" name="adjunto" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="document.getElementById('file-name').textContent = this.files[0] ? this.files[0].name : ''">
                                            </label>
                                            <span id="file-name" class="text-xs text-text-secondary truncate max-w-[150px]"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm text-text-secondary">Cambiar estado a:</span>
                                            <select name="estado" id="respuesta-estado" class="bg-[#1b1a17] border border-[#2d2920] rounded-md text-sm py-1.5 pl-2 pr-8 focus:ring-1 focus:ring-primary text-white">
                                                <option value="En Progreso">En Progreso</option>
                                                <option value="Resuelto">Resuelto</option>
                                                <option value="Pendiente">Pendiente</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="submit" id="btn-enviar-respuesta" class="bg-primary hover:bg-primary-hover text-black px-6 py-2 rounded-lg font-semibold transition-all shadow-lg shadow-primary/30 flex items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">send</span>
                                        Enviar Respuesta
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        /* Alerta animada al enviar una respuesta (mismo estilo que configuración) */
        .pa-wrap{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);opacity:0;transition:opacity .3s}
        .pa-wrap.show{opacity:1}
        .pa-card{position:relative;width:100%;max-width:23rem;background:#131313;border:1px solid #2d2920;border-radius:1.5rem;padding:2.25rem 1.75rem 1.75rem;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,.7);overflow:hidden;transform:translateY(24px) scale(.9);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-wrap.show .pa-card{transform:none}
        .pa-card::before{content:"";position:absolute;top:0;left:0;right:0;height:3px;background:var(--pa,#d4af37)}
        .pa-avatar{position:relative;width:104px;height:104px;margin:0 auto 1.25rem}
        .pa-avatar img,.pa-avatar .pa-ini{width:104px;height:104px;border-radius:9999px;object-fit:cover;border:3px solid var(--pa,#d4af37);animation:pa-pop .6s .15s both cubic-bezier(.2,1.5,.4,1)}
        .pa-avatar .pa-ini{display:flex;align-items:center;justify-content:center;background:#1b1a17;color:#d4af37;font-weight:800;font-size:2rem}
        .pa-ring{position:absolute;inset:-9px;border-radius:9999px;border:2px solid var(--pa,#d4af37);opacity:0;animation:pa-ring 1.6s .3s ease-out 2}
        .pa-badge{position:absolute;right:-2px;bottom:-2px;width:36px;height:36px;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;border:3px solid #131313;animation:pa-pop .5s .5s both cubic-bezier(.2,1.6,.4,1)}
        .pa-icon{width:84px;height:84px;margin:0 auto 1.25rem;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;animation:pa-pop .55s .1s both cubic-bezier(.2,1.5,.4,1);box-shadow:0 0 0 10px color-mix(in srgb,var(--pa,#d4af37) 15%,transparent)}
        .pa-svg path{stroke-dasharray:40;stroke-dashoffset:40;animation:pa-draw .45s .55s forwards ease-out}
        .pa-title{font-family:'Playfair Display',Georgia,serif;font-size:1.5rem;font-weight:700;color:#fff;margin-bottom:.4rem;animation:pa-up .5s .35s both}
        .pa-line{display:block;width:3rem;height:2px;background:var(--pa,#d4af37);margin:0 auto .9rem;animation:pa-grow .5s .45s both}
        .pa-msg{font-size:.9rem;color:#a3a3a3;line-height:1.5;animation:pa-up .5s .5s both}
        .pa-btn{margin-top:1.5rem;width:100%;padding:.75rem;border:0;border-radius:.75rem;background:var(--pa,#d4af37);color:#0b0b0b;font-weight:800;font-size:.85rem;cursor:pointer;transition:filter .2s;animation:pa-up .5s .6s both}
        .pa-btn.pa-sec{background:#1b1a17;color:#e6c766;border:1px solid #2d2920;margin-top:.6rem}
        .pa-btn:hover{filter:brightness(1.12)}
        .pa-btn:focus-visible{outline:2px solid #fff;outline-offset:3px}
        .pa-bar{position:absolute;left:0;bottom:0;height:3px;background:var(--pa,#d4af37);opacity:.6;animation:pa-bar linear forwards}
        .pa-spark{position:absolute;width:6px;height:6px;border-radius:9999px;background:#e6c766;top:50%;left:50%;opacity:0;animation:pa-spark 1s .45s ease-out forwards}
        .pa-toast{position:fixed;left:50%;bottom:1.5rem;z-index:100;display:flex;align-items:center;gap:.6rem;background:#131313;border:1px solid #2d2920;border-left:3px solid #d4af37;color:#e5e5e5;font-size:.8rem;font-weight:600;padding:.75rem 1rem;border-radius:.75rem;box-shadow:0 12px 30px rgba(0,0,0,.6);transform:translate(-50%,160%);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-toast.show{transform:translate(-50%,0)}
        .pa-bump{animation:pa-pop .5s cubic-bezier(.2,1.5,.4,1)}
        .pa-shake{animation:pa-shake .45s}
        @keyframes pa-pop{0%{transform:scale(0)}100%{transform:scale(1)}}
        @keyframes pa-ring{0%{transform:scale(.85);opacity:.9}100%{transform:scale(1.35);opacity:0}}
        @keyframes pa-draw{to{stroke-dashoffset:0}}
        @keyframes pa-up{0%{opacity:0;transform:translateY(10px)}100%{opacity:1;transform:none}}
        @keyframes pa-grow{0%{transform:scaleX(0)}100%{transform:scaleX(1)}}
        @keyframes pa-bar{from{width:100%}to{width:0}}
        @keyframes pa-spark{0%{opacity:1;transform:translate(-50%,-50%) rotate(var(--r)) translateY(0)}100%{opacity:0;transform:translate(-50%,-50%) rotate(var(--r)) translateY(-84px) scale(.3)}}
        @keyframes pa-shake{0%,100%{transform:none}20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}
        .pa-plane{animation:pa-fly 1.1s .45s cubic-bezier(.5,0,.3,1) both}
        .pa-trail{position:absolute;height:2px;border-radius:2px;background:linear-gradient(90deg,transparent,#e6c766);opacity:0;animation:pa-trail .9s .55s ease-out both}
        .pa-sending{opacity:.75;pointer-events:none}
        .pa-sending .material-symbols-outlined{animation:pa-send .9s ease-in-out infinite}
        .resp-nueva{animation:pa-up .6s cubic-bezier(.2,1.2,.4,1) both}
        @keyframes pa-fly{0%{transform:translate(-26px,22px) rotate(-12deg) scale(.4);opacity:0}45%{transform:translate(4px,-4px) rotate(4deg) scale(1.1);opacity:1}70%{transform:translate(0,0) rotate(-3deg) scale(.96)}100%{transform:none;opacity:1}}
        @keyframes pa-trail{0%{opacity:0;transform:translateX(-30px) scaleX(.2)}40%{opacity:.9}100%{opacity:0;transform:translateX(10px) scaleX(1)}}
        @keyframes pa-send{0%,100%{transform:none}50%{transform:translate(3px,-3px) rotate(-8deg)}}
        @media (prefers-reduced-motion:reduce){.pa-wrap *,.pa-card,.pa-toast,.pa-sending .material-symbols-outlined{animation:none!important;transition:none!important}.pa-svg path{stroke-dashoffset:0}}
    </style>
    <script src="/js/pqr.js"></script>

</body>

</html>