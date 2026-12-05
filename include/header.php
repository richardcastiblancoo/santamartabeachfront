<style>
    :root {
        scroll-behavior: auto;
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
        background: #0a0a0a;
    }

    ::-webkit-scrollbar-thumb {
        background: #d4af37;
        border-radius: 0px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #e6c766;
    }

    /* --- COMPORTAMIENTO HEADER --- */
    #main-header {
        transition: background-color 0.4s ease;
        height: 100px;
        display: flex;
        align-items: center;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        width: 100%;
        left: 0;
        z-index: 50;
    }

    @media (min-width: 769px) {
        #main-header {
            position: absolute;
            top: 0;
            background: transparent !important;
        }
    }

    @media (max-width: 768px) {
        #main-header {
            position: fixed;
            height: 80px;
            top: 0;
            background: rgba(12, 12, 12, 0.98) !important;
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        main {
            padding-top: 80px;
        }

        .logo-container img {
            transform: translateY(0) !important;
            height: 70px !important;
        }

        .brand-text {
            margin-top: 0 !important;
        }
    }

    /* --- LOGO Y MARCA --- */
    .logo-container img {
        height: 120px;
        width: auto;
        object-fit: contain;
        transform: translateY(20px);
    }

    .brand-text {
        margin-left: -25px;
        margin-top: 20px;
    }

    .nav-link {
        color: #FFFFFF !important;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        transition: opacity 0.3s ease;
    }

    .nav-link:hover {
        opacity: 0.8;
    }

    .hero-title {
        font-size: clamp(2rem, 5vw, 4rem);
        line-height: 1.1;
        letter-spacing: -0.05em;
        min-height: 2.2em;
    }

    .glass-booking {
        background: rgba(10, 10, 10, 0.85);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .glass-input {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: white;
    }

    #mobile-menu {
        transform: translateY(-100%);
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    #mobile-menu.active {
        transform: translateY(0);
    }

    .lang-dropdown {
        display: none;
    }

    .lang-dropdown.active {
        display: block;
    }

    .btn-login-premium {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* --- ANIMACIÓN FLUIDA PARA EL TEXTO --- */
    @keyframes pulseFade {

        0%,
        100% {
            opacity: 1;
            transform: scale(1);
        }

        50% {
            opacity: 0.3;
            transform: scale(0.98);
        }
    }

    .pulse-slow {
        animation: pulseFade 4s ease-in-out infinite;
    }

    /* --- MEGA CALENDARIO PERSONALIZADO --- */
    .flatpickr-calendar {
        background: rgba(12, 12, 12, 0.98) !important;
        backdrop-filter: blur(25px);
        border: 1px solid rgba(212, 175, 55, 0.45) !important;
        border-radius: 24px !important;
        box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.8) !important;
        width: 350px !important;
        padding: 10px;
    }

    @media (min-width: 900px) {
        .flatpickr-calendar.multiMonth {
            width: 700px !important;
        }
    }

    .cal-instruction {
        text-align: center;
        padding: 15px 0;
        color: #d4af37;
        font-size: 15px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 2px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 10px;
    }

    .flatpickr-months .flatpickr-month {
        color: white !important;
        fill: white !important;
        height: 50px !important;
    }

    .flatpickr-current-month .flatpickr-monthDropdown-months {
        font-weight: 800 !important;
        font-size: 1.1rem !important;
    }

    .flatpickr-months .flatpickr-month,
    .flatpickr-weekdays,
    span.flatpickr-weekday,
    .flatpickr-current-month .flatpickr-monthDropdown-months {
        background: transparent !important;
    }

    span.flatpickr-weekday {
        color: #e6c766 !important;
        font-weight: 800 !important;
        font-size: 13px !important;
    }

    .flatpickr-day {
        color: white !important;
        font-weight: 500 !important;
        font-size: 16px !important;
        height: 45px !important;
        line-height: 45px !important;
        max-width: 45px !important;
        border-radius: 12px !important;
        border: none !important;
    }

    .flatpickr-day:hover {
        background: rgba(212, 175, 55, 0.25) !important;
    }

    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: #d4af37 !important;
        box-shadow: 0 0 20px rgba(212, 175, 55, 0.45) !important;
        color: white !important;
    }

    .flatpickr-day.inRange {
        background: rgba(212, 175, 55, 0.18) !important;
        box-shadow: none !important;
    }

    .flatpickr-day.prevMonthDay,
    .flatpickr-day.nextMonthDay {
        color: rgba(255, 255, 255, 0.1) !important;
    }

    .flatpickr-day.flatpickr-disabled {
        color: rgba(255, 255, 255, 0.05) !important;
    }

    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
        padding: 15px !important;
        color: white !important;
        fill: white !important;
    }
    /* --- Título de portada: escribe y borra en bucle ("Vive y Disfruta la experiencia en") --- */
    .tw-c { transition: opacity .12s ease; }
    .tw-c.off { opacity: 0; }
    .tw-c.caret { position: relative; }
    .tw-c.caret::after {
        content: ""; position: absolute; top: .12em; bottom: .08em; right: -.08em;
        width: 3px; border-radius: 2px; background: #d4af37;
        animation: twBlink 1s steps(1) infinite;
    }
    .tw-c.caret.off::after { right: auto; left: -.04em; }
    @keyframes twBlink { 50% { opacity: 0; } }
</style>

<?php
// Banderas SVG del selector (mismo dibujo que antes)
$flagSvgs = [
    'es' => '<svg class="w-5 h-3.5 rounded-sm flex-shrink-0" viewBox="0 0 900 600" aria-hidden="true"><rect width="900" height="300" fill="#FCD116" /><rect width="900" height="150" y="300" fill="#003893" /><rect width="900" height="150" y="450" fill="#CE1126" /></svg>',
    'en' => '<svg class="w-5 h-3.5 rounded-sm flex-shrink-0" viewBox="0 0 741 390" aria-hidden="true"><rect width="741" height="390" fill="#b22234" /><path d="M0 30h741M0 90h741M0 150h741M0 210h741M0 270h741M0 330h741" stroke="#fff" stroke-width="30" /><rect width="296.4" height="210" fill="#3c3b6e" /></svg>',
    'fr' => '<svg class="w-5 h-3.5 rounded-sm flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true"><rect width="1" height="2" fill="#002395" /><rect width="1" height="2" x="1" fill="#fff" /><rect width="1" height="2" x="2" fill="#ed2939" /></svg>',
    'it' => '<svg class="w-5 h-3.5 rounded-sm flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true"><rect width="1" height="2" fill="#009246" /><rect width="1" height="2" x="1" fill="#fff" /><rect width="1" height="2" x="2" fill="#ce2b37" /></svg>',
    'pt' => '<svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 600 400" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="240" height="400" fill="#006600" /><rect x="240" width="360" height="400" fill="#FF0000" /><circle cx="240" cy="200" r="80" fill="#FFCC00" /><circle cx="240" cy="200" r="65" fill="none" stroke="#000000" stroke-width="6" /><path d="M 215,160 L 265,160 L 265,215 A 25,25 0 0,1 215,215 Z" fill="#DA291C" stroke="#FFFFFF" stroke-width="4" /><path d="M 225,170 L 255,170 L 255,205 A 15,15 0 0,1 225,205 Z" fill="#FFFFFF" /><path d="M 235,182 L 245,182 L 245,195 A 5,5 0 0,1 235,195 Z" fill="#003893" /></svg>',
];
$flagCdn  = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];
$curLang  = i18n_lang();
$langHref = static fn(string $code): string => $code === I18N_DEFAULT ? '/' : '/?lang=' . $code;
?>
<header id="main-header" class="justify-between px-0 md:pr-10">
    <div class="flex items-center h-full">
        <a href="/" class="flex items-center group logo-container">
            <picture>
                <source srcset="/public/img/logo-def-Photoroom.webp" type="image/webp">
                <img src="/public/img/logo-def-Photoroom.png" alt="Logo Santamarta Beachfront" width="350" height="350" class="h-8 w-auto mr-2" fetchpriority="high">
            </picture>
            <span class="brand-text text-white text-lg md:text-xl font-black tracking-tighter uppercase hidden md:inline-block">
                Santamarta<span class="text-gold-400">
                    beachfront
                </span>
            </span>
        </a>
    </div>

    <nav class="hidden md:flex items-center gap-8 h-full">
        <ul class="flex items-center gap-6 list-none">
            <li><a class="nav-link" href="/php/bienvenidosantamarta.php" data-i18n="nav_welcome"><?= t('nav_welcome') ?></a></li>
            <li><a class="nav-link" href="#apartamentos" data-i18n="nav_apartment"><?= t('nav_apartment') ?></a></li>
            <li><a class="nav-link" href="#ubicacion" data-i18n="nav_location"><?= t('nav_location') ?></a></li>
            <li><a class="nav-link" href="/php/gastronomia.php" data-i18n="nav_food"><?= t('nav_food') ?></a></li>
        </ul>

        <div class="flex items-center gap-4 border-l border-white/20 pl-6">
            <div class="relative">
                <button id="langBtn" type="button" onclick="toggleLang(event)" aria-haspopup="true" aria-controls="langMenu" class="flex items-center gap-2 text-white text-[11px] font-bold uppercase tracking-widest h-9 px-3 rounded-lg hover:bg-white/10 transition-colors">
                    <img class="w-4 h-4 rounded-full object-cover" src="https://flagcdn.com/w40/<?= $flagCdn[$curLang] ?>.png" width="16" height="16" alt="<?= t('lang_label') ?>: <?= strtoupper($curLang) ?>" data-lang-flag>
                    <span data-lang-code><?= strtoupper($curLang) ?></span>
                    <span class="material-symbols-outlined text-sm" aria-hidden="true">expand_more</span>
                </button>
                <ul id="langMenu" class="lang-dropdown absolute top-full right-0 mt-1 w-40 bg-neutral-900 border border-white/10 rounded-xl py-2 shadow-2xl">
                    <?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                        <li>
                            <a href="<?= $langHref($code) ?>" data-set-lang="<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" aria-current="<?= $code === $curLang ? 'true' : 'false' ?>" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 transition-colors">
                                <?= $flagSvgs[$code] ?>
                                <span><?= mb_strtoupper($label) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </nav>

    <button type="button" onclick="toggleMobileMenu(true)" class="md:hidden text-white p-6" data-i18n-aria="menu_open" aria-label="<?= t('menu_open') ?>">
        <span class="material-symbols-outlined text-3xl" aria-hidden="true">menu</span>
    </button>
</header>

<div id="mobile-menu" class="fixed inset-0 bg-neutral-950/98 backdrop-blur-xl z-[100] flex flex-col md:hidden">
    <div class="flex justify-between items-center p-6 border-b border-white/10">
        <div class="relative">
            <!-- Botón del selector de idioma móvil -->
            <button type="button" onclick="toggleLangMobile(event)" id="langBtnMobile" aria-haspopup="true" aria-controls="langMenuMobile" class="flex items-center gap-2 text-white text-[11px] font-bold">
                <img class="w-4 h-4 rounded-full object-cover flex-shrink-0" src="https://flagcdn.com/w40/<?= $flagCdn[$curLang] ?>.png" width="16" height="16" alt="<?= t('lang_label') ?>: <?= strtoupper($curLang) ?>" loading="lazy" data-lang-flag>
                <span data-lang-code><?= strtoupper($curLang) ?></span>
            </button>

            <!-- Menú desplegable móvil con los 5 idiomas -->
            <ul id="langMenuMobile" class="lang-dropdown absolute left-0 mt-2 w-40 bg-neutral-900 border border-white/10 rounded-xl py-2 shadow-2xl">
                <?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                    <li>
                        <a href="<?= $langHref($code) ?>" data-set-lang="<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" aria-current="<?= $code === $curLang ? 'true' : 'false' ?>" class="flex items-center gap-2.5 px-4 py-2 text-white text-[11px] font-bold hover:bg-gold-400 transition-colors">
                            <?= $flagSvgs[$code] ?>
                            <span><?= mb_strtoupper($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <button type="button" onclick="toggleMobileMenu(false)" class="text-white" data-i18n-aria="menu_close" aria-label="<?= t('menu_close') ?>">
            <span class="material-symbols-outlined text-4xl" aria-hidden="true">close</span>
        </button>
    </div>
    <nav class="flex flex-col items-center justify-center flex-grow gap-8 text-center">
        <a href="/php/bienvenidosantamarta.php" onclick="toggleMobileMenu(false)" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_welcome"><?= t('nav_welcome') ?></a>
        <a href="#apartamentos" onclick="toggleMobileMenu(false)" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_apartment"><?= t('nav_apartment') ?></a>
        <a href="#ubicacion" onclick="toggleMobileMenu(false)" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_location"><?= t('nav_location') ?></a>
        <a href="/php/gastronomia.php" onclick="toggleMobileMenu(false)" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_food"><?= t('nav_food') ?></a>
        <a href="/auth/login.php" class="mt-4 px-12 py-4 bg-gold-400 text-black rounded-full font-black uppercase tracking-widest" data-i18n="nav_login"><?= t('nav_login') ?></a>
    </nav>
</div>

<main>
    <section class="relative w-full min-h-screen flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <div class="absolute inset-0 bg-black/20 z-10"></div>
            <!--
                El video (18 MB) ya no bloquea la carga: primero se ve el póster (75 KB)
                y el video empieza a descargarse cuando la página terminó de cargar.
            -->
            <video id="hero-video" class="w-full h-full object-cover" muted loop playsinline preload="none"
                poster="/public/img/hero-poster.webp"
                data-src="/public/video/santamarta-video-tayrona.mp4"
                data-i18n-aria="video_label" aria-label="<?= t('video_label') ?>"></video>
        </div>

        <div class="relative z-20 w-full max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-12 items-center pt-24 pb-12">
            <div class="text-left">
                <h1 class="hero-title font-black text-white drop-shadow-xl text-3xl md:text-5xl" data-i18n-html="hero_title_html"><?= t_html('hero_title_html') ?></h1>
                <p class="text-white text-sm md:text-base mt-6 max-w-sm leading-relaxed drop-shadow-lg" data-i18n="hero_sub">
                    <?= t('hero_sub') ?>
                </p>
            </div>

            <div class="flex flex-col items-end gap-6">
                <div class="glass-booking w-full max-w-md p-8 rounded-3xl shadow-2xl">
                    <h2 class="text-white text-lg font-bold mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gold-400" aria-hidden="true">event_available</span>
                        <span data-i18n="book_title"><?= t('book_title') ?></span>
                    </h2>
                    <form id="reservaForm" class="space-y-4">
                        <div class="space-y-1">
                            <label for="full-name" class="text-gold-300 text-[9px] font-black uppercase tracking-widest ml-1" data-i18n="f_name"><?= t('f_name') ?></label>
                            <input id="full-name" type="text" autocomplete="name" placeholder="<?= t('f_name_ph') ?>" data-i18n-ph="f_name_ph" class="glass-input w-full rounded-xl px-4 py-3 text-sm" required>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label for="whatsapp" class="text-gold-300 text-[9px] font-black uppercase tracking-widest ml-1" data-i18n="f_whatsapp"><?= t('f_whatsapp') ?></label>
                                <input id="whatsapp" type="tel" autocomplete="tel" placeholder="+57..." class="glass-input w-full rounded-xl px-4 py-3 text-sm" required>
                            </div>
                            <div class="space-y-1">
                                <label for="email" class="text-gold-300 text-[9px] font-black uppercase tracking-widest ml-1" data-i18n="f_email"><?= t('f_email') ?></label>
                                <input id="email" type="email" autocomplete="email" placeholder="<?= t('f_email_ph') ?>" data-i18n-ph="f_email_ph" class="glass-input w-full rounded-xl px-4 py-3 text-sm" required>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label for="accommodation" class="text-gold-300 text-[9px] font-black uppercase tracking-widest ml-1" data-i18n="f_accom"><?= t('f_accom') ?></label>
                            <select id="accommodation" name="accommodation" class="glass-input w-full rounded-xl px-4 py-3 text-sm bg-neutral-800">
                                <option value="Reserva del Mar 1 - Torre 4 - Apartamento 1730" data-i18n="f_accom_opt"><?= t('f_accom_opt') ?></option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="date-range" class="text-gold-300 text-[9px] font-black uppercase tracking-widest ml-1" data-i18n="f_dates"><?= t('f_dates') ?></label>
                            <div class="relative">
                                <input id="date-range" type="text" placeholder="<?= t('f_dates_ph') ?>" data-i18n-ph="f_dates_ph" class="glass-input w-full rounded-xl px-4 py-3 text-sm cursor-pointer" readonly required>
                                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-white/30 pointer-events-none" aria-hidden="true">calendar_month</span>
                            </div>
                        </div>
                        <button type="submit" class="w-full h-14 bg-gold-400 hover:bg-gold-300 text-black font-black uppercase tracking-widest text-[11px] rounded-xl transition-all shadow-xl shadow-black/40 mt-4" data-i18n="f_submit">
                            <?= t('f_submit') ?>
                        </button>
                    </form>
                </div>

                <div class="w-full max-w-md">
                    <a href="/auth/login.php" class="btn-login-premium w-full h-12 rounded-2xl flex items-center justify-center gap-3 text-white/80 hover:text-white group">
                        <span class="material-symbols-outlined text-gold-400 group-hover:rotate-12 transition-transform" aria-hidden="true">person</span>
                        <span class="text-[10px] font-black uppercase tracking-[0.2em]" data-i18n="nav_login"><?= t('nav_login') ?></span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Calendario de fechas (diferido: no bloquea la página) -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
<?php if ($curLang !== 'en'): ?>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/<?= $curLang ?>.js" defer></script>
<?php endif; ?>

<script>
    // ---------- Video de portada: se descarga cuando la página ya cargó ----------
    (function() {
        const video = document.getElementById('hero-video');
        if (!video) return;
        const saveData = navigator.connection && navigator.connection.saveData;
        if (saveData) return; // modo ahorro de datos: solo el póster
        const start = () => {
            if (!video.dataset.src) return;
            video.src = video.dataset.src;
            video.removeAttribute('data-src');
            video.autoplay = true;
            const p = video.play();
            if (p && p.catch) p.catch(() => {});
        };
        if (document.readyState === 'complete') start();
        else window.addEventListener('load', start, { once: true });
    })();

    // ---------- Calendario (flatpickr) traducido ----------
    let datePicker = null;

    function calStatus(key, icon, color, pulse) {
        const el = document.getElementById('cal-status-text');
        if (!el) return;
        el.dataset.state = key;
        el.innerHTML = '<span class="material-symbols-outlined" style="font-size:14px; vertical-align:middle; margin-right:8px;">' + icon + '</span> ' + I18N.t(key);
        el.style.color = color;
        el.classList.toggle('pulse-slow', pulse);
    }

    function refreshCalStatus(instance) {
        const n = instance.selectedDates.length;
        if (n === 1) calStatus('cal_departure', 'person_pin_circle', '#e6c766', true);
        else if (n === 2) calStatus('cal_ready', 'check_circle', '#4ade80', false);
        else calStatus('cal_arrival', 'person_pin_circle', '#fbbf24', true);
    }

    function flatpickrLocale(lang) {
        if (lang === 'en') return 'default';
        return (window.flatpickr && flatpickr.l10ns && flatpickr.l10ns[lang]) ? lang : 'default';
    }

    function initDatePicker() {
        if (typeof flatpickr === 'undefined') return;
        const previous = datePicker ? datePicker.selectedDates.slice() : [];
        if (datePicker) datePicker.destroy();

        datePicker = flatpickr("#date-range", {
            mode: "range",
            minDate: "today",
            dateFormat: "Y-m-d",
            locale: flatpickrLocale(I18N.lang),
            showMonths: window.innerWidth > 900 ? 2 : 1,
            animate: true,
            disableMobile: "true",
            defaultDate: previous,
            onReady: function(selectedDates, dateStr, instance) {
                const header = document.createElement('div');
                header.className = 'cal-instruction pulse-slow';
                header.id = 'cal-status-text';
                instance.calendarContainer.prepend(header);
                refreshCalStatus(instance);
            },
            onChange: function(selectedDates, dateStr, instance) {
                refreshCalStatus(instance);
            }
        });
    }

    // Carga el archivo de idioma de flatpickr solo cuando se necesita
    function loadFlatpickrLocale(lang) {
        if (lang === 'en' || (window.flatpickr && flatpickr.l10ns && flatpickr.l10ns[lang])) {
            return Promise.resolve();
        }
        return new Promise((resolve) => {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/' + lang + '.js';
            s.onload = s.onerror = resolve;
            document.head.appendChild(s);
        });
    }

    // El calendario se arma cuando la página ya cargó (o antes, si tocan el campo de fechas)
    function initDatePickerOnce() {
        if (!datePicker) initDatePicker();
    }
    window.addEventListener('load', () => setTimeout(initDatePickerOnce, 200));
    document.addEventListener('DOMContentLoaded', function() {
        const dateInput = document.getElementById('date-range');
        if (dateInput) {
            ['focus', 'pointerdown'].forEach((e) => dateInput.addEventListener(e, initDatePickerOnce, { once: true }));
        }
        I18N.onChange(function(lang) {
            loadFlatpickrLocale(lang).then(initDatePicker);
        });
    });

    // ---------- Menús ----------
    function toggleLang(event) {
        event.stopPropagation();
        document.getElementById('langMenu').classList.toggle('active');
    }

    function toggleLangMobile(event) {
        event.stopPropagation();
        document.getElementById('langMenuMobile').classList.toggle('active');
    }

    document.addEventListener('click', function(e) {
        const menu = document.getElementById('langMenu');
        const menuMobile = document.getElementById('langMenuMobile');
        if (menu && !e.target.closest('#langBtn')) menu.classList.remove('active');
        if (menuMobile && !e.target.closest('#langBtnMobile')) menuMobile.classList.remove('active');
    });

    function toggleMobileMenu(open) {
        const menu = document.getElementById('mobile-menu');
        if (open) menu.classList.add('active');
        else menu.classList.remove('active');
    }

    // ---------- Envío a WhatsApp ----------
    // El mensaje va en español para el anfitrión, indicando el idioma del huésped.
    document.getElementById('reservaForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const nombre = document.getElementById('full-name').value.trim();
        const tel = document.getElementById('whatsapp').value.trim();
        const email = document.getElementById('email').value.trim();
        const alojamiento = document.getElementById('accommodation').value;
        const fechas = document.getElementById('date-range').value;
        const idiomas = { es: 'Español', en: 'English', fr: 'Français', it: 'Italiano', pt: 'Português' };
        const telefonoVentas = "573183813381";
        const mensaje = [
            '*Nueva Solicitud de Reserva*',
            '---------------------------------',
            '*Nombre:* ' + nombre,
            '*WhatsApp:* ' + tel,
            '*Correo:* ' + email,
            '*Alojamiento:* ' + alojamiento,
            '*Fechas:* ' + fechas,
            '*Idioma del huésped:* ' + (idiomas[I18N.lang] || I18N.lang),
            '---------------------------------',
            '¡Hola! Me gustaría confirmar disponibilidad.'
        ].join('\n');
        window.open('https://wa.me/' + telefonoVentas + '?text=' + encodeURIComponent(mensaje), '_blank', 'noopener');
    });
</script>

<script>
    // Animación del título de portada: la primera línea se borra letra por letra y se vuelve
    // a escribir, sin fin. Las letras ocultas siguen ocupando su espacio (no mueve el diseño).
    (function () {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var h1 = document.querySelector('h1.hero-title'), timer = null;
        if (!h1) return;

        function split(parent, out) {
            var nodes = Array.prototype.slice.call(parent.childNodes);
            for (var i = 0; i < nodes.length; i++) {
                var n = nodes[i];
                if (n.nodeName === 'BR') return true;            // solo la primera línea
                if (n.nodeType === 3) {
                    var frag = document.createDocumentFragment();
                    Array.from(n.textContent).forEach(function (ch) {
                        var sp = document.createElement('span');
                        sp.className = 'tw-c';
                        sp.textContent = ch;
                        frag.appendChild(sp);
                        out.push(sp);
                    });
                    parent.replaceChild(frag, n);
                } else if (n.nodeType === 1 && split(n, out)) {
                    return true;
                }
            }
            return false;
        }

        function start() {
            clearTimeout(timer);
            var copy = h1.cloneNode(true);
            copy.querySelectorAll('br').forEach(function (br) { br.replaceWith(' '); });
            h1.setAttribute('aria-label', copy.textContent.replace(/\s+/g, ' ').trim());
            var chars = [];
            split(h1, chars);
            if (!chars.length) return;
            var shown = chars.length, dir = -1;

            function paint() {
                chars.forEach(function (c, i) {
                    c.classList.toggle('off', i >= shown);
                    c.classList.remove('caret');
                });
                chars[Math.max(shown - 1, 0)].classList.add('caret');
            }
            function step() {
                shown += dir;
                paint();
                var wait = dir < 0 ? 45 : 85;                    // borrar rápido, escribir pausado
                if (shown <= 0) { dir = 1; wait = 700; }          // pausa con todo borrado
                else if (shown >= chars.length) { dir = -1; wait = 2600; } // pausa con la frase completa
                timer = setTimeout(step, wait);
            }
            paint();
            timer = setTimeout(step, 2600);                       // primero se lee completa
        }

        start();
        document.addEventListener('i18n:change', start);         // al cambiar de idioma
    })();
</script>
