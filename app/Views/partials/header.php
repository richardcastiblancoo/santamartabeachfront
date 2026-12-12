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
                <button data-action="toggleLang" data-args="[&quot;$event&quot;]" id="langBtn" type="button" aria-haspopup="true" aria-controls="langMenu" class="flex items-center gap-2 text-white text-[11px] font-bold uppercase tracking-widest h-9 px-3 rounded-lg hover:bg-white/10 transition-colors">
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

    <button data-action="toggleMobileMenu" data-args="[true]" type="button" class="md:hidden text-white p-6" data-i18n-aria="menu_open" aria-label="<?= t('menu_open') ?>">
        <span class="material-symbols-outlined text-3xl" aria-hidden="true">menu</span>
    </button>
</header>

<div id="mobile-menu" class="fixed inset-0 bg-neutral-950/98 backdrop-blur-xl z-[100] flex flex-col md:hidden">
    <div class="flex justify-between items-center p-6 border-b border-white/10">
        <div class="relative">
            <!-- Botón del selector de idioma móvil -->
            <button data-action="toggleLangMobile" data-args="[&quot;$event&quot;]" type="button" id="langBtnMobile" aria-haspopup="true" aria-controls="langMenuMobile" class="flex items-center gap-2 text-white text-[11px] font-bold">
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
        <button data-action="toggleMobileMenu" data-args="[false]" type="button" class="text-white" data-i18n-aria="menu_close" aria-label="<?= t('menu_close') ?>">
            <span class="material-symbols-outlined text-4xl" aria-hidden="true">close</span>
        </button>
    </div>
    <nav class="flex flex-col items-center justify-center flex-grow gap-8 text-center">
        <a data-action="toggleMobileMenu" data-args="[false]" href="/php/bienvenidosantamarta.php" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_welcome"><?= t('nav_welcome') ?></a>
        <a data-action="toggleMobileMenu" data-args="[false]" href="#apartamentos" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_apartment"><?= t('nav_apartment') ?></a>
        <a data-action="toggleMobileMenu" data-args="[false]" href="#ubicacion" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_location"><?= t('nav_location') ?></a>
        <a data-action="toggleMobileMenu" data-args="[false]" href="/php/gastronomia.php" class="text-white text-2xl font-black uppercase tracking-widest" data-i18n="nav_food"><?= t('nav_food') ?></a>
        <a href="/auth/login.php" class="mt-4 px-12 py-4 bg-gold-400 text-black rounded-full font-black uppercase tracking-widest" data-i18n="nav_login"><?= t('nav_login') ?></a>
    </nav>
</div>

<main>
    <section class="hero relative w-full min-h-screen flex items-center justify-center overflow-hidden">
        <!--
            Portada: foto fija en lugar del video de 18 MB. En el celular vertical solo se ve la franja
            central de la foto, así que baja un recorte de 600 px (117 KB) con la misma nitidez; el resto
            de pantallas elige entre 1280 y 1920 px. Las mismas reglas están en el preload de index.php.
        -->
        <div class="absolute inset-0 z-0 overflow-hidden">
            <picture>
                <source media="(max-width: 640px) and (orientation: portrait)" srcset="/public/img/santa-marta-frente-al-mar-movil.webp" width="600" height="991">
                <img src="/public/img/santa-marta-frente-al-mar-1920.webp"
                    srcset="/public/img/santa-marta-frente-al-mar-1280.webp 1280w, /public/img/santa-marta-frente-al-mar-1920.webp 1920w"
                    sizes="100vw" width="1920" height="991" fetchpriority="high"
                    alt="<?= t('hero_img_alt') ?>" data-i18n-alt="hero_img_alt"
                    class="hero-img absolute inset-0 h-full w-full object-cover">
            </picture>
            <!-- Velos para que el texto y el formulario se lean sobre la foto -->
            <div class="absolute inset-0 z-10 bg-gradient-to-r from-black/70 via-black/25 to-black/10" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-0 z-10 h-40 bg-gradient-to-b from-black/60 to-transparent" aria-hidden="true"></div>
            <div class="absolute inset-x-0 bottom-0 z-10 h-56 bg-gradient-to-t from-[#0a0a0a]/80 to-transparent" aria-hidden="true"></div>
        </div>

        <div class="relative z-20 w-full max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-12 items-center pt-28 pb-32 md:pb-44">
            <div class="text-left">
                <p class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-gold-400/40 bg-black/40 px-4 py-2 text-[10px] font-bold uppercase tracking-[0.3em] text-gold-300 backdrop-blur-md">
                    <span class="size-1.5 rounded-full bg-gold-400" aria-hidden="true"></span>
                    Playa Salguero · Santa Marta
                </p>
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

        <!-- Recorte curvo con filo dorado: la foto se funde con la sección siguiente (#0a0a0a) -->
        <svg class="absolute inset-x-0 bottom-0 z-20 h-16 w-full sm:h-24 md:h-32" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="hero-filo" x1="0" x2="1" y1="0" y2="0">
                    <stop offset="0" stop-color="#d4af37" stop-opacity="0" />
                    <stop offset=".45" stop-color="#e6c766" stop-opacity=".9" />
                    <stop offset="1" stop-color="#d4af37" stop-opacity="0" />
                </linearGradient>
            </defs>
            <path d="M0 70 C 300 140 560 10 900 46 C 1160 74 1320 104 1440 60 L1440 140 L0 140 Z" fill="#0a0a0a" />
            <path d="M0 70 C 300 140 560 10 900 46 C 1160 74 1320 104 1440 60" fill="none" stroke="url(#hero-filo)" stroke-width="2" vector-effect="non-scaling-stroke" />
        </svg>
    </section>
</main>

<style>
    /* Acercamiento lento de la foto de portada */
    .hero-img { transform-origin: 60% 45%; animation: hero-zoom 22s cubic-bezier(.2, .6, .3, 1) both; }
    @keyframes hero-zoom { from { transform: scale(1.12); } to { transform: scale(1); } }
    @media (prefers-reduced-motion: reduce) { .hero-img { animation: none; } }
</style>

<!-- Calendario de fechas (diferido: no bloquea la página) -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
<?php if ($curLang !== 'en'): ?>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/<?= $curLang ?>.js" defer></script>
<?php endif; ?>

<script src="/js/pages/view-partials-header-1.js?v=<?= @filemtime(APP_ROOT . '/js/pages/view-partials-header-1.js') ?: 1 ?>"></script>

<script src="/js/pages/view-partials-header-2.js?v=<?= @filemtime(APP_ROOT . '/js/pages/view-partials-header-2.js') ?: 1 ?>"></script>
