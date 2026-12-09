<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

include '../../auth/conexion_be.php';

// 1. OBTENER ESTADÍSTICAS REALES
$total_res = $conn->query("SELECT COUNT(*) as total FROM reservas")->fetch_assoc()['total'];
$pendientes = $conn->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'pendiente'")->fetch_assoc()['total'];
$confirmadas = $conn->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'confirmada'")->fetch_assoc()['total'];
$canceladas = $conn->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'cancelada'")->fetch_assoc()['total'];
$finalizadas = $conn->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'finalizada'")->fetch_assoc()['total'];

// 2. CONSULTA DE RESERVAS (20 por página, con búsqueda en todas)
$por_pagina = 20;
$q = trim((string) ($_GET['q'] ?? ''));
$where = '';
$tipos = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where = "WHERE (r.nombre_cliente LIKE ? OR r.apellido_cliente LIKE ? OR CONCAT(r.nombre_cliente, ' ', r.apellido_cliente) LIKE ?
                     OR r.email_cliente LIKE ? OR a.titulo LIKE ? OR r.estado LIKE ? OR r.id = ?)";
    $tipos = 'ssssssi';
    $params = [$like, $like, $like, $like, $like, $like, (int) preg_replace('/\D/', '', $q)];
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM reservas r LEFT JOIN apartamentos a ON r.apartamento_id = a.id $where");
if ($params) $stmt->bind_param($tipos, ...$params);
$stmt->execute();
$total_filtrado = (int) $stmt->get_result()->fetch_row()[0];
$stmt->close();

$total_paginas = max(1, (int) ceil($total_filtrado / $por_pagina));
$pagina = min($total_paginas, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pagina - 1) * $por_pagina;

$stmt = $conn->prepare("SELECT r.*, a.titulo as apto_nombre, a.imagen_principal
        FROM reservas r
        LEFT JOIN apartamentos a ON r.apartamento_id = a.id
        $where
        ORDER BY r.creado_en DESC, r.id DESC
        LIMIT ? OFFSET ?");
$tiposPag = $tipos . 'ii';
$paramsPag = array_merge($params, [$por_pagina, $offset]);
$stmt->bind_param($tiposPag, ...$paramsPag);
$stmt->execute();
$resultado = $stmt->get_result();

// Enlace a otra página conservando la búsqueda
$url_pagina = static function (int $n) use ($q): string {
    $qs = ['p' => $n];
    if ($q !== '') $qs['q'] = $q;
    return '?' . http_build_query($qs);
};
$desde = $total_filtrado ? $offset + 1 : 0;
$hasta = min($offset + $por_pagina, $total_filtrado);
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Gestión de Reservas</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <?php include __DIR__ . '/_admin_head.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />
    <style>
        .reserva-row { animation: row-in .45s cubic-bezier(.2, .8, .2, 1) both; }
        @keyframes row-in { from { opacity: 0; transform: translateY(8px); } }
        .reserva-row:nth-child(1) { animation-delay: 0.03s; }
        .reserva-row:nth-child(2) { animation-delay: 0.06s; }
        .reserva-row:nth-child(3) { animation-delay: 0.09s; }
        .reserva-row:nth-child(4) { animation-delay: 0.12s; }
        .reserva-row:nth-child(5) { animation-delay: 0.15s; }
        .reserva-row:nth-child(6) { animation-delay: 0.18s; }
        .reserva-row:nth-child(7) { animation-delay: 0.21s; }
        .reserva-row:nth-child(8) { animation-delay: 0.24s; }
        .reserva-row:nth-child(9) { animation-delay: 0.27s; }
        .reserva-row:nth-child(10) { animation-delay: 0.30s; }
        .reserva-row:nth-child(11) { animation-delay: 0.33s; }
        .reserva-row:nth-child(12) { animation-delay: 0.36s; }
        .reserva-row:nth-child(13) { animation-delay: 0.39s; }
        .reserva-row:nth-child(14) { animation-delay: 0.42s; }
        .reserva-row:nth-child(15) { animation-delay: 0.45s; }
        .reserva-row:nth-child(16) { animation-delay: 0.48s; }
        .reserva-row:nth-child(17) { animation-delay: 0.51s; }
        .reserva-row:nth-child(18) { animation-delay: 0.54s; }
        .reserva-row:nth-child(19) { animation-delay: 0.57s; }
        .reserva-row:nth-child(20) { animation-delay: 0.60s; }
        .pag-btn { transition: border-color .2s, color .2s, transform .2s; }
        .pag-btn:hover { transform: translateY(-2px); }
        @media (prefers-reduced-motion: reduce) { .reserva-row { animation: none; } }
        .table-fixed-header thead th { position: sticky; top: 0; z-index: 10; } @keyframes pulse-red { 50% { transform: scale(1.1); } } .notif-active { animation: pulse-red 2s infinite; }
    </style>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">
    <div class="flex h-screen w-full">
        <?php $adminActivo = 'reservas'; include __DIR__ . '/_admin_sidebar.php'; ?>

        <div class="flex flex-col flex-1 min-w-0">
            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-4 flex-1">
                    <button onclick="adminMenu(true)" data-admin-menu aria-label="Abrir menú" class="md:hidden text-text-secondary"><span class="material-symbols-outlined">menu</span></button>
                    <h2 class="text-lg font-bold text-white hidden sm:block">Gestión de
                        Reservas</h2>
                    <form method="get" action="reservas.php" class="relative w-full max-w-md" id="tour-search" role="search">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400 text-sm" aria-hidden="true">search</span>
                        <input type="search" name="q" id="searchInput" value="<?php echo htmlspecialchars($q); ?>" onkeyup="filterTable()" placeholder="Buscar nombre, ID o apartamento (Enter)" aria-label="Buscar reservas"
                            class="w-full pl-10 pr-4 py-2 bg-[#1b1a17] border-none rounded-xl text-sm text-white placeholder:text-neutral-400 focus:ring-2 focus:ring-primary">
                    </form>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Notificaciones 
                    <div class="relative p-2 rounded-lg hover:bg-[#1b1a17] cursor-pointer transition-colors" id="tour-notif">
                        <span class="material-symbols-outlined text-text-secondary">notifications</span>
                        <?php if ($pendientes > 0): ?>
                            <span class="absolute top-1 right-1 size-4 bg-red-500 text-white text-[10px] font-bold flex items-center justify-center rounded-full border-2 border-card-dark notif-active">
                                <?php echo $pendientes; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    -->

                    <button onclick="startTour()"
                        class="group flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold"
                        title="Ayuda">
                        <span class="material-symbols-outlined text-[20px] transition-transform group-hover:scale-110">help</span>
                        <span class="text-sm font-medium tracking-wide">Centro de Ayuda</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4" id="tour-stats">
                    <div class="bg-card-dark p-6 rounded-xl border border-[#2d2920] shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="bg-gold-400/10 p-3 rounded-lg"><span class="material-symbols-outlined text-gold-300">calendar_today</span></div>
                            <div>
                                <p class="text-neutral-400 text-[10px] font-semibold uppercase tracking-wider">Total</p>
                                <h3 class="text-xl font-bold"><?php echo $total_res; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gold-400/10 p-6 rounded-xl border border-gold-400/30 shadow-sm ring-1 ring-gold-400/30">
                        <div class="flex items-center gap-4">
                            <div class="bg-gold-400/10 p-3 rounded-lg"><span class="material-symbols-outlined text-gold-300">pending_actions</span></div>
                            <div>
                                <p class="text-neutral-400 text-[10px] font-semibold uppercase tracking-wider">Pendientes</p>
                                <h3 class="text-xl font-bold"><?php echo $pendientes; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-card-dark p-6 rounded-xl border border-[#2d2920] shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="bg-green-900/30 p-3 rounded-lg"><span class="material-symbols-outlined text-green-400">check_circle</span></div>
                            <div>
                                <p class="text-neutral-400 text-[10px] font-semibold uppercase tracking-wider">Confirmadas</p>
                                <h3 class="text-xl font-bold"><?php echo $confirmadas; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-card-dark p-6 rounded-xl border border-[#2d2920] shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="bg-red-900/30 p-3 rounded-lg"><span class="material-symbols-outlined text-red-400">cancel</span></div>
                            <div>
                                <p class="text-neutral-400 text-[10px] font-semibold uppercase tracking-wider">Canceladas</p>
                                <h3 class="text-xl font-bold"><?php echo $canceladas; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="bg-card-dark p-6 rounded-xl border border-[#2d2920] shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="bg-[#2d2920] p-3 rounded-lg"><span class="material-symbols-outlined text-neutral-300">task_alt</span></div>
                            <div>
                                <p class="text-neutral-400 text-[10px] font-semibold uppercase tracking-wider">Finalizadas</p>
                                <h3 class="text-xl font-bold"><?php echo $finalizadas; ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-card-dark rounded-xl border border-[#2d2920] shadow-sm overflow-hidden flex flex-col" id="tour-table">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse" id="reservasTable">
                            <thead>
                                <tr class="bg-[#1b1a17]/50 text-neutral-400 text-xs uppercase tracking-wider">
                                    <th class="px-6 py-4 font-bold">ID</th>
                                    <th class="px-6 py-4 font-bold">Huésped</th>
                                    <th class="px-6 py-4 font-bold">Apartamento</th>
                                    <th class="px-6 py-4 font-bold">Fechas</th>
                                    <th class="px-6 py-4 font-bold">Total</th>
                                    <th class="px-6 py-4 font-bold">Estado</th>
                                    <th class="px-6 py-4 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#2d2920] text-sm">
                                <?php while ($row = $resultado->fetch_assoc()):
                                    $row_json = json_encode($row);
                                    $status_color = match ($row['estado']) {
                                        'confirmada' => "bg-green-500/10 text-green-400 dark:bg-green-900/30 dark:text-green-400",
                                        'cancelada' => "bg-red-500/10 text-red-400 dark:bg-red-900/30 dark:text-red-400",
                                        'finalizada' => "bg-gold-400/10 text-gold-300 dark:bg-gold-400/10 dark:text-gold-300",
                                        default => "bg-gold-400/10 text-gold-300 dark:bg-gold-400/10 dark:text-gold-300",
                                    };
                                    $dot_color = match ($row['estado']) {
                                        'confirmada' => "bg-green-500",
                                        'cancelada' => "bg-red-500",
                                        'finalizada' => "bg-gold-400",
                                        default => "bg-gold-400",
                                    };
                                ?>
                                    <tr class="reserva-row group hover:bg-[#1b1a17]/50 transition-colors">
                                        <td class="px-6 py-4 font-mono text-xs">#RS-<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <span class="font-bold"><?php echo htmlspecialchars($row['nombre_cliente'] . " " . $row['apellido_cliente']); ?></span>
                                                <span class="text-xs text-text-secondary"><?php echo htmlspecialchars($row['email_cliente']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium"><?php echo htmlspecialchars($row['apto_nombre'] ?? 'No asignado'); ?></td>
                                        <td class="px-6 py-4 text-xs font-semibold">
                                            <?php echo date('d M', strtotime($row['fecha_checkin'])); ?> - <?php echo date('d M', strtotime($row['fecha_checkout'])); ?>
                                        </td>
                                        <td class="px-6 py-4 font-bold text-sm">$<?php echo number_format($row['precio_total'], 0, ',', '.'); ?></td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase <?php echo $status_color; ?>">
                                                <span class="size-1.5 <?php echo $dot_color; ?> rounded-full mr-1.5"></span>
                                                <?= e($row['estado']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <button onclick='verDetalle(<?php echo htmlspecialchars($row_json, ENT_QUOTES, 'UTF-8'); ?>)' class="size-8 inline-flex items-center justify-center rounded-lg bg-[#1b1a17] text-text-secondary hover:text-primary transition-colors">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if ($total_filtrado === 0): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-neutral-400">
                                            <span class="material-symbols-outlined text-4xl text-gold-400/60 block mb-2" aria-hidden="true">search</span>
                                            <?php echo $q !== '' ? 'No hay reservas que coincidan con «' . htmlspecialchars($q) . '».' : 'Todavía no hay reservas.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación: 20 reservas por página -->
                    <nav class="pag-bar flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-[#2d2920] bg-[#0f0f0f]" aria-label="Páginas de reservas">
                        <p class="text-xs text-neutral-400">
                            Mostrando <span class="font-bold text-white"><?php echo $desde; ?>–<?php echo $hasta; ?></span>
                            de <span class="font-bold text-white"><?php echo $total_filtrado; ?></span> reservas
                            <?php if ($q !== ''): ?>
                                · <a href="reservas.php" class="text-gold-300 hover:text-gold-200 font-semibold">Quitar búsqueda</a>
                            <?php endif; ?>
                        </p>
                        <?php if ($total_paginas > 1): ?>
                            <div class="flex items-center gap-1.5">
                                <?php if ($pagina > 1): ?>
                                    <a href="<?php echo $url_pagina($pagina - 1); ?>" class="pag-btn h-9 px-3 rounded-lg border border-[#2d2920] text-neutral-300 hover:border-gold-400 hover:text-gold-300 flex items-center gap-1 text-xs font-bold" aria-label="Página anterior">
                                        <span class="material-symbols-outlined text-lg" aria-hidden="true">chevron_left</span><span class="hidden sm:inline">Anterior</span>
                                    </a>
                                <?php else: ?>
                                    <span class="h-9 px-3 rounded-lg border border-[#2d2920] text-neutral-600 flex items-center gap-1 text-xs font-bold cursor-not-allowed" aria-hidden="true">
                                        <span class="material-symbols-outlined text-lg">chevron_left</span><span class="hidden sm:inline">Anterior</span>
                                    </span>
                                <?php endif; ?>

                                <?php
                                // Números: primera, última y dos alrededor de la actual
                                $mostrar = array_unique(array_filter([1, $pagina - 2, $pagina - 1, $pagina, $pagina + 1, $pagina + 2, $total_paginas], fn($n) => $n >= 1 && $n <= $total_paginas));
                                sort($mostrar);
                                $prev = 0;
                                foreach ($mostrar as $n):
                                    if ($prev && $n > $prev + 1): ?>
                                        <span class="px-1 text-neutral-400" aria-hidden="true">…</span>
                                    <?php endif;
                                    $prev = $n;
                                    if ($n === $pagina): ?>
                                        <span class="size-9 rounded-lg bg-gold-400 text-black flex items-center justify-center text-xs font-extrabold shadow-lg shadow-gold-400/20" aria-current="page"><?php echo $n; ?></span>
                                    <?php else: ?>
                                        <a href="<?php echo $url_pagina($n); ?>" class="pag-btn size-9 rounded-lg border border-[#2d2920] text-neutral-300 hover:border-gold-400 hover:text-gold-300 flex items-center justify-center text-xs font-bold" aria-label="Página <?php echo $n; ?>"><?php echo $n; ?></a>
                                    <?php endif;
                                endforeach; ?>

                                <?php if ($pagina < $total_paginas): ?>
                                    <a href="<?php echo $url_pagina($pagina + 1); ?>" class="pag-btn h-9 px-3 rounded-lg border border-[#2d2920] text-neutral-300 hover:border-gold-400 hover:text-gold-300 flex items-center gap-1 text-xs font-bold" aria-label="Página siguiente">
                                        <span class="hidden sm:inline">Siguiente</span><span class="material-symbols-outlined text-lg" aria-hidden="true">chevron_right</span>
                                    </a>
                                <?php else: ?>
                                    <span class="h-9 px-3 rounded-lg border border-[#2d2920] text-neutral-600 flex items-center gap-1 text-xs font-bold cursor-not-allowed" aria-hidden="true">
                                        <span class="hidden sm:inline">Siguiente</span><span class="material-symbols-outlined text-lg">chevron_right</span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </nav>
                </div>
            </main>
        </div>
    </div>

    <div id="modalReserva" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="cerrarModal()"></div>
        <div class="bg-card-dark w-full max-w-lg rounded-2xl shadow-2xl z-10 overflow-hidden relative border border-[#2d2920]">
            <div class="p-6 border-b border-[#2d2920] flex justify-between items-center">
                <h3 class="text-lg font-bold" id="m-codigo">Detalle de Reserva</h3>
                <button onclick="cerrarModal()" class="text-text-secondary hover:text-red-400 transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="p-6 space-y-6" id="m-contenido"></div>
            <div class="p-6 bg-[#1b1a17]/50 flex justify-end gap-3">
                <button onclick="cerrarModal()" class="px-4 py-2 text-sm font-bold text-text-secondary hover:text-text-main">Cerrar</button>
            </div>
        </div>
    </div>

    <script>
        // 1. TOUR CON DRIVER.JS
        const driver = window.driver.js.driver;
        const driverObj = driver({
            showProgress: true,
            nextBtnText: 'Siguiente',
            prevBtnText: 'Anterior',
            doneBtnText: 'Finalizar',
            steps: [{
                    element: '#tour-logo',
                    popover: {
                        title: 'Panel de Control',
                        description: 'Bienvenido al administrador de Santamarta Beachfront.'
                    }
                },
                {
                    element: '#tour-menu',
                    popover: {
                        title: 'Navegación',
                        description: 'Aquí puedes moverte entre apartamentos, usuarios y PQRs.'
                    }
                },
                {
                    element: '#tour-search',
                    popover: {
                        title: 'Buscador Inteligente',
                        description: 'Busca cualquier reserva por nombre del huésped, ID de reserva o apartamento.'
                    }
                },
                {
                    element: '#tour-notif',
                    popover: {
                        title: 'Notificaciones',
                        description: 'Aquí verás las reservas que están pendientes por confirmar.'
                    }
                },
                {
                    element: '#tour-stats',
                    popover: {
                        title: 'Estadísticas Rápidas',
                        description: 'Resumen en tiempo real de todos los estados de reserva.'
                    }
                },
                {
                    element: '#tour-table',
                    popover: {
                        title: 'Listado Detallado',
                        description: 'Aquí gestionas cada reserva, ves detalles y cambias estados.'
                    }
                },
            ]
        });

        function startTour() {
            driverObj.drive();
        }

        // Iniciar tour automáticamente la primera vez (opcional)
        if (!localStorage.getItem('tour_visto')) {
            startTour();
            localStorage.setItem('tour_visto', 'true');
        }

        // 2. BUSCADOR EN TIEMPO REAL
        // Al llegar desde la paginación, mostrar la tabla
        if (new URLSearchParams(location.search).has('p')) {
            document.addEventListener('DOMContentLoaded', () => document.getElementById('tour-table')?.scrollIntoView({ block: 'start' }));
        }

        function filterTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('.reserva-row');

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        }

        // 3. FUNCIONES DE LÓGICA EXISTENTES
        function esc(v) {
            return String(v ?? '').replace(/[&<>"'`]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;' }[c]));
        }

        function verDetalle(reserva) {
            const modal = document.getElementById('modalReserva');
            const contenido = document.getElementById('m-contenido');
            const codigo = document.getElementById('m-codigo');

            const opciones = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            const fIn = new Date(reserva.fecha_checkin).toLocaleDateString('es-ES', opciones);
            const fOut = new Date(reserva.fecha_checkout).toLocaleDateString('es-ES', opciones);
            const precio = new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                maximumFractionDigits: 0
            }).format(reserva.precio_total);

            codigo.innerText = `Reserva #RS-${reserva.id.toString().padStart(4, '0')}`;

            // Documentos de identidad: se ven solo a través de ver_documento.php (exige sesión de admin)
            const docs = String(reserva.documento_ruta || '').split(',').map(d => d.trim()).filter(Boolean);
            const linkDocumento = docs.length ?
                docs.map((d, i) => `<a href="ver_documento.php?f=${encodeURIComponent(d)}" target="_blank" rel="noopener" class="flex items-center gap-2 p-3 bg-gold-400/10 text-gold-300 rounded-xl border border-gold-400/30 hover:scale-[1.02] transition-transform">
            <span class="material-symbols-outlined">visibility</span>
            <span class="text-xs font-bold uppercase">Ver documento ${docs.length > 1 ? (i + 1) : 'ID'}</span>
           </a>`).join('') :
                `<div class="p-3 bg-[#1b1a17] text-neutral-400 rounded-xl text-center text-xs font-bold italic">Sin documento cargado</div>`;

            contenido.innerHTML = `
    <div class="space-y-5 max-h-[70vh] overflow-y-auto pr-2">
        <div class="flex items-center gap-4 p-4 bg-primary/5 rounded-xl border border-primary/10">
            <div class="size-12 rounded-lg bg-primary/20 flex items-center justify-center text-primary">
                <span class="material-symbols-outlined">apartment</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-primary tracking-widest">Alojamiento</p>
                <p class="font-bold text-white leading-tight">${esc(reserva.apto_nombre || 'No asignado')}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 bg-[#1b1a17]/40 rounded-xl">
                <p class="text-[10px] uppercase font-bold text-text-secondary mb-1 tracking-tighter">Contacto Principal</p>
                <p class="font-bold text-sm">${esc(reserva.nombre_cliente)} ${esc(reserva.apellido_cliente)}</p>
                <p class="text-[11px] text-text-secondary font-medium">${esc(reserva.email_cliente)}</p>
                <p class="text-[11px] text-primary font-bold mt-1">${esc(reserva.telefono || 'Sin teléfono')}</p>
            </div>
            <div class="p-4 bg-[#1b1a17]/40 rounded-xl">
                <p class="text-[10px] uppercase font-bold text-text-secondary mb-1 tracking-tighter">Devolución de Depósito</p>
                <p class="text-xs font-bold text-neutral-300">${esc(reserva.cuenta_devolucion || 'No proporcionada')}</p>
            </div>
        </div>

        <div class="space-y-3">
            <p class="text-[10px] uppercase font-black text-text-secondary tracking-widest">Verificación y Huéspedes</p>
            ${linkDocumento}
            
            <div class="p-4 bg-[#0f0f0f] border border-[#2d2920] rounded-xl">
                <div class="flex items-center gap-2 mb-2 text-primary">
                    <span class="material-symbols-outlined text-sm">groups</span>
                    <span class="text-[10px] font-black uppercase">Lista de Acompañantes</span>
                </div>
                <p class="text-xs leading-relaxed text-neutral-400 italic">
                    ${esc(reserva.huespedes_nombres || 'Solo el titular registrado.')}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 divide-x divide-[#2d2920] bg-[#0f0f0f] border border-[#2d2920] rounded-2xl overflow-hidden">
            <div class="p-4 text-center">
                <p class="text-[10px] uppercase font-black text-text-secondary mb-1">Entrada</p>
                <p class="text-xs font-bold text-primary capitalize">${fIn}</p>
            </div>
            <div class="p-4 text-center">
                <p class="text-[10px] uppercase font-black text-text-secondary mb-1">Salida</p>
                <p class="text-xs font-bold text-red-400 capitalize">${fOut}</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <span class="px-3 py-1 bg-[#1b1a17] rounded-full text-[10px] font-bold">${parseInt(reserva.adultos, 10) || 0} Adultos</span>
            <span class="px-3 py-1 bg-[#1b1a17] rounded-full text-[10px] font-bold">${parseInt(reserva.ninos, 10) || 0} Niños</span>
            ${reserva.bebes > 0 ? `<span class="px-3 py-1 bg-gold-400/10 text-gold-300 rounded-full text-[10px] font-bold">${parseInt(reserva.bebes, 10) || 0} Bebés</span>` : ''}
            ${reserva.perro_guia == 1 ? `<span class="px-3 py-1 bg-gold-400/10 text-gold-300 rounded-full text-[10px] font-bold">🐶 Perro Guía</span>` : ''}
        </div>

        <div class="pt-4 border-t border-[#2d2920]">
            <p class="text-[10px] uppercase font-bold text-text-secondary mb-3 text-center tracking-widest">Cambiar estado de reserva</p>
            <div class="grid grid-cols-4 gap-2">
                <button onclick="actualizarEstado(${parseInt(reserva.id, 10)}, 'pendiente')" class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-gold-400 hover:text-black transition-all group">
                    <span class="material-symbols-outlined text-gold-300 group-hover:text-white text-sm">pending_actions</span>
                    <span class="text-[8px] font-bold uppercase">Espera</span>
                </button>
                <button onclick="actualizarEstado(${parseInt(reserva.id, 10)}, 'confirmada')" class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-green-600 hover:text-white transition-all group">
                    <span class="material-symbols-outlined text-green-400 group-hover:text-white text-sm">check_circle</span>
                    <span class="text-[8px] font-bold uppercase">Aceptar</span>
                </button>
                <button onclick="actualizarEstado(${parseInt(reserva.id, 10)}, 'cancelada')" class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-red-600 hover:text-white transition-all group">
                    <span class="material-symbols-outlined text-red-400 group-hover:text-white text-sm">cancel</span>
                    <span class="text-[8px] font-bold uppercase">Anular</span>
                </button>
                <button onclick="actualizarEstado(${parseInt(reserva.id, 10)}, 'finalizada')" class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-gold-400 hover:text-black transition-all group">
                    <span class="material-symbols-outlined text-gold-300 group-hover:text-white text-sm">task_alt</span>
                    <span class="text-[8px] font-bold uppercase">Cerrar</span>
                </button>
            </div>
        </div>

        <div class="flex justify-between items-center p-4 bg-primary text-black rounded-2xl shadow-lg shadow-primary/20">
            <p class="text-[10px] uppercase font-bold opacity-80 italic tracking-widest">Monto Total Recaudado</p>
            <p class="text-2xl font-black">${precio}</p>
        </div>
    </div>
    `;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function actualizarEstado(id, nuevoEstado) {
            if (confirm(`¿Cambiar estado a ${nuevoEstado.toUpperCase()}?`)) {
                const formData = new URLSearchParams();
                formData.append('id', id);
                formData.append('estado', nuevoEstado);
                fetch('actualizar_estado_reserva.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: formData.toString()
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Error de conexión.');
                    });
            }
        }

        function cerrarModal() {
            document.getElementById('modalReserva').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
            if (!overlay.classList.contains('hidden')) {
                overlay.classList.add('opacity-100');
            }
        }
    </script>
</body>

</html>