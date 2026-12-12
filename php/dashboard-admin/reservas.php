<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

$pdo = pdo();

// 1. OBTENER ESTADÍSTICAS REALES
$total_res = (int) $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$pendientes = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'")->fetchColumn();
$confirmadas = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'confirmada'")->fetchColumn();
$canceladas = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'cancelada'")->fetchColumn();
$finalizadas = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'finalizada'")->fetchColumn();

// 2. CONSULTA DE RESERVAS (20 por página, con búsqueda en todas)
$por_pagina = 20;
$q = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where = "WHERE (r.nombre_cliente LIKE ? OR r.apellido_cliente LIKE ? OR CONCAT(r.nombre_cliente, ' ', r.apellido_cliente) LIKE ?
                     OR r.email_cliente LIKE ? OR a.titulo LIKE ? OR r.estado LIKE ? OR r.id = ?)";
    $params = [$like, $like, $like, $like, $like, $like, (int) preg_replace('/\D/', '', $q)];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas r LEFT JOIN apartamentos a ON r.apartamento_id = a.id $where");
$stmt->execute($params);
$total_filtrado = (int) $stmt->fetchColumn();

$total_paginas = max(1, (int) ceil($total_filtrado / $por_pagina));
$pagina = min($total_paginas, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pagina - 1) * $por_pagina;

$stmt = $pdo->prepare("SELECT r.*, a.titulo as apto_nombre, a.imagen_principal
        FROM reservas r
        LEFT JOIN apartamentos a ON r.apartamento_id = a.id
        $where
        ORDER BY r.creado_en DESC, r.id DESC
        LIMIT ? OFFSET ?");
$stmt->execute(array_merge($params, [$por_pagina, $offset]));
$reservas = $stmt->fetchAll();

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
    <?php include APP_DIR . '/Views/admin/head.php'; ?>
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
        <?php $adminActivo = 'reservas'; include APP_DIR . '/Views/admin/sidebar.php'; ?>

        <div class="flex flex-col flex-1 min-w-0">
            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-4 flex-1">
                    <button data-action="adminMenu" data-args="[true]" data-admin-menu aria-label="Abrir menú" class="md:hidden text-text-secondary"><span class="material-symbols-outlined">menu</span></button>
                    <h2 class="text-lg font-bold text-white hidden sm:block">Gestión de
                        Reservas</h2>
                    <form method="get" action="reservas.php" class="relative w-full max-w-md" id="tour-search" role="search">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400 text-sm" aria-hidden="true">search</span>
                        <input data-on="keyup" data-action="filterTable" type="search" name="q" id="searchInput" value="<?php echo htmlspecialchars($q); ?>" placeholder="Buscar nombre, ID o apartamento (Enter)" aria-label="Buscar reservas"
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

                    <button data-action="startTour"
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
                                <?php foreach ($reservas as $row):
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
                                            <button data-action="verDetalle" data-args="[<?php echo htmlspecialchars($row_json, ENT_QUOTES, 'UTF-8'); ?>]" class="size-8 inline-flex items-center justify-center rounded-lg bg-[#1b1a17] text-text-secondary hover:text-primary transition-colors">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
        <div data-action="cerrarModal" class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>
        <div class="bg-card-dark w-full max-w-lg rounded-2xl shadow-2xl z-10 overflow-hidden relative border border-[#2d2920]">
            <div class="p-6 border-b border-[#2d2920] flex justify-between items-center">
                <h3 class="text-lg font-bold" id="m-codigo">Detalle de Reserva</h3>
                <button data-action="cerrarModal" class="text-text-secondary hover:text-red-400 transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="p-6 space-y-6" id="m-contenido"></div>
            <div class="p-6 bg-[#1b1a17]/50 flex justify-end gap-3">
                <button data-action="cerrarModal" class="px-4 py-2 text-sm font-bold text-text-secondary hover:text-text-main">Cerrar</button>
            </div>
        </div>
    </div>

    <script src="/js/pages/admin-reservas.js?v=<?= @filemtime(APP_ROOT . '/js/pages/admin-reservas.js') ?: 1 ?>"></script>
</body>

</html>