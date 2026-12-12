<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

/*
 * Lugares recomendados (gastronomía) – Santamarta Beachfront
 * Compatible con PHP 8.5.
 * Las tarjetas se generan en el servidor (en español) para que se vean de
 * inmediato, sin esperar a JavaScript. El script solo cambia los textos al
 * elegir otro idioma.
 */

// e() (escapar HTML) viene de app/helpers.php

/** Solo los dígitos del teléfono, para el enlace tel:. Vacío si no hay número. */
function telDigits(?string $tel): string
{
    return $tel === null ? '' : preg_replace('/\D+/', '', $tel);
}

/** Enlace de Google Maps para el restaurante. */
function mapsUrl(string $name, string $addr): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ', ' . $addr);
}

// Un solo listado: el nombre y el teléfono no cambian, la dirección se traduce.
$restaurants = [
    [
        'name' => 'Casa Magdalena', 'tel' => '314 5096244',
        'addr' => [
            'es' => 'Cl. 17 #2-09, Comuna 2, Santa Marta, Magdalena',
            'en' => '17th St #2-09, District 2, Santa Marta, Magdalena',
            'fr' => 'Rue 17 #2-09, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Via 17 #2-09, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Rua 17 #2-09, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'Guasimo', 'tel' => '300 8358604',
        'addr' => [
            'es' => 'Cra. 2 #19-15, Comuna 2, Santa Marta',
            'en' => '2nd Ave #19-15, District 2, Santa Marta',
            'fr' => 'Avenue 2 #19-15, Secteur 2, Santa Marta',
            'it' => 'Corso 2 #19-15, Distretto 2, Santa Marta',
            'pt' => 'Av. 2 #19-15, Distrito 2, Santa Marta',
        ],
    ],
    [
        'name' => 'El Nascal', 'tel' => null,
        'addr' => [
            'es' => 'Cl. 18 #3-94, Comuna 2, Santa Marta, Magdalena',
            'en' => '18th St #3-94, District 2, Santa Marta, Magdalena',
            'fr' => 'Rue 18 #3-94, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Via 18 #3-94, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Rua 18 #3-94, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'Lulo Cafe Bar', 'tel' => '320 4768870',
        'addr' => [
            'es' => 'Cra. 3 #16-34, Comuna 2, Santa Marta',
            'en' => '3rd Ave #16-34, District 2, Santa Marta',
            'fr' => 'Avenue 3 #16-34, Secteur 2, Santa Marta',
            'it' => 'Corso 3 #16-34, Distretto 2, Santa Marta',
            'pt' => 'Av. 3 #16-34, Distrito 2, Santa Marta',
        ],
    ],
    [
        'name' => 'Dónde Chucho', 'tel' => '300 4410748',
        'addr' => [
            'es' => 'Cl. 19 #2-17, Comuna 2, Santa Marta, Magdalena',
            'en' => '19th St #2-17, District 2, Santa Marta, Magdalena',
            'fr' => 'Rue 19 #2-17, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Via 19 #2-17, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Rua 19 #2-17, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'Portho’s Steakhouse', 'tel' => '(605) 3966030',
        'addr' => [
            'es' => 'Cl. 19 #3-25, Comuna 2, Santa Marta, Magdalena',
            'en' => '19th St #3-25, District 2, Santa Marta, Magdalena',
            'fr' => 'Rue 19 #3-25, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Via 19 #3-25, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Rua 19 #3-25, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'BK Rooftop Terrace', 'tel' => '300 2880266',
        'addr' => [
            'es' => 'Cra. 1 #1-104, El Rodadero, Santa Marta, Magdalena',
            'en' => '1st Ave #1-104, El Rodadero, Santa Marta, Magdalena',
            'fr' => 'Avenue 1 #1-104, El Rodadero, Santa Marta, Magdalena',
            'it' => 'Corso 1 #1-104, El Rodadero, Santa Marta, Magdalena',
            'pt' => 'Av. 1 #1-104, El Rodadero, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'La Muzzería', 'tel' => '314 7720146',
        'addr' => [
            'es' => 'Cra. 3 #16-02, Comuna 2, Santa Marta, Magdalena',
            'en' => '3rd Ave #16-02, District 2, Santa Marta, Magdalena',
            'fr' => 'Avenue 3 #16-02, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Corso 3 #16-02, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Av. 3 #16-02, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'Ouzo', 'tel' => '317 5219377',
        'addr' => [
            'es' => 'Cra. 3 #19-29, Comuna 2, Santa Marta, Magdalena',
            'en' => '3rd Ave #19-29, District 2, Santa Marta, Magdalena',
            'fr' => 'Avenue 3 #19-29, Secteur 2, Santa Marta, Magdalena',
            'it' => 'Corso 3 #19-29, Distretto 2, Santa Marta, Magdalena',
            'pt' => 'Av. 3 #19-29, Distrito 2, Santa Marta, Magdalena',
        ],
    ],
    [
        'name' => 'Restaurante La Mart', 'tel' => '301 7155870',
        'addr' => [
            'es' => 'Cra. 3 #16-30, Comuna 2, Santa Marta',
            'en' => '3rd Ave #16-30, District 2, Santa Marta',
            'fr' => 'Avenue 3 #16-30, Secteur 2, Santa Marta',
            'it' => 'Corso 3 #16-30, Distretto 2, Santa Marta',
            'pt' => 'Av. 3 #16-30, Distrito 2, Santa Marta',
        ],
    ],
    [
        'name' => 'Pachamana (Taganga)', 'tel' => '320 6703549',
        'addr' => [
            'es' => 'Cra. 1 #18-5, Taganga, Santa Marta',
            'en' => '1st Ave #18-5, Taganga, Santa Marta',
            'fr' => 'Avenue 1 #18-5, Taganga, Santa Marta',
            'it' => 'Corso 1 #18-5, Taganga, Santa Marta',
            'pt' => 'Av. 1 #18-5, Taganga, Santa Marta',
        ],
    ],
    [
        'name' => 'Chef del Mar', 'tel' => '312 6455014',
        'addr' => [
            'es' => 'Cra. 2 con Cl. 23 #23-18, Playa Salguero, Santa Marta',
            'en' => '2nd Ave & 23rd St #23-18, Salguero Beach, Santa Marta',
            'fr' => 'Avenue 2 et Rue 23 #23-18, Plage Salguero, Santa Marta',
            'it' => 'Corso 2 e Via 23 #23-18, Spiaggia Salguero, Santa Marta',
            'pt' => 'Av. 2 com Rua 23 #23-18, Praia Salguero, Santa Marta',
        ],
    ],
    [
        'name' => 'Nómada', 'tel' => '310 6472895',
        'addr' => [
            'es' => 'Cl. 23 #1-52, Gaira, Santa Marta, Magdalena',
            'en' => '23rd St #1-52, Gaira, Santa Marta, Magdalena',
            'fr' => 'Rue 23 #1-52, Gaira, Santa Marta, Magdalena',
            'it' => 'Via 23 #1-52, Gaira, Santa Marta, Magdalena',
            'pt' => 'Rua 23 #1-52, Gaira, Santa Marta, Magdalena',
        ],
    ],
];

$languages = [
    'es' => ['co', 'Español'],
    'en' => ['us', 'English'],
    'fr' => ['fr', 'Français'],
    'it' => ['it', 'Italiano'],
    'pt' => ['pt', 'Português'],
];

// Direcciones por idioma para el script (el índice coincide con la tarjeta).
$addrByLang = [];
foreach (array_keys($languages) as $code) {
    $addrByLang[$code] = array_map(fn(array $r): string => $r['addr'][$code], $restaurants);
}

$year = (int) date('Y');
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport" />
    <meta name="keywords" content="reserva del mar 1, Santamartabeachfront, apartamentos, beachfront, mar, reserva, Santa Marta Colombia, Playa Salguero, El Rodadero, sur de Santa Marta, sector exclusivo Playa Salguero, edificios frente al mar, zona turística, cerca del Aeropuerto Santa Marta, salida directa al mar, zona residencial tranquila, renta vacacional Playa Salguero, condominios de lujo, alojamiento cerca de Arrecife, vista al mar Caribe, atardeceres en Santa Marta, vacaciones frente al océano, apartamentos modernos con vista, experiencia premium, despertar frente al mar, turismo de sol y playa Colombia, lujo asequible, confort y mar, piscina con vista al mar, edificio con jacuzzi y sauna, gimnasio frente al mar, zona BBQ, parqueadero privado, seguridad 24 horas, acceso privado a la playa,  salón social, zonas verdes, vigilancia permanente, apartamentos familiares, vacaciones con niños, alojamiento para grupos, apartamentos pet-friendly, cocina equipada, alojamiento seguro, alquiler por días, estancias largas, nómadas digitales, retiro de fin de semana, hospedaje para parejas, buceo Santa Marta, restaurantes Playa Salguero, vida nocturna El Rodadero,  Marina de Santa Marta, centro histórico, gastronomía costeña, guía turística, kayak, alquiler vacacional, Airbnb Santa Marta, Booking Reserva del Mar 1, apartamentos amoblados, renta por temporada, short term rentals, luxury rentals Colombia, best beachfront condos, holiday rentals, inmobiliaria Santa Marta, condominio Reserva del Mar 1, apartamentos turísticos, propiedad raíz, La Perla de América, playas de Santa Marta, Caribe Colombiano vacaciones, clima Santa Marta, playas tranquilas, Sierra Nevada de Santa Marta, experiencia caribeña auténtica, Reserva del Mar 1 Colombia">
    <meta name="author" content="Santamartabeachfront">
    <meta name="robots" content="index, follow">
    <meta name="description" content="Restaurantes recomendados en Santa Marta cerca de Reserva del Mar 1, Playa Salguero: direcciones, teléfonos y ubicación en el mapa.">
    <meta name="theme-color" content="#0b0b0b">
    <title>Santamartabeachfront - Lugares Recomendados</title>

    <meta property="og:type" content="website">
    <meta property="og:url" content="https://santamartabeachfront.com/php/gastronomia.php">
    <meta property="og:title" content="Lugares Recomendados | Santamartabeachfront">
    <meta property="og:description" content="Selección exclusiva de experiencias gastronómicas en Santa Marta, cerca de Reserva del Mar 1.">
    <meta property="og:image" content="https://santamartabeachfront.com/public/img/logo-def-Photoroom.png">
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://santamartabeachfront.com/php/gastronomia.php">
    <meta property="twitter:title" content="Lugares Recomendados | Santamartabeachfront">
    <meta property="twitter:description" content="Selección exclusiva de experiencias gastronómicas en Santa Marta, cerca de Reserva del Mar 1.">
    <meta property="twitter:image" content="https://santamartabeachfront.com/public/img/logo-def-Photoroom.png">

    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">

    <!-- Conexiones anticipadas a los CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://flagcdn.com">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;900&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet" />
    <!-- Solo se descargan los íconos que usa esta página (antes: Font Awesome completo + todos los Material Symbols) -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=call,close,expand_more,home,location_on,mail,map,menu&display=block" rel="stylesheet" />

    <link rel="stylesheet" href="/css/gastronomia-tailwind.min.css?v=<?= @filemtime(__DIR__ . '/../css/gastronomia-tailwind.min.css') ?: 1 ?>">
    <!-- Marca que JS está activo antes de pintar (evita parpadeo de las tarjetas) -->
    <script src="/js/pages/gastronomia-1.js?v=<?= @filemtime(APP_ROOT . '/js/pages/gastronomia-1.js') ?: 1 ?>"></script>
</head>

<body class="bg-background-light dark:bg-background-dark font-sans text-[#111618] dark:text-gray-100 transition-colors duration-300">
    <div class="relative flex min-h-screen w-full flex-col overflow-x-hidden">
        <div class="layout-container flex h-full grow flex-col">

            <!-- HEADER -->
            <header class="border-b border-gray-200 dark:border-line bg-white/95 dark:bg-[#0a0a0a]/95 backdrop-blur-md fixed top-0 left-0 w-full z-50 shadow-sm transition-all duration-300">
                <div class="flex items-center justify-between px-4 sm:px-6 md:px-12 py-2 md:py-3 w-full max-w-7xl mx-auto">

                    <a href="/" class="flex items-center gap-2 sm:gap-3 group min-w-0">
                        <picture>
                            <source srcset="/public/img/logo-def-Photoroom.webp" type="image/webp">
                            <img src="/public/img/logo-def-Photoroom.png" alt="Santamartabeachfront" width="350" height="350" class="h-14 md:h-20 w-auto object-contain" fetchpriority="high">
                        </picture>
                        <span class="text-black dark:text-white text-base md:text-lg font-black tracking-tighter uppercase hidden sm:inline-block truncate">
                            Santamarta<span class="text-accent">beachfront</span>
                        </span>
                    </a>

                    <!-- Navegación Desktop -->
                    <nav class="hidden md:flex items-center gap-8">
                        <a href="/" class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest hover:text-accent transition-colors">
                            <span class="material-symbols-outlined !text-lg" aria-hidden="true">home</span>
                            <span data-key="nav-home">Inicio</span>
                        </a>

                        <!-- Desplegable Idiomas (Desktop) -->
                        <div class="relative border-l border-gray-300 dark:border-line pl-6">
                            <button data-action="toggleDeskLang" id="lang-btn-desk" type="button" aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-gray-100 dark:bg-surface-2 hover:bg-gray-200 dark:hover:bg-line transition-all border border-gray-200 dark:border-line focus:outline-none">
                                <img id="flag-desk" src="https://flagcdn.com/w40/co.png" width="16" height="16" alt="" class="w-4 h-4 rounded-full object-cover">
                                <span id="label-desk" class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">ES</span>
                                <span class="material-symbols-outlined !text-base text-gray-400" aria-hidden="true">expand_more</span>
                            </button>

                            <div id="dropdown-desk" class="hidden absolute right-0 mt-2 w-40 rounded-xl bg-white dark:bg-[#0a0a0a] border border-gray-200 dark:border-line shadow-xl z-50 py-2">
                                <?php foreach ($languages as $code => [$flag, $label]): ?>
                                    <button data-action="selectLanguage" data-args="[&quot;<?= $code ?>&quot;]" type="button" lang="<?= $code ?>" class="flex items-center w-full px-4 py-2.5 text-xs font-semibold hover:bg-gray-100 dark:hover:bg-surface-2 transition-colors gap-3">
                                        <img src="https://flagcdn.com/w40/<?= $flag ?>.png" width="16" height="16" loading="lazy" class="w-4 h-4 rounded-full object-cover" alt="">
                                        <span><?= e($label) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </nav>

                    <!-- Botón Hamburguesa Móvil -->
                    <button data-action="toggleMobileMenu" id="menu-btn" type="button" class="md:hidden text-black dark:text-white p-2 focus:outline-none flex items-center" data-key-aria="menu-open" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                        <span id="menu-icon" class="material-symbols-outlined !text-3xl" aria-hidden="true">menu</span>
                    </button>
                </div>

                <!-- MENÚ MÓVIL -->
                <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 dark:border-line bg-white dark:bg-[#0a0a0a] px-4 sm:px-6 py-6 shadow-xl max-h-[calc(100vh-72px)] overflow-y-auto">
                    <nav class="flex flex-col gap-6">
                        <a href="/" class="flex items-center justify-center gap-3 text-sm font-bold uppercase tracking-widest text-black dark:text-white py-3 bg-gray-100 dark:bg-surface-2 rounded-xl hover:text-accent transition-colors">
                            <span class="material-symbols-outlined text-accent" aria-hidden="true">home</span>
                            <span data-key="nav-home">Inicio</span>
                        </a>

                        <div class="flex flex-col gap-3">
                            <span class="text-[11px] uppercase text-gray-400 font-semibold tracking-wider text-center" data-key="lang-select">Seleccionar idioma</span>

                            <div class="grid grid-cols-2 gap-2">
                                <?php foreach ($languages as $code => [$flag, $label]): ?>
                                    <button data-action="selectLanguage" data-args="[&quot;<?= $code ?>&quot;]" type="button" lang="<?= $code ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gray-100 dark:bg-surface-2 hover:bg-gray-200 dark:hover:bg-line text-xs font-semibold text-black dark:text-white transition-colors<?= $code === 'pt' ? ' col-span-2' : '' ?>">
                                        <img src="https://flagcdn.com/w40/<?= $flag ?>.png" width="20" height="20" loading="lazy" class="w-5 h-5 rounded-full object-cover" alt="">
                                        <span><?= e($label) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </nav>
                </div>
            </header>

            <!-- CONTENIDO PRINCIPAL -->
            <main class="flex-1 max-w-[1400px] mx-auto w-full px-4 sm:px-6 md:px-12 pt-28 md:pt-36 pb-12">
                <div class="mb-8 md:mb-12 text-center md:text-left animate-fadeInUp">
                    <h1 class="font-display text-4xl sm:text-5xl md:text-7xl text-black dark:text-white mb-4 italic" data-key="hero-title">Lugares Recomendados</h1>
                    <span class="block w-16 h-0.5 bg-accent mb-5 mx-auto md:mx-0" aria-hidden="true"></span>
                    <p class="text-gray-500 dark:text-muted text-base md:text-lg font-light max-w-xl mx-auto md:mx-0 leading-relaxed" data-key="hero-subtitle">Selección exclusiva de experiencias gastronómicas en Santa Marta.</p>
                </div>

                <!-- Restaurantes (generados por PHP) -->
                <div id="restaurant-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 md:gap-8 mb-12">
                    <?php foreach ($restaurants as $i => $r): $digits = telDigits($r['tel']); ?>
                        <article class="restaurant-card bg-white dark:bg-surface border border-gray-100 dark:border-line p-6 md:p-8 rounded-xl flex flex-col justify-between gap-5">
                            <div>
                                <h2 class="font-display text-2xl font-bold text-black dark:text-white mb-3"><?= e($r['name']) ?></h2>
                                <div class="space-y-2">
                                    <p class="text-gray-500 dark:text-muted text-sm md:text-xs flex items-start gap-2 leading-relaxed">
                                        <span class="material-symbols-outlined !text-base text-accent shrink-0 mt-0.5" aria-hidden="true">location_on</span>
                                        <span class="js-addr" data-index="<?= $i ?>"><?= e($r['addr']['es']) ?></span>
                                    </p>
                                    <p class="text-gray-400 text-sm md:text-xs tracking-wide flex items-center gap-2">
                                        <span class="material-symbols-outlined !text-base text-accent shrink-0" aria-hidden="true">call</span>
                                        <?php if (strlen($digits) >= 7): ?>
                                            <a href="tel:+57<?= e($digits) ?>" class="hover:text-accent transition-colors py-1"><?= e($r['tel']) ?></a>
                                        <?php else: ?>
                                            <span data-key="no-phone">Sin teléfono</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <a href="<?= e(mapsUrl($r['name'], $r['addr']['es'])) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 self-start text-xs font-bold uppercase tracking-widest text-accent hover:underline py-1">
                                <span class="material-symbols-outlined !text-base" aria-hidden="true">map</span>
                                <span data-key="see-map">Ver en el mapa</span>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </main>

        </div>
    </div>

    <!-- FOOTER -->
    <footer class="bg-[#0a0a0a] text-white pt-12 pb-10" id="contacto">
        <div class="max-w-7xl mx-auto px-6 md:px-10">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-y-12 gap-x-10 xl:gap-x-16 py-12 items-start border-t border-white/5">

                <!-- Logo & Descripción -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start text-center md:text-left">
                    <a href="/" class="flex items-center gap-1 group w-fit mb-6">
                        <div class="w-20 h-20 shrink-0">
                            <picture>
                                <source srcset="/public/img/logo-def-Photoroom.webp" type="image/webp">
                                <img src="/public/img/logo-def-Photoroom.png" alt="Santamartabeachfront" width="80" height="80" loading="lazy" decoding="async" class="w-full h-full object-contain">
                            </picture>
                        </div>
                        <span class="text-xl md:text-2xl font-bold text-white tracking-tighter">
                            Santamarta<span class="text-accent">beachfront</span>
                        </span>
                    </a>
                    <p class="text-gray-300 text-sm leading-relaxed max-w-xs md:pl-5 md:border-l md:border-accent/25" data-key="foo_desc">
                        La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.
                    </p>
                </section>

                <!-- Información de Contacto -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start">
                    <h2 class="font-bold mb-6 text-white uppercase tracking-widest text-xs" data-key="foo_contact_title">
                        Información de Contacto
                    </h2>
                    <address class="not-italic">
                        <ul class="space-y-5 text-sm text-gray-300 text-center md:text-left">
                            <li>
                                <a href="mailto:17clouds@gmail.com" class="flex items-center justify-center md:justify-start gap-3 hover:text-accent transition-colors break-all">
                                    <span class="material-symbols-outlined text-accent" aria-hidden="true">mail</span>
                                    17clouds@gmail.com
                                </a>
                            </li>
                            <li>
                                <a href="https://wa.me/573183813381" target="_blank" rel="noopener" class="flex items-center justify-center md:justify-start gap-3 hover:text-accent transition-colors">
                                    <span class="material-symbols-outlined text-accent" aria-hidden="true">call</span>
                                    +57 318 3813381
                                </a>
                            </li>
                            <li class="flex items-start justify-center md:justify-start gap-3">
                                <span class="material-symbols-outlined text-accent shrink-0" aria-hidden="true">location_on</span>
                                <span>
                                    <span data-key="foo_addr_apt">Apartamento 1730 - Torre 4</span> - Reserva del Mar 1<br>
                                    <span data-key="foo_addr_street">Calle 22 # 1 - 67, Playa Salguero</span>,<br>
                                    Santa Marta, <span data-key="foo_country">Colombia</span>
                                </span>
                            </li>
                        </ul>
                    </address>
                </section>

                <!-- Redes Sociales -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start">
                    <h2 class="font-bold mb-6 text-white uppercase tracking-wider text-xs" data-key="foo_social_title">
                        Síguenos
                    </h2>
                    <nav data-key-aria="aria-social" aria-label="Redes sociales">
                        <!-- Íconos en SVG: evita descargar Font Awesome completo -->
                        <ul class="flex gap-4 list-none p-0">
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-accent hover:border-accent transition-all duration-300 text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="Instagram">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63a5.9 5.9 0 0 0-2.13 1.38A5.9 5.9 0 0 0 .63 4.14C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.31.79.72 1.46 1.38 2.13a5.9 5.9 0 0 0 2.13 1.38c.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.9 5.9 0 0 0 2.13-1.38 5.9 5.9 0 0 0 1.38-2.13c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.9 5.9 0 0 0-1.38-2.13A5.9 5.9 0 0 0 19.86.63C19.1.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.85a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-accent hover:border-accent transition-all duration-300 text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="X (Twitter)">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.9 1.15h3.68l-8.04 9.19L24 22.85h-7.4l-5.8-7.58-6.64 7.58H.48l8.6-9.83L0 1.15h7.59l5.24 6.93 6.07-6.93zm-1.29 19.5h2.04L6.48 3.24H4.3l13.31 17.41z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-accent hover:border-accent transition-all duration-300 text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="TikTok">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </section>

                <!-- QR / Calificación -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start text-center lg:text-left">
                    <h2 class="font-bold mb-5 text-white uppercase tracking-wider text-xs" data-key="foo_qr_title">
                        Comparte y califícanos
                    </h2>
                    <div class="bg-white p-3 rounded-2xl shadow-xl inline-block">
                        <div id="qrcode-footer"></div>
                    </div>
                    <p class="text-gray-300 text-xs leading-relaxed mt-4 max-w-[180px]">
                        <span data-key="foo_qr_desc_1">Escanea el código QR para visitar nuestro perfil en Google y</span>
                        <span class="text-accent font-semibold" data-key="foo_qr_desc_2">dejar tu reseña.</span>
                    </p>
                </section>
            </div>

            <!-- Copyright & Legales -->
            <aside class="flex flex-col md:flex-row justify-between items-center pt-8 border-t border-line text-xs text-gray-400 text-center gap-4">
                <p>
                    © <time datetime="<?= $year ?>"><?= $year ?></time> Santamarta Beachfront.
                    <span data-key="foo_rights">Todos los derechos reservados.</span> |
                    <span data-key="foo_made">Hecho por</span>
                    <a href="https://richardcastiblanco.xyz/" target="_blank" rel="noopener noreferrer" class="font-bold hover:text-white transition-colors">
                        Richard Castiblanco
                    </a>
                </p>

                <nav data-key-aria="aria-legal" aria-label="Enlaces legales">
                    <ul class="flex flex-wrap justify-center gap-x-6 gap-y-2 list-none p-0">
                        <li>
                            <a class="hover:text-white transition-colors" href="/php/politica-terminos/politica-privacidad.php" data-key="foo_privacy">
                                Políticas de Privacidad
                            </a>
                        </li>
                        <li>
                            <a class="hover:text-white transition-colors" href="/php/politica-terminos/politica-privacidad.php" data-key="foo_terms">
                                Términos y Condiciones
                            </a>
                        </li>
                    </ul>
                </nav>
            </aside>
        </div>
    </footer>

    <!-- Librería QR (diferida: no bloquea la carga) -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>

    <?= page_data('__RESTAURANTES__', $addrByLang) ?>
    <script src="/js/pages/gastronomia.js?v=<?= @filemtime(APP_ROOT . '/js/pages/gastronomia.js') ?: 1 ?>"></script>
</body>

</html>
