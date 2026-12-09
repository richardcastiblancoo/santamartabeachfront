<?php
require_once __DIR__ . '/../../app/bootstrap.php';
include '../../auth/conexion_be.php';
require_once __DIR__ . '/campos_reserva.php';

// Clases de los campos compartidos (estilo negro y dorado de esta página)
$rfc = [
    'label' => 'text-[11px] font-bold uppercase tracking-wider text-neutral-400',
    'input' => 'w-full rounded-2xl border-[#2d2920] bg-[#1b1a17] text-neutral-100 placeholder:text-neutral-500 focus:border-gold-400 focus:ring-gold-400 p-4',
    'box'   => '',
];

$isEmbed = isset($_GET['embed']) && $_GET['embed'] === '1';

// Obtener datos de la reserva desde la URL
$id_apartamento = isset($_GET['id']) ? intval($_GET['id']) : 0;
$checkin = isset($_GET['checkin']) ? (string) $_GET['checkin'] : '';
$checkout = isset($_GET['checkout']) ? (string) $_GET['checkout'] : '';
$adults = isset($_GET['adults']) ? intval($_GET['adults']) : 1;
$children = isset($_GET['children']) ? intval($_GET['children']) : 0;
$infants = isset($_GET['infants']) ? intval($_GET['infants']) : 0;
$guideDog = isset($_GET['guideDog']) && $_GET['guideDog'] === 'true';

// Validar datos mínimos: fechas reales, check-in desde hoy y check-out posterior
$fechas = App\Models\Reserva::parseFechas($checkin, $checkout);
if ($id_apartamento <= 0 || $fechas === null) {
    // Fechas vencidas o inválidas: volver al apartamento para elegir otras
    App\Core\Http::redirect($id_apartamento > 0 ? 'apartamento.php?id=' . $id_apartamento : '/');
}
$adults = max(1, min(30, $adults));
$children = max(0, min(30, $children));
$infants = max(0, min(10, $infants));

// Consultar detalles del apartamento
$sql = "SELECT a.*,
        COALESCE(AVG(r.calificacion), 0) as promedio_calificacion,
        COUNT(r.id) as total_resenas
        FROM apartamentos a
        LEFT JOIN resenas r ON a.id = r.apartamento_id
        WHERE a.id = ?
        GROUP BY a.id";
$stApto = pdo()->prepare($sql);
$stApto->execute([$id_apartamento]);
$apartamento = $stApto->fetch() ?: null;

if (!$apartamento) {
    App\Core\Http::abort(404, 'Apartamento no encontrado.');
}

// LÓGICA DE PRECIOS
// (el servidor vuelve a calcular el total al procesar la reserva; este es solo el resumen)
$noches = $fechas[2];
$basePrice = (float) $apartamento['precio'];
$subtotal = $basePrice * $noches;
$cleaningFee = App\Models\Reserva::TARIFA_LIMPIEZA;
$total = App\Models\Reserva::calcularTotal($basePrice, $noches);

// Foto del resumen: versión WebP liviana si existe (la original pesa varios MB)
$imgFile = basename((string) $apartamento['imagen_principal']);
$imgBase = pathinfo($imgFile, PATHINFO_FILENAME);
$imgSrc = '/assets/img/apartamentos/' . rawurlencode($imgFile);
foreach (["$imgBase-640.webp", "$imgBase.webp"] as $opt) {
    if (is_file(__DIR__ . '/../../assets/img/apartamentos/opt/' . $opt)) {
        $imgSrc = '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        break;
    }
}

$titulo = htmlspecialchars($apartamento['titulo']);
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reserva Segura - <?= $titulo ?></title>
    <meta name="description" content="Completa tu reserva de <?= $titulo ?> en Santa Marta: datos de contacto, acompañantes y método de pago, en tres pasos.">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../../css/reserva-tailwind.min.css'); ?>
    </style>
    <?= rf_estilos() ?>
    <style>
        html { color-scheme: dark; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }

        .step-item { transition: color .3s, border-color .3s; }
        .step-active { color: #d4af37; border-color: #d4af37; }
        .step-inactive { color: #8f8778; border-color: #2d2920; }
        .step-active .step-num { background: #d4af37; color: #0b0b0b; }

        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn .3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) { .tab-content.active { animation: none; } }

        /* Campos compartidos en negro y dorado */
        .rf-bank { border-color: rgba(212, 175, 55, .35); background: rgba(212, 175, 55, .06); }
        .rf-title { color: #e6c766; }
        .rf-flags ul, .dark .rf-flags ul { background: #131313; border-color: #2d2920; box-shadow: 0 16px 40px rgba(0, 0, 0, .55); }
        .rf-flags li a:hover, .rf-flags li a[aria-current="true"] { background: rgba(212, 175, 55, .14); }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(.75) sepia(1) saturate(4) hue-rotate(5deg); cursor: pointer; }
        html { scrollbar-color: #d4af37 #0b0b0b; }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=arrow_back,cloud_upload,delete,expand_more,info,person_add&amp;display=block" media="print" onload="this.media='all'">
    <script>
        (function () {
            var ok = function () { document.documentElement.classList.add("ms-ok"); };
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"', "info").then(ok, ok);
                setTimeout(ok, 3000);
            } else { ok(); }
        })();
    </script>
    <script src="/js/reserva-i18n.js" defer></script>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased">

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between gap-4 mb-8">
            <button type="button" onclick="window.history.back()" class="flex items-center gap-2 text-sm font-bold text-gold-400 hover:text-gold-300 transition-colors">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span> <span data-key="btn_back_nav">Regresar</span>
            </button>
            <div class="flex items-center gap-4 min-w-0">
                <?= rf_selector_idioma('bg-[#131313] py-1.5 pl-1.5 pr-3 rounded-full border border-[#2d2920] hover:border-gold-400 transition-colors') ?>
                <span class="hidden sm:block text-xs font-bold uppercase tracking-[0.2em] text-neutral-400 truncate"><?= $titulo ?></span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-8 bg-[#131313] p-5 rounded-3xl border border-[#2d2920]">
                    <div class="step-item step-active flex items-center gap-3" id="step1-label">
                        <span class="step-num size-9 rounded-full border-2 border-current flex items-center justify-center font-bold text-sm">1</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider hidden md:block" data-key="step_1">Contacto</span>
                    </div>
                    <div class="h-px flex-1 bg-[#2d2920] mx-4"></div>
                    <div class="step-item step-inactive flex items-center gap-3" id="step2-label">
                        <span class="step-num size-9 rounded-full border-2 border-current flex items-center justify-center font-bold text-sm">2</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider hidden md:block" data-key="step_2">Acompañantes</span>
                    </div>
                    <div class="h-px flex-1 bg-[#2d2920] mx-4"></div>
                    <div class="step-item step-inactive flex items-center gap-3" id="step3-label">
                        <span class="step-num size-9 rounded-full border-2 border-current flex items-center justify-center font-bold text-sm">3</span>
                        <span class="text-[11px] font-bold uppercase tracking-wider hidden md:block" data-key="step_3">Garantía</span>
                    </div>
                </div>

                <?php $erroresReserva = ['fechas' => 'Esas fechas ya no están disponibles o no son válidas. Elige otras fechas.', 'datos' => 'Revisa tu nombre, apellido y correo electrónico.', 'documentos' => 'Revisa los documentos: solo se aceptan fotos (JPG, PNG, WEBP) o PDF de hasta 8 MB, máximo 10 archivos.', 'apartamento' => 'El apartamento no existe.'];
                $msgReserva = App\Core\Session::flash('reserva_error') ?? ($erroresReserva[$_GET['error'] ?? ''] ?? null);
                if ($msgReserva): ?><p role="alert" class="mb-4 rounded-2xl border border-red-500/40 bg-red-950/40 px-4 py-3 text-sm text-red-200"><?= e($msgReserva) ?></p><?php endif; ?>
                <form action="procesar_reserva.php" method="POST" enctype="multipart/form-data" id="reservaForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_apartamento" value="<?= $id_apartamento ?>">
                    <input type="hidden" name="checkin" value="<?= $e($checkin) ?>">
                    <input type="hidden" name="checkout" value="<?= $e($checkout) ?>">
                    <input type="hidden" name="adults" value="<?= $adults ?>">
                    <input type="hidden" name="children" value="<?= $children ?>">
                    <input type="hidden" name="infants" value="<?= $infants ?>">
                    <input type="hidden" name="guideDog" value="<?= $guideDog ? '1' : '0' ?>">

                    <div class="tab-content active" id="step1">
                        <div class="bg-[#131313] p-6 sm:p-8 rounded-[2rem] border border-[#2d2920] shadow-2xl shadow-black/40 space-y-6">
                            <div>
                                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-white" data-key="h2_personal">Información personal</h1>
                                <span class="block w-12 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                                <p class="text-sm text-neutral-400 mt-3" data-key="p_personal_desc">Usamos estos datos para tu registro de llegada, tal como lo exige la ley colombiana.</p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="space-y-2">
                                    <label for="f-nombre" class="<?= $rfc['label'] ?>" data-key="label_name">Nombre</label>
                                    <input id="f-nombre" type="text" name="nombre" required autocomplete="given-name" class="<?= $rfc['input'] ?>">
                                </div>
                                <div class="space-y-2">
                                    <label for="f-apellido" class="<?= $rfc['label'] ?>" data-key="label_lastname">Apellido</label>
                                    <input id="f-apellido" type="text" name="apellido" required autocomplete="family-name" class="<?= $rfc['input'] ?>">
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label for="f-email" class="<?= $rfc['label'] ?>" data-key="label_email">Correo Electrónico</label>
                                <input id="f-email" type="email" name="email" required autocomplete="email" class="<?= $rfc['input'] ?>">
                            </div>
                            <?= rf_telefono($rfc) ?>
                            <?= rf_datos_personales($rfc) ?>
                            <button type="button" onclick="nextStep(2)" class="w-full py-5 bg-gold-400 hover:bg-gold-300 text-black rounded-2xl font-extrabold tracking-wide shadow-lg shadow-black/40 transition-colors" data-key="btn_next">Siguiente Paso</button>
                        </div>
                    </div>

                    <div class="tab-content" id="step2">
                        <div class="bg-[#131313] p-6 sm:p-8 rounded-[2rem] border border-[#2d2920] shadow-2xl shadow-black/40 space-y-6">
                            <div>
                                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white" data-key="h2_guests">Lista de Acompañantes (en tu grupo)</h2>
                                <span class="block w-12 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                                <p class="text-neutral-400 text-sm mt-3" data-key="p_guests_desc">Escribe el nombre completo de cada persona.</p>
                            </div>
                            <div id="huespedes-container" class="space-y-4">
                                <div class="flex gap-3">
                                    <input type="text" name="huespedes[]" aria-label="Nombre completo" class="flex-1 min-w-0 <?= $rfc['input'] ?>" maxlength="80" data-ph="placeholder_guest" placeholder="Nombre completo">
                                    <button type="button" onclick="addHuesped()" class="size-14 flex-none rounded-2xl bg-gold-400 hover:bg-gold-300 text-black flex items-center justify-center shadow-lg transition-colors"><span class="material-symbols-outlined" aria-hidden="true">person_add</span><span class="sr-only" data-key="btn_add">Agregar</span></button>
                                </div>
                            </div>
                            <div class="flex gap-4 pt-6">
                                <button type="button" onclick="nextStep(1)" class="flex-1 py-5 border border-[#2d2920] hover:border-gold-400 text-neutral-200 rounded-2xl font-bold transition-colors" data-key="btn_back">Atrás</button>
                                <button type="button" onclick="nextStep(3)" class="flex-[2] py-5 bg-gold-400 hover:bg-gold-300 text-black rounded-2xl font-extrabold tracking-wide shadow-lg shadow-black/40 transition-colors" data-key="btn_continue">Continuar</button>
                            </div>
                        </div>
                    </div>

                    <div class="tab-content" id="step3">
                        <div class="bg-[#131313] p-6 sm:p-8 rounded-[2rem] border border-[#2d2920] shadow-2xl shadow-black/40 space-y-8">
                            <div>
                                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white" data-key="h2_security">Garantía y Pago</h2>
                                <span class="block w-12 h-0.5 bg-gold-400 mt-3" aria-hidden="true"></span>
                            </div>

                            <fieldset class="space-y-4">
                                <legend class="<?= $rfc['label'] ?> mb-4" data-key="label_payment_method">¿Cómo prefieres pagar tu reserva?</legend>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-4 border rounded-2xl cursor-pointer border-[#2d2920] bg-[#1b1a17] hover:border-gold-400 has-[:checked]:border-gold-400 has-[:checked]:bg-gold-400/10 transition-colors">
                                        <input type="radio" name="metodo_pago" value="efectivo" required class="text-gold-400 bg-[#0b0b0b] border-neutral-500 focus:ring-gold-400 focus:ring-offset-[#131313]">
                                        <span class="text-sm font-bold" data-key="pay_cash_only">Efectivo</span>
                                    </label>
                                    <label class="flex items-center gap-3 p-4 border rounded-2xl cursor-pointer border-[#2d2920] bg-[#1b1a17] hover:border-gold-400 has-[:checked]:border-gold-400 has-[:checked]:bg-gold-400/10 transition-colors">
                                        <input type="radio" name="metodo_pago" value="transferencia" class="text-gold-400 bg-[#0b0b0b] border-neutral-500 focus:ring-gold-400 focus:ring-offset-[#131313]">
                                        <span class="text-sm font-bold" data-key="pay_transfer">Transferencia</span>
                                    </label>
                                </div>
                                <?= rf_detalles_banco($rfc) ?>
                            </fieldset>

                            <div class="space-y-6">
                                <div class="bg-gold-400/10 p-5 rounded-2xl border border-gold-400/30 flex gap-4">
                                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">info</span>
                                    <p class="text-xs leading-relaxed text-gold-100">
                                        <strong class="text-gold-300" data-key="notice_bold">IMPORTANTE:</strong> <span data-key="notice_text">Al enviar esta solicitud, nos comunicaremos contigo para enviarte los datos según tu método de pago elegido.</span>
                                    </p>
                                </div>

                                <div class="space-y-3">
                                    <label for="f-documento" class="<?= $rfc['label'] ?>" data-key="label_id_photo">Foto Cédula o Pasaporte (puedes subir varios archivos o PDF)</label>
                                    <div class="relative border-2 border-dashed border-[#2d2920] bg-[#1b1a17] rounded-2xl p-8 text-center hover:border-gold-400 focus-within:border-gold-400 transition-colors">
                                        <input id="f-documento" type="file" name="documento_id[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf" onchange="updateFileList(this)" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                        <span class="material-symbols-outlined text-4xl text-gold-400 mb-2" aria-hidden="true">cloud_upload</span>
                                        <p class="text-xs text-neutral-400 font-bold" id="file-label" data-key="file_upload_text">Sube tus documentos aquí</p>
                                        <div id="file-list" class="mt-2 text-[11px] text-gold-300 font-bold"></div>
                                    </div>
                                </div>

                                <?= rf_cuenta_devolucion($rfc) ?>
                                <?= rf_bancos_datalist() ?>
                            </div>

                            <div class="flex gap-4">
                                <button type="button" onclick="nextStep(2)" class="flex-1 py-5 border border-[#2d2920] hover:border-gold-400 text-neutral-200 rounded-2xl font-bold transition-colors" data-key="btn_back_2">Atrás</button>
                                <button type="submit" class="flex-[2] py-5 bg-gold-400 hover:bg-gold-300 text-black rounded-2xl font-extrabold tracking-wide shadow-lg shadow-black/40 transition-colors" data-key="btn_submit">Enviar Mi Reserva</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <aside class="lg:col-span-1">
                <div class="sticky top-10 space-y-6">
                    <div class="bg-[#131313] p-6 rounded-[2rem] border border-[#2d2920] shadow-2xl shadow-black/40">
                        <img src="<?= $e($imgSrc) ?>" alt="<?= $titulo ?>" width="640" height="427" decoding="async" class="w-full h-44 object-cover rounded-2xl mb-6 bg-[#1b1a17]">
                        <div class="space-y-4">
                            <p class="font-serif font-bold text-xl leading-tight text-white"><?= $titulo ?></p>
                            <div class="py-4 border-y border-[#2d2920] space-y-3">
                                <div class="flex justify-between text-xs font-bold">
                                    <span class="text-neutral-400" data-key="summary_arrival">Llegada</span>
                                    <span><?= date('d M, Y', strtotime($checkin)) ?></span>
                                </div>
                                <div class="flex justify-between text-xs font-bold">
                                    <span class="text-neutral-400" data-key="summary_departure">Salida</span>
                                    <span><?= date('d M, Y', strtotime($checkout)) ?></span>
                                </div>
                            </div>
                            <div class="space-y-3">
                                <div class="flex justify-between text-sm">
                                    <span class="text-neutral-400">$<?= number_format($basePrice, 0, ',', '.') ?> x <?= $noches ?> <span data-key="summary_nights">noches</span></span>
                                    <span class="font-bold">$<?= number_format($subtotal, 0, ',', '.') ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-neutral-400" data-key="summary_cleaning">Tarifa de limpieza</span>
                                    <span class="font-bold">$<?= number_format($cleaningFee, 0, ',', '.') ?></span>
                                </div>
                                <div class="flex justify-between pt-4 font-extrabold text-2xl text-gold-400 border-t border-[#2d2920]">
                                    <span data-key="summary_total">Total</span>
                                    <span>$<?= number_format($total, 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <script>
        const T = (k) => window.ReservaI18n ? ReservaI18n.t(k) : k;
        const INPUT_CLS = <?= json_encode('flex-1 min-w-0 ' . $rfc['input']) ?>;

        // Valida los campos obligatorios visibles de un paso antes de avanzar
        function validStep(n) {
            const fields = document.querySelectorAll('#step' + n + ' input, #step' + n + ' select, #step' + n + ' textarea');
            for (const el of fields) {
                if (el.offsetParent !== null && !el.checkValidity()) {
                    el.reportValidity();
                    el.focus();
                    return false;
                }
            }
            return true;
        }

        function nextStep(step) {
            const current = Number(document.querySelector('.tab-content.active').id.replace('step', ''));
            if (step > current && !validStep(current)) return;
            window.scrollTo({ top: 0, behavior: 'smooth' });
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.getElementById('step' + step).classList.add('active');
            for (let i = 1; i <= 3; i++) {
                const label = document.getElementById('step' + i + '-label');
                label.classList.toggle('step-active', i <= step);
                label.classList.toggle('step-inactive', i > step);
            }
        }

        function addHuesped() {
            const container = document.getElementById('huespedes-container');
            const newRow = document.createElement('div');
            newRow.className = 'flex gap-3';
            newRow.innerHTML = `
                <input type="text" name="huespedes[]" maxlength="80" aria-label="${T('placeholder_guest')}" class="${INPUT_CLS}" data-ph="placeholder_guest" placeholder="${T('placeholder_guest')}">
                <button type="button" onclick="this.parentElement.remove()" class="size-14 flex-none rounded-2xl border border-red-500/40 bg-red-500/10 text-red-400 hover:bg-red-500/20 flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span><span class="sr-only">Quitar</span>
                </button>`;
            container.appendChild(newRow);
            newRow.querySelector('input').focus();
        }

        // Muestra los detalles del banco solo con transferencia (y los vuelve obligatorios)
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

        function updateFileList(input) {
            const list = document.getElementById('file-list');
            const label = document.getElementById('file-label');
            list.textContent = '';
            if (input.files.length > 0) {
                label.textContent = input.files.length + ' ' + T('files_selected');
                Array.from(input.files).forEach(f => {
                    const d = document.createElement('div');
                    d.textContent = '• ' + f.name;
                    list.appendChild(d);
                });
            } else {
                label.textContent = T('file_upload_text');
            }
        }

        // Al cambiar de idioma, refrescar el texto de archivos seleccionados
        document.addEventListener('reserva:lang', () => {
            const input = document.querySelector('input[name="documento_id[]"]');
            if (input) updateFileList(input);
        });
    </script>
</body>

</html>
