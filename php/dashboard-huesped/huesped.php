<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();

// Obtener apartamentos publicados
$apartamentos = pdo()->query('SELECT * FROM apartamentos ORDER BY fecha_creacion DESC')->fetchAll();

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

$stPqr = pdo()->prepare('SELECT * FROM pqr WHERE usuario_id = ? ORDER BY fecha_creacion DESC');
$stPqr->execute([(int) $usuario_id]);

$pqr_list = [];
$num_pqr_activas = 0;
foreach ($stPqr->fetchAll() as $row) {
    $pqr_list[] = $row;
    if ($row['estado'] != 'Resuelto') {
        $num_pqr_activas++;
    }
}

// ---------- Reservas del huésped ----------
// 1. Guardar en su cuenta las reservas que hizo con el mismo correo (antes no se guardaba el usuario)
$email_usuario = trim((string) ($_SESSION['email'] ?? ''));
//    Solo con correo verificado (o Google), para que nadie reclame reservas de un correo ajeno.
if ($is_verified && $email_usuario !== '') {
    pdo()->prepare('UPDATE reservas SET usuario_id = ? WHERE usuario_id IS NULL AND LOWER(email_cliente) = LOWER(?)')
        ->execute([(int) $usuario_id, $email_usuario]);
}

// 2. Todas sus reservas, de la más reciente a la más antigua
//    (las fechas reales están en fecha_checkin/checkout; fecha_inicio/fin solo en datos antiguos)
$fecha_actual = date('Y-m-d');
$stmt_res = pdo()->prepare(
    "SELECT r.*, a.titulo, a.ubicacion, a.imagen_principal,
            COALESCE(r.fecha_checkin, NULLIF(r.fecha_inicio, '0000-00-00')) AS f_in,
            COALESCE(r.fecha_checkout, NULLIF(r.fecha_fin, '0000-00-00')) AS f_out,
            COALESCE(NULLIF(r.precio_total, 0), r.total, 0) AS monto
     FROM reservas r
     JOIN apartamentos a ON r.apartamento_id = a.id
     WHERE r.usuario_id = ?
     ORDER BY r.creado_en DESC, r.id DESC"
);
$stmt_res->execute([(int) $usuario_id]);
$reservas_todas = $stmt_res->fetchAll();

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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=add_circle,apartment,calendar_month,chat,close,date_range,description,download,edit,event_busy,expand_more,flight_land,group,help,history_toggle_off,language,lightbulb,location_on,logout,menu,notifications,payments,progress_activity,replay,room_service,schedule,settings,star&amp;display=block" media="print" data-async-css>
    <script src="/js/pages/huesped-2.js?v=<?= @filemtime(APP_ROOT . '/js/pages/huesped-2.js') ?: 1 ?>"></script>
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
                        <button data-action="changeLanguage" data-args="[&quot;es&quot;]" type="button" data-lang-btn="es" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/co-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;en&quot;]" type="button" data-lang-btn="en" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/us-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;fr&quot;]" type="button" data-lang-btn="fr" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/fr-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;it&quot;]" type="button" data-lang-btn="it" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/it-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;pt&quot;]" type="button" data-lang-btn="pt" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-4 py-2.5 rounded-xl text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/pt-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
                    </div>
                </details>

                <div class="flex items-center gap-4">
                    <button data-action="toggleNotifications" type="button" id="notification-btn" aria-label="Notificaciones" class="relative p-2 rounded-full hover:bg-white/5 text-white hover:text-gold-400 transition-colors">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">notifications</span>
                        <span id="notification-badge" class="absolute top-2 right-2 size-2.5 bg-red-500 rounded-full border border-[#0b0b0b] hidden"></span>
                    </button>

                    <button data-action="openConfigModal" type="button" id="profile-btn" aria-label="Mi Perfil" class="size-10 rounded-full border-2 border-gold-400/60 hover:border-gold-400 overflow-hidden transition-all">
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" width="40" height="40" class="w-full h-full object-cover" referrerpolicy="no-referrer" alt="">
                    </button>

                    <a href="../../auth/cerrar_sesion.php" class="flex items-center justify-center size-10 rounded-full hover:bg-red-500/10 text-neutral-400 hover:text-red-400 transition-colors" title="Cerrar Sesión" aria-label="Cerrar Sesión">
                        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    </a>
                </div>
            </div>

            <div class="flex md:hidden items-center">
                <button data-action="toggleMobileMenu" type="button" aria-label="Menú" aria-expanded="false" aria-controls="mobile-menu" id="menu-btn" class="p-2 text-gold-400">
                    <span class="material-symbols-outlined text-4xl" id="menu-icon" aria-hidden="true">menu</span>
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden absolute top-full left-0 w-full bg-[#131313] border-t border-[#2d2920] shadow-xl z-40 transition-all duration-300 ease-in-out">
            <div class="flex flex-col p-6 space-y-6">

                <button data-action="openConfigModal" type="button" class="flex items-center gap-4 pb-4 border-b border-[#2d2920] text-left w-full">
                    <div class="size-14 rounded-full border-2 border-gold-400 overflow-hidden">
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" width="56" height="56" class="w-full h-full object-cover" referrerpolicy="no-referrer" alt="">
                    </div>
                    <div>
                        <p class="text-lg font-bold text-white" data-key="menu-profile">Mi Perfil</p>
                        <p class="text-sm text-neutral-400" data-key="menu-settings">Ver configuración</p>
                    </div>
                </button>

                <div class="grid gap-4">
                    <button data-action="toggleNotifications" class="flex items-center justify-between w-full p-3 rounded-xl bg-[#0f0f0f] hover:bg-white/5 transition-colors">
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
                        <button data-action="changeLanguage" data-args="[&quot;es&quot;]" type="button" data-lang-btn="es" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/co-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Español</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;en&quot;]" type="button" data-lang-btn="en" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/us-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>English</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;fr&quot;]" type="button" data-lang-btn="fr" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/fr-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Français</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;it&quot;]" type="button" data-lang-btn="it" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/it-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Italiano</span></button>
                        <button data-action="changeLanguage" data-args="[&quot;pt&quot;]" type="button" data-lang-btn="pt" class="w-full aria-[current=true]:text-gold-400 aria-[current=true]:bg-gold-400/10 flex items-center gap-4 px-3 py-2.5 rounded-lg text-base text-white hover:bg-white/5 transition-colors"><img src="/assets/img/flags/pt-40.png" alt="" width="26" height="26" decoding="async" class="size-[26px] rounded-full object-cover shrink-0"><span>Português</span></button>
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
            <button data-action="markAllRead" type="button" class="text-xs text-primary font-medium hover:underline">Marcar leídas</button>
        </div>
        <div id="notification-list" class="max-h-[300px] overflow-y-auto">
        </div>
    </div>

    <script src="/js/pages/huesped-3.js?v=<?= @filemtime(APP_ROOT . '/js/pages/huesped-3.js') ?: 1 ?>"></script>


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
                        <button data-action="startTour" class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all" title="Ver tutorial">
                            <span class="mr-2 material-symbols-outlined" aria-hidden="true">help</span>
                            Ayuda
                        </button>

                        <!-- Botón para dejar reseña -->
                        <button data-on="click click" data-action="prepararYAbrirModal prepararYAbrirModal" data-args="[1]" type="button"
                            <?php if (isset($reserva['apartamento_id'])): ?>
                           
                            <?php else: ?>
                           
                            <?php endif; ?>
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all group">
                            <span class="mr-2 material-symbols-outlined text-gold-400 group-hover:text-black transition-colors" aria-hidden="true">star</span>
                            Dejar una reseña
                        </button>

                        <button data-action="toggleSugerenciaModal" type="button"
                            class="flex items-center justify-center rounded-lg h-12 px-6 bg-black/55 hover:bg-gold-400 hover:text-black hover:border-gold-400 backdrop-blur-md text-white border border-gold-400/40 text-base font-bold transition-all shadow-lg group">
                            <span class="mr-2 material-symbols-outlined text-gold-400 group-hover:text-black transition-colors" aria-hidden="true">lightbulb</span>
                            Dejar Sugerencia
                        </button>

                        <div id="modalSugerencia"
                            class="fixed inset-0 z-[100] hidden items-center justify-center p-4 sm:p-0 transition-all duration-300"
                            role="dialog" aria-modal="true">

                            <div data-action="toggleSugerenciaModal" id="modalBackdrop"
                                class="fixed inset-0 bg-black/80 backdrop-blur-sm opacity-0 transition-opacity duration-300"
                               ></div>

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
                                        <button data-action="toggleSugerenciaModal" type="button"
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

                        <script src="/js/pages/huesped-4.js?v=<?= @filemtime(APP_ROOT . '/js/pages/huesped-4.js') ?: 1 ?>"></script>

                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 flex flex-col gap-6">
                <div class="border-b border-[#2d2920]">
                    <div id="tabs-navigation" role="tablist" class="flex gap-4 md:gap-8 overflow-x-auto no-scrollbar">
                        <button data-action="switchTab" data-args="[&quot;upcoming&quot;]" type="button" role="tab" aria-selected="true" id="tab-upcoming" class="group flex items-center gap-2 border-b-[3px] border-b-primary pb-3 pt-2 cursor-pointer shrink-0">
                            <p data-key="tab-upcoming" class="text-white text-sm font-bold tracking-[0.015em]">Mi reserva actual</p>
                        </button>
                        <button data-action="switchTab" data-args="[&quot;past&quot;]" type="button" role="tab" aria-selected="false" id="tab-past" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-[#2d2920] transition-colors">
                            <p data-key="tab-past" class="text-neutral-400 text-sm font-bold tracking-[0.015em]">Historial de reservas</p>
                        </button>
                        <button data-action="switchTab" data-args="[&quot;apartments&quot;]" type="button" role="tab" aria-selected="false" id="tab-apartments" class="group flex items-center gap-2 border-b-[3px] border-transparent pb-3 pt-2 cursor-pointer shrink-0 hover:border-[#2d2920] transition-colors">
                            <p data-key="tab-apartments" class="text-neutral-400 text-sm font-bold tracking-[0.015em]">Apartamentos</p>
                        </button>
                    </div>
                </div>

                <div id="upcoming-bookings" class="flex flex-col gap-4">
                    <div class="flex items-center justify-end">
                        <button data-action="switchTab" data-args="[&quot;apartments&quot;]" class="flex items-center gap-2 text-primary hover:text-gold-300 text-sm font-bold px-3 py-2 rounded-lg hover:bg-gold-400/10 transition-colors">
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
                                        <button data-action="openBookingModal" data-args="[<?= (int) $r['apartamento_id'] ?>, <?= e(js((string) $r['titulo'])) ?>]" class="flex items-center justify-center rounded-lg h-9 px-4 bg-gold-400 text-black text-sm font-bold shadow-md hover:bg-gold-300 hover:shadow-lg transition-all transform active:scale-95" data-key="view-details">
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
                            <button data-action="switchTab" data-args="[&quot;apartments&quot;]" class="bg-gold-400 text-black px-6 py-2.5 rounded-lg font-bold hover:bg-gold-300 transition-colors" data-key="btn-see-apartments">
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
                                                <button data-action="prepararYAbrirModal" data-args="[<?= (int) $r['apartamento_id'] ?>]" class="flex items-center rounded-lg h-8 px-3 bg-gold-400 text-black text-xs font-bold hover:bg-gold-300 transition-colors">
                                                    <span class="mr-1 material-symbols-outlined text-sm">star</span><span data-key="btn-review">Dejar reseña</span>
                                                </button>
                                            <?php endif; ?>
                                            <button data-action="openBookingModal" data-args="[<?= (int) $r['apartamento_id'] ?>, <?= e(js((string) $r['titulo'])) ?>]" class="flex items-center rounded-lg h-8 px-3 border border-[#2d2920] text-xs font-bold text-neutral-300 hover:border-primary hover:text-primary transition-colors">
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
                        <button data-action="switchTab" data-args="[&quot;upcoming&quot;]" class="text-primary hover:text-gold-300 text-sm font-bold">Volver</button>
                    </div>

                    <?php if (count($apartamentos) > 0): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="apartamentos-list">
                            <?php foreach ($apartamentos as $apt):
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
                                            <button data-action="openBookingModal" data-args="[<?= (int) $apt_id ?>, <?= e(js((string) ($apt['titulo'] ?? 'Apartamento'))) ?>]" class="flex items-center justify-center rounded-lg h-9 px-4 bg-gold-400 text-black text-sm font-bold shadow-md hover:bg-gold-300 hover:shadow-lg transition-all transform active:scale-95">
                                                Quiero reservar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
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
                                <div data-action="verDetallePQR" data-args="[<?= (int) $pqr['id'] ?>]" class="p-4 hover:bg-white/5 transition-colors cursor-pointer">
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
                    <button data-action="openPQRModal" class="w-full flex items-center justify-center gap-2 rounded-lg h-10 bg-[#1b1a17] border border-[#2d2920] text-white text-sm font-bold hover:bg-white/10 transition-colors">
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
                <button data-action="closeViewPQRModal" type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors">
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
                <button data-action="closeViewPQRModal" class="px-6 py-2.5 bg-[#1b1a17] hover:bg-[#24221d] border border-[#2d2920] text-white text-sm font-bold rounded-lg transition-colors">Cerrar</button>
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
                    <button data-action="closePQRModal" type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors">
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
                    <button data-action="closePQRModal" type="button" class="px-6 py-2.5 text-sm font-bold text-neutral-400 hover:text-white transition-colors">Cancelar</button>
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
                    <button data-action="closeConfigModal" type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors">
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
                        <input data-on="change" data-action="previewImage" data-args="[&quot;$el&quot;]" type="file" id="imagen-upload" name="imagen" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp">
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
                    <button data-action="closeConfigModal" type="button" class="px-4 py-2 text-xs font-bold text-neutral-400 hover:text-white transition-colors">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-gold-400 hover:bg-gold-300 text-black text-xs font-bold rounded-lg shadow-md transition-all">Guardar</button>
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
                <button data-action="closeApartmentModal" type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-gold-400 transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <div class="flex-1 bg-[#0b0b0b]">
                <iframe id="apartment-modal-iframe" title="Detalle de apartamento" class="w-full h-[80vh] bg-[#0b0b0b]" src="about:blank"></iframe>
            </div>
        </div>
    </div>

    <?= page_data('__HUESPED__', ['nombreHtml' => htmlspecialchars((string) ($_SESSION['nombre'] ?? ''))]) ?>
    <script src="/js/pages/huesped.js?v=<?= @filemtime(APP_ROOT . '/js/pages/huesped.js') ?: 1 ?>"></script>
    <!-- Modal de Reseña -->
    <div id="contenedorModalResena" style="display: none;" class="fixed inset-0 z-[9999] items-center justify-center bg-black/70 backdrop-blur-sm p-4">
        <div class="bg-[#131313] rounded-2xl p-6 w-full max-w-md shadow-2xl border border-[#2d2920]">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-serif text-xl font-bold text-white">Calificar estadía</h3>
                <button data-action="cerrarLaModal" type="button" aria-label="Cerrar" class="text-neutral-400 hover:text-primary transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
            <form action="guardar_resena_be.php" method="POST" data-on="submit" data-action="validarResena">
                <input type="hidden" name="id_apartamento" id="modal_id_apartamento">
                <div class="flex flex-col items-center mb-6">
                    <div class="flex gap-1 mb-2">
                        <button data-action="marcarEstrellas" data-args="[1]" type="button" aria-label="1 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button data-action="marcarEstrellas" data-args="[2]" type="button" aria-label="2 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button data-action="marcarEstrellas" data-args="[3]" type="button" aria-label="3 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button data-action="marcarEstrellas" data-args="[4]" type="button" aria-label="4 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                        <button data-action="marcarEstrellas" data-args="[5]" type="button" aria-label="5 / 5" class="js-estrella text-4xl text-neutral-600 material-symbols-outlined hover:scale-110 transition-transform">star</button>
                    </div>
                    <input type="hidden" name="calificacion" id="input_estrellas_valor" required>
                </div>
                <textarea name="comentario" rows="4" required aria-label="Tu opinión" class="w-full p-3 rounded-lg border border-[#2d2920] bg-[#131313] text-white mb-4 placeholder:text-neutral-500 focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all" placeholder="Escribe tu opinión sobre tu estancia..."></textarea>
                <button type="submit" class="w-full py-3 bg-gold-400 text-black rounded-xl font-bold hover:bg-gold-300 shadow-lg shadow-black/40 transition-all">Enviar reseña</button>
            </form>
        </div>
    </div>

    <script src="/js/pages/huesped-6.js?v=<?= @filemtime(APP_ROOT . '/js/pages/huesped-6.js') ?: 1 ?>"></script>
</body>

</html>