<!DOCTYPE html>
<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    echo '<script>alert("Por favor inicia sesión"); window.location = "../../auth/login.php";</script>';
    die();
}

include '../../auth/conexion_be.php';

// Obtener apartamentos publicados
$sql_apartamentos = "SELECT * FROM apartamentos ORDER BY fecha_creacion DESC";
$result_apartamentos = $conn->query($sql_apartamentos);

// Obtener PQR del usuario
$usuario_id = $_SESSION['id'];

// Verificar si es usuario de Google
$sql_user_check = "SELECT google_id, is_verified FROM usuarios WHERE id = '$usuario_id'";
$result_user_check = $conn->query($sql_user_check);
$user_data_check = $result_user_check->fetch_assoc();
$is_google_user = !empty($user_data_check['google_id']);
$is_verified = !empty($user_data_check['is_verified']) && $user_data_check['is_verified'] == 1;

// Si es Google user, asumimos verificado para efectos visuales
if ($is_google_user) {
    $is_verified = true;
}

$sql_pqr = "SELECT * FROM pqr WHERE usuario_id = '$usuario_id' ORDER BY fecha_creacion DESC";
$result_pqr = $conn->query($sql_pqr);

$pqr_list = [];
$num_pqr_activas = 0;
if ($result_pqr && $result_pqr->num_rows > 0) {
    while ($row = $result_pqr->fetch_assoc()) {
        $pqr_list[] = $row;
        if ($row['estado'] != 'Resuelto') {
            $num_pqr_activas++;
        }
    }
}

// ---------- Reservas del huésped ----------
// 1. Guardar en su cuenta las reservas que hizo con el mismo correo (antes no se guardaba el usuario)
$email_usuario = trim((string) ($_SESSION['email'] ?? ''));
//    Solo con correo verificado (o Google), para que nadie reclame reservas de un correo ajeno.
if ($is_verified && $email_usuario !== '') {
    $stmt_link = $conn->prepare("UPDATE reservas SET usuario_id = ? WHERE usuario_id IS NULL AND LOWER(email_cliente) = LOWER(?)");
    if ($stmt_link) {
        $stmt_link->bind_param('is', $usuario_id, $email_usuario);
        $stmt_link->execute();
        $stmt_link->close();
    }
}

// 2. Todas sus reservas, de la más reciente a la más antigua
//    (las fechas reales están en fecha_checkin/checkout; fecha_inicio/fin solo en datos antiguos)
$fecha_actual = date('Y-m-d');
$reservas_todas = [];
$stmt_res = $conn->prepare(
    "SELECT r.*, a.titulo, a.ubicacion, a.imagen_principal,
            COALESCE(r.fecha_checkin, NULLIF(r.fecha_inicio, '0000-00-00')) AS f_in,
            COALESCE(r.fecha_checkout, NULLIF(r.fecha_fin, '0000-00-00')) AS f_out,
            COALESCE(NULLIF(r.precio_total, 0), r.total, 0) AS monto
     FROM reservas r
     JOIN apartamentos a ON r.apartamento_id = a.id
     WHERE r.usuario_id = ?
     ORDER BY r.creado_en DESC, r.id DESC"
);
if ($stmt_res) {
    $stmt_res->bind_param('i', $usuario_id);
    $stmt_res->execute();
    $reservas_todas = $stmt_res->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_res->close();
}

/** Estado para mostrar: una reserva confirmada cuya salida ya pasó se ve como finalizada. */
function estadoReserva(array $r, string $hoy): string
{
    $estado = strtolower((string) $r['estado']);
    if ($estado === 'confirmada' && !empty($r['f_out']) && $r['f_out'] < $hoy) {
        return 'finalizada';
    }
    return in_array($estado, ['pendiente', 'confirmada', 'cancelada', 'finalizada'], true) ? $estado : 'pendiente';
}

const ESTADOS_RESERVA = [
    'pendiente'  => ['bg-yellow-500', 'status-pending', 'Pendiente'],
    'confirmada' => ['bg-green-500', 'status-confirmed', 'Confirmada'],
    'cancelada'  => ['bg-red-500', 'status-cancelled', 'Cancelada'],
    'finalizada' => ['bg-gray-500', 'status-finished', 'Finalizada'],
];

// Mi reserva actual: pendientes o confirmadas cuya salida aún no pasa (la más próxima primero)
$reservas_activas = array_values(array_filter(
    $reservas_todas,
    static fn(array $r): bool => in_array(estadoReserva($r, $fecha_actual), ['pendiente', 'confirmada'], true)
        && (empty($r['f_out']) || $r['f_out'] >= $fecha_actual),
));
usort($reservas_activas, static fn(array $a, array $b): int => strcmp((string) $a['f_in'], (string) $b['f_in']));

// Para el botón "Dejar una reseña" de la portada
$reserva = $reservas_activas[0] ?? $reservas_todas[0] ?? null;

$fmtFecha = static fn(?string $d, string $f = 'd M Y'): string => $d ? date($f, strtotime($d)) : '—';
$fmtPrecio = static fn($v): string => '$' . number_format((float) $v, 0, ',', '.');
$noches = static fn(array $r): int => (!empty($r['f_in']) && !empty($r['f_out']))
    ? max(0, (int) (new DateTime($r['f_in']))->diff(new DateTime($r['f_out']))->days) : 0;

// Determinar imagen de perfil (Google vs Local)
$profile_image = 'https://avatar.iran.liara.run/public/30';
if (!empty($_SESSION['imagen'])) {
    $img_session = trim($_SESSION['imagen']);
    // Verificar si es una URL completa (http/https)
    if (strpos($img_session, 'http') === 0) {
        $profile_image = $img_session;
    } else {
        // Es una imagen local
        $profile_image = '../../' . $img_session;
    }
}
?>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <title>Panel de Control - Santamartabeachfront</title>
    <link rel="shortcut icon" href="/public/img/logo_santamartabeachfront-removebg-preview.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#13a4ec",
                        "background-light": "#f6f7f8",
                        "background-dark": "#101c22",
                    },
                    fontFamily: {
                        "display": ["Plus Jakarta Sans", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #475569;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* ---------------------------------- */
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }

        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #13a4ec;
            /* Blue primary color */
            border-radius: 0px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #0f8bc7;
        }

        /* Animación de sacudida */
        .shake-horizontal {
            animation: shake 0.4s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
        }

        /* Animación de menu */
        .lang-dropdown:hover .lang-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .lang-menu {
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.2s ease;
        }

        /* ---------------------------------- */
    </style>
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />
</head>

<body class="bg-background-light dark:bg-background-dark font-display text-[#111618] dark:text-white flex flex-col min-h-screen overflow-x-hidden">
    <header class="sticky top-0 z-50 w-full border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-[#1a2c35] shadow-sm">
        <div class="flex items-center justify-between px-4 md:px-10 py-4">

            <div class="flex items-center h-full">
                <a href="/" class="flex items-center gap-2 logo-container">
                    <img src="/public/img/logo-def-Photoroom.png" alt="Logo" class="h-10 md:h-8 w-auto">
                    <h1 class="hidden md:block brand-text text-slate-900 dark:text-white text-lg font-black tracking-tighter uppercase" data-i18n="Santamartabeachfront">
                        Santamarta<span class="text-blue-400">beachfront</span>
                    </h1>
                </a>
            </div>

            <div class="hidden md:flex flex-1 justify-end gap-6 items-center">

                <details class="relative" id="lang-desktop">
                    <summary class="list-none [&::-webkit-details-marker]:hidden flex items-center gap-2 cursor-pointer bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 py-1.5 pl-1.5 pr-3 rounded-full transition-colors" aria-label="Idioma">
                        <img data-lang-flag src="https://flagcdn.com/w40/co.png" alt="" width="26" height="26" class="size-[26px] rounded-full object-cover">
                        <span data-lang-code class="text-xs font-black">ES</span>
                        <span class="material-symbols-outlined text-base opacity-60">expand_more</span>
                    </summary>
                    <div class="absolute right-0 top-full mt-2 w-52 p-1.5 rounded-2xl bg-white dark:bg-[#111d2b] border border-gray-100 dark:border-gray-700 shadow-2xl z-50">
                        <button type="button" onclick="changeLanguage('es')" data-lang-btn="es" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-[#111618] dark:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"><img src="https://flagcdn.com/w40/co.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button type="button" onclick="changeLanguage('en')" data-lang-btn="en" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-[#111618] dark:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"><img src="https://flagcdn.com/w40/us.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button type="button" onclick="changeLanguage('fr')" data-lang-btn="fr" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-[#111618] dark:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"><img src="https://flagcdn.com/w40/fr.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button type="button" onclick="changeLanguage('it')" data-lang-btn="it" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-[#111618] dark:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"><img src="https://flagcdn.com/w40/it.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button type="button" onclick="changeLanguage('pt')" data-lang-btn="pt" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-[#111618] dark:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"><img src="https://flagcdn.com/w40/pt.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
                    </div>
                </details>

                <div class="flex items-center gap-4">
                    <button id="notification-btn" class="relative p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 text-[#111618] dark:text-white transition-colors" onclick="toggleNotifications()">
                        <span class="material-symbols-outlined text-2xl">notifications</span>
                        <span id="notification-badge" class="absolute top-2 right-2 size-2.5 bg-red-500 rounded-full border border-white dark:border-[#1a2c35] hidden"></span>
                    </button>

                    <div onclick="openConfigModal()" class="size-10 rounded-full border-2 border-gray-200 dark:border-gray-600 hover:border-primary cursor-pointer overflow-hidden transition-all">
                        <img src="<?php echo $profile_image; ?>" class="w-full h-full object-cover" referrerpolicy="no-referrer" alt="Perfil">
                    </div>

                    <a href="../../auth/cerrar_sesion.php" class="flex items-center justify-center size-10 rounded-full hover:bg-red-50 dark:hover:bg-red-900/20 text-gray-500 hover:text-red-600 transition-colors" title="Cerrar Sesión">
                        <span class="material-symbols-outlined">logout</span>
                    </a>
                </div>
            </div>

            <div class="flex md:hidden items-center">
                <button onclick="toggleMobileMenu()" class="p-2 text-[#111618] dark:text-white focus:outline-none">
                    <span class="material-symbols-outlined text-4xl" id="menu-icon">menu</span>
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden absolute top-full left-0 w-full bg-white dark:bg-[#1a2c35] border-t border-gray-100 dark:border-gray-700 shadow-xl z-40 transition-all duration-300 ease-in-out">
            <div class="flex flex-col p-6 space-y-6">

                <div class="flex items-center gap-4 pb-4 border-b border-gray-100 dark:border-gray-700" onclick="openConfigModal()">
                    <div class="size-14 rounded-full border-2 border-primary overflow-hidden">
                        <img src="<?php echo $profile_image; ?>" class="w-full h-full object-cover" alt="Perfil">
                    </div>
                    <div>
                        <p class="text-lg font-bold text-[#111618] dark:text-white" data-key="menu-profile">Mi Perfil</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400" data-key="menu-settings">Ver configuración</p>
                    </div>
                </div>

                <div class="grid gap-4">
                    <button onclick="toggleNotifications()" class="flex items-center justify-between w-full p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                        <div class="flex items-center gap-3 text-[#111618] dark:text-white">
                            <span class="material-symbols-outlined text-primary">notifications</span>
                            <span class="font-medium" data-key="menu-notifications">Notificaciones</span>
                        </div>
                        <span id="notification-badge-mobile" class="hidden px-2 py-0.5 text-xs font-bold text-white bg-red-500 rounded-full">New</span>
                    </button>

                    <div class="w-full p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50">
                        <div class="flex items-center gap-3 text-[#111618] dark:text-white mb-2">
                            <span class="material-symbols-outlined text-primary">language</span>
                            <span class="font-medium" data-key="menu-language">Idioma</span>
                        </div>
                        <div class="grid gap-0.5">
                        <button type="button" onclick="changeLanguage('es')" data-lang-btn="es" class="w-full flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-[#111618] dark:text-white hover:bg-white dark:hover:bg-gray-700 transition-colors"><img src="https://flagcdn.com/w40/co.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button type="button" onclick="changeLanguage('en')" data-lang-btn="en" class="w-full flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-[#111618] dark:text-white hover:bg-white dark:hover:bg-gray-700 transition-colors"><img src="https://flagcdn.com/w40/us.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button type="button" onclick="changeLanguage('fr')" data-lang-btn="fr" class="w-full flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-[#111618] dark:text-white hover:bg-white dark:hover:bg-gray-700 transition-colors"><img src="https://flagcdn.com/w40/fr.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button type="button" onclick="changeLanguage('it')" data-lang-btn="it" class="w-full flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-[#111618] dark:text-white hover:bg-white dark:hover:bg-gray-700 transition-colors"><img src="https://flagcdn.com/w40/it.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button type="button" onclick="changeLanguage('pt')" data-lang-btn="pt" class="w-full flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-[#111618] dark:text-white hover:bg-white dark:hover:bg-gray-700 transition-colors"><img src="https://flagcdn.com/w40/pt.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
                        </div>
                    </div>

                <a href="../../auth/cerrar_sesion.php" class="flex items-center justify-center w-full gap-2 p-3 text-red-600 bg-red-50 dark:bg-red-900/10 dark:text-red-400 font-bold rounded-xl transition-colors hover:bg-red-100 dark:hover:bg-red-900/30">
                    <span class="material-symbols-outlined">logout</span>
                    <span data-key="menu-logout">Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </header>

    <div id="notification-dropdown" class="absolute top-20 right-4 md:right-10 w-80 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 hidden z-50 overflow-hidden">
        <div class="p-3 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
            <h3 class="font-bold text-sm text-[#111618] dark:text-white" data-key="menu-notifications">Notificaciones</h3>
            <span class="text-xs text-primary font-medium cursor-pointer hover:underline" onclick="markAllRead()">Marcar leídas</span>
        </div>
        <div id="notification-list" class="max-h-[300px] overflow-y-auto">
        </div>
    </div>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            const icon = document.getElementById('menu-icon');

            if (menu.classList.contains('hidden')) {
                // Abrir menú
                menu.classList.remove('hidden');
                icon.textContent = 'close'; // Cambia ícono a X
                // Bloquear scroll del body si quieres que no se mueva el fondo
                // document.body.style.overflow = 'hidden'; 
            } else {
                // Cerrar menú
                menu.classList.add('hidden');
                icon.textContent = 'menu'; // Cambia ícono a hamburguesa
                // document.body.style.overflow = 'auto';
            }
        }

        // Cerrar el menú si la pantalla cambia de tamaño (rotación de móvil a tablet, etc)
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                document.getElementById('mobile-menu').classList.add('hidden');
                document.getElementById('menu-icon').textContent = 'menu';
            }
        });
    </script>


    <main class="flex-1 w-full max-w-[1200px] mx-auto px-4 md:px-6 lg:px-8 py-8 space-y-8">
        <section id="welcome-section" class="flex flex-col gap-2">
            <p class="text-[#111618] dark:text-white text-3xl md:text-4xl font-black leading-tight tracking-[-0.033em]">
                <span data-key="welcome-user">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
            </p>
            <p data-key="welcome-sub" class="text-[#617c89] dark:text-gray-400 text-base font-normal">Bienvenido a tu panel de control. Tu próxima aventura te espera.</p>
        </section>

        <section class="relative overflow-hidden rounded-2xl shadow-lg group">
            <div class="flex min-h-[400px] flex-col gap-6 bg-cover bg-center bg-no-repeat items-start justify-end px-6 pb-10 md:px-10 md:pb-12 transition-transform duration-700 hover:scale-[1.01]" style='background-image: linear-gradient(rgba(0, 0, 0, 0.1) 0%, rgba(0, 0, 0, 0.6) 100%), url("/public/img/portada_2.avif");'>
                <div class="flex flex-col gap-2 text-left max-w-2xl">
                    <h1 data-key="hero-title" class="text-white text-3xl md:text-5xl font-black leading-tight tracking-[-0.033em] drop-shadow-md">
                        Tu escapada a Santa Marta
                    </h1>
                    <h2 data-key="hero-sub" class="text-gray-100 text-base md:text-lg font-medium leading-normal drop-shadow-sm mb-4">Apartamento Reserva del Mar 1 - Edificio Torre 4. Todo está listo para tu llegada.</h2>
                    <div class="flex flex-wrap gap-3">
                        <button onclick="startTour()" class="flex items-center justify-center rounded-lg h-12 px-6 bg-white/10 hover:bg-white/20 backdrop-blur-md text-white border border-white/30 text-base font-bold transition-all" title="Ver tutorial">
                            <span class="mr-2 material-symbols-outlined">help</span>
                            Ayuda
                        </button>

                        <!-- Botón para dejar reseña -->
                        <button type="button"
                            <?php if (isset($reserva['apartamento_id'])): ?>
                            onclick="prepararYAbrirModal(<?php echo intval($reserva['apartamento_id']); ?>)"
                            <?php else: ?>
                            onclick="prepararYAbrirModal(1)"
                            <?php endif; ?>
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-white/10 hover:bg-white/20 backdrop-blur-md text-white border border-white/30 text-base font-bold transition-all">
                            <span class="mr-2 material-symbols-outlined text-yellow-400">star</span>
                            Dejar una reseña
                        </button>

                        <button type="button" onclick="toggleSugerenciaModal()"
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-white/10 hover:bg-white/20 backdrop-blur-md text-white border border-white/30 text-base font-bold transition-all shadow-lg group">
                            <span class="material-symbols-outlined group-hover:text-primary transition-colors">lightbulb</span>
                            Dejar Sugerencia
                        </button>

                        <div id="modalSugerencia"
                            class="fixed inset-0 z-[100] hidden items-center justify-center p-4 sm:p-0 transition-all duration-300"
                            role="dialog" aria-modal="true">

                            <div id="modalBackdrop"
                                class="fixed inset-0 bg-black/80 backdrop-blur-sm opacity-0 transition-opacity duration-300"
                                onclick="toggleSugerenciaModal()"></div>

                            <div id="modalContent"
                                class="relative transform scale-95 opacity-0 transition-all duration-300 w-full max-w-lg rounded-2xl bg-[#1a2c35] border border-white/10 shadow-2xl overflow-hidden">

                                <form action="guardar_sugerencia.php" method="POST" class="m-0">
                                    <div class="p-6">
                                        <div class="sm:flex sm:items-start">
                                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-yellow-400/10 sm:mx-0 sm:h-10 sm:w-10">
                                                <span class="material-symbols-outlined text-yellow-400">lightbulb</span>
                                            </div>
                                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                                <h3 class="text-xl font-bold text-white">Tu opinión nos importa</h3>
                                                <p class="text-sm text-gray-400 mt-1 mb-4">Ayúdanos a mejorar Santamarta Beachfront.</p>

                                                <textarea name="mensaje" rows="4" required
                                                    class="w-full rounded-xl bg-black/30 border border-white/10 text-white placeholder-gray-500 focus:border-yellow-400 focus:ring-1 focus:ring-yellow-400 p-4 text-sm resize-none outline-none transition-all"
                                                    placeholder="Escribe aquí tu sugerencia..."></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-black/40 px-6 py-4 flex flex-col-reverse sm:flex-row justify-end gap-3">
                                        <button type="button" onclick="toggleSugerenciaModal()"
                                            class="px-5 py-2.5 text-sm font-semibold text-white bg-white/5 border border-white/10 rounded-lg hover:bg-white/10 transition-all">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                            class="px-5 py-2.5 text-sm font-bold text-black bg-yellow-400 rounded-lg hover:bg-yellow-300 hover:scale-[1.02] active:scale-[0.98] transition-all">
                                            Enviar Sugerencia
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <script>
                            function toggleSugerenciaModal() {
                                const modal = document.getElementById('modalSugerencia');
                                const backdrop = document.getElementById('modalBackdrop');
                                const content = document.getElementById('modalContent');

                                if (modal.classList.contains('hidden')) {
                                    // 1. Mostrar el contenedor (está invisible pero ocupa espacio)
                                    modal.classList.remove('hidden');
                                    modal.classList.add('flex');

                                    // Evitar scroll en el fondo
                                    document.body.style.overflow = 'hidden';

                                    // 2. Pequeña pausa para activar la animación de entrada
                                    setTimeout(() => {
                                        backdrop.classList.replace('opacity-0', 'opacity-100');
                                        content.classList.replace('opacity-0', 'opacity-100');
                                        content.classList.replace('scale-95', 'scale-100');
                                    }, 10);
                                } else {
                                    // 1. Iniciar animación de salida
                                    backdrop.classList.replace('opacity-100', 'opacity-0');
                                    content.classList.replace('opacity-100', 'opacity-0');
                                    content.classList.replace('scale-100', 'scale-95');

                                    // 2. Esperar a que termine la animación (300ms) antes de ocultar
                                    setTimeout(() => {
                                        modal.classList.replace('flex', 'hidden');
                                        document.body.style.overflow = 'auto';
                                    }, 300);
                                }
                            }
                        </script>

                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 flex flex-col gap-6">
                <div class="border-b border-[#dbe2e6] dark:border-gray-700">
                    <div class="flex gap-4 md:gap-8 overflow-x-auto no-scrollbar">
                        <a onclick="switchTab('upcoming')" id="tab-upcoming" class="group flex items-center gap-2 border-b-[3px] border-b-primary pb-3 pt-2 cursor-pointer shrink-0" href="javascript:void(0)">
                            <p data-key="tab-upcoming" class="text-[#111618] dark:text-white text-sm font-bold tracking-[0.015em]">Mi reserva actual</p>
                        </a>
                        <a onclick="switchTab('past')" id="tab-past" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-gray-200 dark:hover:border-gray-700 transition-colors" href="javascript:void(0)">
                            <p data-key="tab-past" class="text-gray-500 dark:text-gray-400 text-sm font-bold tracking-[0.015em]">Historial de reservas</p>
                        </a>
                        <a onclick="switchTab('apartments')" id="tab-apartments" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-gray-200 dark:hover:border-gray-700 transition-colors" href="javascript:void(0)">
                            <p data-key="tab-apartments" class="text-gray-500 dark:text-gray-400 text-sm font-bold tracking-[0.015em]">Apartamentos</p>
                        </a>
                    </div>
                </div>

                <div id="upcoming-bookings" class="flex flex-col gap-4">
                    <div class="flex items-center justify-end">
                        <button onclick="switchTab('apartments')" class="flex items-center gap-2 text-primary hover:text-sky-600 text-sm font-bold px-3 py-2 rounded-lg hover:bg-sky-50 dark:hover:bg-sky-900/10 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">add_circle</span>
                            <span data-key="btn-new-booking">Nueva reserva</span>
                        </button>
                    </div>
                    <?php if ($reservas_activas): ?>
                        <?php foreach ($reservas_activas as $r):
                            [$estadoColor, $estadoKey, $estadoTexto] = ESTADOS_RESERVA[estadoReserva($r, $fecha_actual)];
                            $huespedes = (int) $r['adultos'] + (int) $r['ninos'];
                        ?>
                            <div class="flex flex-col md:flex-row items-stretch rounded-xl bg-white dark:bg-[#1a2c35] shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden group hover:shadow-md transition-all">
                                <div class="w-full md:w-64 md:min-w-64 h-48 md:h-auto bg-center bg-no-repeat bg-cover relative" style='background-image: url("../../assets/img/apartamentos/<?= htmlspecialchars($r['imagen_principal']) ?>");'>
                                    <div class="absolute top-2 left-2 <?= $estadoColor ?> text-white text-xs font-bold px-2 py-1 rounded shadow" data-key="<?= $estadoKey ?>"><?= $estadoTexto ?></div>
                                </div>
                                <div class="flex flex-1 flex-col justify-between p-5 gap-3">
                                    <div>
                                        <div class="flex justify-between items-start gap-3">
                                            <h3 class="text-[#111618] dark:text-white text-lg font-bold leading-tight"><?= htmlspecialchars($r['titulo']) ?></h3>
                                            <span class="shrink-0 text-xs font-black text-primary bg-sky-50 dark:bg-sky-900/20 px-2 py-1 rounded">#<?= (int) $r['id'] ?></span>
                                        </div>
                                        <p class="text-gray-500 dark:text-gray-400 text-sm mt-1 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">location_on</span>
                                            <?= htmlspecialchars((string) $r['ubicacion']) ?>
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                                        <div class="bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                                            <p class="text-[10px] uppercase font-bold text-gray-400" data-key="lbl-checkin">Llegada</p>
                                            <p class="font-bold text-[#111618] dark:text-white"><?= $fmtFecha($r['f_in']) ?></p>
                                        </div>
                                        <div class="bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                                            <p class="text-[10px] uppercase font-bold text-gray-400" data-key="lbl-checkout">Salida</p>
                                            <p class="font-bold text-[#111618] dark:text-white"><?= $fmtFecha($r['f_out']) ?></p>
                                        </div>
                                        <div class="bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                                            <p class="text-[10px] uppercase font-bold text-gray-400" data-key="lbl-guests">Huéspedes</p>
                                            <p class="font-bold text-[#111618] dark:text-white"><?= $huespedes ?> · <?= $noches($r) ?> <span data-key="lbl-nights">noches</span></p>
                                        </div>
                                        <div class="bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700">
                                            <p class="text-[10px] uppercase font-bold text-gray-400" data-key="lbl-total">Total</p>
                                            <p class="font-black text-primary"><?= $fmtPrecio($r['monto']) ?></p>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700 mt-1">
                                        <p class="text-xs text-gray-400"><span data-key="lbl-booked-on">Reservado el</span> <?= $fmtFecha($r['creado_en'] ?? null, 'd M Y, H:i') ?></p>
                                        <button onclick="openBookingModal(<?= (int) $r['apartamento_id'] ?>, '<?= htmlspecialchars($r['titulo'], ENT_QUOTES) ?>')" class="flex items-center justify-center rounded-lg h-9 px-4 bg-primary text-white text-sm font-bold shadow-md hover:bg-sky-600 hover:shadow-lg transition-all transform active:scale-95" data-key="view-details">
                                            Ver detalles
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-white dark:bg-[#1a2c35] rounded-xl border border-gray-100 dark:border-gray-800 text-center">
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-gray-400">event_busy</span>
                            </div>
                            <h3 class="text-lg font-bold text-[#111618] dark:text-white mb-2" data-key="no-upcoming-title">No tienes próximas reservas</h3>
                            <p class="text-gray-500 dark:text-gray-400 text-sm mb-6 max-w-xs mx-auto" data-key="no-upcoming-desc">Explora nuestros apartamentos y planifica tu próxima escapada a Santa Marta.</p>
                            <button onclick="switchTab('apartments')" class="bg-primary text-white px-6 py-2.5 rounded-lg font-bold hover:bg-sky-600 transition-colors" data-key="btn-see-apartments">
                                Ver apartamentos
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- HISTORIAL: todas las reservas del huésped, guardadas en su cuenta -->
                <div id="past-bookings" class="flex flex-col gap-4 hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-[#111618] dark:text-white text-lg font-bold" data-key="history-title">Historial de reservas</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><span data-key="history-count">Reservas guardadas</span>: <strong><?= count($reservas_todas) ?></strong></p>
                        </div>
                        <?php if ($reservas_todas): ?>
                            <a href="exportar_mis_reservas.php" class="flex items-center gap-2 rounded-lg h-9 px-4 border border-primary text-primary text-sm font-bold hover:bg-sky-50 dark:hover:bg-sky-900/10 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">download</span>
                                <span data-key="btn-download-history">Descargar historial (Excel)</span>
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($reservas_todas): ?>
                        <div class="flex flex-col gap-3">
                            <?php foreach ($reservas_todas as $r):
                                $estado = estadoReserva($r, $fecha_actual);
                                [$estadoColor, $estadoKey, $estadoTexto] = ESTADOS_RESERVA[$estado];
                                $huespedes = (int) $r['adultos'] + (int) $r['ninos'];
                            ?>
                                <article class="rounded-xl bg-white dark:bg-[#1a2c35] border border-gray-100 dark:border-gray-800 shadow-sm p-4 flex flex-col sm:flex-row gap-4">
                                    <div class="w-full sm:w-28 h-28 sm:h-auto rounded-lg bg-cover bg-center shrink-0 <?= $estado === 'cancelada' ? 'grayscale opacity-70' : '' ?>" style='background-image: url("../../assets/img/apartamentos/<?= htmlspecialchars($r['imagen_principal']) ?>");'></div>
                                    <div class="flex-1 min-w-0 flex flex-col gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="<?= $estadoColor ?> text-white text-[11px] font-bold px-2 py-0.5 rounded" data-key="<?= $estadoKey ?>"><?= $estadoTexto ?></span>
                                            <span class="text-xs font-black text-primary">#<?= (int) $r['id'] ?></span>
                                            <span class="text-xs text-gray-400 ml-auto"><span data-key="lbl-booked-on">Reservado el</span> <?= $fmtFecha($r['creado_en'] ?? null, 'd M Y') ?></span>
                                        </div>
                                        <h4 class="font-bold text-[#111618] dark:text-white truncate"><?= htmlspecialchars($r['titulo']) ?></h4>
                                        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-4 gap-y-1 text-sm">
                                            <p class="text-gray-500 dark:text-gray-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">date_range</span> <?= $fmtFecha($r['f_in'], 'd M') ?> – <?= $fmtFecha($r['f_out']) ?></p>
                                            <p class="text-gray-500 dark:text-gray-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">group</span> <?= $huespedes ?> · <?= $noches($r) ?> <span data-key="lbl-nights">noches</span></p>
                                            <p class="text-gray-500 dark:text-gray-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">payments</span> <?= htmlspecialchars(ucfirst((string) ($r['metodo_pago'] ?: '—'))) ?></p>
                                            <p class="font-black text-[#111618] dark:text-white"><?= $fmtPrecio($r['monto']) ?></p>
                                        </div>
                                        <div class="flex flex-wrap justify-end gap-2 pt-1">
                                            <?php if ($estado === 'finalizada'): ?>
                                                <button onclick="prepararYAbrirModal(<?= (int) $r['apartamento_id'] ?>)" class="flex items-center rounded-lg h-8 px-3 bg-yellow-500 text-white text-xs font-bold hover:bg-yellow-600 transition-colors">
                                                    <span class="mr-1 material-symbols-outlined text-sm">star</span><span data-key="btn-review">Dejar reseña</span>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="openBookingModal(<?= (int) $r['apartamento_id'] ?>, '<?= htmlspecialchars($r['titulo'], ENT_QUOTES) ?>')" class="flex items-center rounded-lg h-8 px-3 border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-600 dark:text-gray-300 hover:border-primary hover:text-primary transition-colors">
                                                <span class="mr-1 material-symbols-outlined text-sm">replay</span><span data-key="btn-book-again">Reservar de nuevo</span>
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-white dark:bg-[#1a2c35] rounded-xl border border-gray-100 dark:border-gray-800 text-center">
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-gray-400">history_toggle_off</span>
                            </div>
                            <h3 class="text-lg font-bold text-[#111618] dark:text-white mb-2" data-key="history-empty-title">Aún no tienes reservas guardadas</h3>
                            <p class="text-gray-500 dark:text-gray-400 text-sm mb-6 max-w-xs mx-auto" data-key="history-empty-desc">Cada reserva que hagas quedará registrada aquí, con su estado y sus detalles.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="apartments-content" class="flex flex-col gap-4 hidden">
                    <div class="flex items-center justify-between">
                        <h3 data-key="available-apartments" class="text-[#111618] dark:text-white text-lg font-bold">Apartamentos disponibles</h3>
                        <button onclick="switchTab('upcoming')" class="text-primary hover:text-sky-600 text-sm font-bold">Volver</button>
                    </div>

                    <?php if ($result_apartamentos && $result_apartamentos->num_rows > 0): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="apartamentos-list">
                            <?php while ($apt = $result_apartamentos->fetch_assoc()):
                                $apt_id = (int)($apt['id'] ?? 0);
                                $apt_titulo = htmlspecialchars($apt['titulo'] ?? 'Apartamento');
                                $apt_titulo_js = htmlspecialchars($apt['titulo'] ?? 'Apartamento', ENT_QUOTES);
                                $apt_ubicacion = htmlspecialchars($apt['ubicacion'] ?? '');
                                $apt_precio = isset($apt['precio']) ? (float)$apt['precio'] : 0;
                                $apt_imagen = htmlspecialchars($apt['imagen_principal'] ?? '');
                            ?>
                                <div class="flex flex-col rounded-xl bg-white dark:bg-[#1a2c35] shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden hover:shadow-md transition-all">
                                    <div class="w-full h-44 bg-center bg-no-repeat bg-cover" style='background-image: url("../../assets/img/apartamentos/<?php echo $apt_imagen; ?>");'></div>
                                    <div class="p-5 flex flex-col gap-3">
                                        <div>
                                            <h4 class="text-[#111618] dark:text-white font-bold text-base leading-tight line-clamp-2"><?php echo $apt_titulo; ?></h4>
                                            <?php if (!empty($apt_ubicacion)): ?>
                                                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                                    <?php echo $apt_ubicacion; ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex items-center justify-between">
                                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                                <span class="font-bold text-[#111618] dark:text-white">$<?php echo number_format($apt_precio, 0, ',', '.'); ?></span>
                                                <span class=""> / noche</span>
                                            </div>
                                            <button onclick="openBookingModal(<?php echo $apt_id; ?>, '<?php echo $apt_titulo_js; ?>')" class="flex items-center justify-center rounded-lg h-9 px-4 bg-primary text-white text-sm font-bold shadow-md hover:bg-sky-600 hover:shadow-lg transition-all transform active:scale-95">
                                                Quiero reservar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-white dark:bg-[#1a2c35] rounded-xl border border-gray-100 dark:border-gray-800 text-center">
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-gray-400">apartment</span>
                            </div>
                            <h3 data-key="no-apartments" class="text-lg font-bold text-[#111618] dark:text-white mb-2">No hay apartamentos disponibles</h3>
                            <p class="text-gray-500 dark:text-gray-400 text-sm mb-0 max-w-xs mx-auto">Vuelve a intentarlo más tarde.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <div class="bg-white dark:bg-[#1a2c35] rounded-xl shadow-sm border border-gray-100 dark:border-gray-800 p-0 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h3 data-key="pqr-title" class="text-[#111618] dark:text-white font-bold text-base">Mis Solicitudes (PQR)</h3>
                    <?php if ($num_pqr_activas > 0): ?>
                        <span class="bg-primary/10 text-primary text-xs font-bold px-2 py-1 rounded"><?php echo $num_pqr_activas; ?> Activa<?php echo $num_pqr_activas > 1 ? 's' : ''; ?></span>
                    <?php endif; ?>
                </div>

                <div class="max-h-[300px] overflow-y-auto">
                    <?php if (!empty($pqr_list)): ?>
                        <div class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php foreach ($pqr_list as $pqr):
                                $estadoClass = '';
                                if ($pqr['estado'] == 'Pendiente') $estadoClass = 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400';
                                elseif ($pqr['estado'] == 'En Progreso') $estadoClass = 'bg-yellow-100 text-yellow-600 dark:bg-yellow-900/30 dark:text-yellow-400';
                                else $estadoClass = 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400';
                            ?>
                                <div class="p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors cursor-pointer" onclick="verDetallePQR(<?php echo $pqr['id']; ?>)">
                                    <div class="flex justify-between items-start mb-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-gray-500">#<?php echo $pqr['id']; ?></span>
                                            <span class="text-[10px] font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-600"><?php echo htmlspecialchars($pqr['tipo'] ?? 'Petición'); ?></span>
                                        </div>
                                        <span class="<?php echo $estadoClass; ?> text-[10px] font-bold px-2 py-0.5 rounded-full uppercase"><?php echo $pqr['estado']; ?></span>
                                    </div>
                                    <h4 class="text-sm font-bold text-[#111618] dark:text-white mb-1 line-clamp-1"><?php echo htmlspecialchars($pqr['asunto']); ?></h4>
                                    <p class="text-xs text-gray-500 line-clamp-2"><?php echo htmlspecialchars($pqr['mensaje']); ?></p>
                                    <div class="mt-2 text-[10px] text-gray-400 text-right">
                                        <?php echo date('d M Y', strtotime($pqr['fecha_creacion'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-500 text-sm">
                            No tienes solicitudes registradas.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="p-4 bg-gray-50 dark:bg-gray-800/30 border-t border-gray-100 dark:border-gray-700">
                    <button onclick="openPQRModal()" class="w-full flex items-center justify-center gap-2 rounded-lg h-10 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-[#111618] dark:text-white text-sm font-bold hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        <span class="material-symbols-outlined text-lg">add_circle</span>
                        <span data-key="btn-new-pqr">Nueva Solicitud</span>
                    </button>
                </div>
            </div>
        </div>
        </div>


    </main>

    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="view-pqr-modal">
        <div class="bg-white dark:bg-[#1a2c35] w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center shrink-0">
                <h3 class="text-xl font-bold text-[#111618] dark:text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">chat</span>
                    Detalle de Solicitud
                </h3>
                <a class="text-gray-500 hover:text-primary transition-colors cursor-pointer" onclick="closeViewPQRModal()">
                    <span class="material-symbols-outlined">close</span>
                </a>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-6" id="pqr-detail-content">
                <!-- Contenido dinámico cargado por JS -->
                <div class="flex justify-center p-10">
                    <span class="material-symbols-outlined animate-spin text-primary text-4xl">progress_activity</span>
                </div>
            </div>

            <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 flex justify-end shrink-0">
                <button class="px-6 py-2.5 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-[#111618] dark:text-white text-sm font-bold rounded-lg transition-colors" onclick="closeViewPQRModal()">Cerrar</button>
            </div>
        </div>
    </div>

    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="new-pqr-modal">
        <div class="bg-white dark:bg-[#1a2c35] w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
            <form action="guardar_pqr_be.php" method="POST">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h3 class="text-xl font-bold text-[#111618] dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">add_circle</span>
                        Nueva Solicitud (PQR)
                    </h3>
                    <a class="text-gray-500 hover:text-primary transition-colors cursor-pointer" onclick="closePQRModal()">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                </div>
                <div class="p-8 space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-[#111618] dark:text-white mb-2">Tipo de Solicitud</label>
                        <select name="tipo" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white" required>
                            <option value="Petición">Petición</option>
                            <option value="Queja">Queja</option>
                            <option value="Reclamo">Reclamo</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#111618] dark:text-white mb-2">Asunto</label>
                        <input name="asunto" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white placeholder:text-gray-400" placeholder="Ej: Problema con el aire acondicionado" type="text" required />
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#111618] dark:text-white mb-2">Mensaje</label>
                        <textarea name="mensaje" rows="4" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white placeholder:text-gray-400" placeholder="Describe tu solicitud detalladamente..." required></textarea>
                    </div>
                </div>
                <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 flex justify-end gap-3">
                    <a class="px-6 py-2.5 text-sm font-bold text-gray-500 hover:text-[#111618] dark:hover:text-white transition-colors cursor-pointer" onclick="closePQRModal()">Cancelar</a>
                    <button type="submit" class="px-6 py-2.5 bg-primary hover:bg-sky-600 text-white text-sm font-bold rounded-lg shadow-lg shadow-primary/30 transition-all">Enviar Solicitud</button>
                </div>
            </form>
        </div>
    </div>

    <div class="hidden absolute top-20 right-4 md:right-10 z-[100] w-full max-w-md bg-white dark:bg-[#1a2c35] rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 animate-in fade-in zoom-in duration-200 origin-top-right" id="config-modal">
        <div class="max-h-[80vh] overflow-y-auto custom-scrollbar">
            <form action="actualizar_perfil_be.php" method="POST" enctype="multipart/form-data">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center sticky top-0 bg-white dark:bg-[#1a2c35] z-10">
                    <h3 class="text-lg font-bold text-[#111618] dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">settings</span>
                        Configuración
                    </h3>
                    <a class="text-gray-500 hover:text-primary transition-colors cursor-pointer" onclick="closeConfigModal()">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                </div>
                <div class="p-6 space-y-5">
                    <div class="flex flex-col items-center gap-3">
                        <div class="w-20 h-20 rounded-full bg-cover bg-center border-4 border-gray-100 dark:border-gray-700 relative overflow-hidden group shadow-sm">
                            <img id="preview-image" src="<?php echo $profile_image; ?>" class="w-full h-full object-cover" referrerpolicy="no-referrer">
                            <label for="imagen-upload" class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                <span class="material-symbols-outlined text-white text-xl">edit</span>
                            </label>
                        </div>
                        <input type="file" id="imagen-upload" name="imagen" class="hidden" accept="image/*" onchange="previewImage(this)">
                        <label for="imagen-upload" class="text-xs font-bold text-primary cursor-pointer hover:underline">Cambiar foto</label>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#111618] dark:text-white mb-1.5">Nombre</label>
                            <input name="nombre" value="<?php echo $_SESSION['nombre']; ?>" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white" type="text" required />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#111618] dark:text-white mb-1.5">Apellido</label>
                            <input name="apellido" value="<?php echo $_SESSION['apellido']; ?>" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white" type="text" required />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#111618] dark:text-white mb-1.5">Usuario</label>
                        <input name="usuario" value="<?php echo $_SESSION['usuario']; ?>" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white" type="text" required />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#111618] dark:text-white mb-1.5">Correo (Gmail)</label>
                        <input name="email" value="<?php echo $_SESSION['email']; ?>" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white <?php echo $is_google_user ? 'opacity-70 cursor-not-allowed' : ''; ?>" type="email" required <?php echo $is_google_user ? 'readonly' : ''; ?> />
                    </div>

                    <?php if (!$is_google_user): ?>
                        <div>
                            <label class="block text-xs font-bold text-[#111618] dark:text-white mb-1.5">Nueva Contraseña</label>
                            <input name="password" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white" type="password" placeholder="••••••••" />
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 flex justify-end gap-2 sticky bottom-0 z-10">
                    <a class="px-4 py-2 text-xs font-bold text-gray-500 hover:text-[#111618] dark:hover:text-white transition-colors cursor-pointer" onclick="closeConfigModal()">Cancelar</a>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-sky-600 text-white text-xs font-bold rounded-lg shadow-md transition-all">Guardar</button>
                </div>
            </form>
        </div>
    </div>



    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="service-modal">
        <div class="bg-white dark:bg-[#1a2c35] w-full max-w-md rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
            <form action="solicitar_servicio.php" method="POST">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                    <h3 class="text-xl font-bold text-[#111618] dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary" id="service-icon">room_service</span>
                        <span id="service-title">Solicitar Servicio</span>
                    </h3>
                    <a class="text-gray-500 hover:text-primary transition-colors cursor-pointer" onclick="closeServiceModal()">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                </div>
                <div class="p-6 space-y-4">
                    <input type="hidden" name="servicio" id="service-input">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Estás solicitando: <strong id="service-name-display" class="text-[#111618] dark:text-white"></strong></p>
                    
                    <div>
                        <label class="block text-sm font-bold text-[#111618] dark:text-white mb-2">Detalles adicionales</label>
                        <textarea name="mensaje" rows="4" class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-[#111618] dark:text-white placeholder:text-gray-400" placeholder="Ej: Necesito limpieza para mañana a las 10am..." required></textarea>
                    </div>
                </div>
                <div class="p-6 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700 flex justify-end gap-3">
                    <a class="px-6 py-2.5 text-sm font-bold text-gray-500 hover:text-[#111618] dark:hover:text-white transition-colors cursor-pointer" onclick="closeServiceModal()">Cancelar</a>
                    <button type="submit" class="px-6 py-2.5 bg-primary hover:bg-sky-600 text-white text-sm font-bold rounded-lg shadow-lg shadow-primary/30 transition-all">Enviar Solicitud</button>
                </div>
            </form>
        </div>
    </div>

    <div class="hidden fixed inset-0 z-50 bg-black/60 items-center justify-center p-4 backdrop-blur-sm" id="apartment-modal">
        <div class="bg-white dark:bg-[#1a2c35] w-full max-w-6xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center shrink-0">
                <h3 id="apartment-modal-title" class="text-lg font-bold text-[#111618] dark:text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">apartment</span>
                    <span id="apartment-modal-title-text">Apartamento</span>
                </h3>
                <a class="text-gray-500 hover:text-primary transition-colors cursor-pointer" onclick="closeApartmentModal()">
                    <span class="material-symbols-outlined">close</span>
                </a>
            </div>
            <div class="flex-1 bg-background-light dark:bg-background-dark">
                <iframe id="apartment-modal-iframe" title="Detalle de apartamento" class="w-full h-[80vh] bg-white dark:bg-background-dark" src="about:blank"></iframe>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('message', (event) => {
            if (!event || !event.data) return;
            if (event.origin !== window.location.origin) return;
            if (event.data.type === 'reservation_completed') {
                closeApartmentModal();
                switchTab('upcoming');
                window.location.reload();
            }
        });

        function switchTab(tab) {
            const upcomingContent = document.getElementById('upcoming-bookings');
            const pastContent = document.getElementById('past-bookings');
            const apartmentsContent = document.getElementById('apartments-content');

            const upcomingTab = document.getElementById('tab-upcoming');
            const pastTab = document.getElementById('tab-past');
            const apartmentsTab = document.getElementById('tab-apartments');

            const contents = {
                upcoming: upcomingContent,
                past: pastContent,
                apartments: apartmentsContent
            };

            const tabs = {
                upcoming: upcomingTab,
                past: pastTab,
                apartments: apartmentsTab
            };

            Object.values(contents).forEach(el => el.classList.add('hidden'));
            Object.values(tabs).forEach(el => {
                el.classList.remove('border-b-primary');
                el.classList.add('border-b-transparent', 'hover:border-b-gray-300');
            });

            if (contents[tab]) {
                contents[tab].classList.remove('hidden');
            }
            if (tabs[tab]) {
                tabs[tab].classList.add('border-b-primary');
                tabs[tab].classList.remove('border-b-transparent', 'hover:border-b-gray-300');
            }
        }

        function openBookingModal(apartmentId, title) {
            const modal = document.getElementById('apartment-modal');
            const iframe = document.getElementById('apartment-modal-iframe');
            const modalTitleText = document.getElementById('apartment-modal-title-text');
            const modalIcon = modal.querySelector('.material-symbols-outlined.text-primary');

            modalTitleText.textContent = 'Solicitud de Reserva: ' + title;
            modalIcon.textContent = 'calendar_month';

            // Usamos la nueva vista express para huéspedes logueados
            iframe.src = `vista_reserva_express.php?id=${apartmentId}`;

            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }

        function closeApartmentModal() {
            const modal = document.getElementById('apartment-modal');
            const iframe = document.getElementById('apartment-modal-iframe');
            iframe.src = 'about:blank';
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }



        function openPQRModal() {
            const modal = document.getElementById('new-pqr-modal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }

        function closePQRModal() {
            const modal = document.getElementById('new-pqr-modal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }

        function closeViewPQRModal() {
            const modal = document.getElementById('view-pqr-modal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }

        function verDetallePQR(id) {
            const modal = document.getElementById('view-pqr-modal');
            const content = document.getElementById('pqr-detail-content');

            modal.classList.remove('hidden');
            modal.style.display = 'flex';

            // Mostrar loader
            content.innerHTML = `
                <div class="flex justify-center p-10">
                    <span class="material-symbols-outlined animate-spin text-primary text-4xl">progress_activity</span>
                </div>
            `;

            // Fetch data
            fetch(`obtener_detalle_pqr.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        content.innerHTML = `<p class="text-red-500 text-center">${data.error}</p>`;
                        return;
                    }

                    const pqr = data.pqr;
                    const respuestas = data.respuestas;

                    let estadoColor = 'text-red-600 bg-red-100 dark:bg-red-900/30 dark:text-red-400';
                    if (pqr.estado === 'En Progreso') estadoColor = 'text-yellow-600 bg-yellow-100 dark:bg-yellow-900/30 dark:text-yellow-400';
                    if (pqr.estado === 'Resuelto') estadoColor = 'text-green-600 bg-green-100 dark:bg-green-900/30 dark:text-green-400';

                    let html = `
                        <div class="flex flex-col gap-4">
                            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Solicitud #${pqr.id}</span>
                                        <span class="text-[10px] font-medium bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-600 uppercase tracking-wider">${pqr.tipo || 'Petición'}</span>
                                    </div>
                                    <span class="${estadoColor} text-xs px-2 py-0.5 rounded-full font-bold uppercase">${pqr.estado}</span>
                                </div>
                                <h4 class="text-lg font-bold text-[#111618] dark:text-white mb-2">${pqr.asunto}</h4>
                                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">${pqr.mensaje}</p>
                                <p class="text-xs text-gray-400 mt-2 text-right">${new Date(pqr.fecha_creacion).toLocaleString()}</p>
                            </div>
                    `;

                    if (respuestas.length > 0) {
                        html += `<div class="relative pl-4 border-l-2 border-gray-200 dark:border-gray-700 space-y-6 mt-4">`;

                        respuestas.forEach(res => {
                            let adminImg = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(res.nombre + ' ' + res.apellido) + '&background=13a4ec&color=fff';
                            if (res.imagen && res.imagen.trim() !== '') {
                                adminImg = res.imagen.startsWith('assets/') ? '../../' + res.imagen : '../../assets/img/usuarios/' + res.imagen;
                            }

                            html += `
                                <div class="relative">
                                    <div class="absolute -left-[25px] top-0 w-4 h-4 rounded-full bg-primary border-2 border-white dark:border-[#1a2c35]"></div>
                                    <div class="flex gap-3">
                                        <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0 border border-gray-200 dark:border-gray-600" style="background-image: url('${adminImg}');"></div>
                                        <div class="flex-1">
                                            <div class="flex items-baseline justify-between mb-1">
                                                <span class="text-sm font-bold text-[#111618] dark:text-white">${res.nombre} ${res.apellido} <span class="text-xs font-normal text-gray-500">(Admin)</span></span>
                                                <span class="text-xs text-gray-400">${new Date(res.fecha_respuesta).toLocaleString()}</span>
                                            </div>
                                            <div class="bg-white dark:bg-gray-700 p-3 rounded-lg rounded-tl-none border border-gray-100 dark:border-gray-600 shadow-sm">
                                                <p class="text-sm text-gray-700 dark:text-gray-200">${res.mensaje}</p>
                                                ${res.archivo ? `
                                                    <a href="../../${res.archivo}" target="_blank" class="flex items-center gap-2 mt-3 p-2 bg-gray-50 dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors group">
                                                        <span class="material-symbols-outlined text-red-500 group-hover:scale-110 transition-transform">description</span>
                                                        <span class="text-xs font-bold text-gray-600 dark:text-gray-300">Ver archivo adjunto</span>
                                                    </a>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });

                        html += `</div>`;
                    } else {
                        html += `
                            <div class="flex flex-col items-center justify-center p-8 text-center text-gray-400 border-t border-gray-100 dark:border-gray-700 mt-2">
                                <span class="material-symbols-outlined text-4xl mb-2 opacity-50">schedule</span>
                                <p class="text-sm">Aún no hay respuestas del administrador.</p>
                            </div>
                        `;
                    }

                    html += `</div>`;
                    content.innerHTML = html;
                })
                .catch(err => {
                    content.innerHTML = `<p class="text-red-500 text-center">Error al cargar la información.</p>`;
                    console.error(err);
                });
        }

        const translations = {
            es: {
                "welcome-user": "Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?>",
                "welcome-sub": "Bienvenido a tu panel de control. Tu próxima aventura te espera.",
                "checkin-days": "Check-in: 3 Días",
                "hero-title": "Tu escapada a Santa Marta",
                "hero-sub": "Apartamento Reserva del Mar 1 - Edificio Torre 4. Todo está listo para tu llegada.",
                "btn-arrival": "Ver detalles de llegada",
                "btn-guide": "Guía de la casa",
                "tab-upcoming": "Mi reserva actual",
                "tab-past": "Historial de reservas",
                "tab-apartments": "Apartamentos",
                "status-confirmed": "Confirmada",
                "card1-title": "Apartamento de Lujo en Pozos Colorados",
                "card1-guests": "2 Huéspedes",
                "btn-review": "Escribir reseña",
                "btn-manage": "Gestionar reserva",
                "side-services": "Servicios del Apartamento",
                "service-ac": "Aire Acondicionado",
                "service-pool": "Piscina",
                "service-parking": "Estacionamiento",
                "pqr-title": "Mis Solicitudes (PQR)",
                "pqr-active": "1 Activa",
                "btn-new-pqr": "Nueva Solicitud",
                "available-apartments": "Apartamentos disponibles",
                "no-apartments": "No hay apartamentos disponibles",
                "menu-profile": "Mi Perfil",
                "menu-settings": "Ver configuración",
                "menu-notifications": "Notificaciones",
                "menu-language": "Idioma",
                "menu-logout": "Cerrar Sesión",
                "view-details": "Ver detalles",
                "btn-new-booking": "Nueva reserva",
                "status-pending": "Pendiente",
                "status-cancelled": "Cancelada",
                "status-finished": "Finalizada",
                "lbl-checkin": "Llegada",
                "lbl-checkout": "Salida",
                "lbl-guests": "Huéspedes",
                "lbl-nights": "noches",
                "lbl-total": "Total",
                "lbl-booked-on": "Reservado el",
                "no-upcoming-title": "No tienes próximas reservas",
                "no-upcoming-desc": "Explora nuestros apartamentos y planifica tu próxima escapada a Santa Marta.",
                "btn-see-apartments": "Ver apartamentos",
                "history-title": "Historial de reservas",
                "history-count": "Reservas guardadas",
                "btn-download-history": "Descargar historial (Excel)",
                "btn-book-again": "Reservar de nuevo",
                "history-empty-title": "Aún no tienes reservas guardadas",
                "history-empty-desc": "Cada reserva que hagas quedará registrada aquí, con su estado y sus detalles."
            },
            en: {
                "welcome-user": "Hello, <?php echo htmlspecialchars($_SESSION['nombre']); ?>",
                "welcome-sub": "Welcome to your dashboard. Your next adventure awaits.",
                "checkin-days": "Check-in: 3 Days",
                "hero-title": "Your Santa Marta Getaway",
                "hero-sub": "Reserva del Mar 1 Apartment - Tower 4. Everything is ready for your arrival.",
                "btn-arrival": "View Arrival Details",
                "btn-guide": "House Guide",
                "tab-upcoming": "My Current Booking",
                "tab-past": "Booking history",
                "tab-apartments": "Apartments",
                "status-confirmed": "Confirmed",
                "card1-title": "Luxury Apartment in Pozos Colorados",
                "card1-guests": "2 Guests",
                "btn-review": "Write a Review",
                "btn-manage": "Manage Booking",
                "side-services": "Apartment Amenities",
                "service-ac": "Air Conditioning",
                "service-pool": "Swimming Pool",
                "service-parking": "Parking Lot",
                "pqr-title": "My Requests (PQR)",
                "pqr-active": "1 Active",
                "btn-new-pqr": "New Request",
                "available-apartments": "Available Apartments",
                "no-apartments": "No apartments available at the moment.",
                "view-details": "View Details",
                "menu-profile": "My Profile",
                "menu-settings": "View settings",
                "menu-notifications": "Notifications",
                "menu-language": "Language",
                "menu-logout": "Log out",
                "btn-new-booking": "New booking",
                "status-pending": "Pending",
                "status-cancelled": "Cancelled",
                "status-finished": "Completed",
                "lbl-checkin": "Check-in",
                "lbl-checkout": "Check-out",
                "lbl-guests": "Guests",
                "lbl-nights": "nights",
                "lbl-total": "Total",
                "lbl-booked-on": "Booked on",
                "no-upcoming-title": "You have no upcoming bookings",
                "no-upcoming-desc": "Explore our apartments and plan your next getaway to Santa Marta.",
                "btn-see-apartments": "See apartments",
                "history-title": "Booking history",
                "history-count": "Saved bookings",
                "btn-download-history": "Download history (Excel)",
                "btn-book-again": "Book again",
                "history-empty-title": "You have no saved bookings yet",
                "history-empty-desc": "Every booking you make will be recorded here, with its status and details."
            },
            fr: {
                "welcome-user": "Bonjour, <?php echo htmlspecialchars($_SESSION['nombre']); ?>",
                "welcome-sub": "Bienvenue dans votre espace. Votre prochaine aventure vous attend.",
                "checkin-days": "Arrivée : 3 jours",
                "hero-title": "Votre escapade à Santa Marta",
                "hero-sub": "Appartement vue mer - Résidence Reserva del Mar 1, Tour 4. Tout est prêt pour votre arrivée.",
                "btn-arrival": "Voir les détails d’arrivée",
                "btn-guide": "Guide de la maison",
                "tab-upcoming": "Ma réservation actuelle",
                "tab-past": "Historique des réservations",
                "tab-apartments": "Appartements",
                "status-confirmed": "Confirmée",
                "card1-title": "Appartement de luxe à Pozos Colorados",
                "card1-guests": "2 voyageurs",
                "btn-review": "Écrire un avis",
                "btn-manage": "Gérer la réservation",
                "side-services": "Services de l’appartement",
                "service-ac": "Climatisation",
                "service-pool": "Piscine",
                "service-parking": "Parking",
                "pqr-title": "Mes demandes (PQR)",
                "pqr-active": "1 active",
                "btn-new-pqr": "Nouvelle demande",
                "available-apartments": "Appartements disponibles",
                "no-apartments": "Aucun appartement disponible pour le moment.",
                "view-details": "Voir les détails",
                "menu-profile": "Mon profil",
                "menu-settings": "Voir les paramètres",
                "menu-notifications": "Notifications",
                "menu-language": "Langue",
                "menu-logout": "Se déconnecter",
                "btn-new-booking": "Nouvelle réservation",
                "status-pending": "En attente",
                "status-cancelled": "Annulée",
                "status-finished": "Terminée",
                "lbl-checkin": "Arrivée",
                "lbl-checkout": "Départ",
                "lbl-guests": "Voyageurs",
                "lbl-nights": "nuits",
                "lbl-total": "Total",
                "lbl-booked-on": "Réservé le",
                "no-upcoming-title": "Vous n’avez aucune réservation à venir",
                "no-upcoming-desc": "Découvrez nos appartements et planifiez votre prochaine escapade à Santa Marta.",
                "btn-see-apartments": "Voir les appartements",
                "history-title": "Historique des réservations",
                "history-count": "Réservations enregistrées",
                "btn-download-history": "Télécharger l’historique (Excel)",
                "btn-book-again": "Réserver à nouveau",
                "history-empty-title": "Aucune réservation enregistrée pour le moment",
                "history-empty-desc": "Chaque réservation que vous effectuez sera enregistrée ici, avec son statut et ses détails."
            },
            it: {
                "welcome-user": "Ciao, <?php echo htmlspecialchars($_SESSION['nombre']); ?>",
                "welcome-sub": "Benvenuto nel tuo pannello. La tua prossima avventura ti aspetta.",
                "checkin-days": "Check-in: 3 giorni",
                "hero-title": "La tua fuga a Santa Marta",
                "hero-sub": "Appartamento vista mare - Reserva del Mar 1, Torre 4. Tutto è pronto per il tuo arrivo.",
                "btn-arrival": "Vedi dettagli di arrivo",
                "btn-guide": "Guida della casa",
                "tab-upcoming": "La mia prenotazione attuale",
                "tab-past": "Storico prenotazioni",
                "tab-apartments": "Appartamenti",
                "status-confirmed": "Confermata",
                "card1-title": "Appartamento di lusso a Pozos Colorados",
                "card1-guests": "2 ospiti",
                "btn-review": "Scrivi una recensione",
                "btn-manage": "Gestisci prenotazione",
                "side-services": "Servizi dell’appartamento",
                "service-ac": "Aria condizionata",
                "service-pool": "Piscina",
                "service-parking": "Parcheggio",
                "pqr-title": "Le mie richieste (PQR)",
                "pqr-active": "1 attiva",
                "btn-new-pqr": "Nuova richiesta",
                "available-apartments": "Appartamenti disponibili",
                "no-apartments": "Nessun appartamento disponibile al momento.",
                "view-details": "Vedi dettagli",
                "menu-profile": "Il mio profilo",
                "menu-settings": "Vedi impostazioni",
                "menu-notifications": "Notifiche",
                "menu-language": "Lingua",
                "menu-logout": "Esci",
                "btn-new-booking": "Nuova prenotazione",
                "status-pending": "In attesa",
                "status-cancelled": "Annullata",
                "status-finished": "Completata",
                "lbl-checkin": "Arrivo",
                "lbl-checkout": "Partenza",
                "lbl-guests": "Ospiti",
                "lbl-nights": "notti",
                "lbl-total": "Totale",
                "lbl-booked-on": "Prenotato il",
                "no-upcoming-title": "Non hai prenotazioni in arrivo",
                "no-upcoming-desc": "Scopri i nostri appartamenti e pianifica la tua prossima fuga a Santa Marta.",
                "btn-see-apartments": "Vedi appartamenti",
                "history-title": "Storico prenotazioni",
                "history-count": "Prenotazioni salvate",
                "btn-download-history": "Scarica lo storico (Excel)",
                "btn-book-again": "Prenota di nuovo",
                "history-empty-title": "Non hai ancora prenotazioni salvate",
                "history-empty-desc": "Ogni prenotazione che fai verrà registrata qui, con il suo stato e i dettagli."
            },
            pt: {
                "welcome-user": "Olá, <?php echo htmlspecialchars($_SESSION['nombre']); ?>",
                "welcome-sub": "Bem-vindo ao seu painel. Sua próxima aventura espera por você.",
                "checkin-days": "Check-in: 3 dias",
                "hero-title": "Sua escapada em Santa Marta",
                "hero-sub": "Apartamento com vista para o mar - Reserva del Mar 1, Torre 4. Tudo está pronto para sua chegada.",
                "btn-arrival": "Ver detalhes da chegada",
                "btn-guide": "Guia da casa",
                "tab-upcoming": "Minha reserva atual",
                "tab-past": "Histórico de reservas",
                "tab-apartments": "Apartamentos",
                "status-confirmed": "Confirmada",
                "card1-title": "Apartamento de luxo em Pozos Colorados",
                "card1-guests": "2 hóspedes",
                "btn-review": "Escrever avaliação",
                "btn-manage": "Gerenciar reserva",
                "side-services": "Comodidades do apartamento",
                "service-ac": "Ar-condicionado",
                "service-pool": "Piscina",
                "service-parking": "Estacionamento",
                "pqr-title": "Minhas solicitações (PQR)",
                "pqr-active": "1 ativa",
                "btn-new-pqr": "Nova solicitação",
                "available-apartments": "Apartamentos disponíveis",
                "no-apartments": "Nenhum apartamento disponível no momento.",
                "view-details": "Ver detalhes",
                "menu-profile": "Meu perfil",
                "menu-settings": "Ver configurações",
                "menu-notifications": "Notificações",
                "menu-language": "Idioma",
                "menu-logout": "Sair",
                "btn-new-booking": "Nova reserva",
                "status-pending": "Pendente",
                "status-cancelled": "Cancelada",
                "status-finished": "Concluída",
                "lbl-checkin": "Chegada",
                "lbl-checkout": "Saída",
                "lbl-guests": "Hóspedes",
                "lbl-nights": "noites",
                "lbl-total": "Total",
                "lbl-booked-on": "Reservado em",
                "no-upcoming-title": "Você não tem próximas reservas",
                "no-upcoming-desc": "Explore nossos apartamentos e planeje sua próxima viagem a Santa Marta.",
                "btn-see-apartments": "Ver apartamentos",
                "history-title": "Histórico de reservas",
                "history-count": "Reservas salvas",
                "btn-download-history": "Baixar histórico (Excel)",
                "btn-book-again": "Reservar novamente",
                "history-empty-title": "Você ainda não tem reservas salvas",
                "history-empty-desc": "Cada reserva que você fizer ficará registrada aqui, com seu status e detalhes."
            }
        };

        window.addEventListener('message', (event) => {
            if (!event || !event.data) return;
            if (event.data.type === 'reservation_completed') {
                closeApartmentModal();
                switchTab('upcoming');
                window.location.reload();
            }
            if (event.data.type === 'close_apartment_modal') {
                closeApartmentModal();
            }
        });

        const LANG_FLAGS = { es: 'co', en: 'us', fr: 'fr', it: 'it', pt: 'pt' };

        function changeLanguage(lang) {
            if (!translations[lang]) lang = 'es';
            const dict = translations[lang];

            // Cambiar textos (si falta una clave, se usa el español)
            document.querySelectorAll('[data-key]').forEach(el => {
                const key = el.getAttribute('data-key');
                const text = dict[key] || translations.es[key];
                if (text) el.innerText = text;
            });

            // Bandera y código del idioma actual
            document.querySelectorAll('img[data-lang-flag]').forEach(img => img.src = 'https://flagcdn.com/w40/' + LANG_FLAGS[lang] + '.png');
            document.querySelectorAll('[data-lang-code]').forEach(el => el.textContent = lang.toUpperCase());
            document.querySelectorAll('[data-lang-btn]').forEach(btn => {
                const active = btn.dataset.langBtn === lang;
                btn.setAttribute('aria-current', active ? 'true' : 'false');
                btn.classList.toggle('font-bold', active);
            });
            document.documentElement.lang = lang;

            // Recordar el idioma en todo el sitio
            try { localStorage.setItem('preferredLang', lang); } catch (e) {}
            document.cookie = 'lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax';

            // Avisar al formulario de reserva abierto en el iframe
            document.querySelectorAll('iframe').forEach(fr => {
                try { fr.contentWindow.postMessage({ type: 'set_lang', lang }, location.origin); } catch (e) {}
            });

            const menu = document.getElementById('lang-desktop');
            if (menu) menu.open = false;
        }

        // Idioma guardado al cargar el panel
        document.addEventListener('DOMContentLoaded', () => {
            let saved = 'es';
            try { saved = (localStorage.getItem('preferredLang') || 'es').toLowerCase(); } catch (e) {}
            changeLanguage(saved);
        });

        // Cerrar el menú de idioma al hacer clic fuera
        document.addEventListener('click', (e) => {
            const menu = document.getElementById('lang-desktop');
            if (menu && menu.open && !menu.contains(e.target)) menu.open = false;
        });
        function openConfigModal() {
            const modal = document.getElementById('config-modal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }

        function closeConfigModal() {
            const modal = document.getElementById('config-modal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-image').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Notificaciones y Alertas
        let lastNotificationCountHuesped = 0;
        let currentNotificationsHuesped = [];

        function requestNotificationPermission() {
            if ("Notification" in window && Notification.permission !== "granted") {
                Notification.requestPermission();
            }
        }

        function checkNotificationsHuesped() {
            fetch('check_notifications_huesped.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const badge = document.getElementById('notification-badge');
                        const list = document.getElementById('notification-list');

                        // Actualizar badge
                        if (data.count > 0) {
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }

                        // Alerta y Notificación del sistema
                        // Nota: Para mejorar la experiencia, en un sistema real deberíamos rastrear IDs de notificaciones ya vistas
                        // Aquí usamos un contador simple que funciona si llegan nuevas y el total aumenta
                        if (data.count > lastNotificationCountHuesped) {
                            // Reproducir sonido
                            try {
                                const audio = new Audio('../../assets/sounds/notification.mp3');
                                audio.play().catch(e => {});
                            } catch (e) {}

                            // Mostrar notificación nativa
                            if ("Notification" in window && Notification.permission === "granted") {
                                const newResp = data.notifications[0];
                                if (newResp) {
                                    let adminImg = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(newResp.nombre + ' ' + newResp.apellido) + '&background=13a4ec&color=fff';
                                    if (newResp.imagen && newResp.imagen.trim() !== '') {
                                        adminImg = newResp.imagen.startsWith('assets/') ? '../../' + newResp.imagen : '../../assets/img/usuarios/' + newResp.imagen;
                                    }

                                    new Notification("Nueva respuesta de soporte", {
                                        body: `${newResp.nombre} ha respondido a tu PQR: ${newResp.asunto}`,
                                        icon: adminImg,
                                        image: adminImg
                                    });
                                }
                            }
                        }
                        lastNotificationCountHuesped = data.count;
                        currentNotificationsHuesped = data.notifications;

                        // Actualizar lista dropdown
                        if (data.notifications.length > 0) {
                            let html = '';
                            data.notifications.forEach((notif, index) => {
                                let adminImg = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(notif.nombre + ' ' + notif.apellido) + '&background=13a4ec&color=fff';
                                if (notif.imagen && notif.imagen.trim() !== '') {
                                    adminImg = notif.imagen.startsWith('assets/') ? '../../' + notif.imagen : '../../assets/img/usuarios/' + notif.imagen;
                                }

                                const time = new Date(notif.fecha_respuesta).toLocaleTimeString('es-ES', {
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });

                                html += `
                                    <div class="p-3 border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors" onclick="abrirNotificacionHuesped(${index})">
                                        <div class="flex gap-3">
                                            <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0" style="background-image: url('${adminImg}');"></div>
                                            <div class="flex-1 overflow-hidden">
                                                <div class="flex justify-between items-start">
                                                    <p class="text-sm font-bold text-[#111618] dark:text-white truncate">${notif.nombre} ${notif.apellido}</p>
                                                    <span class="text-[10px] text-gray-400">${time}</span>
                                                </div>
                                                <p class="text-xs text-primary font-medium mb-0.5">Respuesta a PQR #${notif.pqr_id}</p>
                                                <p class="text-xs text-gray-500 truncate">${notif.mensaje}</p>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            list.innerHTML = html;
                        } else {
                            list.innerHTML = '<div class="p-4 text-center text-xs text-gray-500">No tienes notificaciones nuevas</div>';
                        }
                    }
                })
                .catch(err => console.error('Error notifications:', err));
        }

        function abrirNotificacionHuesped(index) {
            const notif = currentNotificationsHuesped[index];
            if (notif) {
                verDetallePQR(notif.pqr_id);
                toggleNotifications();
            }
        }

        function toggleNotifications() {
            const dropdown = document.getElementById('notification-dropdown');
            dropdown.classList.toggle('hidden');
        }

        function markAllRead() {
            document.getElementById('notification-badge').classList.add('hidden');
        }

        // Iniciar al cargar
        document.addEventListener('DOMContentLoaded', () => {
            requestNotificationPermission();
            checkNotificationsHuesped();
            setInterval(checkNotificationsHuesped, 10000); // Polling cada 10s

            // Iniciar tour si no se ha visto (versión 2)
            if (!localStorage.getItem('huesped_tour_v2')) {
                // Pequeño retraso para asegurar que la UI esté lista y evitar sensación de "precarga" bloqueante
                setTimeout(startTour, 1500);
            }
        });

        function startTour() {
            const driver = window.driver.js.driver;

            const driverObj = driver({
                showProgress: true,
                animate: true,
                steps: [{
                        element: '#welcome-section',
                        popover: {
                            title: '¡Bienvenido!',
                            description: 'Este es tu panel de control principal donde podrás gestionar toda tu estancia.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#hero-section',
                        popover: {
                            title: 'Próxima Aventura',
                            description: 'Aquí verás los detalles más importantes de tu próxima llegada o reserva activa.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#tabs-navigation',
                        popover: {
                            title: 'Navegación',
                            description: 'Alterna entre tus reservas futuras, historial de viajes y explora nuevos apartamentos.',
                            side: "bottom",
                            align: 'start'
                        }
                    },
                    {
                        element: '#notification-btn',
                        popover: {
                            title: 'Notificaciones',
                            description: 'Recibe alertas sobre tus reservas y respuestas a tus solicitudes aquí.',
                            side: "bottom",
                            align: 'end'
                        }
                    },
                    {
                        element: '#profile-btn',
                        popover: {
                            title: 'Tu Perfil',
                            description: 'Configura tu cuenta, verifica tu correo y actualiza tus datos personales.',
                            side: "bottom",
                            align: 'end'
                        }
                    },
                    {
                        element: '#pqr-section',
                        popover: {
                            title: 'Centro de Ayuda (PQR)',
                            description: '¿Tienes alguna duda o inconveniente? Crea solicitudes de soporte aquí mismo.',
                            side: "top",
                            align: 'start'
                        }
                    },
                    {
                        element: '#pqr-section',
                        popover: {
                            title: 'Contacto Directo',
                            description: 'Si tienes dificultad o necesitas comunicarte, contáctanos:<br><strong>Email:</strong> 17clouds@gmail.com<br><strong>Tel:</strong> +57 318 3813381',
                            side: "top",
                            align: 'start'
                        }
                    }
                ],
                onDestroyed: () => {
                    localStorage.setItem('huesped_tour_v2', 'true');
                }
            });

            driverObj.drive();
        }
    </script>
    <!-- Modal de Reseña -->
    <div id="contenedorModalResena" style="display: none;" class="fixed inset-0 z-[9999] items-center justify-center bg-black/70 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-[#1a2c35] rounded-2xl p-6 w-full max-w-md shadow-2xl border border-gray-100 dark:border-gray-800">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#111618] dark:text-white">Calificar estadía</h3>
                <button type="button" onclick="cerrarLaModal()" class="text-gray-400 hover:text-primary transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form action="guardar_resena_be.php" method="POST">
                <input type="hidden" name="id_apartamento" id="modal_id_apartamento">
                <div class="flex flex-col items-center mb-6">
                    <div class="flex gap-1 mb-2">
                        <span onclick="marcarEstrellas(1)" class="js-estrella cursor-pointer text-4xl text-gray-300 material-symbols-outlined">star</span>
                        <span onclick="marcarEstrellas(2)" class="js-estrella cursor-pointer text-4xl text-gray-300 material-symbols-outlined">star</span>
                        <span onclick="marcarEstrellas(3)" class="js-estrella cursor-pointer text-4xl text-gray-300 material-symbols-outlined">star</span>
                        <span onclick="marcarEstrellas(4)" class="js-estrella cursor-pointer text-4xl text-gray-300 material-symbols-outlined">star</span>
                        <span onclick="marcarEstrellas(5)" class="js-estrella cursor-pointer text-4xl text-gray-300 material-symbols-outlined">star</span>
                    </div>
                    <input type="hidden" name="calificacion" id="input_estrellas_valor" required>
                </div>
                <textarea name="comentario" rows="4" required class="w-full p-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-[#111618] dark:text-white mb-4 placeholder:text-gray-400 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all" placeholder="Escribe tu opinión sobre tu estancia..."></textarea>
                <button type="submit" class="w-full py-3 bg-yellow-500 text-white rounded-xl font-bold hover:bg-yellow-600 shadow-lg shadow-yellow-500/20 transition-all">Enviar reseña</button>
            </form>
        </div>
    </div>

    <script>
        // Funciones para la Modal de Reseña
        window.prepararYAbrirModal = function(id) {
            console.log("Abriendo modal para ID:", id);
            var modal = document.getElementById('contenedorModalResena');
            var inputId = document.getElementById('modal_id_apartamento');

            if (modal && inputId) {
                inputId.value = id;
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            } else {
                console.error("No se encontró la modal.");
            }
        };

        window.cerrarLaModal = function() {
            var modal = document.getElementById('contenedorModalResena');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        };

        window.marcarEstrellas = function(n) {
            var stars = document.querySelectorAll('.js-estrella');
            document.getElementById('input_estrellas_valor').value = n;
            stars.forEach((s, i) => {
                s.style.color = (i < n) ? '#facc15' : '#d1d5db';
                if (i < n) {
                    s.classList.add('fill-1');
                } else {
                    s.classList.remove('fill-1');
                }
            });
        };
    </script>
</body>

</html>