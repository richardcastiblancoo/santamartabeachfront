<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireLogin();
include '../../auth/conexion_be.php';
require_once __DIR__ . '/../reserva-apartamento/campos_reserva.php';

// Clases de los campos compartidos (estilo de esta vista)
$rfc = [
    'label' => 'text-xs font-bold text-neutral-400 uppercase tracking-wider',
    'input' => 'w-full bg-[#1b1a17] border border-[#2d2920] text-white placeholder:text-neutral-500 rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400',
    'box'   => '',
];

if (!isset($_SESSION['usuario'])) {
    die('<div class="p-8 text-center">Por favor inicia sesión para reservar. <a href="../../auth/login.php" class="text-[#d4af37] underline">Ir al login</a></div>');
}

$id_apartamento = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_apartamento <= 0) die("ID de apartamento no válido.");

// 1. Obtener datos del apartamento
$stmt = $conn->prepare("SELECT * FROM apartamentos WHERE id = ?");
$stmt->bind_param("i", $id_apartamento);
$stmt->execute();
$apt = $stmt->get_result()->fetch_assoc();
if (!$apt) die("Apartamento no encontrado.");

// 2. Obtener rangos ocupados
$rangos_ocupados = [];
$stmt_r = $conn->prepare("SELECT fecha_checkin, fecha_checkout FROM reservas WHERE apartamento_id = ? AND estado <> 'cancelada' AND fecha_checkout > CURDATE()");
$stmt_r->bind_param("i", $id_apartamento);
$stmt_r->execute();
$res_rangos = $stmt_r->get_result();
while ($row = $res_rangos->fetch_assoc()) {
    $from = $row['fecha_checkin'];
    $to = $row['fecha_checkout'];
    try {
        // Ajuste para liberar el día de salida
        $toMinus = (new DateTime($to))->modify('-1 day')->format('Y-m-d');
        if ($toMinus >= $from) {
            $rangos_ocupados[] = ['from' => $from, 'to' => $toMinus];
        }
    } catch (Exception $e) {
    }
}

// 3. Datos del usuario logueado
$nombre = $_SESSION['nombre'] ?? '';
$apellido = $_SESSION['apellido'] ?? '';
$email = $_SESSION['email'] ?? '';
$telefono = '';

// Obtener teléfono de la última reserva (si existe)
$stTel = pdo()->prepare("SELECT telefono FROM reservas WHERE usuario_id = ? AND telefono IS NOT NULL AND telefono <> '' ORDER BY id DESC LIMIT 1");
$stTel->execute([App\Core\Auth::id()]);
if ($row = $stTel->fetch()) {
    // Sin indicativo: el formulario lo pide aparte
    $telefono = preg_replace('/^\+\d{1,3}\s?/', '', (string) $row['telefono']);
}

$cleaningFee = App\Models\Reserva::TARIFA_LIMPIEZA;

// Miniatura del apartamento: versión WebP liviana si existe
$imgFile = basename((string) $apt['imagen_principal']);
$imgBase = pathinfo($imgFile, PATHINFO_FILENAME);
$imgSrc = '/assets/img/apartamentos/' . rawurlencode($imgFile);
foreach (["$imgBase-640.webp", "$imgBase.webp"] as $opt) {
    if (is_file(__DIR__ . '/../../assets/img/apartamentos/opt/' . $opt)) {
        $imgSrc = '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        break;
    }
}

?>
<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Reservar Apartamento</title>
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../../css/huesped-tailwind.min.css'); ?>
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/fr.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/it.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js" defer></script>
    <script src="/js/reserva-i18n.js" defer></script>
    <?= rf_estilos() ?>
    <style>
        html { color-scheme: dark; scrollbar-color: #8a6d24 transparent; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }
        .animate-fade-in { animation: fadeIn .3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) { .animate-fade-in { animation: none; } }

        /* Campos compartidos en dorado */
        .rf-bank { border-color: rgba(212, 175, 55, .35); background: rgba(212, 175, 55, .06); }
        .rf-title { color: #e6c766; }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(.75) sepia(1) saturate(4) hue-rotate(5deg); cursor: pointer; }

        /* --- Calendario (flatpickr) en negro y dorado --- */
        .flatpickr-calendar { font-family: 'Plus Jakarta Sans', sans-serif !important; border: none !important; box-shadow: none !important; background: transparent !important; width: 100% !important; margin: 0 auto; }
        .flatpickr-innerContainer, .flatpickr-rContainer { width: 100% !important; }
        .flatpickr-days { width: 100% !important; background: #131313; border: 1px solid #2d2920; border-radius: 16px; padding: 15px !important; display: flex !important; flex-direction: column; }
        .dayContainer { width: 100% !important; min-width: 100% !important; max-width: 100% !important; display: flex !important; justify-content: space-between !important; gap: 2px; }
        .flatpickr-day { border-radius: 8px !important; height: 44px !important; line-height: 44px !important; margin: 4px 0 !important; font-weight: 600 !important; color: #e5e5e5 !important; max-width: 14.28% !important; flex-basis: 14.28% !important; }
        .flatpickr-day:hover { background: rgba(212, 175, 55, .15) !important; border-color: transparent !important; }
        .flatpickr-day.today { border-color: #8a6d24 !important; }
        .flatpickr-day.prevMonthDay, .flatpickr-day.nextMonthDay { color: #525252 !important; }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange,
        .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange {
            background: #d4af37 !important; border-color: #d4af37 !important; color: #0b0b0b !important; box-shadow: none !important;
        }
        .flatpickr-day.inRange { background: rgba(212, 175, 55, .16) !important; border-color: transparent !important; color: #e6c766 !important; box-shadow: -5px 0 0 rgba(212, 175, 55, .16), 5px 0 0 rgba(212, 175, 55, .16) !important; }
        /* Días pasados: apagados. Días ocupados: tachados en rojo suave */
        .flatpickr-day.flatpickr-disabled, .flatpickr-day.flatpickr-disabled:hover { color: #525252 !important; background: transparent !important; border-color: transparent !important; cursor: not-allowed !important; }
        .flatpickr-day.is-booked, .flatpickr-day.is-booked:hover {
            color: #f87171 !important; background: rgba(239, 68, 68, .1) !important; border: 1px solid rgba(239, 68, 68, .25) !important;
            text-decoration: line-through; opacity: 1 !important; cursor: not-allowed !important;
        }
        .flatpickr-weekday, span.flatpickr-weekday { font-weight: 800 !important; color: #d4af37 !important; font-size: .8rem !important; text-transform: uppercase; letter-spacing: .05em; background: transparent !important; }
        .flatpickr-weekdays { margin-bottom: 10px !important; background: transparent !important; }
        .flatpickr-months, .flatpickr-months .flatpickr-month { background: transparent !important; color: #fff !important; fill: #fff !important; }
        .flatpickr-month { margin-bottom: 15px !important; }
        .flatpickr-current-month { font-size: 1.2rem !important; padding-top: 10px !important; font-weight: 800 !important; }
        .flatpickr-current-month .flatpickr-monthDropdown-months { background: #131313 !important; }
        .flatpickr-months .flatpickr-prev-month svg, .flatpickr-months .flatpickr-next-month svg { fill: #d4af37 !important; }
        .flatpickr-months .flatpickr-prev-month:hover svg, .flatpickr-months .flatpickr-next-month:hover svg { fill: #e6c766 !important; }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=arrow_forward,check,cloud_upload,delete,error,expand_more,info,person_add&amp;display=block" media="print" onload="this.media='all'">
    <script>
        (function () {
            var ok = function () { document.documentElement.classList.add("ms-ok"); };
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"', "info").then(ok, ok);
                setTimeout(ok, 3000);
            } else { ok(); }
        })();
    </script>
</head>

<body class="bg-[#0b0b0b] text-white min-h-screen flex flex-col">

    <!-- Header simple -->
    <div class="px-6 py-4 border-b border-[#2d2920] flex items-center gap-4 bg-[#0b0b0b] sticky top-0 z-20">
        <div class="w-12 h-12 rounded-lg bg-cover bg-center shrink-0" style="background-image: url('<?php echo htmlspecialchars($imgSrc); ?>');"></div>
        <div>
            <h1 class="font-serif font-bold text-base md:text-lg leading-tight text-white"><?php echo htmlspecialchars($apt['titulo']); ?></h1>
            <p class="text-xs text-neutral-400">$<?php echo number_format($apt['precio'], 0, ',', '.'); ?> <span data-key="per_night">/ noche</span></p>
        </div>
    </div>

    <?php if ($msgError = App\Core\Session::flash('reserva_error')): ?>
        <p role="alert" class="mx-6 mt-4 p-4 bg-red-500/15 text-red-300 border border-red-500/30 text-sm font-bold rounded-xl"><?= e($msgError) ?></p>
    <?php endif; ?>
    <?php if (($_GET['error'] ?? '') === 'fechas'): ?>
        <div class="mx-6 mt-4 p-4 bg-red-500/15 text-red-400 border border-red-500/30 text-sm font-bold rounded-xl flex items-center gap-2 animate-pulse">
            <span class="material-symbols-outlined">error</span>
            <p data-key="err_dates_taken">Las fechas seleccionadas no están disponibles. Por favor selecciona otras.</p>
        </div>
    <?php endif; ?>

    <form id="bookingForm" action="../reserva-apartamento/procesar_reserva.php" method="POST" enctype="multipart/form-data" class="flex-1 flex flex-col">
        <input type="hidden" name="id_apartamento" value="<?php echo $id_apartamento; ?>">
        <input type="hidden" name="embed" value="1">
        <?= csrf_field() ?>
        <input type="hidden" name="total_price" id="input_total_price" value="0">

        <!-- Progress Bar -->
        <div class="px-6 py-4">
            <div class="flex items-center justify-between max-w-xl mx-auto relative">
                <div class="absolute left-0 top-1/2 w-full h-0.5 bg-[#2d2920] -z-10"></div>
                
                <div class="flex flex-col items-center gap-1 bg-[#0b0b0b] px-2 z-10 step-indicator active" data-step="1">
                    <div class="w-8 h-8 rounded-full bg-gold-400 text-black flex items-center justify-center font-bold text-sm transition-colors duration-300">1</div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gold-400" data-key="st_dates">Fechas</span>
                </div>
                
                <div class="flex flex-col items-center gap-1 bg-[#0b0b0b] px-2 z-10 step-indicator" data-step="2">
                    <div class="w-8 h-8 rounded-full bg-[#1b1a17] border border-[#2d2920] text-neutral-400 flex items-center justify-center font-bold text-sm transition-colors duration-300">2</div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400" data-key="st_data">Datos</span>
                </div>
                
                <div class="flex flex-col items-center gap-1 bg-[#0b0b0b] px-2 z-10 step-indicator" data-step="3">
                    <div class="w-8 h-8 rounded-full bg-[#1b1a17] border border-[#2d2920] text-neutral-400 flex items-center justify-center font-bold text-sm transition-colors duration-300">3</div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400" data-key="st_payment">Pago</span>
                </div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-2">
            
            <!-- PASO 1: FECHAS Y HUESPEDES -->
            <div id="step-1" class="step-content animate-fade-in max-w-2xl mx-auto space-y-6">
                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920]">
                    <h3 class="font-serif font-bold text-xl text-white mb-4" data-key="h_dates">Selecciona tus fechas</h3>
                    
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="relative">
                            <label for="checkin" class="text-xs font-bold text-neutral-400 uppercase mb-1 block" data-key="lbl_arrival">Llegada</label>
                            <input id="checkin" name="checkin" type="text" data-ph="ph_select" placeholder="Seleccionar" class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm font-bold focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500" readonly required>
                        </div>
                        <div class="relative">
                            <label for="checkout" class="text-xs font-bold text-neutral-400 uppercase mb-1 block" data-key="lbl_departure">Salida</label>
                            <input id="checkout" name="checkout" type="text" data-ph="ph_select" placeholder="Seleccionar" class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm font-bold focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500" readonly required>
                        </div>
                    </div>

                    <div id="calendar-container" class="mb-4"></div>
                    
                    <div class="flex items-center justify-center gap-4 text-[10px] uppercase font-bold text-neutral-400 mb-2">
                        <div class="flex items-center gap-1">
                            <span class="w-3 h-3 rounded bg-[#131313] border border-[#2d2920]"></span> <span data-key="legend_available">Disponible</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="w-3 h-3 rounded bg-primary"></span> <span data-key="legend_selected">Seleccionado</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="w-3 h-3 rounded bg-red-500/15 border border-red-500/40"></span> <span data-key="legend_booked">Ocupado</span>
                        </div>
                    </div>

                    <p class="text-center text-xs text-neutral-400" data-key="min_stay">Estancia mínima: 1 noche</p>
                </div>

                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920]">
                    <h3 class="font-serif font-bold text-xl text-white mb-4" data-key="h_guests_count">Huéspedes</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-sm" data-key="g_adults">Adultos</p>
                                <p class="text-xs text-neutral-400" data-key="g_adults_age">Edad 13+</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="updateGuest('adults', -1)" aria-label="- adults" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">-</button>
                                <input type="number" name="adults" id="adults" value="1" readonly aria-label="adults" class="w-10 text-center bg-transparent border-none font-bold p-0 text-white focus:ring-0">
                                <button type="button" onclick="updateGuest('adults', 1)" aria-label="+ adults" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">+</button>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-sm" data-key="g_children">Niños</p>
                                <p class="text-xs text-neutral-400" data-key="g_children_age">Edad 2-12</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="updateGuest('children', -1)" aria-label="- children" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">-</button>
                                <input type="number" name="children" id="children" value="0" readonly aria-label="children" class="w-10 text-center bg-transparent border-none font-bold p-0 text-white focus:ring-0">
                                <button type="button" onclick="updateGuest('children', 1)" aria-label="+ children" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">+</button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-sm" data-key="g_infants">Bebés</p>
                                <p class="text-xs text-neutral-400" data-key="g_infants_age">Menos de 2 años</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="updateGuest('infants', -1)" aria-label="- infants" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">-</button>
                                <input type="number" name="infants" id="infants" value="0" readonly aria-label="infants" class="w-10 text-center bg-transparent border-none font-bold p-0 text-white focus:ring-0">
                                <button type="button" onclick="updateGuest('infants', 1)" aria-label="+ infants" class="w-9 h-9 rounded-full border border-gold-400/50 text-gold-300 font-bold flex items-center justify-center hover:bg-gold-400 hover:text-black transition-colors">+</button>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#2d2920] flex items-center justify-between">
                            <div>
                                <p class="font-bold text-sm" data-key="g_dog">¿Perro guía?</p>
                                <p class="text-xs text-neutral-400" data-key="g_dog_desc">Servicio de asistencia</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="guideDog" value="1" aria-label="Perro guía" class="sr-only peer">
                                <div class="w-11 h-6 bg-[#2d2920] rounded-full peer peer-focus-visible:ring-2 peer-focus-visible:ring-gold-400 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-neutral-200 after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gold-400 peer-checked:after:bg-black"></div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Price Summary Preview -->
                <div id="price-preview" class="hidden bg-gold-400/10 p-4 rounded-xl border border-gold-400/30">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm text-neutral-300">$<span id="prev-base">0</span> x <span id="prev-nights">0</span> <span data-key="summary_nights">noches</span></span>
                        <span class="font-bold">$<span id="prev-subtotal">0</span></span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm text-neutral-300" data-key="summary_cleaning">Limpieza</span>
                        <span class="font-bold">$<span id="prev-cleaning">0</span></span>
                    </div>
                    <div class="border-t border-gold-400/30 pt-2 mt-2 flex justify-between items-center text-lg font-black text-primary">
                        <span data-key="summary_total">Total</span>
                        <span>$<span id="prev-total">0</span></span>
                    </div>
                </div>
            </div>

            <!-- PASO 2: DATOS PERSONALES -->
            <div id="step-2" class="step-content hidden animate-fade-in max-w-2xl mx-auto space-y-6">
                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920] space-y-4">
                    <div>
                        <h3 class="font-serif font-bold text-xl text-white" data-key="h_your_data">Tus datos</h3>
                        <p class="text-xs text-neutral-400 mt-1" data-key="p_personal_desc">Usamos estos datos para tu registro de llegada, tal como lo exige la ley colombiana.</p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="x-nombre" class="text-xs font-bold text-neutral-400 uppercase mb-1 block" data-key="label_name">Nombre</label>
                            <input id="x-nombre" type="text" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
                        </div>
                        <div>
                            <label for="x-apellido" class="text-xs font-bold text-neutral-400 uppercase mb-1 block" data-key="label_lastname">Apellido</label>
                            <input id="x-apellido" type="text" name="apellido" value="<?php echo htmlspecialchars($apellido); ?>" required class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
                        </div>
                    </div>
                    
                    <div>
                        <label for="x-email" class="text-xs font-bold text-neutral-400 uppercase mb-1 block" data-key="label_email">Email</label>
                        <input id="x-email" type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required class="w-full bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
                    </div>
                    
                    <?= rf_telefono($rfc, $telefono) ?>
                    <?= rf_datos_personales($rfc) ?>
                </div>

                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920] space-y-4">
                    <div class="flex justify-between items-center">
                        <h3 class="font-serif font-bold text-xl text-white" data-key="h_companions">Acompañantes</h3>
                        <button type="button" onclick="addGuestField()" class="text-xs font-bold text-primary hover:underline flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">person_add</span> <span data-key="btn_add">Agregar</span>
                        </button>
                    </div>
                    <p class="text-xs text-neutral-400" data-key="p_companions_opt">Opcional. Escribe el nombre completo de tus acompañantes.</p>
                    
                    <div id="guests-list" class="space-y-2">
                        <!-- Campos dinámicos -->
                        <div class="flex gap-2">
                            <input type="text" name="huespedes[]" maxlength="80" aria-label="Nombre completo" data-ph="placeholder_guest" placeholder="Nombre completo" class="flex-1 bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- PASO 3: PAGO Y DOCUMENTOS -->
            <div id="step-3" class="step-content hidden animate-fade-in max-w-2xl mx-auto space-y-6">
                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920] space-y-4">
                    <h3 class="font-serif font-bold text-xl text-white" data-key="h_payment_method">Método de pago</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-4 border rounded-xl cursor-pointer hover:border-gold-400 border-[#2d2920] transition-all has-[:checked]:border-gold-400 has-[:checked]:bg-gold-400/10">
                            <input type="radio" name="metodo_pago" value="efectivo" required class="text-gold-400 bg-[#0b0b0b] border-neutral-500 focus:ring-gold-400 focus:ring-offset-[#131313] w-5 h-5">
                            <span class="font-bold text-sm" data-key="pay_cash_only">Efectivo</span>
                        </label>
                        <label class="flex items-center gap-3 p-4 border rounded-xl cursor-pointer hover:border-gold-400 border-[#2d2920] transition-all has-[:checked]:border-gold-400 has-[:checked]:bg-gold-400/10">
                            <input type="radio" name="metodo_pago" value="transferencia" class="text-gold-400 bg-[#0b0b0b] border-neutral-500 focus:ring-gold-400 focus:ring-offset-[#131313] w-5 h-5">
                            <span class="font-bold text-sm" data-key="pay_transfer">Transferencia</span>
                        </label>
                    </div>
                    <div class="bg-gold-400/10 border border-gold-400/30 p-3 rounded-lg flex gap-3 items-start">
                        <span class="material-symbols-outlined text-primary text-lg mt-0.5">info</span>
                        <p class="text-xs text-gold-100 leading-relaxed">
                            <strong data-key="notice_bold">IMPORTANTE:</strong> <span data-key="notice_text">Al enviar esta solicitud, nos comunicaremos contigo para coordinar el pago según tu elección.</span>
                        </p>
                    </div>
                    <?= rf_detalles_banco($rfc) ?>
                </div>

                <div class="bg-[#131313] rounded-2xl p-6 border border-[#2d2920] space-y-4">
                    <h3 class="font-serif font-bold text-xl text-white" data-key="h_docs">Documentos y garantía</h3>
                    
                    <div>
                        <label for="x-documento" class="text-xs font-bold text-neutral-400 uppercase mb-2 block" data-key="label_id_photo">Foto Cédula o Pasaporte</label>
                        <div class="relative border-2 border-dashed border-[#2d2920] rounded-xl p-6 text-center hover:border-gold-400 focus-within:border-gold-400 transition-colors bg-[#1b1a17]">
                            <input id="x-documento" type="file" name="documento_id[]" required multiple accept="image/jpeg,image/png,image/webp,application/pdf" onchange="updateFileList(this)" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <span class="material-symbols-outlined text-3xl text-gold-400 mb-2" aria-hidden="true">cloud_upload</span>
                            <p class="text-xs font-bold text-neutral-300" id="file-label" data-key="file_upload_text">Haz clic para subir archivos</p>
                            <div id="file-list" class="mt-2 text-[11px] text-gold-300 font-bold"></div>
                        </div>
                    </div>

                    <?= rf_cuenta_devolucion($rfc) ?>
                    <?= rf_bancos_datalist() ?>
                </div>
            </div>

        </div>

        <!-- Footer Actions -->
        <div class="px-6 py-4 border-t border-[#2d2920] bg-[#0b0b0b] sticky bottom-0 z-20">
            <div class="max-w-2xl mx-auto flex items-center justify-between gap-4">
                <div id="footer-price" class="hidden flex-col">
                    <span class="text-xs text-neutral-400" data-key="total_to_pay">Total a pagar</span>
                    <span class="font-black text-xl text-primary">$<span id="footer-total-display">0</span></span>
                </div>
                
                <div class="flex-1 flex justify-end gap-3">
                    <button type="button" id="btn-back" onclick="changeStep(-1)" class="hidden px-6 py-3 rounded-xl border border-[#2d2920] font-bold text-sm hover:border-gold-400 transition-colors">
                        <span data-key="btn_back">Atrás</span>
                    </button>
                    
                    <button type="button" id="btn-next" onclick="changeStep(1)" class="px-8 py-3 rounded-xl bg-gold-400 text-black font-extrabold text-sm shadow-lg shadow-black/40 hover:bg-gold-300 transition-all flex items-center gap-2">
                        <span data-key="btn_next_short">Siguiente</span>
                        <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_forward</span>
                    </button>

                    <button type="submit" id="btn-submit" class="hidden px-8 py-3 rounded-xl bg-gold-400 text-black font-extrabold text-sm shadow-lg shadow-black/40 hover:bg-gold-300 transition-all flex items-center gap-2">
                        <span data-key="btn_confirm">Confirmar reserva</span>
                        <span class="material-symbols-outlined text-base" aria-hidden="true">check</span>
                    </button>
                </div>
            </div>
            <p class="text-center text-[11px] text-neutral-400 mt-2" data-key="no_charge">No se te cobrará nada todavía</p>
        </div>
    </form>

    <script>
        // CONFIGURACIÓN Y ESTADO
        const basePrice = <?= (float) $apt['precio'] ?>;
        const cleaningFee = <?php echo $cleaningFee; ?>;
        const bookedRanges = <?php echo json_encode($rangos_ocupados, JSON_UNESCAPED_SLASHES); ?>;
        let currentStep = 1;
        let guests = { adults: 1, children: 0, infants: 0 };

        // FLATPICKR (se crea cuando terminan de cargar los scripts diferidos)
        let fp = null;
        document.addEventListener('DOMContentLoaded', () => {
        fp = flatpickr("#calendar-container", {
            locale: ReservaI18n.lang === "en" ? "default" : ReservaI18n.lang,
            inline: true,
            minDate: "<?php echo date('Y-m-d'); ?>",
            mode: "range",
            dateFormat: "Y-m-d",
            disable: bookedRanges,
            // Marca en rojo solo los días ocupados (los pasados quedan apagados)
            onDayCreate: function(_d, _s, inst, el) {
                const ymd = inst.formatDate(el.dateObj, "Y-m-d");
                if (bookedRanges.some(r => ymd >= r.from && ymd <= r.to)) el.classList.add("is-booked");
            },
            showMonths: 1,
            animate: true,
            onChange: function(selectedDates) {
                if (selectedDates.length === 2) {
                    document.getElementById('checkin').value = fp.formatDate(selectedDates[0], "Y-m-d");
                    document.getElementById('checkout').value = fp.formatDate(selectedDates[1], "Y-m-d");
                    calculatePrice(selectedDates[0], selectedDates[1]);
                } else {
                    document.getElementById('checkin').value = "";
                    document.getElementById('checkout').value = "";
                    hidePrice();
                }
            }
        });
        });

        // FUNCIONES LÓGICAS
        function calculatePrice(start, end) {
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays > 0) {
                const subtotal = basePrice * diffDays;
                const total = subtotal + cleaningFee;

                // Update Hidden Input
                document.getElementById('input_total_price').value = total;

                // Update Preview Step 1
                document.getElementById('prev-base').innerText = basePrice.toLocaleString('es-CO');
                document.getElementById('prev-nights').innerText = diffDays;
                document.getElementById('prev-subtotal').innerText = subtotal.toLocaleString('es-CO');
                document.getElementById('prev-cleaning').innerText = cleaningFee.toLocaleString('es-CO');
                document.getElementById('prev-total').innerText = total.toLocaleString('es-CO');
                document.getElementById('price-preview').classList.remove('hidden');

                // Update Footer
                document.getElementById('footer-total-display').innerText = total.toLocaleString('es-CO');
                document.getElementById('footer-price').classList.remove('hidden');
                document.getElementById('footer-price').classList.add('flex');
            }
        }

        function hidePrice() {
            document.getElementById('price-preview').classList.add('hidden');
            document.getElementById('footer-price').classList.add('hidden');
            document.getElementById('footer-price').classList.remove('flex');
        }

        function updateGuest(type, delta) {
            const input = document.getElementById(type);
            let val = parseInt(input.value) + delta;
            if (val < 0) val = 0;
            if (type === 'adults' && val < 1) val = 1;
            input.value = val;
            guests[type] = val;
        }

        function changeStep(delta) {
            const nextStep = currentStep + delta;
            
            // Validaciones
            if (delta > 0) {
                if (currentStep === 1) {
                    if (!document.getElementById('checkin').value || !document.getElementById('checkout').value) {
                        alert(ReservaI18n.t("alert_dates"));
                        return;
                    }
                }
                if (currentStep === 2) {
                    // Validar campos requeridos html5
                    const required = document.querySelectorAll('#step-2 [required]');
                    let valid = true;
                    required.forEach(el => {
                        if (!el.value) {
                            el.classList.add('border-red-500');
                            valid = false;
                        } else {
                            el.classList.remove('border-red-500');
                        }
                    });
                    if (!valid) {
                        alert(ReservaI18n.t("alert_required"));
                        return;
                    }
                }
            }

            // Cambiar vista
            document.getElementById(`step-${currentStep}`).classList.add('hidden');
            document.getElementById(`step-${nextStep}`).classList.remove('hidden');
            
            // Actualizar indicadores
            document.querySelectorAll('.step-indicator').forEach(el => {
                const step = parseInt(el.dataset.step);
                const circle = el.querySelector('div');
                const text = el.querySelector('span');
                
                const OFF = ['bg-[#1b1a17]', 'border', 'border-[#2d2920]', 'text-neutral-400'];
                const ON = ['bg-gold-400', 'text-black'];
                const DONE = ['bg-gold-400/20', 'text-gold-300', 'border', 'border-gold-400/50'];
                circle.classList.remove(...OFF, ...ON, ...DONE);
                text.classList.remove('text-gold-400', 'text-gold-300', 'text-neutral-400');
                if (step === nextStep) {
                    circle.classList.add(...ON);
                    text.classList.add('text-gold-400');
                } else if (step < nextStep) {
                    circle.classList.add(...DONE); // Completado
                    text.classList.add('text-gold-300');
                } else {
                    circle.classList.add(...OFF);
                    text.classList.add('text-neutral-400');
                }
            });

            currentStep = nextStep;

            // Botones Footer
            document.getElementById('btn-back').classList.toggle('hidden', currentStep === 1);
            
            if (currentStep === 3) {
                document.getElementById('btn-next').classList.add('hidden');
                document.getElementById('btn-submit').classList.remove('hidden');
            } else {
                document.getElementById('btn-next').classList.remove('hidden');
                document.getElementById('btn-submit').classList.add('hidden');
            }
        }

        function addGuestField() {
            const container = document.getElementById('guests-list');
            const div = document.createElement('div');
            div.className = 'flex gap-2 animate-fade-in';
            div.innerHTML = `
                <input type="text" name="huespedes[]" maxlength="80" data-ph="placeholder_guest" placeholder="${ReservaI18n.t('placeholder_guest')}" class="flex-1 bg-[#1b1a17] border border-[#2d2920] rounded-xl p-3 text-sm focus:ring-gold-400 focus:border-gold-400 text-white placeholder:text-neutral-500">
                <button type="button" onclick="this.parentElement.remove()" aria-label="Quitar" class="p-3 text-red-400 hover:bg-red-500/10 rounded-xl transition-colors">
                    <span class="material-symbols-outlined">delete</span>
                </button>
            `;
            container.appendChild(div);
        }

        // Detalles del banco solo con transferencia (y obligatorios en ese caso)
        function toggleBankInput() {
            const box = document.getElementById('bank-input-container');
            const transfer = document.querySelector('input[name="metodo_pago"][value="transferencia"]').checked;
            box.classList.toggle('hidden', !transfer);
            box.querySelectorAll('[data-req-transfer]').forEach(el => {
                el.required = transfer;
                if (!transfer) el.value = '';
            });
        }
        document.querySelectorAll('input[name="metodo_pago"]').forEach(r => r.addEventListener('change', toggleBankInput));

        // Cambiar el idioma del calendario cuando cambia el idioma del panel
        document.addEventListener('reserva:lang', (e) => {
            const l = e.detail.lang;
            if (fp) fp.set('locale', l === 'en' ? 'default' : l);
            const input = document.querySelector('input[name="documento_id[]"]');
            if (input && input.files.length) updateFileList(input);
        });
        function updateFileList(input) {
            const list = document.getElementById('file-list');
            const label = document.getElementById('file-label');
            if (input.files.length > 0) {
                label.innerText = input.files.length + " " + ReservaI18n.t("files_selected");
                list.textContent = '';
                Array.from(input.files).forEach(f => {
                    const d = document.createElement('div');
                    d.textContent = '• ' + f.name;
                    list.appendChild(d);
                });
            } else {
                label.innerText = ReservaI18n.t("file_upload_text");
                list.innerHTML = "";
            }
        }
    </script>
</body>
</html>
