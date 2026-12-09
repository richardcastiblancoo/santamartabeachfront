<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();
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
$stUser = pdo()->prepare('SELECT google_id, clerk_id, is_verified FROM usuarios WHERE id = ?');
$stUser->execute([(int) $usuario_id]);
$user_data_check = $stUser->fetch() ?: [];
$is_google_user = !empty($user_data_check['google_id']) || !empty($user_data_check['clerk_id']);
$is_verified = !empty($user_data_check['is_verified']) && $user_data_check['is_verified'] == 1;

// Si es Google user, asumimos verificado para efectos visuales
if ($is_google_user) {
    $is_verified = true;
}

$stPqr = $conn->prepare('SELECT * FROM pqr WHERE usuario_id = ? ORDER BY fecha_creacion DESC');
$stPqr->bind_param('i', $usuario_id);
$stPqr->execute();
$result_pqr = $stPqr->get_result();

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
    'pendiente'  => ['bg-gold-400 text-black', 'status-pending', 'Pendiente'],
    'confirmada' => ['bg-emerald-400 text-black', 'status-confirmed', 'Confirmada'],
    'cancelada'  => ['bg-red-600 text-white', 'status-cancelled', 'Cancelada'],
    'finalizada' => ['bg-neutral-600 text-white', 'status-finished', 'Finalizada'],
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

// Próxima llegada (para la portada del panel)
$proxima = $reservas_activas[0] ?? null;
$diasFaltan = ($proxima && !empty($proxima['f_in']))
    ? (int) floor((strtotime($proxima['f_in']) - strtotime($fecha_actual)) / 86400) : null;


// Determinar imagen de perfil (Google vs Local)
$profile_image = '/php/avatar.php?name=' . rawurlencode(trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? '')));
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
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Panel de Control - Santamartabeachfront</title>
    <meta name="description" content="Tu panel de huésped en Santamartabeachfront: reservas, historial, solicitudes y perfil.">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/playfair-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../../css/huesped-tailwind.min.css'); ?>
    </style>
    <style>
        html { color-scheme: dark; scrollbar-color: #d4af37 #0b0b0b; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .material-symbols-outlined.fill-1 { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }
        .no-scrollbar::-webkit-scrollbar, .scrollbar-hide::-webkit-scrollbar { display: none; }
        .no-scrollbar, .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        .custom-scrollbar { scrollbar-width: thin; scrollbar-color: #8a6d24 transparent; }
        ::selection { background: rgba(212, 175, 55, .35); color: #fff; }
        /* Tutorial (driver.js) en negro y dorado */
        .driver-popover.driver-popover { background: #131313; color: #d4d4d4; border: 1px solid #2d2920; border-radius: 1rem; box-shadow: 0 20px 50px rgba(0, 0, 0, .6); }
        .driver-popover .driver-popover-title { font-family: "Playfair Display", Georgia, serif; color: #fff; font-size: 1.15rem; }
        .driver-popover .driver-popover-description { color: #c9c2b2; }
        .driver-popover .driver-popover-progress-text { color: #a9a191; }
        .driver-popover .driver-popover-footer button { background: #1b1a17; color: #e6c766; border: 1px solid #2d2920; text-shadow: none; border-radius: .5rem; padding: .35rem .8rem; }
        .driver-popover .driver-popover-footer .driver-popover-next-btn { background: #d4af37; color: #0b0b0b; border-color: #d4af37; font-weight: 700; }
        .driver-popover .driver-popover-close-btn { color: #a9a191; }
        .driver-popover .driver-popover-footer .driver-popover-btn-disabled { display: none !important; }
        .driver-popover-arrow-side-bottom.driver-popover-arrow { border-bottom-color: #131313; }
        .driver-popover-arrow-side-top.driver-popover-arrow { border-top-color: #131313; }
        .driver-popover-arrow-side-left.driver-popover-arrow { border-left-color: #131313; }
        .driver-popover-arrow-side-right.driver-popover-arrow { border-right-color: #131313; }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=add_circle,apartment,calendar_month,chat,close,date_range,description,download,edit,event_busy,expand_more,flight_land,group,help,history_toggle_off,language,lightbulb,location_on,logout,menu,notifications,payments,progress_activity,replay,room_service,schedule,settings,star&amp;display=block" media="print" onload="this.media='all'">
    <script>
        (function () {
            var ok = function () { document.documentElement.classList.add("ms-ok"); };
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"', "star").then(ok, ok);
                setTimeout(ok, 3000);
            } else { ok(); }
        })();
    </script>
    <style>
        /* Alerta animada del perfil */
        .pa-wrap{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);opacity:0;transition:opacity .3s}
        .pa-wrap.show{opacity:1}
        .pa-card{position:relative;width:100%;max-width:22rem;background:#131313;border:1px solid #2d2920;border-radius:1.5rem;padding:2.25rem 1.75rem 1.75rem;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,.7);overflow:hidden;transform:translateY(24px) scale(.9);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-wrap.show .pa-card{transform:none}
        .pa-card::before{content:"";position:absolute;top:0;left:0;right:0;height:3px;background:var(--pa,#d4af37)}
        .pa-avatar{position:relative;width:96px;height:96px;margin:0 auto 1.25rem}
        .pa-avatar img{width:96px;height:96px;border-radius:9999px;object-fit:cover;border:3px solid var(--pa,#d4af37);animation:pa-pop .6s .15s both cubic-bezier(.2,1.5,.4,1)}
        .pa-ring{position:absolute;inset:-8px;border-radius:9999px;border:2px solid var(--pa,#d4af37);opacity:0;animation:pa-ring 1.6s .3s ease-out 2}
        .pa-badge{position:absolute;right:-2px;bottom:-2px;width:34px;height:34px;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;border:3px solid #131313;animation:pa-pop .5s .5s both cubic-bezier(.2,1.6,.4,1)}
        .pa-icon{width:84px;height:84px;margin:0 auto 1.25rem;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;animation:pa-pop .55s .1s both cubic-bezier(.2,1.5,.4,1);box-shadow:0 0 0 10px color-mix(in srgb,var(--pa,#d4af37) 15%,transparent)}
        .pa-svg path{stroke-dasharray:40;stroke-dashoffset:40;animation:pa-draw .45s .55s forwards ease-out}
        .pa-title{font-family:'Playfair Display',Georgia,serif;font-size:1.5rem;font-weight:700;color:#fff;margin-bottom:.4rem;animation:pa-up .5s .35s both}
        .pa-line{display:block;width:3rem;height:2px;background:var(--pa,#d4af37);margin:0 auto .9rem;animation:pa-grow .5s .45s both}
        .pa-msg{font-size:.9rem;color:#a3a3a3;line-height:1.5;animation:pa-up .5s .5s both}
        .pa-btn{margin-top:1.5rem;width:100%;padding:.75rem;border:0;border-radius:.75rem;background:var(--pa,#d4af37);color:#0b0b0b;font-weight:800;font-size:.85rem;cursor:pointer;transition:filter .2s;animation:pa-up .5s .6s both}
        .pa-btn:hover{filter:brightness(1.12)}
        .pa-btn:focus-visible{outline:2px solid #fff;outline-offset:3px}
        .pa-bar{position:absolute;left:0;bottom:0;height:3px;background:var(--pa,#d4af37);opacity:.6;animation:pa-bar linear forwards}
        .pa-spark{position:absolute;width:6px;height:6px;border-radius:9999px;background:#e6c766;top:50%;left:50%;opacity:0;animation:pa-spark 1s .45s ease-out forwards}
        .pa-toast{position:fixed;left:50%;bottom:1.5rem;z-index:100;display:flex;align-items:center;gap:.6rem;background:#131313;border:1px solid #2d2920;border-left:3px solid var(--pa,#d4af37);color:#e5e5e5;font-size:.8rem;font-weight:600;padding:.7rem 1rem;border-radius:.75rem;box-shadow:0 12px 30px rgba(0,0,0,.6);transform:translate(-50%,150%);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-toast.show{transform:translate(-50%,0)}
        .pa-avatar-bump{animation:pa-pop .5s cubic-bezier(.2,1.5,.4,1)}
        .pa-fly{animation:pa-fly .9s .2s both cubic-bezier(.3,1.3,.5,1)}
        .pa-trail{stroke-dasharray:4 5;stroke-dashoffset:30;animation:pa-dash 1s .5s forwards linear;opacity:.55}
        .pa-glow{animation:pa-glow 1.6s .5s ease-in-out 2}
        .pa-stars{display:flex;justify-content:center;gap:.35rem;margin:0 auto 1.25rem}
        .pa-stars svg{animation:pa-star .5s both cubic-bezier(.2,1.7,.4,1)}
        @keyframes pa-fly{0%{transform:translate(-40px,30px) rotate(-25deg) scale(.4);opacity:0}60%{opacity:1}100%{transform:none;opacity:1}}
        @keyframes pa-dash{to{stroke-dashoffset:0}}
        @keyframes pa-glow{0%,100%{box-shadow:0 0 0 10px rgba(212,175,55,.15)}50%{box-shadow:0 0 0 18px rgba(212,175,55,.05),0 0 40px rgba(230,199,102,.55)}}
        @keyframes pa-star{0%{transform:scale(0) rotate(-60deg);opacity:0}100%{transform:none;opacity:1}}
        @keyframes pa-pop{0%{transform:scale(0)}100%{transform:scale(1)}}
        @keyframes pa-ring{0%{transform:scale(.85);opacity:.9}100%{transform:scale(1.35);opacity:0}}
        @keyframes pa-draw{to{stroke-dashoffset:0}}
        @keyframes pa-up{0%{opacity:0;transform:translateY(10px)}100%{opacity:1;transform:none}}
        @keyframes pa-grow{0%{transform:scaleX(0)}100%{transform:scaleX(1)}}
        @keyframes pa-bar{from{width:100%}to{width:0}}
        @keyframes pa-spark{0%{opacity:1;transform:translate(-50%,-50%) rotate(var(--r)) translateY(0)}100%{opacity:0;transform:translate(-50%,-50%) rotate(var(--r)) translateY(-78px) scale(.3)}}
        @media (prefers-reduced-motion:reduce){.pa-wrap *,.pa-card,.pa-toast{animation:none!important;transition:none!important}.pa-svg path{stroke-dashoffset:0}}
    </style>
</head>

<body class="bg-[#0b0b0b] font-display text-white flex flex-col min-h-screen overflow-x-hidden">
    <header class="sticky top-0 z-50 w-full border-b border-[#2d2920] bg-[#0b0b0b]/90 backdrop-blur-md">
        <div class="flex items-center justify-between px-4 md:px-10 py-4">

            <div class="flex items-center h-full">
                <a href="/" aria-label="Santamartabeachfront - Inicio" class="flex items-center gap-2 logo-container">
                    <img src="/public/img/logo-def-Photoroom-104.webp" alt="" width="40" height="40" class="h-10 md:h-9 w-auto">
                    <span class="hidden md:block brand-text text-white text-lg font-black tracking-tight uppercase">
                        Santamarta<span class="text-gold-400">beachfront</span>
                    </span>
                </a>
            </div>

            <div class="hidden md:flex flex-1 justify-end gap-6 items-center">

                <details class="relative" id="lang-desktop">
                    <summary class="list-none [&::-webkit-details-marker]:hidden flex items-center gap-2 cursor-pointer bg-[#1b1a17] hover:bg-white/10 py-1.5 pl-1.5 pr-3 rounded-full border border-[#2d2920] hover:border-gold-400 transition-colors"><span class="sr-only">Idioma</span>
                        <img data-lang-flag src="/assets/img/flags/co-40.png" alt="" width="26" height="26" class="size-[26px] rounded-full object-cover">
                        <span data-lang-code class="text-xs font-black">ES</span>
                        <span class="material-symbols-outlined text-base text-gold-400" aria-hidden="true">expand_more</span>
                    </summary>
                    <div class="absolute right-0 top-full mt-2 w-52 p-1.5 rounded-2xl bg-[#131313] border border-[#2d2920] shadow-2xl shadow-black/60 z-50">
                        <button type="button" onclick="changeLanguage('es')" data-lang-btn="es" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/co-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button type="button" onclick="changeLanguage('en')" data-lang-btn="en" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/us-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button type="button" onclick="changeLanguage('fr')" data-lang-btn="fr" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/fr-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button type="button" onclick="changeLanguage('it')" data-lang-btn="it" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/it-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button type="button" onclick="changeLanguage('pt')" data-lang-btn="pt" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/pt-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
                    </div>
                </details>

                <div class="flex items-center gap-4">
                    <button type="button" id="notification-btn" aria-label="Notificaciones" class="relative p-2 rounded-full hover:bg-white/5 text-white hover:text-gold-400 transition-colors" onclick="toggleNotifications()">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">notifications</span>
                        <span id="notification-badge" class="absolute top-2 right-2 size-2.5 bg-red-500 rounded-full border border-[#0b0b0b] hidden"></span>
                    </button>

                    <button type="button" id="profile-btn" onclick="openConfigModal()" aria-label="Mi Perfil" class="size-10 rounded-full border-2 border-gold-400/60 hover:border-gold-400 overflow-hidden transition-all">
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" width="40" height="40" class="w-full h-full object-cover" referrerpolicy="no-referrer" alt="">
                    </button>

                    <a href="../../auth/cerrar_sesion.php" class="flex items-center justify-center size-10 rounded-full hover:bg-red-500/10 text-neutral-400 hover:text-red-400 transition-colors" title="Cerrar Sesión" aria-label="Cerrar Sesión">
                        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    </a>
                </div>
            </div>

            <div class="flex md:hidden items-center">
                <button type="button" onclick="toggleMobileMenu()" aria-label="Menú" aria-expanded="false" aria-controls="mobile-menu" id="menu-btn" class="p-2 text-gold-400">
                    <span class="material-symbols-outlined text-4xl" id="menu-icon" aria-hidden="true">menu</span>
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden absolute top-full left-0 w-full bg-[#131313] border-t border-[#2d2920] shadow-xl z-40 transition-all duration-300 ease-in-out">
            <div class="flex flex-col p-6 space-y-6">

                <button type="button" class="flex items-center gap-4 pb-4 border-b border-[#2d2920] text-left w-full" onclick="openConfigModal()">
                    <div class="size-14 rounded-full border-2 border-gold-400 overflow-hidden">
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" width="56" height="56" class="w-full h-full object-cover" referrerpolicy="no-referrer" alt="">
                    </div>
                    <div>
                        <p class="text-lg font-bold text-white" data-key="menu-profile">Mi Perfil</p>
                        <p class="text-sm text-neutral-400" data-key="menu-settings">Ver configuración</p>
                    </div>
                </button>

                <div class="grid gap-4">
                    <button onclick="toggleNotifications()" class="flex items-center justify-between w-full p-3 rounded-xl bg-[#0f0f0f] hover:bg-white/5 transition-colors">
                        <div class="flex items-center gap-3 text-white">
                            <span class="material-symbols-outlined text-primary">notifications</span>
                            <span class="font-medium" data-key="menu-notifications">Notificaciones</span>
                        </div>
                        <span id="notification-badge-mobile" class="hidden px-2 py-0.5 text-xs font-bold text-white bg-red-500 rounded-full">New</span>
                    </button>

                    <div class="w-full p-3 rounded-xl bg-[#0f0f0f]">
                        <div class="flex items-center gap-3 text-white mb-2">
                            <span class="material-symbols-outlined text-primary">language</span>
                            <span class="font-medium" data-key="menu-language">Idioma</span>
                        </div>
                        <div class="grid gap-0.5">
                        <button type="button" onclick="changeLanguage('es')" data-lang-btn="es" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/co-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button type="button" onclick="changeLanguage('en')" data-lang-btn="en" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/us-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button type="button" onclick="changeLanguage('fr')" data-lang-btn="fr" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/fr-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button type="button" onclick="changeLanguage('it')" data-lang-btn="it" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/it-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button type="button" onclick="changeLanguage('pt')" data-lang-btn="pt" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/pt-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
                        </div>
                    </div>

                <a href="../../auth/cerrar_sesion.php" class="flex items-center justify-center w-full gap-2 p-3 text-red-400 bg-red-500/10 border border-red-500/20 font-bold rounded-xl transition-colors hover:bg-red-500/20">
                    <span class="material-symbols-outlined">logout</span>
                    <span data-key="menu-logout">Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </header>

    <div id="notification-dropdown" class="fixed top-20 right-4 md:right-10 w-80 max-w-[calc(100vw-2rem)] bg-[#131313] rounded-xl shadow-2xl shadow-black/60 border border-[#2d2920] hidden z-50 overflow-hidden">
        <div class="p-3 border-b border-[#2d2920] flex justify-between items-center">
            <h3 class="font-bold text-sm text-white" data-key="menu-notifications">Notificaciones</h3>
            <button type="button" class="text-xs text-primary font-medium hover:underline" onclick="markAllRead()">Marcar leídas</button>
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
                document.getElementById('menu-btn').setAttribute('aria-expanded', 'true');
                // Bloquear scroll del body si quieres que no se mueva el fondo
                // document.body.style.overflow = 'hidden'; 
            } else {
                // Cerrar menú
                menu.classList.add('hidden');
                icon.textContent = 'menu'; // Cambia ícono a hamburguesa
                document.getElementById('menu-btn').setAttribute('aria-expanded', 'false');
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
            <p class="font-serif text-white text-3xl md:text-4xl font-bold leading-tight">
                <span data-key="welcome-user">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
            </p>
            <p data-key="welcome-sub" class="text-neutral-400 text-base font-normal">Bienvenido a tu panel de control. Tu próxima aventura te espera.</p>
        </section>

        <section id="hero-section" class="relative overflow-hidden rounded-2xl border border-[#2d2920] shadow-2xl shadow-black/40">
            <img src="/public/img/portada_2.avif" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/55"></div>
            <div class="relative flex min-h-[360px] md:min-h-[400px] flex-col gap-6 items-start justify-end px-6 pb-10 md:px-10 md:pb-12">
                <div class="flex flex-col gap-2 text-left max-w-2xl">
                    <?php if ($proxima): ?>
                        <p class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 self-start rounded-2xl bg-black/65 border border-gold-400/40 px-4 py-2 text-sm text-gold-100 mb-2 backdrop-blur-md">
                            <span class="material-symbols-outlined text-gold-400 text-lg" aria-hidden="true">flight_land</span>
                            <span class="font-bold text-gold-300" data-key="next-arrival">Tu próxima llegada</span>
                            <span class="text-white font-bold"><?= $fmtFecha($proxima['f_in']) ?></span>
                            <span class="text-neutral-400" aria-hidden="true">·</span>
                            <span class="text-neutral-200"><?= htmlspecialchars($proxima['titulo']) ?></span>
                            <?php if ($diasFaltan !== null && $diasFaltan > 0): ?>
                                <span class="ml-1 rounded-full bg-gold-400 text-black text-xs font-extrabold px-2.5 py-0.5"><?= $diasFaltan ?> <span data-key="days-left">días</span></span>
                            <?php elseif ($diasFaltan === 0): ?>
                                <span class="ml-1 rounded-full bg-gold-400 text-black text-xs font-extrabold px-2.5 py-0.5" data-key="arrive-today">¡Es hoy!</span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <h1 data-key="hero-title" class="font-serif text-white text-3xl md:text-5xl font-bold leading-tight">
                        Tu escapada a Santa Marta
                    </h1>
                    <span class="block w-14 h-0.5 bg-gold-400 my-1" aria-hidden="true"></span>
                    <p data-key="hero-sub" class="text-neutral-100 text-base md:text-lg font-medium leading-normal mb-4">Apartamento Reserva del Mar 1 - Edificio Torre 4. Todo está listo para tu llegada.</p>
                    <div class="flex flex-wrap gap-3">
                        <button onclick="startTour()" class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all" title="Ver tutorial">
                            <span class="mr-2 material-symbols-outlined" aria-hidden="true">help</span>
                            Ayuda
                        </button>

                        <!-- Botón para dejar reseña -->
                        <button type="button"
                            <?php if (isset($reserva['apartamento_id'])): ?>
                            onclick="prepararYAbrirModal(<?php echo intval($reserva['apartamento_id']); ?>)"
                            <?php else: ?>
                            onclick="prepararYAbrirModal(1)"
                            <?php endif; ?>
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all group">
                            <span class="mr-2 material-symbols-outlined text-gold-400 group-hover:text-black transition-colors" aria-hidden="true">star</span>
                            Dejar una reseña
                        </button>

                        <button type="button" onclick="toggleSugerenciaModal()"
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all shadow-lg group">
                            <span class="mr-2 material-symbols-outlined text-gold-400 group-hover:text-black transition-colors" aria-hidden="true">lightbulb</span>
                            Dejar Sugerencia
                        </button>

                        <div id="modalSugerencia"
                            class="fixed inset-0 z-[100] hidden items-center justify-center p-4 sm:p-0 transition-all duration-300"
                            role="dialog" aria-modal="true">

                            <div id="modalBackdrop"
                                class="fixed inset-0 bg-black/80 backdrop-blur-sm opacity-0 transition-opacity duration-300"
                                onclick="toggleSugerenciaModal()"></div>

                            <div id="modalContent"
                                class="relative transform scale-95 opacity-0 transition-all duration-300 w-full max-w-lg rounded-2xl bg-[#131313] border border-white/10 shadow-2xl overflow-hidden">

                                <form action="guardar_sugerencia.php" method="POST" class="m-0">
                                    <div class="p-6">
                                        <div class="sm:flex sm:items-start">
                                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-gold-400/10 sm:mx-0 sm:h-10 sm:w-10">
                                                <span class="material-symbols-outlined text-gold-400">lightbulb</span>
                                            </div>
                                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                                <h3 class="font-serif text-xl font-bold text-white">Tu opinión nos importa</h3>
                                                <p class="text-sm text-neutral-400 mt-1 mb-4">Ayúdanos a mejorar Santamarta Beachfront.</p>

                                                <textarea name="mensaje" rows="4" required aria-label="Tu sugerencia"
                                                    class="w-full rounded-xl bg-black/30 border border-white/10 text-white placeholder:text-neutral-500 focus:border-gold-400 focus:ring-1 focus:ring-gold-400 p-4 text-sm resize-none outline-none transition-all"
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
                                            class="px-5 py-2.5 text-sm font-bold text-black bg-gold-400 rounded-lg hover:bg-gold-300 hover:scale-[1.02] active:scale-[0.98] transition-all">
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
                <div class="border-b border-[#2d2920]">
                    <div id="tabs-navigation" role="tablist" class="flex gap-4 md:gap-8 overflow-x-auto no-scrollbar">
                        <button type="button" role="tab" aria-selected="true" onclick="switchTab('upcoming')" id="tab-upcoming" class="group flex items-center gap-2 border-b-[3px] border-b-primary pb-3 pt-2 cursor-pointer shrink-0">
                            <p data-key="tab-upcoming" class="text-white text-sm font-bold tracking-[0.015em]">Mi reserva actual</p>
                        </button>
                        <button type="button" role="tab" aria-selected="false" onclick="switchTab('past')" id="tab-past" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-[#2d2920] transition-colors">
                            <p data-key="tab-past" class="text-neutral-400 text-sm font-bold tracking-[0.015em]">Historial de reservas</p>
                        </button>
                        <button type="button" role="tab" aria-selected="false" onclick="switchTab('apartments')" id="tab-apartments" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-[#2d2920] transition-colors">
                            <p data-key="tab-apartments" class="text-neutral-400 text-sm font-bold tracking-[0.015em]">Apartamentos</p>
                        </button>
                    </div>
                </div>

                <div id="upcoming-bookings" class="flex flex-col gap-4">
                    <div class="flex items-center justify-end">
                        <button onclick="switchTab('apartments')" class="flex items-center gap-2 text-primary hover:text-gold-300 text-sm font-bold px-3 py-2 rounded-lg hover:bg-gold-400/10 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">add_circle</span>
                            <span data-key="btn-new-booking">Nueva reserva</span>
                        </button>
                    </div>
                    <?php if ($reservas_activas): ?>
                        <?php foreach ($reservas_activas as $r):
                            [$estadoColor, $estadoKey, $estadoTexto] = ESTADOS_RESERVA[estadoReserva($r, $fecha_actual)];
                            $huespedes = (int) $r['adultos'] + (int) $r['ninos'];
                        ?>
                            <div class="flex flex-col md:flex-row items-stretch rounded-xl bg-[#131313] shadow-sm border border-[#2d2920] overflow-hidden group hover:shadow-md transition-all">
                                <div class="w-full md:w-64 md:min-w-64 h-48 md:h-auto bg-center bg-no-repeat bg-cover relative" style='background-image: url("<?= htmlspecialchars($imgApt($r['imagen_principal'])) ?>");'>
                                    <div class="absolute top-2 left-2 <?= $estadoColor ?> text-xs font-bold px-2 py-1 rounded shadow" data-key="<?= $estadoKey ?>"><?= $estadoTexto ?></div>
                                </div>
                                <div class="flex flex-1 flex-col justify-between p-5 gap-3">
                                    <div>
                                        <div class="flex justify-between items-start gap-3">
                                            <h2 class="font-serif text-white text-xl font-bold leading-tight"><?= htmlspecialchars($r['titulo']) ?></h2>
                                            <span class="shrink-0 text-xs font-black text-primary bg-gold-400/10 px-2 py-1 rounded">#<?= (int) $r['id'] ?></span>
                                        </div>
                                        <p class="text-neutral-400 text-sm mt-1 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">location_on</span>
                                            <?= htmlspecialchars((string) $r['ubicacion']) ?>
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                                        <div class="bg-[#1b1a17] p-2 rounded-lg border border-[#2d2920]">
                                            <p class="text-[10px] uppercase font-bold text-neutral-400" data-key="lbl-checkin">Llegada</p>
                                            <p class="font-bold text-white"><?= $fmtFecha($r['f_in']) ?></p>
                                        </div>
                                        <div class="bg-[#1b1a17] p-2 rounded-lg border border-[#2d2920]">
                                            <p class="text-[10px] uppercase font-bold text-neutral-400" data-key="lbl-checkout">Salida</p>
                                            <p class="font-bold text-white"><?= $fmtFecha($r['f_out']) ?></p>
                                        </div>
                                        <div class="bg-[#1b1a17] p-2 rounded-lg border border-[#2d2920]">
                                            <p class="text-[10px] uppercase font-bold text-neutral-400" data-key="lbl-guests">Huéspedes</p>
                                            <p class="font-bold text-white"><?= $huespedes ?> · <?= $noches($r) ?> <span data-key="lbl-nights">noches</span></p>
                                        </div>
                                        <div class="bg-[#1b1a17] p-2 rounded-lg border border-[#2d2920]">
                                            <p class="text-[10px] uppercase font-bold text-neutral-400" data-key="lbl-total">Total</p>
                                            <p class="font-black text-primary"><?= $fmtPrecio($r['monto']) ?></p>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#2d2920] mt-1">
                                        <p class="text-xs text-neutral-400"><span data-key="lbl-booked-on">Reservado el</span> <?= $fmtFecha($r['creado_en'] ?? null, 'd M Y, H:i') ?></p>
                                        <button onclick="openBookingModal(<?= (int) $r['apartamento_id'] ?>, <?= e(js((string) $r['titulo'])) ?>)" class="flex items-center justify-center rounded-lg h-9 px-4 bg-gold-400 text-black text-sm font-bold shadow-md hover:bg-gold-300 hover:shadow-lg transition-all transform active:scale-95" data-key="view-details">
                                            Ver detalles
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-[#131313] rounded-xl border border-[#2d2920] text-center">
                            <div class="bg-[#1b1a17] p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-neutral-400">event_busy</span>
                            </div>
                            <h2 class="text-lg font-bold text-white mb-2" data-key="no-upcoming-title">No tienes próximas reservas</h2>
                            <p class="text-neutral-400 text-sm mb-6 max-w-xs mx-auto" data-key="no-upcoming-desc">Explora nuestros apartamentos y planifica tu próxima escapada a Santa Marta.</p>
                            <button onclick="switchTab('apartments')" class="bg-gold-400 text-black px-6 py-2.5 rounded-lg font-bold hover:bg-gold-300 transition-colors" data-key="btn-see-apartments">
                                Ver apartamentos
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- HISTORIAL: todas las reservas del huésped, guardadas en su cuenta -->
                <div id="past-bookings" class="flex flex-col gap-4 hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-serif text-white text-xl font-bold" data-key="history-title">Historial de reservas</h2>
                            <p class="text-xs text-neutral-400"><span data-key="history-count">Reservas guardadas</span>: <strong><?= count($reservas_todas) ?></strong></p>
                        </div>
                        <?php if ($reservas_todas): ?>
                            <a href="exportar_mis_reservas.php" class="flex items-center gap-2 rounded-lg h-9 px-4 border border-primary text-primary text-sm font-bold hover:bg-gold-400/10 transition-colors">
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
                                <article class="rounded-xl bg-[#131313] border border-[#2d2920] shadow-sm p-4 flex flex-col sm:flex-row gap-4">
                                    <div class="w-full sm:w-28 h-28 sm:h-auto rounded-lg bg-cover bg-center shrink-0 <?= $estado === 'cancelada' ? 'grayscale opacity-70' : '' ?>" style='background-image: url("<?= htmlspecialchars($imgApt($r['imagen_principal'])) ?>");'></div>
                                    <div class="flex-1 min-w-0 flex flex-col gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="<?= $estadoColor ?> text-[11px] font-bold px-2 py-0.5 rounded" data-key="<?= $estadoKey ?>"><?= $estadoTexto ?></span>
                                            <span class="text-xs font-black text-primary">#<?= (int) $r['id'] ?></span>
                                            <span class="text-xs text-neutral-400 ml-auto"><span data-key="lbl-booked-on">Reservado el</span> <?= $fmtFecha($r['creado_en'] ?? null, 'd M Y') ?></span>
                                        </div>
                                        <h3 class="font-bold text-white truncate"><?= htmlspecialchars($r['titulo']) ?></h3>
                                        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-4 gap-y-1 text-sm">
                                            <p class="text-neutral-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">date_range</span> <?= $fmtFecha($r['f_in'], 'd M') ?> – <?= $fmtFecha($r['f_out']) ?></p>
                                            <p class="text-neutral-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">group</span> <?= $huespedes ?> · <?= $noches($r) ?> <span data-key="lbl-nights">noches</span></p>
                                            <p class="text-neutral-400"><span class="material-symbols-outlined text-[16px] align-[-3px] text-primary">payments</span> <?= htmlspecialchars(ucfirst((string) ($r['metodo_pago'] ?: '—'))) ?></p>
                                            <p class="font-black text-white"><?= $fmtPrecio($r['monto']) ?></p>
                                        </div>
                                        <div class="flex flex-wrap justify-end gap-2 pt-1">
                                            <?php if ($estado === 'finalizada'): ?>
                                                <button onclick="prepararYAbrirModal(<?= (int) $r['apartamento_id'] ?>)" class="flex items-center rounded-lg h-8 px-3 bg-gold-400 text-black text-xs font-bold hover:bg-gold-300 transition-colors">
                                                    <span class="mr-1 material-symbols-outlined text-sm">star</span><span data-key="btn-review">Dejar reseña</span>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="openBookingModal(<?= (int) $r['apartamento_id'] ?>, <?= e(js((string) $r['titulo'])) ?>)" class="flex items-center rounded-lg h-8 px-3 border border-[#2d2920] text-xs font-bold text-neutral-300 hover:border-primary hover:text-primary transition-colors">
                                                <span class="mr-1 material-symbols-outlined text-sm">replay</span><span data-key="btn-book-again">Reservar de nuevo</span>
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-[#131313] rounded-xl border border-[#2d2920] text-center">
                            <div class="bg-[#1b1a17] p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-neutral-400">history_toggle_off</span>
                            </div>
                            <h2 class="text-lg font-bold text-white mb-2" data-key="history-empty-title">Aún no tienes reservas guardadas</h2>
                            <p class="text-neutral-400 text-sm mb-6 max-w-xs mx-auto" data-key="history-empty-desc">Cada reserva que hagas quedará registrada aquí, con su estado y sus detalles.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="apartments-content" class="flex flex-col gap-4 hidden">
                    <div class="flex items-center justify-between">
                        <h2 data-key="available-apartments" class="font-serif text-white text-xl font-bold">Apartamentos disponibles</h2>
                        <button onclick="switchTab('upcoming')" class="text-primary hover:text-gold-300 text-sm font-bold">Volver</button>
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
                                <div class="flex flex-col rounded-xl bg-[#131313] shadow-sm border border-[#2d2920] overflow-hidden hover:shadow-md transition-all">
                                    <div class="w-full h-44 bg-center bg-no-repeat bg-cover" style='background-image: url("<?php echo htmlspecialchars($imgApt($apt['imagen_principal'] ?? '')); ?>");'></div>
                                    <div class="p-5 flex flex-col gap-3">
                                        <div>
                                            <h3 class="text-white font-bold text-base leading-tight line-clamp-2"><?php echo $apt_titulo; ?></h3>
                                            <?php if (!empty($apt_ubicacion)): ?>
                                                <p class="text-neutral-400 text-sm mt-1 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                                    <?php echo $apt_ubicacion; ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex items-center justify-between">
                                            <div class="text-sm text-neutral-400">
                                                <span class="font-bold text-white">$<?php echo number_format($apt_precio, 0, ',', '.'); ?></span>
                                                <span class=""> / noche</span>
                                            </div>
                                            <button onclick="openBookingModal(<?= (int) $apt_id ?>, <?= e(js((string) ($apt['titulo'] ?? 'Apartamento'))) ?>)" class="flex items-center justify-center rounded-lg h-9 px-4 bg-gold-400 text-black text-sm font-bold shadow-md hover:bg-gold-300 hover:shadow-lg transition-all transform active:scale-95">
                                                Quiero reservar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center p-8 bg-[#131313] rounded-xl border border-[#2d2920] text-center">
                            <div class="bg-[#1b1a17] p-4 rounded-full mb-4">
                                <span class="material-symbols-outlined text-4xl text-neutral-400">apartment</span>
                            </div>
                            <h2 data-key="no-apartments" class="text-lg font-bold text-white mb-2">No hay apartamentos disponibles</h2>
                            <p class="text-neutral-400 text-sm mb-0 max-w-xs mx-auto">Vuelve a intentarlo más tarde.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <div id="pqr-section" class="bg-[#131313] rounded-xl shadow-sm border border-[#2d2920] p-0 overflow-hidden self-start">
                <div class="p-5 border-b border-[#2d2920] flex justify-between items-center">
                    <h2 data-key="pqr-title" class="font-serif text-white font-bold text-lg">Mis Solicitudes (PQR)</h2>
                    <?php if ($num_pqr_activas > 0): ?>
                        <span class="bg-primary/10 text-primary text-xs font-bold px-2 py-1 rounded"><?php echo $num_pqr_activas; ?> Activa<?php echo $num_pqr_activas > 1 ? 's' : ''; ?></span>
                    <?php endif; ?>
                </div>

                <div class="max-h-[300px] overflow-y-auto">
                    <?php if (!empty($pqr_list)): ?>
                        <div class="divide-y divide-[#2d2920]">
                            <?php foreach ($pqr_list as $pqr):
                                $estadoClass = '';
                                if ($pqr['estado'] == 'Pendiente') $estadoClass = 'bg-red-500/15 text-red-400';
                                elseif ($pqr['estado'] == 'En Progreso') $estadoClass = 'bg-gold-400/15 text-gold-300';
                                else $estadoClass = 'bg-emerald-500/15 text-emerald-400';
                            ?>
                                <div class="p-4 hover:bg-white/5 transition-colors cursor-pointer" onclick="verDetallePQR(<?= (int) $pqr['id'] ?>)">
                                    <div class="flex justify-between items-start mb-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-neutral-400">#<?= (int) $pqr['id'] ?></span>
                                            <span class="text-[10px] font-medium bg-[#1b1a17] text-neutral-300 px-1.5 py-0.5 rounded border border-[#2d2920]"><?php echo htmlspecialchars($pqr['tipo'] ?? 'Petición'); ?></span>
                                        </div>
                                        <span class="<?php echo $estadoClass; ?> text-[10px] font-bold px-2 py-0.5 rounded-full uppercase"><?= e($pqr['estado']) ?></span>
                                    </div>
                                    <h4 class="text-sm font-bold text-white mb-1 line-clamp-1"><?php echo htmlspecialchars($pqr['asunto']); ?></h4>
                                    <p class="text-xs text-neutral-400 line-clamp-2"><?php echo htmlspecialchars($pqr['mensaje']); ?></p>
                                    <div class="mt-2 text-[10px] text-neutral-400 text-right">
                                        <?php echo date('d M Y', strtotime($pqr['fecha_creacion'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-6 text-center text-neutral-400 text-sm">
                            No tienes solicitudes registradas.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="p-4 bg-[#0f0f0f] border-t border-[#2d2920]">
                    <button onclick="openPQRModal()" class="w-full flex items-center justify-center gap-2 rounded-lg h-10 bg-[#1b1a17] border border-[#2d2920] text-white text-sm font-bold hover:bg-white/10 transition-colors">
                        <span class="material-symbols-outlined text-lg">add_circle</span>
                        <span data-key="btn-new-pqr">Nueva Solicitud</span>
                    </button>
                </div>
            </div>
        </div>
        </div>


    </main>

    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="view-pqr-modal">
        <div class="bg-[#131313] w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-6 border-b border-[#2d2920] flex justify-between items-center shrink-0">
                <h3 class="font-serif text-xl font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">chat</span>
                    Detalle de Solicitud
                </h3>
                <button type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors" onclick="closeViewPQRModal()">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-6" id="pqr-detail-content">
                <!-- Contenido dinámico cargado por JS -->
                <div class="flex justify-center p-10">
                    <span class="material-symbols-outlined animate-spin text-primary text-4xl">progress_activity</span>
                </div>
            </div>

            <div class="p-6 bg-[#0f0f0f] border-t border-[#2d2920] flex justify-end shrink-0">
                <button class="px-6 py-2.5 bg-[#1b1a17] hover:bg-[#24221d] border border-[#2d2920] text-white text-sm font-bold rounded-lg transition-colors" onclick="closeViewPQRModal()">Cerrar</button>
            </div>
        </div>
    </div>

    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="new-pqr-modal">
        <div class="bg-[#131313] w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
            <form action="guardar_pqr_be.php" method="POST">
                <div class="p-6 border-b border-[#2d2920] flex justify-between items-center">
                    <h3 class="font-serif text-xl font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">add_circle</span>
                        Nueva Solicitud (PQR)
                    </h3>
                    <button type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors" onclick="closePQRModal()">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>
                <div class="p-8 space-y-6">
                    <div>
                        <label for="f-tipo-1" class="block text-sm font-bold text-white mb-2">Tipo de Solicitud</label>
                        <select id="f-tipo-1" name="tipo" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-white" required>
                            <option value="Petición">Petición</option>
                            <option value="Queja">Queja</option>
                            <option value="Reclamo">Reclamo</option>
                        </select>
                    </div>
                    <div>
                        <label for="f-asunto-2" class="block text-sm font-bold text-white mb-2">Asunto</label>
                        <input id="f-asunto-2" name="asunto" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-white placeholder:text-neutral-500" placeholder="Ej: Problema con el aire acondicionado" type="text" required />
                    </div>
                    <div>
                        <label for="f-mensaje-3" class="block text-sm font-bold text-white mb-2">Mensaje</label>
                        <textarea id="f-mensaje-3" name="mensaje" rows="4" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-white placeholder:text-neutral-500" placeholder="Describe tu solicitud detalladamente..." required></textarea>
                    </div>
                </div>
                <div class="p-6 bg-[#0f0f0f] border-t border-[#2d2920] flex justify-end gap-3">
                    <button type="button" class="px-6 py-2.5 text-sm font-bold text-neutral-400 hover:text-white transition-colors" onclick="closePQRModal()">Cancelar</button>
                    <button type="submit" class="px-6 py-2.5 bg-gold-400 hover:bg-gold-300 text-black text-sm font-bold rounded-lg shadow-lg shadow-black/40 transition-all">Enviar Solicitud</button>
                </div>
            </form>
        </div>
    </div>

    <div class="hidden absolute top-20 right-4 md:right-10 z-[100] w-full max-w-md bg-[#131313] rounded-2xl shadow-2xl border border-[#2d2920] animate-in fade-in zoom-in duration-200 origin-top-right" id="config-modal">
        <div class="max-h-[80vh] overflow-y-auto custom-scrollbar">
            <form action="actualizar_perfil_be.php" method="POST" enctype="multipart/form-data">
                <div class="p-4 border-b border-[#2d2920] flex justify-between items-center sticky top-0 bg-[#131313] z-10">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">settings</span>
                        Configuración
                    </h3>
                    <button type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors" onclick="closeConfigModal()">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>
                <div class="p-6 space-y-5">
                    <div class="flex flex-col items-center gap-3">
                        <div class="w-20 h-20 rounded-full bg-cover bg-center border-4 border-[#2d2920] relative overflow-hidden group shadow-sm">
                            <img id="preview-image" src="<?php echo htmlspecialchars($profile_image); ?>" width="80" height="80" alt="Foto de perfil" class="w-full h-full object-cover" referrerpolicy="no-referrer">
                            <label for="imagen-upload" class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                <span class="material-symbols-outlined text-white text-xl" aria-hidden="true">edit</span><span class="sr-only">Cambiar foto</span>
                            </label>
                        </div>
                        <input type="file" id="imagen-upload" name="imagen" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp" onchange="previewImage(this)">
                        <label for="imagen-upload" class="text-xs font-bold text-primary cursor-pointer hover:underline">Cambiar foto</label>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-nombre-4" class="block text-xs font-bold text-white mb-1.5">Nombre</label>
                            <input id="f-nombre-4" name="nombre" value="<?php echo htmlspecialchars((string) ($_SESSION['nombre'] ?? '')); ?>" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white" type="text" required />
                        </div>
                        <div>
                            <label for="f-apellido-5" class="block text-xs font-bold text-white mb-1.5">Apellido</label>
                            <input id="f-apellido-5" name="apellido" value="<?php echo htmlspecialchars((string) ($_SESSION['apellido'] ?? '')); ?>" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white" type="text" required />
                        </div>
                    </div>

                    <div>
                        <label for="f-usuario-6" class="block text-xs font-bold text-white mb-1.5">Usuario</label>
                        <input id="f-usuario-6" name="usuario" value="<?php echo htmlspecialchars((string) ($_SESSION['usuario'] ?? '')); ?>" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white" type="text" required />
                    </div>

                    <div>
                        <label for="f-email-7" class="block text-xs font-bold text-white mb-1.5">Correo (Gmail)</label>
                        <input id="f-email-7" name="email" value="<?php echo htmlspecialchars((string) ($_SESSION['email'] ?? '')); ?>" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white <?php echo $is_google_user ? 'opacity-70 cursor-not-allowed' : ''; ?>" type="email" required <?php echo $is_google_user ? 'readonly' : ''; ?> />
                    </div>

                    <?php if (!$is_google_user): ?>
                        <div>
                            <label for="f-current-pass" class="block text-xs font-bold text-white mb-1.5">Contraseña actual <span class="font-normal text-neutral-400">(solo para cambiar correo o contraseña)</span></label>
                            <input id="f-current-pass" name="current_password" autocomplete="current-password" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white" type="password" placeholder="••••••••" />
                        </div>
                        <div>
                            <label for="f-password-8" class="block text-xs font-bold text-white mb-1.5">Nueva Contraseña</label>
                            <input id="f-password-8" name="password" minlength="8" maxlength="128" autocomplete="new-password" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-primary text-white" type="password" placeholder="••••••••" />
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-4 bg-[#0f0f0f] border-t border-[#2d2920] flex justify-end gap-2 sticky bottom-0 z-10">
                    <button type="button" class="px-4 py-2 text-xs font-bold text-neutral-400 hover:text-white transition-colors" onclick="closeConfigModal()">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-gold-400 hover:bg-gold-300 text-black text-xs font-bold rounded-lg shadow-md transition-all">Guardar</button>
                </div>
            </form>
        </div>
    </div>



    <div class="hidden fixed inset-0 z-50 bg-black/50 items-center justify-center p-4 backdrop-blur-sm" id="service-modal">
        <div class="bg-[#131313] w-full max-w-md rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
            <form action="solicitar_servicio.php" method="POST">
                <div class="p-6 border-b border-[#2d2920] flex justify-between items-center">
                    <h3 class="font-serif text-xl font-bold text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary" id="service-icon">room_service</span>
                        <span id="service-title">Solicitar Servicio</span>
                    </h3>
                    <button type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors" onclick="closeServiceModal()">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <input type="hidden" name="servicio" id="service-input">
                    <p class="text-sm text-neutral-400">Estás solicitando: <strong id="service-name-display" class="text-white"></strong></p>
                    
                    <div>
                        <label for="f-mensaje-9" class="block text-sm font-bold text-white mb-2">Detalles adicionales</label>
                        <textarea id="f-mensaje-9" name="mensaje" rows="4" class="w-full bg-[#1b1a17] border border-[#2d2920] focus:border-gold-400 rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary text-white placeholder:text-neutral-500" placeholder="Ej: Necesito limpieza para mañana a las 10am..." required></textarea>
                    </div>
                </div>
                <div class="p-6 bg-[#0f0f0f] border-t border-[#2d2920] flex justify-end gap-3">
                    <button type="button" class="px-6 py-2.5 text-sm font-bold text-neutral-400 hover:text-white transition-colors" onclick="closeServiceModal()">Cancelar</button>
                    <button type="submit" class="px-6 py-2.5 bg-gold-400 hover:bg-gold-300 text-black text-sm font-bold rounded-lg shadow-lg shadow-black/40 transition-all">Enviar Solicitud</button>
                </div>
            </form>
        </div>
    </div>

    <div class="hidden fixed inset-0 z-50 bg-black/60 items-center justify-center p-4 backdrop-blur-sm" id="apartment-modal">
        <div class="bg-[#131313] w-full max-w-6xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-4 border-b border-[#2d2920] flex justify-between items-center shrink-0">
                <h3 id="apartment-modal-title" class="text-lg font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">apartment</span>
                    <span id="apartment-modal-title-text">Apartamento</span>
                </h3>
                <button type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors" onclick="closeApartmentModal()">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <div class="flex-1 bg-[#0b0b0b]">
                <iframe id="apartment-modal-iframe" title="Detalle de apartamento" class="w-full h-[80vh] bg-[#0b0b0b]" src="about:blank"></iframe>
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
                el.classList.add('border-b-transparent');
                el.setAttribute('aria-selected', 'false');
                el.querySelector('p')?.classList.replace('text-white', 'text-neutral-400');
            });

            if (contents[tab]) {
                contents[tab].classList.remove('hidden');
            }
            if (tabs[tab]) {
                tabs[tab].classList.add('border-b-primary');
                tabs[tab].classList.remove('border-b-transparent', 'border-transparent');
                tabs[tab].setAttribute('aria-selected', 'true');
                tabs[tab].querySelector('p')?.classList.replace('text-neutral-400', 'text-white');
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

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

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
                        content.innerHTML = `<p class="text-red-500 text-center">${esc(data.error)}</p>`;
                        return;
                    }

                    const pqr = data.pqr;
                    const respuestas = data.respuestas;

                    let estadoColor = 'text-red-400 bg-red-500/15';
                    if (pqr.estado === 'En Progreso') estadoColor = 'text-gold-300 bg-gold-400/15';
                    if (pqr.estado === 'Resuelto') estadoColor = 'text-emerald-400 bg-emerald-500/15';

                    let html = `
                        <div class="flex flex-col gap-4">
                            <div class="bg-[#1b1a17] p-4 rounded-xl border border-[#2d2920]">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-neutral-400 uppercase tracking-wider">Solicitud #${pqr.id}</span>
                                        <span class="text-[10px] font-medium bg-[#1b1a17] text-neutral-300 px-2 py-0.5 rounded border border-[#2d2920] uppercase tracking-wider">${esc(pqr.tipo || 'Petición')}</span>
                                    </div>
                                    <span class="${estadoColor} text-xs px-2 py-0.5 rounded-full font-bold uppercase">${esc(pqr.estado)}</span>
                                </div>
                                <h4 class="text-lg font-bold text-white mb-2">${esc(pqr.asunto)}</h4>
                                <p class="text-sm text-neutral-300 leading-relaxed">${esc(pqr.mensaje)}</p>
                                <p class="text-xs text-neutral-400 mt-2 text-right">${new Date(pqr.fecha_creacion).toLocaleString()}</p>
                            </div>
                    `;

                    if (respuestas.length > 0) {
                        html += `<div class="relative pl-4 border-l-2 border-[#2d2920] space-y-6 mt-4">`;

                        respuestas.forEach(res => {
                            let adminImg = '/php/avatar.php?name=' + encodeURIComponent(res.nombre + ' ' + res.apellido) + '&background=d4af37&color=0b0b0b';
                            if (res.imagen && res.imagen.trim() !== '') {
                                adminImg = res.imagen.startsWith('assets/') ? '../../' + res.imagen : '../../assets/img/usuarios/' + res.imagen;
                            }

                            html += `
                                <div class="relative">
                                    <div class="absolute -left-[25px] top-0 w-4 h-4 rounded-full bg-primary border-2 border-[#0b0b0b]"></div>
                                    <div class="flex gap-3">
                                        <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0 border border-[#2d2920]" style="background-image: url('${esc(adminImg).replace(/[()']/g, "")}');"></div>
                                        <div class="flex-1">
                                            <div class="flex items-baseline justify-between mb-1">
                                                <span class="text-sm font-bold text-white">${esc(res.nombre)} ${esc(res.apellido)} <span class="text-xs font-normal text-neutral-400">(Admin)</span></span>
                                                <span class="text-xs text-neutral-400">${new Date(res.fecha_respuesta).toLocaleString()}</span>
                                            </div>
                                            <div class="bg-[#1b1a17] p-3 rounded-lg rounded-tl-none border border-[#2d2920] shadow-sm">
                                                <p class="text-sm text-neutral-200">${esc(res.mensaje)}</p>
                                                ${res.archivo ? `
                                                    <a href="/${encodeURI(String(res.archivo).replace(/^\/+/, "").replace(/\.\.\//g, ""))}" target="_blank" class="flex items-center gap-2 mt-3 p-2 bg-[#1b1a17] rounded border border-[#2d2920] hover:bg-white/10 transition-colors group">
                                                        <span class="material-symbols-outlined text-red-500 group-hover:scale-110 transition-transform">description</span>
                                                        <span class="text-xs font-bold text-neutral-300">Ver archivo adjunto</span>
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
                            <div class="flex flex-col items-center justify-center p-8 text-center text-neutral-400 border-t border-[#2d2920] mt-2">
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
                "next-arrival": "Tu próxima llegada",
                "days-left": "días",
                "arrive-today": "¡Es hoy!",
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
                "next-arrival": "Your next arrival",
                "days-left": "days",
                "arrive-today": "It’s today!",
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
                "next-arrival": "Votre prochaine arrivée",
                "days-left": "jours",
                "arrive-today": "C’est aujourd’hui !",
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
                "next-arrival": "Il tuo prossimo arrivo",
                "days-left": "giorni",
                "arrive-today": "È oggi!",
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
                "next-arrival": "Sua próxima chegada",
                "days-left": "dias",
                "arrive-today": "É hoje!",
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
            if (event.origin !== window.location.origin) return;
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
            document.querySelectorAll('img[data-lang-flag]').forEach(img => img.src = '/assets/img/flags/' + LANG_FLAGS[lang] + '-40.png');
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

        // ---------- Alerta animada del perfil / foto ----------
        const PERFIL_TXT = {
            es: { foto: ['¡Foto actualizada!', 'Tu nueva foto de perfil ya está lista. ¡Te ves genial!'], ok: ['¡Perfil actualizado!', 'Tus datos se guardaron correctamente.'], dup: ['Ya está en uso', 'Ese usuario o correo pertenece a otra cuenta. Prueba con otro.'], grande: ['Foto muy pesada', 'La imagen supera los 5 MB. Elige una más liviana.'], tipo: ['Formato no válido', 'Usa una imagen JPG, PNG, WEBP o GIF.'], error: ['Algo salió mal', 'No pudimos guardar los cambios. Inténtalo de nuevo.'], btn: 'Entendido', lista: 'Foto lista — pulsa «Guardar» para aplicarla' },
            en: { foto: ['Photo updated!', 'Your new profile photo is ready. Looking great!'], ok: ['Profile updated!', 'Your details were saved successfully.'], dup: ['Already in use', 'That username or email belongs to another account. Try another one.'], grande: ['Photo too large', 'The image is over 5 MB. Please choose a lighter one.'], tipo: ['Invalid format', 'Please use a JPG, PNG, WEBP or GIF image.'], error: ['Something went wrong', 'We could not save your changes. Please try again.'], btn: 'Got it', lista: 'Photo ready — press "Save" to apply it' },
            fr: { foto: ['Photo mise à jour !', 'Votre nouvelle photo de profil est prête. Superbe !'], ok: ['Profil mis à jour !', 'Vos informations ont été enregistrées.'], dup: ['Déjà utilisé', 'Ce nom d’utilisateur ou e-mail appartient à un autre compte.'], grande: ['Photo trop lourde', 'L’image dépasse 5 Mo. Choisissez-en une plus légère.'], tipo: ['Format non valide', 'Utilisez une image JPG, PNG, WEBP ou GIF.'], error: ['Une erreur est survenue', 'Impossible d’enregistrer les modifications. Réessayez.'], btn: 'Compris', lista: 'Photo prête — cliquez sur « Enregistrer »' },
            it: { foto: ['Foto aggiornata!', 'La tua nuova foto profilo è pronta. Stai benissimo!'], ok: ['Profilo aggiornato!', 'I tuoi dati sono stati salvati.'], dup: ['Già in uso', 'Questo utente o email appartiene a un altro account.'], grande: ['Foto troppo pesante', 'L’immagine supera i 5 MB. Scegline una più leggera.'], tipo: ['Formato non valido', 'Usa un’immagine JPG, PNG, WEBP o GIF.'], error: ['Qualcosa è andato storto', 'Non è stato possibile salvare le modifiche. Riprova.'], btn: 'Capito', lista: 'Foto pronta — premi «Salva» per applicarla' },
            pt: { foto: ['Foto atualizada!', 'Sua nova foto de perfil está pronta. Ficou ótima!'], ok: ['Perfil atualizado!', 'Seus dados foram salvos com sucesso.'], dup: ['Já está em uso', 'Esse usuário ou e-mail pertence a outra conta.'], grande: ['Foto muito pesada', 'A imagem passa de 5 MB. Escolha uma mais leve.'], tipo: ['Formato inválido', 'Use uma imagem JPG, PNG, WEBP ou GIF.'], error: ['Algo deu errado', 'Não foi possível salvar as alterações. Tente novamente.'], btn: 'Entendi', lista: 'Foto pronta — clique em «Salvar» para aplicar' }
        };
        // Avisos de seguridad del perfil
        Object.entries({
            es: { pass_actual: ['Contraseña actual incorrecta', 'Para cambiar tu correo o contraseña escribe tu contraseña actual.'], pass_debil: ['Contraseña débil', 'Usa al menos 8 caracteres con letras y números.'], datos: ['Revisa tus datos', 'El nombre, usuario o correo no son válidos.'] },
            en: { pass_actual: ['Wrong current password', 'To change your email or password, type your current password.'], pass_debil: ['Weak password', 'Use at least 8 characters with letters and numbers.'], datos: ['Check your details', 'The name, username or email is not valid.'] },
            fr: { pass_actual: ['Mot de passe actuel incorrect', 'Pour changer votre e-mail ou mot de passe, saisissez votre mot de passe actuel.'], pass_debil: ['Mot de passe faible', 'Au moins 8 caractères avec lettres et chiffres.'], datos: ['Vérifiez vos données', 'Le nom, l’utilisateur ou l’e-mail ne sont pas valides.'] },
            it: { pass_actual: ['Password attuale errata', 'Per cambiare email o password inserisci la password attuale.'], pass_debil: ['Password debole', 'Almeno 8 caratteri con lettere e numeri.'], datos: ['Controlla i tuoi dati', 'Nome, utente o email non validi.'] },
            pt: { pass_actual: ['Senha atual incorreta', 'Para mudar seu e-mail ou senha, digite sua senha atual.'], pass_debil: ['Senha fraca', 'Use pelo menos 8 caracteres com letras e números.'], datos: ['Verifique seus dados', 'O nome, usuário ou e-mail não são válidos.'] },
        }).forEach(([l, t]) => Object.assign(PERFIL_TXT[l] || (PERFIL_TXT[l] = {}), t));
        const AVISOS_TXT = {
            es: { pqr_ok: ['¡Solicitud enviada!', 'Recibimos tu PQR. Te responderemos muy pronto; verás la respuesta en «Mis Solicitudes».'], sug_ok: ['¡Gracias por tu idea!', 'Tu sugerencia llegó al equipo. Nos ayuda a mejorar tu estadía.'], res_ok: ['¡Gracias por tu reseña!', 'Tu opinión ya está guardada y ayuda a otros viajeros a elegir.'], falta: ['Faltan datos', 'Completa todos los campos antes de enviar.'], estrellas: ['Elige tu calificación', 'Toca de 1 a 5 estrellas antes de enviar tu reseña.'] },
            en: { pqr_ok: ['Request sent!', 'We received your request. We will reply soon; you will see it under "My Requests".'], sug_ok: ['Thanks for your idea!', 'Your suggestion reached our team. It helps us improve your stay.'], res_ok: ['Thanks for your review!', 'Your review is saved and helps other travelers choose.'], falta: ['Missing information', 'Please fill in every field before sending.'], estrellas: ['Choose your rating', 'Tap 1 to 5 stars before sending your review.'] },
            fr: { pqr_ok: ['Demande envoyée !', 'Nous avons reçu votre demande. Réponse très bientôt dans « Mes demandes ».'], sug_ok: ['Merci pour votre idée !', 'Votre suggestion est arrivée à l’équipe. Elle nous aide à améliorer votre séjour.'], res_ok: ['Merci pour votre avis !', 'Votre avis est enregistré et aide d’autres voyageurs à choisir.'], falta: ['Informations manquantes', 'Remplissez tous les champs avant d’envoyer.'], estrellas: ['Choisissez votre note', 'Touchez de 1 à 5 étoiles avant d’envoyer votre avis.'] },
            it: { pqr_ok: ['Richiesta inviata!', 'Abbiamo ricevuto la tua richiesta. Ti risponderemo presto in «Le mie richieste».'], sug_ok: ['Grazie per la tua idea!', 'Il tuo suggerimento è arrivato al team. Ci aiuta a migliorare il tuo soggiorno.'], res_ok: ['Grazie per la recensione!', 'La tua recensione è salvata e aiuta altri viaggiatori a scegliere.'], falta: ['Dati mancanti', 'Compila tutti i campi prima di inviare.'], estrellas: ['Scegli la valutazione', 'Tocca da 1 a 5 stelle prima di inviare la recensione.'] },
            pt: { pqr_ok: ['Solicitação enviada!', 'Recebemos sua solicitação. Responderemos em breve em «Minhas Solicitações».'], sug_ok: ['Obrigado pela ideia!', 'Sua sugestão chegou à equipe. Ela nos ajuda a melhorar sua estadia.'], res_ok: ['Obrigado pela avaliação!', 'Sua avaliação foi salva e ajuda outros viajantes a escolher.'], falta: ['Faltam dados', 'Preencha todos os campos antes de enviar.'], estrellas: ['Escolha sua nota', 'Toque de 1 a 5 estrelas antes de enviar sua avaliação.'] }
        };
        Object.keys(AVISOS_TXT).forEach(l => Object.assign(PERFIL_TXT[l], AVISOS_TXT[l]));

        function perfilTxt() {
            const l = (document.documentElement.lang || 'es').slice(0, 2);
            return PERFIL_TXT[l] || PERFIL_TXT.es;
        }

        function showPerfilAlert(code) {
            const T = perfilTxt();
            if (!T[code]) return;
            const exito = ['ok', 'foto', 'pqr_ok', 'sug_ok', 'res_ok'].includes(code);
            const color = exito ? '#d4af37' : '#dc2626';
            const wrap = document.createElement('div');
            wrap.className = 'pa-wrap';
            wrap.style.setProperty('--pa', color);
            wrap.setAttribute('role', 'alertdialog');
            wrap.setAttribute('aria-modal', 'true');
            wrap.setAttribute('aria-labelledby', 'pa-title');

            const check = '<svg class="pa-svg" width="40" height="40" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            const cross = '<svg class="pa-svg" width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>';
            const avatar = document.getElementById('preview-image');
            let top;
            if (code === 'foto' && avatar) {
                const sparks = Array.from({ length: 10 }, (_, i) => '<span class="pa-spark" style="--r:' + (i * 36) + 'deg"></span>').join('');
                top = '<div class="pa-avatar">' + sparks + '<span class="pa-ring"></span><img alt="" src="' + avatar.src.replace(/"/g, '&quot;') + '"><span class="pa-badge"><svg class="pa-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>';
            } else if (code === 'pqr_ok') {
                // Avión de papel que entra volando
                top = '<div class="pa-icon"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path class="pa-trail" d="M2 20c3-1 5-3 7-6" stroke="#0b0b0b" stroke-width="1.6" stroke-linecap="round"/><g class="pa-fly"><path d="M21.5 3.5L3 11l6.5 2.5L12 20l9.5-16.5z" fill="#0b0b0b"/><path d="M9.5 13.5L21.5 3.5" stroke="#d4af37" stroke-width="1.4"/></g></svg></div>';
            } else if (code === 'sug_ok') {
                // Bombillo que se enciende
                top = '<div class="pa-icon pa-glow"><svg width="42" height="42" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 18h6M10 21h4" stroke="#0b0b0b" stroke-width="2" stroke-linecap="round"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z" fill="#0b0b0b"/><path class="pa-svg" d="M12 7v4M10 9h4" stroke="#e6c766" stroke-width="1.8" stroke-linecap="round"/></svg></div>';
            } else if (code === 'res_ok') {
                // Cinco estrellas que aparecen una tras otra
                const n = Math.min(5, Math.max(1, parseInt(sessionStorage.getItem('resenaEstrellas') || '5', 10)));
                sessionStorage.removeItem('resenaEstrellas');
                top = '<div class="pa-stars">' + Array.from({ length: 5 }, (_, i) =>
                    '<svg width="34" height="34" viewBox="0 0 24 24" style="animation-delay:' + (0.2 + i * 0.12) + 's" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z" fill="' + (i < n ? '#d4af37' : '#2d2920') + '"/></svg>').join('') + '</div>';
            } else {
                top = '<div class="pa-icon">' + (exito ? check : cross) + '</div>';
            }
            const dur = 4500;
            wrap.innerHTML = '<div class="pa-card">' + top +
                '<h2 class="pa-title" id="pa-title"></h2><span class="pa-line"></span><p class="pa-msg"></p>' +
                '<button type="button" class="pa-btn"></button>' +
                (exito ? '<span class="pa-bar" style="animation-duration:' + dur + 'ms"></span>' : '') + '</div>';
            wrap.querySelector('.pa-title').textContent = T[code][0];
            wrap.querySelector('.pa-msg').textContent = T[code][1];
            const btn = wrap.querySelector('.pa-btn');
            btn.textContent = T.btn;

            let timer;
            const cerrar = () => {
                clearTimeout(timer);
                document.removeEventListener('keydown', onKey);
                wrap.classList.remove('show');
                setTimeout(() => wrap.remove(), 300);
            };
            const onKey = (e) => { if (e.key === 'Escape') cerrar(); };
            btn.addEventListener('click', cerrar);
            wrap.addEventListener('click', (e) => { if (e.target === wrap) cerrar(); });
            document.addEventListener('keydown', onKey);
            document.body.appendChild(wrap);
            requestAnimationFrame(() => requestAnimationFrame(() => wrap.classList.add('show')));
            btn.focus({ preventScroll: true });
            if (exito) timer = setTimeout(cerrar, dur);
        }

        function showPerfilToast(texto, color) {
            document.querySelectorAll('.pa-toast').forEach(t => t.remove());
            const t = document.createElement('div');
            t.className = 'pa-toast';
            t.setAttribute('role', 'status');
            t.style.setProperty('--pa', color || '#d4af37');
            t.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" style="color:var(--pa)"/><path d="M8 12.5l2.5 2.5L16 9.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--pa)"/></svg><span></span>';
            t.querySelector('span').textContent = texto;
            document.body.appendChild(t);
            requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
            setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 450); }, 3500);
        }

        // Mostrar la alerta que dejó actualizar_perfil_be.php (?perfil=...)
        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(location.search);
            const code = params.get('aviso') || params.get('perfil');
            if (!code) return;
            params.delete('aviso');
            params.delete('perfil');
            const limpio = location.pathname + (params.toString() ? '?' + params : '') + location.hash;
            history.replaceState(null, '', limpio);
            // Esperar a que se aplique el idioma guardado
            setTimeout(() => showPerfilAlert(code), 250);
        });

        function previewImage(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            const T = perfilTxt();
            const okTipo = /^image\/(jpe?g|png|gif|webp)$/i.test(file.type);
            if (!okTipo || file.size > 5 * 1024 * 1024) {
                input.value = '';
                showPerfilAlert(okTipo ? 'grande' : 'tipo');
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('preview-image');
                img.src = e.target.result;
                const box = img.parentElement;
                box.classList.remove('pa-avatar-bump');
                void box.offsetWidth;
                box.classList.add('pa-avatar-bump');
                box.style.borderColor = '#d4af37';
                showPerfilToast(T.lista);
            };
            reader.readAsDataURL(file);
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
                                    let adminImg = '/php/avatar.php?name=' + encodeURIComponent(newResp.nombre + ' ' + newResp.apellido) + '&background=d4af37&color=0b0b0b';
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
                                let adminImg = '/php/avatar.php?name=' + encodeURIComponent(notif.nombre + ' ' + notif.apellido) + '&background=d4af37&color=0b0b0b';
                                if (notif.imagen && notif.imagen.trim() !== '') {
                                    adminImg = notif.imagen.startsWith('assets/') ? '../../' + notif.imagen : '../../assets/img/usuarios/' + notif.imagen;
                                }

                                const time = new Date(notif.fecha_respuesta).toLocaleTimeString('es-ES', {
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });

                                html += `
                                    <div class="p-3 border-b border-[#2d2920] hover:bg-white/5 cursor-pointer transition-colors" onclick="abrirNotificacionHuesped(${index})">
                                        <div class="flex gap-3">
                                            <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0" style="background-image: url('${esc(adminImg).replace(/[()']/g, "")}');"></div>
                                            <div class="flex-1 overflow-hidden">
                                                <div class="flex justify-between items-start">
                                                    <p class="text-sm font-bold text-white truncate">${esc(notif.nombre)} ${esc(notif.apellido)}</p>
                                                    <span class="text-[10px] text-neutral-400">${time}</span>
                                                </div>
                                                <p class="text-xs text-primary font-medium mb-0.5">Respuesta a PQR #${notif.pqr_id}</p>
                                                <p class="text-xs text-neutral-400 truncate">${esc(notif.mensaje)}</p>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            list.innerHTML = html;
                        } else {
                            list.innerHTML = '<div class="p-4 text-center text-xs text-neutral-400">No tienes notificaciones nuevas</div>';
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
            // El permiso de notificaciones del sistema se pide cuando el huésped abre la campana
            if (!dropdown.classList.toggle('hidden')) requestNotificationPermission();
        }

        function markAllRead() {
            document.getElementById('notification-badge').classList.add('hidden');
        }

        // Iniciar al cargar
        document.addEventListener('DOMContentLoaded', () => {
            checkNotificationsHuesped();
            // Consulta cada 10 s, solo si la pestaña está visible
            setInterval(() => { if (!document.hidden) checkNotificationsHuesped(); }, 10000);

            // Iniciar tour si no se ha visto (versión 2)
            if (!localStorage.getItem('huesped_tour_v2')) {
                // Pequeño retraso para asegurar que la UI esté lista y evitar sensación de "precarga" bloqueante
                setTimeout(startTour, 1500);
            }
        });

        function loadTourLib() {
            if (window.driver && window.driver.js) return Promise.resolve();
            return new Promise((ok, fail) => {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css';
                document.head.appendChild(css);
                const js = document.createElement('script');
                js.src = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js';
                js.onload = ok;
                js.onerror = fail;
                document.head.appendChild(js);
            });
        }

        function startTour() {
            loadTourLib().then(runTour).catch(() => {});
        }

        function runTour() {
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
        <div class="bg-[#131313] rounded-2xl p-6 w-full max-w-md shadow-2xl border border-[#2d2920]">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-serif text-xl font-bold text-white">Calificar estadía</h3>
                <button type="button" onclick="cerrarLaModal()" aria-label="Cerrar" class="text-neutral-400 hover:text-primary transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <form action="guardar_resena_be.php" method="POST" onsubmit="const v = document.getElementById('input_estrellas_valor').value; if (!v) { showPerfilAlert('estrellas'); return false; } try { sessionStorage.setItem('resenaEstrellas', v); } catch (e) {}">
                <input type="hidden" name="id_apartamento" id="modal_id_apartamento">
                <div class="flex flex-col items-center mb-6">
                    <div class="flex gap-1 mb-2">
                        <button type="button" onclick="marcarEstrellas(1)" aria-label="1 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button type="button" onclick="marcarEstrellas(2)" aria-label="2 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button type="button" onclick="marcarEstrellas(3)" aria-label="3 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button type="button" onclick="marcarEstrellas(4)" aria-label="4 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button type="button" onclick="marcarEstrellas(5)" aria-label="5 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                    </div>
                    <input type="hidden" name="calificacion" id="input_estrellas_valor" required>
                </div>
                <textarea name="comentario" rows="4" required aria-label="Tu opinión" class="w-full p-3 rounded-lg border border-[#2d2920] bg-[#131313] text-white mb-4 placeholder:text-neutral-500 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all" placeholder="Escribe tu opinión sobre tu estancia..."></textarea>
                <button type="submit" class="w-full py-3 bg-gold-400 text-black rounded-xl font-bold hover:bg-gold-300 shadow-lg shadow-black/40 transition-all">Enviar reseña</button>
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
                s.style.color = (i < n) ? '#d4af37' : '#525252';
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