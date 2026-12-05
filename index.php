<?php
declare(strict_types=1);

/*
 * Index principal – un solo archivo para los 5 idiomas (PHP 8.5).
 * Idioma: ?lang=xx → cookie "lang" → español. El cambio de idioma en la
 * página se hace con js/i18n.js sin recargar.
 */
require_once __DIR__ . '/include/i18n.php';

// HTML comprimido (gzip) si el servidor no lo hace ya: ~170 KB → ~30 KB
if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}

$lang = i18n_lang(i18n_detect());
header('Vary: Cookie');
header('Content-Language: ' . $lang);

/** Escapa texto que viene de la base de datos. */
function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Devuelve la versión WebP optimizada de una foto de apartamento si existe
 * (assets/img/apartamentos/opt/*.webp); si no, la original.
 */
function aptImage(string $file): string
{
    $file = basename($file);
    $opt  = 'assets/img/apartamentos/opt/' . pathinfo($file, PATHINFO_FILENAME) . '.webp';
    if (is_file(__DIR__ . '/' . $opt)) {
        return '/' . implode('/', array_map('rawurlencode', explode('/', $opt)));
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
}

$ogImage = SITE_URL . '/public/img/og-santamartabeachfront.jpg';

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'LodgingBusiness',
            '@id'         => SITE_URL . '/#lodging',
            'name'        => 'Santamartabeachfront - Reserva del Mar 1',
            'description' => t_raw('meta_desc'),
            'url'         => i18n_url($lang),
            'image'       => $ogImage,
            'logo'        => SITE_URL . '/public/img/logo-def-Photoroom.png',
            'telephone'   => '+57 318 3813381',
            'email'       => '17clouds@gmail.com',
            'address'     => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => 'Calle 22 # 1 - 67, Playa Salguero, Torre 4, Apto 1730',
                'addressLocality' => 'Santa Marta',
                'addressRegion'   => 'Magdalena',
                'addressCountry'  => 'CO',
            ],
            'geo' => [
                '@type'     => 'GeoCoordinates',
                'latitude'  => 11.19142,
                'longitude' => -74.23102,
            ],
            'hasMap'            => 'https://www.google.com/maps/place/Santamartabeachfront+-+Reserva+del+Mar+1/@11.1914198,-74.2311532,19z',
            'availableLanguage' => ['es', 'en', 'fr', 'it', 'pt'],
            'amenityFeature'    => array_map(
                static fn(string $name): array => ['@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => true],
                ['Swimming pool', 'Beach access', 'Hot tub', 'Sauna', 'Gym', 'Free WiFi', 'Free parking', 'BBQ area', '24-hour security']
            ),
        ],
        [
            '@type'      => 'WebSite',
            '@id'        => SITE_URL . '/#website',
            'url'        => SITE_URL . '/',
            'name'       => 'Santamartabeachfront',
            'inLanguage' => ['es', 'en', 'fr', 'it', 'pt'],
        ],
    ],
];
?>
<!DOCTYPE html>
<html class="dark" lang="<?= $lang ?>">

<head>
    <!-- Google Tag Manager: se carga cuando la página ya terminó de cargar
         (o al primer toque/scroll), así no compite con la portada. Mide igual las visitas. -->
    <script>
        (function(w, d, s, l, i) {
            w[l] = w[l] || [];
            w[l].push({
                'gtm.start': new Date().getTime(),
                event: 'gtm.js'
            });
            var loaded = false;
            function load() {
                if (loaded) return;
                loaded = true;
                var j = d.createElement(s),
                    dl = l != 'dataLayer' ? '&l=' + l : '';
                j.async = true;
                j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
                d.head.appendChild(j);
            }
            ['scroll', 'pointerdown', 'keydown', 'touchstart'].forEach(function(e) {
                w.addEventListener(e, load, { once: true, passive: true });
            });
            w.addEventListener('load', function() { setTimeout(load, 3500); });
        })(window, document, 'script', 'dataLayer', 'GTM-WWFXJJRB');
    </script>
    <!-- End Google Tag Manager -->

    <!-- metadata -->
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="google-site-verification" content="IDhyCffWXQsrQTiv-slQDbuucmEaHWi30CMcsSzbNSY" />
    <meta name="keywords" content="reserva del mar 1, Santamartabeachfront, apartamentos, beachfront, mar, reserva, Santa Marta Colombia, Playa Salguero, El Rodadero, sur de Santa Marta, sector exclusivo Playa Salguero, edificios frente al mar, zona turística, cerca del Aeropuerto Santa Marta, salida directa al mar, zona residencial tranquila, renta vacacional Playa Salguero, condominios de lujo, alojamiento cerca de Arrecife, vista al mar Caribe, atardeceres en Santa Marta, vacaciones frente al océano, apartamentos modernos con vista, experiencia premium, despertar frente al mar, turismo de sol y playa Colombia, lujo asequible, confort y mar, piscina con vista al mar, edificio con jacuzzi y sauna, gimnasio frente al mar, zona BBQ, parqueadero privado, seguridad 24 horas, acceso privado a la playa, salón social, zonas verdes, vigilancia permanente, apartamentos familiares, vacaciones con niños, alojamiento para grupos, apartamentos pet-friendly, cocina equipada, alojamiento seguro, alquiler por días, estancias largas, nómadas digitales, retiro de fin de semana, hospedaje para parejas, buceo Santa Marta, restaurantes Playa Salguero, vida nocturna El Rodadero, Marina de Santa Marta, centro histórico, gastronomía costeña, guía turística, kayak, alquiler vacacional, Airbnb Santa Marta, Booking Reserva del Mar 1, apartamentos amoblados, renta por temporada, short term rentals, luxury rentals Colombia, best beachfront condos, holiday rentals, inmobiliaria Santa Marta, condominio Reserva del Mar 1, apartamentos turísticos, propiedad raíz, La Perla de América, playas de Santa Marta, Caribe Colombiano vacaciones, clima Santa Marta, playas tranquilas, Sierra Nevada de Santa Marta, experiencia caribeña auténtica, Reserva del Mar 1 Colombia">
    <meta name="author" content="Santamartabeachfront, Mauro Perlaza, Harold Perlaza">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="theme-color" content="#0b0b0b">
    <title><?= t('meta_title') ?></title>
    <meta name="description" content="<?= t('meta_desc') ?>">

    <!-- Idiomas: una sola página, una URL por idioma (Google indexa cada una) -->
    <link rel="canonical" href="<?= h(i18n_url($lang)) ?>">
    <?php foreach (I18N_LANGS as $code): ?>
        <link rel="alternate" hreflang="<?= $code ?>" href="<?= h(i18n_url($code)) ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= h(i18n_url(I18N_DEFAULT)) ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Santamartabeachfront">
    <meta property="og:url" content="<?= h(i18n_url($lang)) ?>">
    <meta property="og:title" content="<?= t('og_title') ?>">
    <meta property="og:description" content="<?= t('og_desc') ?>">
    <meta property="og:image" content="<?= h($ogImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="<?= I18N_LOCALES[$lang] ?>">
    <?php foreach (I18N_LOCALES as $code => $locale): if ($code !== $lang): ?>
            <meta property="og:locale:alternate" content="<?= $locale ?>">
    <?php endif;
    endforeach; ?>
    <!-- X / Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= h(i18n_url($lang)) ?>">
    <meta property="twitter:title" content="<?= t('og_title') ?>">
    <meta property="twitter:description" content="<?= t('og_desc') ?>">
    <meta property="twitter:image" content="<?= h($ogImage) ?>">

    <!-- Datos estructurados (ayudan a Google a entender el alojamiento) -->
    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

    <!-- links -->
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <link rel="manifest" href="/manifest.json">

    <!-- Manifiesto para agentes de IA (Agentic Resource Discovery) -->
    <link rel="ard" href="/.well-known/ard.json" type="application/json">

    <!-- Conexiones anticipadas -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="dns-prefetch" href="https://flagcdn.com">

    <!-- Imagen principal de la portada y fuente de íconos: se piden primero -->
    <link rel="preload" as="image" href="/public/img/hero-poster.webp" fetchpriority="high">
    <link rel="preload" as="font" type="font/woff2" href="/public/fonts/material-symbols-outlined.woff2" crossorigin>

    <!-- Íconos Material Symbols servidos desde el propio sitio (solo los que usa la página).
         Si agregas un ícono nuevo, hay que volver a descargar la fuente con ese nombre en icon_names. -->
    <style>
        @font-face {
            font-family: 'Material Symbols Outlined';
            font-style: normal;
            font-weight: 100 700;
            font-display: block;
            src: url(/public/fonts/material-symbols-outlined.woff2) format('woff2');
        }
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
        }
    </style>

    <!-- Estilos del calendario: no bloquean el primer pintado (solo se ven al abrirlo) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css" media="print" onload="this.media='all'">

    <!-- Estilos de Tailwind ya compilados (antes los generaba cdn.tailwindcss.com en el navegador
         y bloqueaban la primera pintura). Para regenerarlos: cd build && npm run build:css -->
    <style><?php readfile(__DIR__ . '/css/tailwind.min.css'); ?></style>

    <!-- Cloudflare Web Analytics -->
    <script defer src='https://static.cloudflareinsights.com/beacon.min.js' data-cf-beacon='{"token": "473ac65f42a8432db09ab53c959051d5"}'></script>

    <!-- Idioma actual para el cambio sin recarga -->
    <script>
        window.__I18N__ = <?= json_encode(['lang' => $lang, 'dict' => i18n_strings()[$lang]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
    </script>
    <script src="/js/i18n.js?v=<?= filemtime(__DIR__ . '/js/i18n.js') ?>" defer></script>

    <style>
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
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
        /* Cambio de idioma: transición suave mientras llegan los textos */
        html.i18n-loading body { opacity: .85; transition: opacity .15s ease; }
    </style>

</head>

<body class="bg-background-light dark:bg-background-dark font-display text-[#111618] dark:text-white transition-colors duration-200">

    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-WWFXJJRB"
            height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <div id="snow-container" aria-hidden="true"
        class="fixed inset-0 pointer-events-none z-[9999] overflow-hidden">
    </div>

    <script>
        (function() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const snowContainer = document.getElementById("snow-container");
            // Menos copos en pantallas pequeñas (mismo efecto, menos trabajo para el móvil)
            const snowflakes = window.innerWidth < 768 ? 40 : 80;
            const frag = document.createDocumentFragment();

            for (let i = 0; i < snowflakes; i++) {
                const snowflake = document.createElement("span");
                snowflake.textContent = "❄";
                snowflake.className = "absolute text-white opacity-70 select-none";

                const size = Math.random() * 12 + 8;
                const left = Math.random() * 100;
                const duration = Math.random() * 8 + 7;
                const delay = Math.random() * 10;
                const drift = Math.random() * 200 - 100;

                snowflake.style.fontSize = `${size}px`;
                snowflake.style.left = `${left}%`;
                snowflake.style.top = `-${size}px`;
                snowflake.style.animation = `snowfall ${duration}s linear ${delay}s infinite`;
                snowflake.style.setProperty("--drift", `${drift}px`);
                frag.appendChild(snowflake);
            }
            snowContainer.appendChild(frag);
        })();
    </script>

    <style>
        @keyframes snowfall {
            0% {
                transform: translate3d(0, -20px, 0) rotate(0deg);
                opacity: 0;
            }

            10% {
                opacity: 0.7;
            }

            50% {
                transform: translate3d(var(--drift), 50vh, 0) rotate(180deg);
            }

            100% {
                transform: translate3d(calc(var(--drift) * -0.5), 110vh, 0) rotate(360deg);
                opacity: 0.2;
            }
        }

        #snow-container span {
            will-change: transform;
        }

        @media (prefers-reduced-motion: reduce) {
            #snow-container {
                display: none;
            }
        }
    </style>


    <!-- header -->
    <?php include 'include/header.php'; ?>


    <!-- amenidades -->
    <?php include 'include/serviciosofresidos.php'; ?>



    <!-- disponible? -->
    <section class="py-16 px-6 md:px-20 bg-[#0a0a0a]" id="disponibilidad">
        <div class="max-w-7xl mx-auto flex flex-col lg:flex-row gap-12 items-center">

            <div class="flex-1 space-y-6">
                <span class="text-gold-400 font-bold uppercase tracking-wider text-sm" data-i18n="av_tag"><?= t('av_tag') ?></span>
                <h2 class="text-3xl md:text-5xl font-bold text-white leading-tight" data-i18n="av_title">
                    <?= t('av_title') ?>
                </h2>
                <p class="text-neutral-400 text-lg" data-i18n="av_desc">
                    <?= t('av_desc') ?>
                </p>

                <div class="flex flex-col gap-4 pt-4">
                    <div class="flex items-center gap-3">
                        <div class="size-3 rounded-full bg-gold-400"></div>
                        <span class="text-sm font-medium text-neutral-300" data-i18n="av_available"><?= t('av_available') ?></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="size-3 rounded-full bg-neutral-700"></div>
                        <span class="text-sm font-medium text-neutral-300" data-i18n="av_unavailable"><?= t('av_unavailable') ?></span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 pt-6">
                    <a href="https://wa.me/573183813381?text=Hola!%20Me%20gustaría%20consultar%20disponibilidad%20para%20una%20reserva."
                        target="_blank" rel="noopener"
                        class="flex items-center gap-2 bg-gold-400 hover:bg-gold-300 text-black px-6 py-3 rounded-xl font-bold transition-all shadow-lg shadow-black/40 active:scale-95">
                        <span class="material-symbols-outlined" aria-hidden="true">calendar_add_on</span>
                        <span data-i18n="av_btn"><?= t('av_btn') ?></span>
                    </a>
                </div>
            </div>

            <div class="flex-1 w-full flex justify-center lg:justify-end">
                <div class="bg-[#131313] rounded-2xl shadow-2xl p-6 border border-white/10 max-w-2xl w-full relative overflow-hidden">

                    <div id="calendar-container" class="flex flex-col md:flex-row gap-8 justify-center transition-opacity duration-300">

                        <div class="flex min-w-[280px] flex-1 flex-col gap-2">
                            <div class="flex items-center p-1 justify-between mb-2">
                                <button type="button" onclick="changeMonth(-1)" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_prev" aria-label="<?= t('av_prev') ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                                </button>
                                <p id="month1-name" class="text-white text-base font-bold text-center w-full capitalize"></p>
                                <div class="md:hidden"> <button type="button" onclick="changeMonth(1)" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_next" aria-label="<?= t('av_next') ?>">
                                        <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-7 gap-y-2 text-center" id="grid-month1"></div>
                        </div>

                        <div class="h-px w-full bg-neutral-700 md:hidden"></div>

                        <div class="flex min-w-[280px] flex-1 flex-col gap-2">
                            <div class="flex items-center p-1 justify-between mb-2">
                                <div class="hidden md:block w-8"></div>
                                <p id="month2-name" class="text-white text-base font-bold text-center w-full capitalize"></p>
                                <button type="button" onclick="changeMonth(1)" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_next" aria-label="<?= t('av_next') ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                                </button>
                            </div>
                            <div class="grid grid-cols-7 gap-y-2 text-center" id="grid-month2"></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>


    <!-- apartamento -->
    <section class="py-20 bg-[#0a0a0a] overflow-hidden" id="apartamentos">
        <div class="px-6 md:px-20 mb-10 text-center">
            <h2 class="text-3xl font-bold text-white mb-2" data-i18n="apt_title"><?= t('apt_title') ?></h2>
            <p class="text-neutral-400 text-sm" data-i18n="apt_sub"><?= t('apt_sub') ?></p>
        </div>

        <div class="relative max-w-[1600px] mx-auto px-4">
            <div class="flex flex-wrap justify-center gap-8 relative z-10">
                <?php
                $ruta_conexion = 'auth/conexion_be.php';
                if (!file_exists($ruta_conexion)) {
                    $ruta_conexion = '../auth/conexion_be.php';
                    if (!file_exists($ruta_conexion)) {
                        $ruta_conexion = '../../auth/conexion_be.php';
                    }
                }

                include_once $ruta_conexion;

                $sql = "SELECT a.*, COALESCE(AVG(r.calificacion), 0) as promedio_calificacion
                    FROM apartamentos a
                    LEFT JOIN resenas r ON a.id = r.apartamento_id
                    GROUP BY a.id
                    ORDER BY a.fecha_creacion DESC LIMIT 6";
                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0) {
                    $stmtGaleria = $conn->prepare("SELECT ruta FROM galeria_apartamentos WHERE apartamento_id = ? AND tipo = 'imagen' ORDER BY orden ASC LIMIT 3");
                    while ($row = $result->fetch_assoc()) {
                        $aptId = (int) $row['id'];
                        $galeria_imgs = [];
                        if ($stmtGaleria) {
                            $stmtGaleria->bind_param('i', $aptId);
                            $stmtGaleria->execute();
                            $result_galeria = $stmtGaleria->get_result();
                            while ($img = $result_galeria->fetch_assoc()) {
                                $galeria_imgs[] = aptImage($img['ruta']);
                            }
                        }
                        $aptTitle = (string) $row['titulo'];
                        $aptLink  = $row['slug'] ? '/apartamento/' . rawurlencode((string) $row['slug']) : '/php/reserva-apartamento/apartamento.php?id=' . $aptId;
                ?>
                        <article class="flex-1 min-w-[320px] max-w-full bg-[#131313]/60 backdrop-blur-xl rounded-3xl overflow-hidden shadow-2xl group border border-white/10 transition-all duration-500 hover:border-gold-400/50 hover:-translate-y-2">

                            <div class="grid grid-cols-4 gap-1 h-64 sm:h-72 lg:h-80 overflow-hidden bg-white/5">

                                <div class="col-span-3 relative overflow-hidden group/img">
                                    <div class="absolute top-4 left-4 z-10 bg-[#0a0a0a]/80 backdrop-blur-md px-3 py-1.5 rounded-full text-[11px] font-bold text-white flex items-center gap-1.5 border border-white/10">
                                        <span class="material-symbols-outlined text-gold-400 text-sm" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">star</span>
                                        <?= number_format((float) $row['promedio_calificacion'], 1) ?>
                                    </div>

                                    <!-- Foto principal: <img> con carga diferida (antes era fondo CSS y se descargaba siempre) -->
                                    <img src="<?= h(aptImage((string) $row['imagen_principal'])) ?>"
                                        alt="<?= h($aptTitle) ?>"
                                        loading="lazy" decoding="async" width="900" height="600"
                                        class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-700 group-hover/img:scale-110">

                                    <div class="absolute inset-0 bg-black/55 opacity-0 group-hover/img:opacity-100 transition-opacity duration-300 flex items-end p-6">
                                        <a href="<?= h($aptLink) ?>" class="w-full bg-gold-400 hover:bg-gold-300 text-black font-bold py-3 rounded-xl text-xs uppercase tracking-widest shadow-xl transition-all text-center" data-i18n="apt_book_now">
                                            <?= t('apt_book_now') ?>
                                        </a>
                                    </div>
                                </div>

                                <div class="col-span-1 flex flex-col gap-1 h-full">
                                    <?php for ($i = 0; $i < 3; $i++): ?>
                                        <?php if (isset($galeria_imgs[$i])): ?>
                                            <div class="flex-1 relative overflow-hidden transition-opacity hover:opacity-80">
                                                <img src="<?= h($galeria_imgs[$i]) ?>" alt="<?= t('apt_photo') ?> <?= $i + 2 ?>" data-i18n-alt="apt_photo" data-alt-suffix="<?= $i + 2 ?>"
                                                    loading="lazy" decoding="async" width="300" height="200"
                                                    class="absolute inset-0 w-full h-full object-cover object-center">
                                            </div>
                                        <?php else: ?>
                                            <div class="flex-1 bg-white/5 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-white/10 text-lg" aria-hidden="true">image</span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <div class="text-[10px] font-bold text-gold-400 uppercase tracking-widest mb-1">
                                            <?= h($row['ubicacion']) ?>
                                        </div>
                                        <h3 class="text-xl font-bold text-white group-hover:text-gold-400 transition-colors">
                                            <?= h($aptTitle) ?>
                                        </h3>
                                    </div>
                                </div>

                                <div class="grid grid-cols-4 gap-2 mb-6">
                                    <div class="flex flex-col items-center gap-1 p-2 bg-white/5 rounded-2xl border border-white/5 hover:bg-white/10 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400 text-lg" aria-hidden="true">bed</span>
                                        <span class="text-[10px] text-neutral-300"><?= h($row['habitaciones']) ?> <span data-i18n="apt_rooms"><?= t('apt_rooms') ?></span></span>
                                    </div>
                                    <div class="flex flex-col items-center gap-1 p-2 bg-white/5 rounded-2xl border border-white/5 hover:bg-white/10 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400 text-lg" aria-hidden="true">shower</span>
                                        <span class="text-[10px] text-neutral-300"><?= h($row['banos']) ?> <span data-i18n="apt_baths"><?= t('apt_baths') ?></span></span>
                                    </div>
                                    <div class="flex flex-col items-center gap-1 p-2 bg-white/5 rounded-2xl border border-white/5 hover:bg-white/10 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400 text-lg" aria-hidden="true">groups</span>
                                        <span class="text-[10px] text-neutral-300"><?= h($row['capacidad']) ?> <span data-i18n="apt_people"><?= t('apt_people') ?></span></span>
                                    </div>
                                    <div class="flex flex-col items-center gap-1 p-2 bg-white/5 rounded-2xl border border-white/5 hover:bg-white/10 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400 text-lg" aria-hidden="true">single_bed</span>
                                        <span class="text-[10px] text-neutral-300"><?= h($row['cama']) ?> <span data-i18n="apt_beds"><?= t('apt_beds') ?></span></span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-5 border-t border-white/10">
                                    <div>
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-2xl font-black text-white">$<?= number_format((float) $row['precio'], 0, ',', '.') ?></span>
                                            <span class="text-neutral-400 text-[10px]" data-i18n="apt_night"><?= t('apt_night') ?></span>
                                        </div>
                                    </div>
                                    <a href="<?= h($aptLink) ?>"
                                        class="bg-gold-400/10 hover:bg-gold-300 text-gold-400 hover:text-white border border-gold-400/20 px-6 py-2.5 rounded-xl font-bold text-[11px] transition-all shadow-lg" data-i18n="apt_gallery">
                                        <?= t('apt_gallery') ?>
                                    </a>
                                </div>
                            </div>
                        </article>
                <?php
                    }
                    if ($stmtGaleria) {
                        $stmtGaleria->close();
                    }
                } else {
                    echo '<div class="w-full text-center py-20"><p class="text-neutral-500 text-lg italic" data-i18n="apt_none">' . t('apt_none') . '</p></div>';
                }
                ?>
            </div>
        </div>
    </section>


    <!-- Testimonios -->
    <?php include 'include/testimonios.php'; ?>

    <!-- mapa mundi -->
    <section class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] min-h-[500px] bg-[#0a0a0a] overflow-hidden" id="ubicacion">

        <article class="p-10 lg:p-16 flex flex-col justify-center order-2 lg:order-1">
            <header>
                <div class="flex items-center gap-2 text-gold-400 font-bold mb-6">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">location_on</span>
                    <span class="uppercase tracking-[0.3em] text-sm" data-i18n="loc_tag"><?= t('loc_tag') ?></span>
                </div>
                <h2 class="text-3xl lg:text-5xl font-bold mb-8 text-white leading-tight" data-i18n-html="loc_title_html">
                    <?= t_html('loc_title_html') ?>
                </h2>
            </header>

            <p class="text-neutral-400 mb-10 text-lg leading-relaxed max-w-xl" data-i18n-html="loc_desc_html">
                <?= t_html('loc_desc_html') ?>
            </p>

            <address class="not-italic mb-10 space-y-3 border-l-4 border-gold-400 pl-6 py-2 bg-gold-900/10 rounded-r-xl max-w-md">
                <p class="text-xl font-black text-white" data-i18n="loc_tower"><?= t('loc_tower') ?></p>
                <p class="text-lg text-neutral-300" data-i18n="loc_apt"><?= t('loc_apt') ?></p>
                <p class="text-sm text-neutral-400 uppercase tracking-[0.2em]" data-i18n="loc_city"><?= t('loc_city') ?></p>
            </address>

            <ul class="space-y-4 mb-10" role="list">
                <li class="flex items-center gap-4 group">
                    <div class="size-10 shrink-0 rounded-full bg-cyan-900/30 flex items-center justify-center text-cyan-400 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">beach_access</span>
                    </div>
                    <span class="text-neutral-300 font-medium text-base" data-i18n="loc_b1"><?= t('loc_b1') ?></span>
                </li>
                <li class="flex items-center gap-4 group">
                    <div class="size-10 shrink-0 rounded-full bg-green-900/30 flex items-center justify-center text-green-400 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">flight</span>
                    </div>
                    <span class="text-neutral-300 font-medium text-base" data-i18n="loc_b2"><?= t('loc_b2') ?></span>
                </li>
                <li class="flex items-center gap-4 group">
                    <div class="size-10 shrink-0 rounded-full bg-gold-900/30 flex items-center justify-center text-gold-400 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">restaurant</span>
                    </div>
                    <span class="text-neutral-300 font-medium text-base" data-i18n="loc_b3"><?= t('loc_b3') ?></span>
                </li>
            </ul>

            <a href="https://www.google.com/maps/place/Santamartabeachfront+-+Reserva+del+Mar+1/@11.1914198,-74.2311532,19z/data=!4m6!3m5!1s0x8ef45f0cefa29521:0x25c7f603ab64ade5!8m2!3d11.1914234!4d-74.2310167!16s%2Fg%2F11mznm5s9h?entry=ttu&g_ep=EgoyMDI2MDIwNC4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener" class="self-start px-10 py-4 bg-gold-400 text-black font-bold rounded-full hover:bg-gold-300 transition-all shadow-lg hover:shadow-gold-400/10 active:scale-95 text-center" data-i18n="loc_btn">
                <?= t('loc_btn') ?>
            </a>
        </article>

        <aside class="relative w-full min-h-[400px] lg:min-h-full order-1 lg:order-2">
            <div id="map-ubicacion" class="absolute inset-0 w-full h-full bg-[#0a0a0a]" role="img" data-i18n-aria="map_label" aria-label="<?= t('map_label') ?>"></div>

            <div class="absolute top-6 left-6 z-[1000] bg-[#0a0a0a]/90 px-4 py-2 rounded-2xl border border-white/10 backdrop-blur-md shadow-2xl">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-gold-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-gold-400"></span>
                    </span>
                    <p id="map-status" class="text-[9px] font-black text-white uppercase tracking-[0.2em] whitespace-nowrap"><?= t('map_init') ?></p>
                </div>
            </div>
        </aside>
    </section>

    <script>
        // ---------- Mapa: Leaflet y las fotos satelitales solo se cargan al acercarse a la sección ----------
        (function() {
            const mapEl = document.getElementById('map-ubicacion');
            if (!mapEl) return;

            function loadCss(href) {
                const l = document.createElement('link');
                l.rel = 'stylesheet';
                l.href = href;
                document.head.appendChild(l);
            }

            function loadScript(src) {
                return new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = src;
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            }

            let started = false;

            function startMap() {
                if (started) return;
                started = true;
                loadCss('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
                loadScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js').then(initMap).catch(() => {});
            }

            function initMap() {
                if (typeof L === 'undefined') return;
                const tr = (k) => (window.I18N ? I18N.t(k) : k);

                // Coordenadas verificadas de Reserva del Mar 1
                const coords = {
                    planeta: [20, 0],
                    colombia: [4.5709, -74.2973],
                    santaMarta: [11.2404, -74.1990],
                    reservaMar: [11.19142, -74.23102] // Ubicación exacta del edificio
                };

                const map = L.map('map-ubicacion', {
                    zoomControl: false,
                    attributionControl: false,
                    scrollWheelZoom: false,
                    dragging: false,
                    doubleClickZoom: false
                }).setView(coords.planeta, 2);

                // Capa Satelital (ESRI)
                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}').addTo(map);

                // Etiquetas (CartoDB) - Se ven mejor sobre el satélite
                L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager_only_labels/{z}/{x}/{y}{r}.png', {
                    opacity: 0.8
                }).addTo(map);

                const status = document.getElementById('map-status');
                const markerLayer = L.layerGroup().addTo(map);
                const wait = (ms) => new Promise(r => setTimeout(r, ms));

                // Texto del paso actual (se re-traduce si cambia el idioma)
                let currentStep = 'map_init';
                const setStep = (key) => {
                    currentStep = key;
                    status.innerText = tr(key);
                };
                if (window.I18N) I18N.onChange(() => {
                    status.innerText = tr(currentStep);
                });

                async function iniciarTour() {
                    while (true) {
                        // PASO 1: EL PLANETA
                        setStep('map_1');
                        markerLayer.clearLayers();
                        map.setView(coords.planeta, 2);
                        await wait(4000);

                        // PASO 2: COLOMBIA
                        setStep('map_2');
                        map.flyTo(coords.colombia, 6, { duration: 6 });
                        await wait(7000);

                        // PASO 3: SANTA MARTA
                        setStep('map_3');
                        map.flyTo(coords.santaMarta, 13, { duration: 5 });
                        await wait(6000);

                        // PASO 4: RESERVA DEL MAR (ZOOM FINAL)
                        setStep('map_4');
                        map.flyTo(coords.reservaMar, 18, { duration: 7 });
                        await wait(8000);

                        // Marcador final
                        L.marker(coords.reservaMar).addTo(markerLayer)
                            .bindPopup(`
                            <div style="text-align: center;">
                                <strong style="color: #e6c766;">Reserva del Mar 1</strong><br>
                                ${tr('map_popup')}<br>
                                <span style="font-size: 10px; opacity: 0.7;">Playa Salguero</span>
                            </div>
                        `)
                            .openPopup();

                        await wait(12000); // Pausa para ver el marcador
                    }
                }

                setTimeout(() => {
                    map.invalidateSize();
                    iniciarTour();
                }, 500);
            }

            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries) => {
                    if (entries.some(e => e.isIntersecting)) {
                        io.disconnect();
                        startMap();
                    }
                }, { rootMargin: '400px 0px' });
                io.observe(mapEl);
            } else {
                window.addEventListener('load', startMap);
            }
        })();
    </script>

    <style>
        .leaflet-tile-container {
            filter: contrast(1.05) brightness(0.9);
        }

        .leaflet-popup-content-wrapper {
            background: #0a0a0a !important;
            color: white !important;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .leaflet-popup-tip {
            background: #0a0a0a !important;
        }
    </style>

    <!-- footer -->
    <footer class="bg-[#0a0a0a] text-white pt-10 pb-10 mt-[-2rem]" id="contacto">
        <div class="max-w-7xl mx-auto px-6 md:px-10">

            <!-- CONTENIDO PRINCIPAL -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-y-14 gap-x-10 xl:gap-x-16 py-16 items-start border-t border-white/5">

                <!-- LOGO -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start text-center md:text-left">
                    <a href="/" class="flex items-center gap-1 group w-fit mb-6">

                        <div class="w-24 h-24 md:w-32 md:h-32 shrink-0">
                            <picture>
                                <source srcset="/public/img/logo-def-Photoroom.webp" type="image/webp">
                                <img
                                    src="/public/img/logo-def-Photoroom.png"
                                    alt="Santamarta Beachfront"
                                    width="128" height="128"
                                    loading="lazy" decoding="async"
                                    class="w-full h-full object-contain">
                            </picture>
                        </div>

                        <span class="text-xl md:text-2xl font-bold text-white tracking-tighter -ml-2 md:-ml-4">
                            Santamarta<span class="text-gold-400">beachfront</span>
                        </span>

                    </a>

                    <p
                        class="text-neutral-300 text-sm leading-relaxed max-w-xs md:pl-5 md:border-l md:border-gold-400/20"
                        data-i18n="footer-desc">
                        <?= t('footer-desc') ?>
                    </p>
                </section>


                <!-- CONTACTO -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start">

                    <h2
                        class="font-bold mb-8 text-white uppercase tracking-widest text-xs"
                        data-i18n="footer-contact-title">
                        <?= t('footer-contact-title') ?>
                    </h2>

                    <address class="not-italic">

                        <ul class="space-y-5 text-sm text-neutral-300 text-center md:text-left">

                            <li>
                                <a
                                    href="mailto:17clouds@gmail.com"
                                    class="flex items-center justify-center md:justify-start gap-3 hover:text-gold-400 transition-colors">
                                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">mail</span>
                                    17clouds@gmail.com
                                </a>
                            </li>

                            <li>
                                <a
                                    href="https://wa.me/573183813381"
                                    target="_blank" rel="noopener"
                                    class="flex items-center justify-center md:justify-start gap-3 hover:text-gold-400 transition-colors">
                                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">call</span>
                                    +57 318 3813381
                                </a>
                            </li>

                            <li class="flex items-start justify-center md:justify-start gap-3">

                                <span class="material-symbols-outlined text-gold-400 shrink-0" aria-hidden="true">location_on</span>

                                <span>
                                    <span data-i18n="foo_addr_apt"><?= t('foo_addr_apt') ?></span><br>
                                    <span data-i18n="foo_addr_street"><?= t('foo_addr_street') ?></span><br>
                                    <span data-i18n="foo_country"><?= t('foo_country') ?></span>
                                </span>

                            </li>

                        </ul>

                    </address>

                </section>


                <!-- REDES SOCIALES -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start">

                    <h2
                        class="font-bold mb-8 text-white uppercase tracking-wider text-xs"
                        data-i18n="foo_social_title">
                        <?= t('foo_social_title') ?>
                    </h2>

                    <nav data-i18n-aria="aria_social" aria-label="<?= t('aria_social') ?>">

                        <!-- Íconos en SVG: evita descargar Font Awesome completo (mismo aspecto) -->
                        <ul class="flex gap-4 list-none p-0">

                            <li>
                                <a
                                    class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                    href="#"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Instagram">
                                    <svg class="w-5 h-5 text-neutral-300 group-hover:text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63a5.9 5.9 0 0 0-2.13 1.38A5.9 5.9 0 0 0 .63 4.14C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.31.79.72 1.46 1.38 2.13a5.9 5.9 0 0 0 2.13 1.38c.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.9 5.9 0 0 0 2.13-1.38 5.9 5.9 0 0 0 1.38-2.13c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.9 5.9 0 0 0-1.38-2.13A5.9 5.9 0 0 0 19.86.63C19.1.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.85a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/></svg>
                                </a>
                            </li>

                            <li>
                                <a
                                    class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                    href="#"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="X (Twitter)">
                                    <svg class="w-5 h-5 text-neutral-300 group-hover:text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.9 1.15h3.68l-8.04 9.19L24 22.85h-7.4l-5.8-7.58-6.64 7.58H.48l8.6-9.83L0 1.15h7.59l5.24 6.93 6.07-6.93zm-1.29 19.5h2.04L6.48 3.24H4.3l13.31 17.41z"/></svg>
                                </a>
                            </li>

                            <li>
                                <a
                                    class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                    href="#"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="TikTok">
                                    <svg class="w-5 h-5 text-neutral-300 group-hover:text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                </a>
                            </li>

                        </ul>

                    </nav>

                </section>


                <!-- QR / RESEÑAS -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start text-center lg:text-left">

                    <h2 class="font-bold mb-5 text-white uppercase tracking-wider text-xs" data-i18n="qr_title">
                        <?= t('qr_title') ?>
                    </h2>

                    <div class="bg-white p-3 rounded-2xl shadow-xl">
                        <div id="qrcode-footer" role="img" aria-label="<?= t('qr_title') ?>" data-i18n-aria="qr_title"></div>
                    </div>

                    <p class="text-neutral-300 text-xs leading-relaxed mt-4 max-w-[180px]">
                        <span data-i18n="qr_desc_1"><?= t('qr_desc_1') ?></span>
                        <span class="text-gold-400 font-semibold" data-i18n="qr_desc_2">
                            <?= t('qr_desc_2') ?>
                        </span>
                    </p>

                </section>

            </div>


            <!-- PARTE INFERIOR -->
            <aside
                class="flex flex-col md:flex-row justify-between items-center pt-8 border-t border-neutral-800 text-xs text-neutral-400 text-center gap-4">

                <p>
                    ©
                    <time id="current-year" datetime="<?= date('Y') ?>"><?= date('Y') ?></time>
                    Santamarta Beachfront.

                    <span data-i18n="foo_rights"><?= t('foo_rights') ?></span>
                    |
                    <span data-i18n="foo_made"><?= t('foo_made') ?></span>
                    <a
                        href="https://richardcastiblanco.xyz/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-bold hover:text-white">
                        Richard Castiblanco
                    </a>
                </p>


                <nav data-i18n-aria="aria_legal" aria-label="<?= t('aria_legal') ?>">

                    <ul class="flex flex-wrap justify-center gap-x-8 gap-y-3 list-none p-0">

                        <li>
                            <a
                                class="hover:text-white transition-colors"
                                href="/php/politica-terminos/politica-privacidad.php"
                                data-i18n="foo_privacy">
                                <?= t('foo_privacy') ?>
                            </a>
                        </li>

                        <li>
                            <a
                                class="hover:text-white transition-colors"
                                href="/php/politica-terminos/politica-privacidad.php"
                                data-i18n="foo_terms">
                                <?= t('foo_terms') ?>
                            </a>
                        </li>

                    </ul>

                </nav>

            </aside>

        </div>

    </footer>

    <!-- LIBRERÍA QR (diferida) -->

    <!-- GENERACIÓN DEL QR: la librería se descarga y el código se dibuja al acercarse al pie de página -->
    <script>
        (function() {
            const qrContainer = document.getElementById("qrcode-footer");
            if (!qrContainer) return;
            let started = false;
            function loadQr() {
                if (started) return;
                started = true;
                const s = document.createElement("script");
                s.src = "https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js";
                s.onload = drawQr;
                document.head.appendChild(s);
            }
            if ("IntersectionObserver" in window) {
                const io = new IntersectionObserver((entries) => {
                    if (entries.some((e) => e.isIntersecting)) {
                        io.disconnect();
                        loadQr();
                    }
                }, { rootMargin: "600px" });
                io.observe(qrContainer);
            } else {
                window.addEventListener("load", loadQr);
            }

            function drawQr() {
            if (typeof QRCode !== "undefined") {
                new QRCode(qrContainer, {
                    text: "https://share.google/7p47kpoNR6FN3WJRe",
                    width: 150,
                    height: 150,
                    colorDark: "#0a0a0a",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
                // La imagen que crea la librería es decorativa (el contenedor ya tiene su descripción)
                // (No tocar width/height del <canvas>: cambiarlos borra el código QR dibujado)
                qrContainer.querySelectorAll("img, canvas").forEach(function(el) {
                    if (el.tagName === "IMG") {
                        el.setAttribute("width", "150");
                        el.setAttribute("height", "150");
                        el.setAttribute("alt", "");
                    }
                    el.setAttribute("aria-hidden", "true");
                    el.removeAttribute("title");
                });
                qrContainer.removeAttribute("title");
            }
            }
        })();
    </script>

    <!-- scripts -->
    <script src="/js/main.js?v=<?= filemtime(__DIR__ . '/js/main.js') ?>" defer></script>

</body>

</html>
