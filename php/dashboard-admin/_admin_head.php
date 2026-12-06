<?php
// Cabecera compartida del panel de administrador: fuentes, CSS compilado, íconos y animaciones.
// La genera el script de rediseño a partir de dashboard.php. Para regenerar el CSS: cd build && npm run build:css:admin
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
?>
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/playfair-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        @font-face { font-family: "Playfair Display"; font-style: normal; font-weight: 400 900; font-display: optional; src: url(/assets/fonts/playfair-display-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../../css/admin-tailwind.min.css'); ?>
    </style>
    <style>
        html { color-scheme: dark; scrollbar-color: #8a6d24 #0b0b0b; }
        body { font-family: "Plus Jakarta Sans", system-ui, sans-serif; }
        ::selection { background: rgba(212, 175, 55, .35); color: #fff; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .material-symbols-outlined.fill-1 { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }
        .thin-scroll { scrollbar-width: thin; scrollbar-color: #3a3326 transparent; }

        /* ---------- Animaciones ---------- */
        .reveal { opacity: 0; transform: translateY(18px); }
        .reveal.in { animation: rise .7s cubic-bezier(.2, .8, .2, 1) forwards; animation-delay: var(--d, 0s); }
        @keyframes rise { to { opacity: 1; transform: none; } }

        /* Tarjetas de indicadores */
        .kpi { position: relative; overflow: hidden; transition: transform .35s cubic-bezier(.2, .8, .2, 1), border-color .35s, box-shadow .35s; }
        .kpi::after { content: ""; position: absolute; inset: 0; background: linear-gradient(115deg, transparent 30%, rgba(230, 199, 102, .12) 50%, transparent 70%); transform: translateX(-120%); transition: transform .9s ease; pointer-events: none; }
        .kpi:hover, .kpi:focus-visible { transform: translateY(-4px); border-color: rgba(212, 175, 55, .55); box-shadow: 0 18px 40px -18px rgba(212, 175, 55, .45); }
        .kpi:hover::after, .kpi:focus-visible::after { transform: translateX(120%); }
        .kpi .kpi-icon { transition: transform .45s cubic-bezier(.2, 1.5, .4, 1), background-color .3s, color .3s; }
        .kpi:hover .kpi-icon { transform: rotate(-8deg) scale(1.12); background-color: #d4af37; color: #0b0b0b; }
        .kpi .kpi-arrow { transition: transform .3s, opacity .3s; opacity: 0; transform: translateX(-6px); }
        .kpi:hover .kpi-arrow { opacity: 1; transform: none; }
        .kpi-bar { transform-origin: left; transform: scaleX(0); transition: transform 1.2s cubic-bezier(.2, .8, .2, 1) .4s; }
        .in .kpi-bar, .kpi-bar.in { transform: scaleX(var(--p, 0)); }

        /* Punto que late en lo pendiente */
        .ping { position: relative; }
        .ping::before { content: ""; position: absolute; inset: 0; border-radius: inherit; background: inherit; animation: ping 1.8s cubic-bezier(0, 0, .2, 1) infinite; }
        @keyframes ping { 75%, 100% { transform: scale(2.2); opacity: 0; } }

        /* Menú lateral */
        .nav-link { position: relative; transition: color .25s, background-color .25s; }
        .nav-link::before { content: ""; position: absolute; left: 0; top: 22%; bottom: 22%; width: 3px; border-radius: 0 3px 3px 0; background: #d4af37; transform: scaleY(0); transition: transform .3s cubic-bezier(.2, .8, .2, 1); }
        .nav-link:hover::before, .nav-link[aria-current="page"]::before { transform: scaleY(1); }
        .nav-link .material-symbols-outlined { transition: transform .3s cubic-bezier(.2, 1.5, .4, 1); }
        .nav-link:hover .material-symbols-outlined { transform: translateX(3px); }

        /* Filas y tarjetas de lista */
        .row-item { transition: background-color .25s, transform .3s; }
        .row-item:hover { background-color: #1b1a17; }
        .apt-card { transition: transform .35s cubic-bezier(.2, .8, .2, 1), border-color .3s, box-shadow .3s; }
        .apt-card:hover { transform: translateY(-3px); border-color: rgba(212, 175, 55, .45); box-shadow: 0 16px 36px -20px rgba(212, 175, 55, .45); }
        .apt-card img { transition: transform .6s cubic-bezier(.2, .8, .2, 1); }
        .apt-card:hover img { transform: scale(1.08); }

        /* Línea dorada bajo el título que se dibuja */
        .gold-line { transform-origin: left; animation: grow .9s .35s cubic-bezier(.2, .8, .2, 1) both; }
        @keyframes grow { from { transform: scaleX(0); } }

        /* Brillo que recorre el saludo */
        .shine { background: linear-gradient(90deg, #d4af37 0%, #f3e3a6 45%, #d4af37 60%) 0 0 / 220% 100%; -webkit-background-clip: text; background-clip: text; color: transparent; animation: shine 4s ease-in-out 1s infinite; }
        @keyframes shine { 0%, 100% { background-position: 100% 0; } 50% { background-position: 0 0; } }

        /* Ventanas emergentes */
        .modal { display: flex; visibility: hidden; opacity: 0; transition: opacity .3s, visibility 0s .3s; }
        .modal.open { visibility: visible; opacity: 1; transition: opacity .3s; }
        .modal .modal-card { transform: translateY(24px) scale(.96); transition: transform .45s cubic-bezier(.2, 1.3, .4, 1); }
        .modal.open .modal-card { transform: none; }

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

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
            .reveal { opacity: 1; transform: none; }
        }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=ac_unit,account_circle,add,apartment,arrow_forward,attach_file,badge,beach_access,bed,calendar_month,calendar_today,cancel,chat,check_circle,chevron_left,chevron_right,cleaning_services,close,coffee,coffee_maker,contact_support,currency,dashboard,delete,description,drag_indicator,edit,expand_more,filter_list,fitness_center,flight_land,group,groups,help,image,inbox,landscape,lightbulb,local_laundry_service,local_parking,local_police,location_on,lock,login,logout,loyalty,mail,menu,notifications,open_in_new,panorama,pending_actions,person,person_add,person_remove,pets,photo_camera,picture_as_pdf,play_circle,pool,refresh,restaurant,sailing,schedule,search,send,settings,shower,single_bed,soap,success,support_agent,task_alt,theater_comedy,tv,visibility,visibility_off,volume_off,warning,water,water_drop,wifi,work&amp;display=block" media="print" onload="this.media='all'">
    <script>
        (function () {
            var ok = function () { document.documentElement.classList.add("ms-ok"); };
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"', "dashboard").then(ok, ok);
                setTimeout(ok, 3000);
            } else { ok(); }
        })();
    </script>
    <style>
        /* ---------- Comunes a todas las páginas del admin ---------- */
        h1, h2 { font-family: "Playfair Display", Georgia, serif; }
        .font-display { font-family: "Plus Jakarta Sans", system-ui, sans-serif; }
        input, select, textarea { color-scheme: dark; }
        input:focus, select:focus, textarea:focus { outline: none; }
        tbody tr { transition: background-color .2s; }
        :where(input[type=file])::file-selector-button { background: #1b1a17; color: #e6c766; border: 1px solid #2d2920; border-radius: 9999px; padding: .4rem 1rem; margin-right: .75rem; font-weight: 600; cursor: pointer; transition: background-color .2s; }
        :where(input[type=file])::file-selector-button:hover { background: #2d2920; }
        /* Entrada escalonada del contenido */
        .admin-in { animation: rise .6s cubic-bezier(.2, .8, .2, 1) both; animation-delay: var(--d, 0s); }
        /* Ventanas emergentes: aparecen con fundido y un pequeño salto */
        [id*="modal" i]:not(.hidden):not(.modal) > :not(.fixed), [id*="modal" i]:target > :not(.fixed) { animation: modal-in .4s cubic-bezier(.2, 1.2, .4, 1) both; }
        [id*="modal" i]:not(.hidden):not(.modal), [id*="modal" i]:target { animation: fade-in .25s ease both; }
        @keyframes modal-in { from { opacity: 0; transform: translateY(18px) scale(.97); } }
        @keyframes fade-in { from { opacity: 0; } }
        /* SweetAlert2 en negro y dorado */
        .swal2-popup { background: #131313 !important; color: #d4d4d4 !important; border: 1px solid #2d2920; border-radius: 1.25rem !important; }
        .swal2-title { font-family: "Playfair Display", Georgia, serif; color: #fff !important; }
        .swal2-html-container { color: #c9c2b2 !important; }
        .swal2-styled.swal2-confirm { background: #d4af37 !important; color: #0b0b0b !important; font-weight: 700; border-radius: .6rem !important; }
        .swal2-styled.swal2-cancel { background: #1b1a17 !important; color: #e6c766 !important; border: 1px solid #2d2920 !important; border-radius: .6rem !important; }
        .swal2-styled.swal2-deny { border-radius: .6rem !important; }
        .swal2-icon.swal2-success { border-color: #d4af37 !important; color: #d4af37 !important; }
        .swal2-icon.swal2-success [class^=swal2-success-line] { background-color: #d4af37 !important; }
        .swal2-icon.swal2-success .swal2-success-ring { border-color: rgba(212, 175, 55, .3) !important; }
        .swal2-icon.swal2-info, .swal2-icon.swal2-question { border-color: #d4af37 !important; color: #d4af37 !important; }
        .swal2-timer-progress-bar { background: #d4af37 !important; }
        .swal2-input, .swal2-textarea, .swal2-select { background: #1b1a17 !important; color: #fff !important; border-color: #2d2920 !important; }
        @media (prefers-reduced-motion: reduce) { .admin-in, [id*="modal" i] > * { animation: none !important; } }
    </style>
    <script>
        // Entrada escalonada de los bloques principales
        document.addEventListener('DOMContentLoaded', function () {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            var main = document.querySelector('main');
            if (!main || main.querySelector('.reveal')) return;
            var hijos = Array.prototype.filter.call(main.children, function (el) { return el.tagName !== 'SCRIPT' && el.tagName !== 'HEADER'; });
            if (hijos.length === 1 && hijos[0].children.length > 1) hijos = Array.prototype.slice.call(hijos[0].children);
            hijos.slice(0, 8).forEach(function (el, i) { el.style.setProperty('--d', (i * 0.07) + 's'); el.classList.add('admin-in'); });
        });
    </script>
