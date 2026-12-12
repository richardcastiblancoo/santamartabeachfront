<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

/*
 * Index principal – un solo archivo para los 5 idiomas (PHP 8.5).
 * Idioma: ?lang=xx → cookie "lang" → español. El cambio de idioma en la
 * página se hace con js/i18n.js sin recargar.
 */
require_once APP_DIR . '/Lang/i18n.php';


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
    <script src="/js/pages/index-1.js?v=<?= @filemtime(APP_ROOT . '/js/pages/index-1.js') ?: 1 ?>"></script>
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
    <link rel="preload" as="image" href="/public/img/santa-marta-frente-al-mar-movil.webp" media="(max-width: 640px) and (orientation: portrait)" fetchpriority="high">
    <link rel="preload" as="image" imagesrcset="/public/img/santa-marta-frente-al-mar-1280.webp 1280w, /public/img/santa-marta-frente-al-mar-1920.webp 1920w" imagesizes="100vw" media="(min-width: 641px), (orientation: landscape)" fetchpriority="high">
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" media="print" data-async-css>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css" media="print" data-async-css>

    <!-- Estilos de Tailwind ya compilados (antes los generaba cdn.tailwindcss.com en el navegador
         y bloqueaban la primera pintura). Para regenerarlos: cd build && npm run build:css -->
    <style><?php readfile(__DIR__ . '/css/tailwind.min.css'); ?></style>

    <!-- Cloudflare Web Analytics -->
    <script defer src='https://static.cloudflareinsights.com/beacon.min.js' data-cf-beacon='{"token": "473ac65f42a8432db09ab53c959051d5"}'></script>

    <!-- Idioma actual para el cambio sin recarga -->
    <?= page_data('__I18N__', ['lang' => $lang, 'dict' => i18n_strings()[$lang]]) ?>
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

    <script src="/js/pages/index-3.js?v=<?= @filemtime(APP_ROOT . '/js/pages/index-3.js') ?: 1 ?>"></script>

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
    <?php include APP_DIR . '/Views/partials/header.php'; ?>


    <!-- amenidades -->
    <?php include APP_DIR . '/Views/partials/servicios_ofrecidos.php'; ?>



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
                                <button data-action="changeMonth" data-args="[-1]" type="button" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_prev" aria-label="<?= t('av_prev') ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                                </button>
                                <p id="month1-name" class="text-white text-base font-bold text-center w-full capitalize"></p>
                                <div class="md:hidden"> <button data-action="changeMonth" data-args="[1]" type="button" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_next" aria-label="<?= t('av_next') ?>">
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
                                <button data-action="changeMonth" data-args="[1]" type="button" class="hover:bg-neutral-700 text-white rounded-full p-1 transition-colors" data-i18n-aria="av_next" aria-label="<?= t('av_next') ?>">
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
    <section class="relative py-24 md:py-32 bg-[#0a0a0a] overflow-hidden" id="apartamentos">
        <!-- Resplandor dorado de fondo -->
        <div class="pointer-events-none absolute left-1/2 top-24 -translate-x-1/2 h-[520px] w-[min(1100px,100%)] rounded-full bg-gold-400/[0.05] blur-3xl" aria-hidden="true"></div>

        <header class="relative px-6 md:px-20 mb-14 md:mb-16 text-center">
            <div class="flex items-center justify-center gap-4 mb-5">
                <span class="h-px w-10 sm:w-16 bg-gradient-to-r from-transparent to-gold-400/80" aria-hidden="true"></span>
                <span class="text-[11px] font-bold uppercase tracking-[0.35em] text-gold-400" data-i18n="apt_eyebrow"><?= t('apt_eyebrow') ?></span>
                <span class="h-px w-10 sm:w-16 bg-gradient-to-l from-transparent to-gold-400/80" aria-hidden="true"></span>
            </div>
            <h2 class="text-4xl md:text-5xl font-bold text-white leading-tight" data-i18n="apt_title"><?= t('apt_title') ?></h2>
            <p class="mt-4 text-neutral-400 text-base md:text-lg font-light max-w-xl mx-auto" data-i18n="apt_sub"><?= t('apt_sub') ?></p>
        </header>

        <div class="relative z-10 max-w-7xl mx-auto">
            <?php
            $sql = "SELECT a.*, COALESCE(AVG(r.calificacion), 0) AS promedio_calificacion, COUNT(r.id) AS total_resenas
                FROM apartamentos a
                LEFT JOIN resenas r ON a.id = r.apartamento_id
                GROUP BY a.id
                ORDER BY a.fecha_creacion DESC LIMIT 6";
            $apartamentos = pdo()->query($sql)->fetchAll();

            if (count($apartamentos) > 0) {
                $stmtGaleria = pdo()->prepare("SELECT ruta FROM galeria_apartamentos WHERE apartamento_id = ? AND tipo = 'imagen' ORDER BY orden ASC LIMIT 3");
            ?>
                <?php
                // Un solo apartamento: tarjeta grande y horizontal (galería + ficha).
                // Dos o más: tarjetas verticales de izquierda a derecha, algo más pequeñas; en el celular se deslizan.
                $unSolo = count($apartamentos) === 1;
                ?>
                <div class="<?= $unSolo
                    ? 'px-4 md:px-8'
                    : 'flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-pl-4 px-4 pb-10 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:mx-auto md:max-w-6xl md:flex-wrap md:justify-center md:gap-6 md:overflow-visible md:px-8 md:pb-0 lg:gap-10' ?>">
                    <?php
                    foreach ($apartamentos as $row) {
                        $aptId = (int) $row['id'];
                        $galeria_imgs = [];
                        $stmtGaleria->execute([$aptId]);
                        while ($img = $stmtGaleria->fetch()) {
                            $galeria_imgs[] = aptImage((string) $img['ruta']);
                        }
                        $aptTitle = (string) $row['titulo'];
                        $aptLink  = $row['slug'] ? '/apartamento/' . rawurlencode((string) $row['slug']) : '/php/reserva-apartamento/apartamento.php?id=' . $aptId;
                        $tieneResenas = (int) $row['total_resenas'] > 0;
                        $amenidades = [
                            ['bed', $row['habitaciones'], 'apt_rooms'],
                            ['shower', $row['banos'], 'apt_baths'],
                            ['groups', $row['capacidad'], 'apt_people'],
                            ['single_bed', $row['cama'], 'apt_beds'],
                        ];
                    ?>
                        <?php if ($unSolo): ?>
                    <article class="group relative grid lg:grid-cols-12 rounded-[2rem] bg-gradient-to-br from-[#171613] via-[#121212] to-[#0d0d0d] border border-[#2d2920] hover:border-gold-400/40 shadow-[0_40px_90px_-30px_rgba(0,0,0,0.9)] transition-colors duration-500 overflow-hidden">
                        <!-- Línea dorada superior -->
                        <span class="absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-gold-400/60 to-transparent" aria-hidden="true"></span>

                        <!-- Galería en mosaico -->
                        <div class="lg:col-span-7 p-3 sm:p-4">
                            <div class="grid grid-cols-3 grid-rows-3 gap-3 h-72 sm:h-[26rem] lg:h-full lg:min-h-[30rem]">
                                <a href="<?= h($aptLink) ?>" class="relative col-span-3 sm:col-span-2 row-span-3 rounded-[1.5rem] overflow-hidden bg-[#1b1a17]">
                                    <img src="<?= h(aptImage((string) $row['imagen_principal'])) ?>"
                                        alt="<?= h($aptTitle) ?>"
                                        loading="lazy" decoding="async" width="900" height="600"
                                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-105">
                                    <span class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/0 to-black/20" aria-hidden="true"></span>
                                    <span class="absolute top-4 left-4 flex items-center gap-1.5 rounded-full bg-black/60 backdrop-blur-md border border-gold-400/30 px-3.5 py-1.5 text-[11px] font-bold tracking-wide text-white">
                                        <span class="material-symbols-outlined text-gold-400 text-sm" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">star</span>
                                        <?php if ($tieneResenas): ?>
                                            <?= number_format((float) $row['promedio_calificacion'], 1) ?>
                                        <?php else: ?>
                                            <span class="uppercase tracking-[0.2em] text-gold-300" data-i18n="apt_new"><?= t('apt_new') ?></span>
                                        <?php endif; ?>
                                    </span>
                                </a>

                                <?php for ($i = 0; $i < 3; $i++): ?>
                                    <div class="hidden sm:block relative rounded-2xl overflow-hidden bg-[#1b1a17]">
                                        <?php if (isset($galeria_imgs[$i])): ?>
                                            <img src="<?= h($galeria_imgs[$i]) ?>" alt="<?= t('apt_photo') ?> <?= $i + 2 ?>" data-i18n-alt="apt_photo" data-alt-suffix="<?= $i + 2 ?>"
                                                loading="lazy" decoding="async" width="300" height="200"
                                                class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 hover:scale-110">
                                        <?php else: ?>
                                            <span class="absolute inset-0 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-white/10 text-lg" aria-hidden="true">image</span>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($i === 2): ?>
                                            <a href="<?= h($aptLink) ?>" class="absolute inset-0 flex items-center justify-center bg-black/55 hover:bg-black/40 transition-colors">
                                                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-white border-b border-gold-400 pb-1" data-i18n="apt_gallery"><?= t('apt_gallery') ?></span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Ficha -->
                        <div class="lg:col-span-5 flex flex-col px-6 pb-8 pt-4 sm:px-10 sm:pb-10 lg:pl-6 lg:pr-12 lg:py-12">
                            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-gold-400 leading-relaxed"><?= h($row['ubicacion']) ?></p>
                            <h3 class="mt-3 font-serif text-3xl md:text-4xl font-bold text-white leading-tight">
                                <a href="<?= h($aptLink) ?>" class="hover:text-gold-300 transition-colors"><?= h($aptTitle) ?></a>
                            </h3>
                            <span class="block w-12 h-px bg-gold-400 my-7" aria-hidden="true"></span>

                            <ul class="grid grid-cols-2 gap-px rounded-2xl overflow-hidden border border-[#2d2920] bg-[#2d2920]">
                                <?php foreach ($amenidades as [$icono, $valor, $clave]): ?>
                                    <li class="flex flex-col items-start gap-2.5 sm:flex-row sm:items-center sm:gap-3 bg-[#131313] px-4 py-4">
                                        <span class="flex size-9 sm:size-10 flex-none items-center justify-center rounded-full border border-gold-400/30 bg-gold-400/[0.07]">
                                            <span class="material-symbols-outlined text-gold-400 text-[20px]" aria-hidden="true"><?= $icono ?></span>
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <span class="block text-lg font-bold text-white"><?= h($valor) ?></span>
                                            <span class="block text-[10px] font-semibold uppercase tracking-[0.12em] sm:tracking-[0.15em] text-neutral-400" data-i18n="<?= $clave ?>"><?= t($clave) ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="mt-auto pt-9">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-neutral-500" data-i18n="apt_from"><?= t('apt_from') ?></p>
                                <p class="mt-1 flex items-baseline gap-2">
                                    <span class="font-serif text-4xl md:text-[2.75rem] font-bold text-gold-300">$<?= number_format((float) $row['precio'], 0, ',', '.') ?></span>
                                    <span class="text-sm text-neutral-400" data-i18n="apt_night"><?= t('apt_night') ?></span>
                                </p>
                                <div class="mt-7 flex flex-col sm:flex-row gap-3">
                                    <a href="<?= h($aptLink) ?>" class="flex-1 text-center whitespace-nowrap rounded-full bg-gold-400 hover:bg-gold-300 px-5 py-4 text-xs font-extrabold uppercase tracking-[0.16em] text-black shadow-lg shadow-gold-400/10 transition-colors" data-i18n="apt_book_now"><?= t('apt_book_now') ?></a>
                                    <a href="<?= h($aptLink) ?>" class="flex-1 text-center whitespace-nowrap rounded-full border border-gold-400/40 hover:border-gold-400 hover:bg-gold-400/10 px-5 py-4 text-xs font-bold uppercase tracking-[0.16em] text-gold-300 transition-colors" data-i18n="apt_gallery"><?= t('apt_gallery') ?></a>
                                </div>
                            </div>
                        </div>
                    </article>
                        <?php else: ?>
                        <article class="group relative flex w-[85%] sm:w-[70%] flex-none snap-start flex-col overflow-hidden rounded-[1.75rem] border border-[#2d2920] bg-gradient-to-b from-[#171613] via-[#121212] to-[#0d0d0d] shadow-[0_40px_90px_-30px_rgba(0,0,0,0.9)] hover:border-gold-400/40 transition-colors duration-500 md:w-[calc(50%-0.75rem)] lg:w-[calc(50%-1.25rem)]">
                            <!-- Línea dorada superior -->
                            <span class="absolute inset-x-10 top-0 z-10 h-px bg-gradient-to-r from-transparent via-gold-400/60 to-transparent" aria-hidden="true"></span>

                            <!-- Galería: foto principal y tres miniaturas -->
                            <div class="p-3">
                                <a href="<?= h($aptLink) ?>" class="relative block aspect-[16/10] overflow-hidden rounded-[1.25rem] bg-[#1b1a17]">
                                    <img src="<?= h(aptImage((string) $row['imagen_principal'])) ?>"
                                        alt="<?= h($aptTitle) ?>"
                                        loading="lazy" decoding="async" width="900" height="600"
                                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-105">
                                    <span class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/0 to-black/20" aria-hidden="true"></span>
                                    <span class="absolute top-4 left-4 flex items-center gap-1.5 rounded-full bg-black/60 backdrop-blur-md border border-gold-400/30 px-3.5 py-1.5 text-[11px] font-bold tracking-wide text-white">
                                        <span class="material-symbols-outlined text-gold-400 text-sm" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">star</span>
                                        <?php if ($tieneResenas): ?>
                                            <?= number_format((float) $row['promedio_calificacion'], 1) ?>
                                        <?php else: ?>
                                            <span class="uppercase tracking-[0.2em] text-gold-300" data-i18n="apt_new"><?= t('apt_new') ?></span>
                                        <?php endif; ?>
                                    </span>
                                </a>

                                <div class="mt-3 grid grid-cols-3 gap-3">
                                    <?php for ($i = 0; $i < 3; $i++): ?>
                                        <div class="relative h-16 sm:h-20 overflow-hidden rounded-xl bg-[#1b1a17]">
                                            <?php if (isset($galeria_imgs[$i])): ?>
                                                <img src="<?= h($galeria_imgs[$i]) ?>" alt="<?= t('apt_photo') ?> <?= $i + 2 ?>" data-i18n-alt="apt_photo" data-alt-suffix="<?= $i + 2 ?>"
                                                    loading="lazy" decoding="async" width="300" height="200"
                                                    class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 hover:scale-110">
                                            <?php else: ?>
                                                <span class="absolute inset-0 flex items-center justify-center">
                                                    <span class="material-symbols-outlined text-white/10 text-lg" aria-hidden="true">image</span>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($i === 2): ?>
                                                <a href="<?= h($aptLink) ?>" class="absolute inset-0 flex items-center justify-center bg-black/55 hover:bg-black/40 transition-colors">
                                                    <span class="whitespace-nowrap text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.15em] text-white border-b border-gold-400 pb-0.5" data-i18n="apt_gallery"><?= t('apt_gallery') ?></span>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <!-- Ficha -->
                            <div class="flex flex-1 flex-col px-5 pb-7 pt-4 sm:px-7 sm:pb-8">
                                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-gold-400 leading-relaxed"><?= h($row['ubicacion']) ?></p>
                                <h3 class="mt-2.5 font-serif text-2xl sm:text-3xl font-bold text-white leading-tight">
                                    <a href="<?= h($aptLink) ?>" class="hover:text-gold-300 transition-colors"><?= h($aptTitle) ?></a>
                                </h3>
                                <span class="block w-12 h-px bg-gold-400 my-6" aria-hidden="true"></span>

                                <ul class="grid grid-cols-2 gap-px rounded-2xl overflow-hidden border border-[#2d2920] bg-[#2d2920]">
                                    <?php foreach ($amenidades as [$icono, $valor, $clave]): ?>
                                        <li class="flex flex-col items-start gap-2 bg-[#131313] px-3.5 py-3.5 sm:px-4 lg:flex-row lg:items-center lg:gap-3">
                                            <span class="flex size-9 flex-none items-center justify-center rounded-full border border-gold-400/30 bg-gold-400/[0.07]">
                                                <span class="material-symbols-outlined text-gold-400 text-[20px]" aria-hidden="true"><?= $icono ?></span>
                                            </span>
                                            <div class="min-w-0 leading-tight">
                                                <span class="block text-lg font-bold text-white"><?= h($valor) ?></span>
                                                <span class="block text-[10px] font-semibold uppercase tracking-[0.12em] text-neutral-400" data-i18n="<?= $clave ?>"><?= t($clave) ?></span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="mt-auto pt-8">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-neutral-500" data-i18n="apt_from"><?= t('apt_from') ?></p>
                                    <p class="mt-1 flex items-baseline gap-2">
                                        <span class="font-serif text-3xl sm:text-4xl font-bold text-gold-300">$<?= number_format((float) $row['precio'], 0, ',', '.') ?></span>
                                        <span class="text-sm text-neutral-400" data-i18n="apt_night"><?= t('apt_night') ?></span>
                                    </p>
                                    <div class="mt-6 flex flex-col gap-3 lg:flex-row">
                                        <a href="<?= h($aptLink) ?>" class="flex-1 text-center whitespace-nowrap rounded-full bg-gold-400 hover:bg-gold-300 px-5 py-4 text-xs font-extrabold uppercase tracking-[0.16em] text-black shadow-lg shadow-gold-400/10 transition-colors" data-i18n="apt_book_now"><?= t('apt_book_now') ?></a>
                                        <a href="<?= h($aptLink) ?>" class="hidden lg:block flex-1 text-center whitespace-nowrap rounded-full border border-gold-400/40 hover:border-gold-400 hover:bg-gold-400/10 px-5 py-4 text-xs font-bold uppercase tracking-[0.16em] text-gold-300 transition-colors" data-i18n="apt_gallery"><?= t('apt_gallery') ?></a>
                                    </div>
                                </div>
                            </div>
                        </article>
                        <?php endif; ?>
                    <?php } ?>
                </div>
            <?php
            } else {
                echo '<div class="w-full text-center py-20 px-4"><p class="text-neutral-500 text-lg italic" data-i18n="apt_none">' . t('apt_none') . '</p></div>';
            }
            ?>
        </div>
    </section>


    <!-- Testimonios -->
    <?php include APP_DIR . '/Views/partials/testimonios.php'; ?>

    <!-- mapa mundi -->
    <section class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] min-h-[500px] bg-[#0a0a0a] overflow-hidden" id="ubicacion">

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

        <!-- Globo 3D: Planeta Tierra → Latinoamérica → Colombia → Santa Marta → Reserva del Mar 1 (js/pages/index-4.js) -->
        <aside id="globo" class="relative w-full min-h-[520px] sm:min-h-[560px] lg:min-h-full order-1 lg:order-2 overflow-hidden">
            <div id="map-ubicacion" class="absolute inset-0" role="img" data-i18n-aria="map_label" aria-label="<?= t('map_label') ?>"></div>
            <div class="globo-vineta pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <!-- Paso actual -->
            <div class="absolute top-5 left-5 sm:top-6 sm:left-6 z-10 flex items-center gap-3 rounded-full border border-white/10 bg-black/60 px-4 py-2 backdrop-blur-md">
                <span class="relative flex size-2" aria-hidden="true">
                    <span class="motion-safe:animate-ping absolute inline-flex size-full rounded-full bg-gold-400 opacity-75"></span>
                    <span class="relative inline-flex size-2 rounded-full bg-gold-400"></span>
                </span>
                <span id="map-step-num" class="hidden text-[10px] font-bold tabular-nums tracking-[0.2em] text-gold-400" aria-hidden="true"></span>
                <span id="map-step-sep" class="hidden h-3 w-px bg-white/15" aria-hidden="true"></span>
                <p id="map-status" class="text-[10px] font-bold uppercase tracking-[0.25em] text-white whitespace-nowrap" aria-live="polite"><?= t('map_init') ?></p>
            </div>

            <!-- Coordenadas del centro del mapa, en vivo -->
            <p id="map-coords" class="absolute right-6 bottom-[5.5rem] z-10 hidden sm:block font-mono text-[10px] tabular-nums tracking-[0.18em] text-neutral-400" aria-hidden="true"></p>

            <!-- Tarjeta del destino (aparece al llegar) -->
            <div id="map-card" class="globo-card absolute left-5 right-5 bottom-14 sm:bottom-[5.5rem] z-10 sm:left-6 sm:right-auto sm:w-80 rounded-2xl border border-gold-400/30 bg-black/70 p-5 backdrop-blur-md">
                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-gold-400" data-i18n="map_dest_tag"><?= t('map_dest_tag') ?></p>
                <p class="mt-2 font-serif text-2xl font-bold text-white">Reserva del Mar 1</p>
                <p class="mt-1 text-sm text-neutral-300" data-i18n="map_popup"><?= t('map_popup') ?></p>
                <p class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-[10px] uppercase tracking-[0.2em] text-neutral-500">
                    <span>Playa Salguero · Santa Marta</span>
                    <span id="map-card-coords" class="font-mono tabular-nums tracking-[0.12em]"></span>
                </p>
                <button id="map-replay" type="button" class="mt-4 inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.2em] text-gold-300 hover:text-gold-200 transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                    <span data-i18n="map_replay"><?= t('map_replay') ?></span>
                </button>
            </div>

            <p id="map-fallback" class="hidden absolute inset-x-0 top-1/2 z-10 -translate-y-1/2 px-8 text-center text-sm text-neutral-400" data-i18n="map_fallback"><?= t('map_fallback') ?></p>

            <!-- Línea de tiempo del recorrido -->
            <div class="absolute inset-x-5 bottom-6 z-10 sm:inset-x-10" aria-hidden="true">
                <div class="relative">
                    <span class="absolute left-[10%] right-[10%] top-[3px] h-px bg-white/15"></span>
                    <span id="map-progress" class="globo-progress absolute left-[10%] top-[3px] h-px bg-gold-400"></span>
                    <ol id="map-steps" class="relative grid grid-cols-5">
                        <?php foreach (['map_1', 'map_2', 'map_3', 'map_4', 'map_5'] as $paso): ?>
                            <li class="globo-step flex flex-col items-center gap-2.5">
                                <span class="globo-dot"></span>
                                <span class="globo-label hidden sm:block px-1 text-center text-[9px] font-bold uppercase leading-snug tracking-[0.18em]" data-i18n="<?= $paso ?>"><?= t($paso) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        </aside>
    </section>

    <script src="/js/pages/index-4.js?v=<?= @filemtime(APP_ROOT . '/js/pages/index-4.js') ?: 1 ?>"></script>

    <style>
        /* ---------- Globo 3D de la sección Ubicación ---------- */
        #globo {
            background:
                radial-gradient(ellipse 55% 50% at 50% 46%, rgba(212, 175, 55, .11), rgba(212, 175, 55, .035) 45%, transparent 72%),
                #060606;
        }
        /* Con id: la hoja de MapLibre pone .maplibregl-map { position: relative } y anularía el absolute */
        #map-ubicacion { position: absolute; inset: 0; opacity: 0; transition: opacity 1.4s ease; }
        #map-ubicacion.is-ready { opacity: 1; }
        .globo-vineta { box-shadow: inset 0 0 120px 40px #0a0a0a; }

        .globo-card {
            opacity: 0; visibility: hidden; transform: translateY(14px);
            transition: opacity .7s ease, transform .7s ease, visibility 0s linear .7s;
        }
        .globo-card.is-visible { opacity: 1; visibility: visible; transform: none; transition-delay: 0s; }

        .globo-progress { width: 0; box-shadow: 0 0 10px rgba(212, 175, 55, .7); transition: width 1.4s cubic-bezier(.65, 0, .35, 1); }
        .globo-dot {
            width: 7px; height: 7px; border-radius: 9999px; background: #0a0a0a;
            border: 1px solid rgba(212, 175, 55, .45); transition: background .5s, box-shadow .5s, border-color .5s;
        }
        .globo-label { color: #6b6559; transition: color .5s; }
        .globo-step.is-done .globo-dot { background: rgba(212, 175, 55, .75); border-color: transparent; }
        .globo-step.is-done .globo-label { color: #a9a191; }
        .globo-step.is-active .globo-dot { background: #d4af37; border-color: transparent; box-shadow: 0 0 0 4px rgba(212, 175, 55, .18), 0 0 14px rgba(212, 175, 55, .65); }
        .globo-step.is-active .globo-label { color: #fff; }

        /* Marcadores dentro del mapa (los crea js/pages/index-4.js) */
        /* MapLibre controla la opacidad del marcador; se oculta el contenido interior */
        .globo-pin { pointer-events: none; }
        .globo-pin .globo-pin-inner { opacity: 0; transition: opacity .8s ease; }
        .globo-pin.is-visible .globo-pin-inner { opacity: 1; }
        .globo-pin-inner { position: relative; width: 12px; height: 12px; }
        .globo-pin-dot { position: absolute; inset: 0; border-radius: 9999px; background: #d4af37; box-shadow: 0 0 12px rgba(212, 175, 55, .9); }
        .globo-pin-ring { position: absolute; inset: -6px; border-radius: 9999px; border: 1px solid rgba(212, 175, 55, .8); animation: globo-pulso 2.4s ease-out infinite; }
        .globo-pin-ring + .globo-pin-ring { animation-delay: 1.2s; }
        .globo-pin-tag {
            position: absolute; left: 22px; top: 50%; transform: translateY(-50%); white-space: nowrap;
            font-size: 10px; font-weight: 700; letter-spacing: .3em; text-transform: uppercase; color: #e6c766;
            text-shadow: 0 1px 8px rgba(0, 0, 0, .9);
        }
        .globo-pin--pais .globo-pin-inner { width: 0; height: 0; }
        .globo-pin--pais .globo-pin-dot, .globo-pin--pais .globo-pin-ring { display: none; }
        .globo-pin--pais .globo-pin-tag {
            left: 0; transform: translate(-50%, -50%); font-family: "Playfair Display", Georgia, serif;
            font-size: 22px; font-weight: 700; letter-spacing: .12em; text-transform: none; color: #f3e3a9;
        }
        .globo-pin--destino .globo-pin-inner { width: 16px; height: 16px; }
        .globo-pin--destino .globo-pin-ring { inset: -14px; border-width: 1.5px; }
        @keyframes globo-pulso { from { transform: scale(.4); opacity: 1; } to { transform: scale(2.6); opacity: 0; } }

        /* Atribución obligatoria de OpenStreetMap / OpenFreeMap, en tema oscuro */
        #globo .maplibregl-ctrl-attrib { background: rgba(0, 0, 0, .55); color: #8f8778; font-size: 10px; }
        #globo .maplibregl-ctrl-attrib a { color: #c9c2b2; }
        #globo .maplibregl-ctrl-attrib-button { filter: invert(1) opacity(.55); }
        #globo .maplibregl-ctrl-top-right { top: 14px; right: 14px; }

        @media (prefers-reduced-motion: reduce) {
            .globo-pin-ring { animation: none; opacity: .5; }
            #map-ubicacion, .globo-card, .globo-progress, .globo-pin .globo-pin-inner { transition: none; }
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
    <script src="/js/pages/index-5.js?v=<?= @filemtime(APP_ROOT . '/js/pages/index-5.js') ?: 1 ?>"></script>

    <!-- scripts -->
    <script src="/js/main.js?v=<?= filemtime(__DIR__ . '/js/main.js') ?>" defer></script>

</body>

</html>
