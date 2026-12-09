<?php
require_once __DIR__ . '/../../app/bootstrap.php';
include '../../auth/conexion_be.php';

$isEmbed = isset($_GET['embed']) && $_GET['embed'] === '1';
$id_reserva = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Solo se muestra una reserva creada en esta misma sesión o que pertenece al usuario conectado
// (antes cualquiera podía ver los datos de otra reserva cambiando el número de la URL).
$reserva = null;
if ($id_reserva > 0) {
    $st = pdo()->prepare('SELECT r.*, a.titulo FROM reservas r JOIN apartamentos a ON r.apartamento_id = a.id WHERE r.id = ? LIMIT 1');
    $st->execute([$id_reserva]);
    $fila = $st->fetch() ?: null;
    $propia = in_array($id_reserva, $_SESSION['reservas_creadas'] ?? [], true)
        || ($fila && App\Core\Auth::id() !== null && (int) $fila['usuario_id'] === App\Core\Auth::id())
        || App\Core\Auth::isAdmin();
    $reserva = $propia ? $fila : null;
}

?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <title>Reserva Exitosa - Santamartabeachfront</title>
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../../css/reserva-tailwind.min.css'); ?>
    </style>
    <style>
        html { color-scheme: dark; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .lang-btn { cursor: pointer; transition: all .2s; filter: grayscale(100%); opacity: .5; border: 0; padding: 0; background: none; }
        .lang-btn.active { filter: grayscale(0%); opacity: 1; transform: scale(1.1); }
        .lang-btn:focus-visible { outline: 2px solid #d4af37; outline-offset: 3px; }
        /* Check dibujado en CSS: no hace falta descargar la fuente de íconos */
        .ok-mark { width: 1.4rem; height: .75rem; border-left: 3px solid #0b0b0b; border-bottom: 3px solid #0b0b0b; transform: translateY(-.2rem) rotate(-45deg); }
    </style>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased flex flex-col items-center justify-center min-h-screen p-4">

    <div class="flex items-center gap-4 mb-6 bg-[#131313] p-2 px-4 rounded-full border border-[#2d2920]">
        <div class="flex items-center gap-2">
            <button type="button" onclick="setLanguage('es')" id="btn-es" class="lang-btn active" title="Español"><img src="/assets/img/flags/co-40.png" alt="Español" width="24" height="16" class="w-6 h-4 object-cover rounded-sm"></button>
            <button type="button" onclick="setLanguage('en')" id="btn-en" class="lang-btn" title="English"><img src="/assets/img/flags/us-40.png" alt="English" width="24" height="16" class="w-6 h-4 object-cover rounded-sm"></button>
        </div>
        <div class="h-4 w-px bg-[#2d2920]"></div>
        <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-neutral-400" data-key="status_title">Estado de Solicitud</span>
    </div>

    <main class="bg-[#131313] p-8 md:p-12 rounded-3xl shadow-2xl shadow-black/50 text-center max-w-lg w-full border border-[#2d2920]">
        <div class="w-20 h-20 bg-gold-400 rounded-full flex items-center justify-center mx-auto mb-6 ring-8 ring-gold-400/15" aria-hidden="true">
            <span class="ok-mark"></span>
        </div>

        <h1 class="font-serif text-3xl md:text-4xl font-bold text-white mb-3" data-key="success_h1">¡Solicitud Enviada!</h1>
        <span class="block w-12 h-0.5 bg-gold-400 mx-auto mb-6" aria-hidden="true"></span>
        <p class="text-neutral-300 text-lg mb-8">
            <span data-key="success_greeting">Hola</span> <span class="font-bold text-gold-400"><?php echo $reserva ? htmlspecialchars($reserva['nombre_cliente']) : 'viajero'; ?></span>,
            <span data-key="success_msg">tu solicitud para</span> <strong class="text-white"><?php echo $reserva ? htmlspecialchars($reserva['titulo']) : 'el apartamento'; ?></strong> <span data-key="success_received">ha sido recibida.</span>
        </p>

        <div class="bg-[#1b1a17] border border-[#2d2920] p-6 rounded-2xl mb-8 text-left space-y-3">
            <div class="flex justify-between border-b border-[#2d2920] pb-2">
                <span class="text-sm text-neutral-400" data-key="label_id">ID de Solicitud</span>
                <span class="font-mono font-bold text-gold-400">#<?php echo str_pad((string) $id_reserva, 6, '0', STR_PAD_LEFT); ?></span>
            </div>
            <?php if ($reserva): ?>
                <div class="flex justify-between text-sm">
                    <span class="text-neutral-400 font-bold" data-key="label_arrival">Llegada:</span>
                    <span class="font-semibold"><?php echo date('d M, Y', strtotime($reserva['fecha_checkin'])); ?></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-neutral-400 font-bold" data-key="label_departure">Salida:</span>
                    <span class="font-semibold"><?php echo date('d M, Y', strtotime($reserva['fecha_checkout'])); ?></span>
                </div>
                <div class="flex justify-between items-baseline text-sm pt-3 border-t border-[#2d2920]">
                    <span class="font-bold" data-key="label_total">Total estimado:</span>
                    <span class="font-extrabold text-xl text-gold-400">$<?php echo number_format((float) $reserva['precio_total'], 0, ',', '.'); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <p class="text-sm text-neutral-400 mb-8 italic">
            En tu correo electrónico llegará la confirmación de tu reserva. ¿Tienes alguna duda o necesitas más información? <a href="mailto:17clouds@gmail.com" class="text-gold-300 hover:text-gold-200 not-italic">17clouds@gmail.com</a> | <a href="tel:+573183813381" class="text-gold-300 hover:text-gold-200 not-italic">+57 318 3813381</a>.
        </p>

        <?php if ($isEmbed): ?>
            <button type="button" onclick="notifyParentAndClose()" class="block w-full py-4 bg-gold-400 hover:bg-gold-300 text-black rounded-xl font-extrabold text-lg tracking-wide transition-colors shadow-lg shadow-black/40" data-key="btn_panel">
                Volver al Panel
            </button>
        <?php else: ?>
            <a href="/" class="block w-full py-4 bg-gold-400 hover:bg-gold-300 text-black rounded-xl font-extrabold text-lg tracking-wide transition-colors shadow-lg shadow-black/40" data-key="btn_home">
                Finalizar y Volver
            </a>
        <?php endif; ?>
    </main>

    <script>
        const translations = {
            es: {
                status_title: "Estado de Solicitud",
                success_h1: "¡Solicitud Enviada!",
                success_greeting: "Hola",
                success_msg: "tu solicitud para",
                success_received: "ha sido recibida.",
                label_id: "ID de Solicitud",
                label_arrival: "Llegada:",
                label_departure: "Salida:",
                label_total: "Total estimado:",
                footer_note: "El administrador revisará la disponibilidad y te contactará al correo proporcionado.",
                btn_panel: "Volver al Panel",
                btn_home: "Finalizar y Volver"
            },
            en: {
                status_title: "Request Status",
                success_h1: "Request Sent!",
                success_greeting: "Hi",
                success_msg: "your request for",
                success_received: "has been received.",
                label_id: "Request ID",
                label_arrival: "Arrival:",
                label_departure: "Departure:",
                label_total: "Estimated Total:",
                footer_note: "The admin will review availability and contact you via the email provided.",
                btn_panel: "Back to Panel",
                btn_home: "Finish and Return"
            }
        };

        function setLanguage(lang) {
            if (!translations[lang]) lang = 'es';
            document.getElementById('btn-es').classList.toggle('active', lang === 'es');
            document.getElementById('btn-en').classList.toggle('active', lang === 'en');
            document.documentElement.lang = lang;

            document.querySelectorAll('[data-key]').forEach(el => {
                const key = el.getAttribute('data-key');
                if (translations[lang][key]) el.innerText = translations[lang][key];
            });
            localStorage.setItem('preferredLang', lang);
        }

        function notifyParentAndClose() {
            if (window.parent) {
                window.parent.postMessage({
                    type: 'reservation_completed',
                    id: '<?= (int) $id_reserva ?>'
                }, window.location.origin);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const savedLang = localStorage.getItem('preferredLang') || 'es';
            setLanguage(savedLang);
            <?php if ($isEmbed): ?>
                setTimeout(notifyParentAndClose, 5000);
            <?php endif; ?>
        });
    </script>
</body>

</html>
