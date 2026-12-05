<?php
declare(strict_types=1);

/*
 * Galería Santamarta Beachfront
 * Compatible con PHP 8.5. Las rutas de las imágenes se generan aquí para que
 * la cuadrícula, las miniaturas y el visor (galeria.js) usen siempre la misma lista.
 */

const IMG_DIR   = '/public/img/';
const THUMB_DIR = '/public/img/thumbs/';
const VIDEO_SRC = '/public/video/video-reserva-del-mar.mp4';

/** Ruta de la imagen grande (visor). */
function imgFull(int $n): string
{
    return IMG_DIR . '©️SantaMartaBeachFront-compressed-' . $n . '.webp';
}

/** Ruta de la miniatura (640 px de ancho) usada en la cuadrícula. */
function imgThumb(int $n): string
{
    return THUMB_DIR . 'sm-' . $n . '.webp';
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Orden visual de la página (y del visor al navegar con las flechas).
$heroImages      = [1, 2, 3, 4];
$panoramicImage  = 32;
$gridImages      = [
    5, 6, 10,
    8, 7, 9,
    11, 19, 13,
    14, 16, 15,
    18, 17, 12,
    35, 21, 22,
    23, 34, 25,
    26, 28, 27,
    29, 30, 31,
];

// Lista para el visor: imágenes destacadas, video, panorámica y cuadrícula.
$mediaItems = [];
foreach ($heroImages as $n) {
    $mediaItems[] = ['type' => 'image', 'src' => imgFull($n)];
}
$videoIndex = count($mediaItems);
$mediaItems[] = ['type' => 'video', 'src' => VIDEO_SRC];
$panoramicIndex = count($mediaItems);
$mediaItems[] = ['type' => 'image', 'src' => imgFull($panoramicImage)];
$gridStart = count($mediaItems);
foreach ($gridImages as $n) {
    $mediaItems[] = ['type' => 'image', 'src' => imgFull($n)];
}

$year = (int) date('Y');
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport" />
    <title>Santamarta Beachfront | Galería</title>
    <meta name="description" content="Galería de fotos y video del apartamento 1730, Torre 4, Reserva del Mar 1 en Playa Salguero, Santa Marta. Vista al mar Caribe.">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">

    <!-- Conexiones anticipadas a los CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="https://flagcdn.com">

    <!-- Primera imagen visible: se pide con prioridad alta -->
    <link rel="preload" as="image" href="<?= e(imgThumb($heroImages[0])) ?>" fetchpriority="high">

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <!-- Solo se descargan los íconos que usa esta página -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=call,close,expand_more,home,location_on,mail,menu&display=block" rel="stylesheet" />

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#d4af37",
                        "primary-600": "#e6c766",
                        "surface": "#131313",
                        "surface-2": "#1b1a17",
                        "line": "#2d2920",
                        "muted": "#a9a191",
                        "background-light": "#f8f6f1",
                        "background-dark": "#0a0a0a",
                    },
                    fontFamily: {
                        "display": ["Plus Jakarta Sans", "sans-serif"]
                    },
                    borderRadius: {
                        "premium": "1.25rem"
                    }
                },
            },
        }
    </script>

    <style type="text/tailwindcss">
        html { scroll-behavior: smooth; }
        body { font-family: "Plus Jakarta Sans", sans-serif; }

        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

        ::-webkit-scrollbar { width: 12px; }
        ::-webkit-scrollbar-track { background: #0a0a0a; }
        ::-webkit-scrollbar-thumb { background: #d4af37; border-radius: 999px; border: 3px solid #0a0a0a; }
        ::-webkit-scrollbar-thumb:hover { background: #e6c766; }
        html { scrollbar-color: #d4af37 #0a0a0a; }

        .grid-symmetric {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
        }
        @media (min-width: 640px) {
            .grid-symmetric { gap: 0.75rem; }
        }
        @media (min-width: 1024px) {
            .grid-symmetric { grid-template-columns: repeat(3, 1fr); gap: 1.25rem; }
        }

        .gallery-card {
            @apply relative overflow-hidden rounded-xl sm:rounded-premium bg-surface cursor-zoom-in transition-all duration-500 shadow-lg aspect-square w-full;
            -webkit-tap-highlight-color: transparent;
        }
        .gallery-card img { @apply absolute inset-0 w-full h-full object-cover transition-transform duration-700; }
        @media (hover: hover) {
            .gallery-card:hover img { @apply scale-110; }
        }
        .gallery-card:focus-visible { @apply outline-none ring-4 ring-primary/70; }

        .pic-panoramic { @apply w-full rounded-xl sm:rounded-premium overflow-hidden cursor-zoom-in shadow-lg mb-6; }

        .logo-header img { height: 72px; width: auto; @apply transition-transform duration-300; }
        @media (min-width: 768px) { .logo-header img { height: 120px; } }

        .modal-active { overflow: hidden; }
        .nav-modal-btn { @apply absolute top-1/2 -translate-y-1/2 text-white/40 hover:text-white text-6xl transition-all z-[120] px-4 cursor-pointer select-none hidden lg:block; }

        @keyframes zoom { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .animate-zoom { animation: zoom 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }

        /* --- Carga progresiva de imágenes --- */
        /* Brillo animado mientras la foto aún no llega */
        .skeleton {
            background: linear-gradient(110deg, #131313 8%, #1f1d18 18%, #131313 33%);
            background-size: 200% 100%;
            animation: shimmer 1.4s linear infinite;
        }
        .skeleton.is-done { animation: none; background: #000; }
        @keyframes shimmer { to { background-position-x: -200%; } }

        /* La imagen aparece suave cuando termina de descargarse */
        img.lazy-img { opacity: 0; transition: opacity .6s ease, transform .7s ease; }
        img.lazy-img.is-loaded { opacity: 1; }

        /* Cada tarjeta sube y aparece al entrar en pantalla */
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .6s ease, transform .6s ease; }
        .reveal.is-visible { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .skeleton { animation: none; }
            img.lazy-img, .reveal { transition: none; transform: none; }
        }
    </style>

    <!-- Si JavaScript está desactivado, se muestran las imágenes igual -->
    <noscript>
        <style>
            img.lazy-img, .reveal { opacity: 1 !important; transform: none !important; }
            img[data-src] { display: none; }
        </style>
    </noscript>
</head>

<body class="bg-background-light dark:bg-background-dark text-slate-900 dark:text-white min-h-screen overflow-x-hidden">

    <!-- VISOR DE GALERÍA -->
    <div id="gallery-modal" class="fixed inset-0 z-[100] hidden bg-black/95 backdrop-blur-xl flex items-center justify-center p-2 sm:p-4" role="dialog" aria-modal="true" aria-label="Galería">
        <button type="button" onclick="closeModal()" class="absolute top-3 right-3 sm:top-6 sm:right-6 w-12 h-12 flex items-center justify-center text-white/70 hover:text-white text-5xl z-[130] transition-colors" data-i18n-aria="modal-close" aria-label="Cerrar">&times;</button>
        <span onclick="prevMedia()" class="nav-modal-btn left-4" role="button" data-i18n-aria="modal-prev" aria-label="Anterior">‹</span>
        <span onclick="nextMedia()" class="nav-modal-btn right-4" role="button" data-i18n-aria="modal-next" aria-label="Siguiente">›</span>
        <div id="modal-content" class="w-full h-full flex items-center justify-center transition-opacity duration-300"></div>

        <!-- Controles para móvil / tablet -->
        <div class="absolute bottom-4 left-0 right-0 flex items-center justify-center gap-6 lg:hidden z-[130]" style="padding-bottom: env(safe-area-inset-bottom);">
            <button type="button" onclick="prevMedia()" class="w-11 h-11 rounded-full bg-white/10 text-white text-3xl leading-none flex items-center justify-center" data-i18n-aria="modal-prev" aria-label="Anterior">‹</button>
            <span id="modal-counter" class="text-white/70 text-xs font-bold tracking-widest min-w-[60px] text-center"></span>
            <button type="button" onclick="nextMedia()" class="w-11 h-11 rounded-full bg-white/10 text-white text-3xl leading-none flex items-center justify-center" data-i18n-aria="modal-next" aria-label="Siguiente">›</button>
        </div>
    </div>

    <header class="sticky top-0 z-50 bg-background-light/80 dark:bg-background-dark/80 backdrop-blur-md border-b border-white/5">
        <div class="max-w-[1600px] mx-auto px-4 sm:px-6 h-20 md:h-32 flex items-center justify-between">

            <!-- Logo -->
            <a href="/" class="flex items-center gap-1 logo-header min-w-0">
                <img src="/public/img/logo-def-Photoroom.png" alt="Santamarta Beachfront" class="h-12 md:h-16 w-auto object-contain" fetchpriority="high">
                <span class="text-white text-base sm:text-lg md:text-xl font-black tracking-tighter uppercase hidden sm:block -ml-2 truncate">
                    Santamarta<span class="text-primary">beachfront</span>
                </span>
            </a>

            <!-- Menú Desktop -->
            <nav class="hidden md:flex items-center gap-6">
                <a href="/" class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest hover:text-primary transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">home</span> <span data-i18n="nav-home">Inicio</span>
                </a>

                <!-- Desplegable de Idiomas (Desktop) -->
                <div class="relative border-l border-white/10 pl-6">
                    <button type="button" id="lang-menu-btn" onclick="toggleLangMenu()" aria-haspopup="true" class="flex items-center gap-2.5 bg-surface-2/90 hover:bg-line border border-white/10 text-white px-3.5 py-2 rounded-full transition-all text-xs font-semibold shadow-lg backdrop-blur-sm">
                        <img id="active-flag" src="https://flagcdn.com/w40/co.png" width="20" height="20" class="w-5 h-5 rounded-full object-cover shrink-0 shadow-inner" alt="">
                        <span id="active-lang-text" class="tracking-wide">Español</span>
                        <span class="material-symbols-outlined text-sm text-slate-400 transition-transform duration-300" id="lang-arrow" aria-hidden="true">expand_more</span>
                    </button>

                    <!-- Menú Flotante Idiomas -->
                    <div id="lang-dropdown" class="hidden absolute right-0 mt-3 w-44 bg-[#0a0a0a]/95 border border-white/10 rounded-2xl shadow-2xl backdrop-blur-xl z-50 overflow-hidden transform opacity-0 scale-95 transition-all duration-200">
                        <div class="py-1.5">
                            <?php foreach (['es' => ['co', 'Español'], 'en' => ['us', 'English'], 'fr' => ['fr', 'Français'], 'it' => ['it', 'Italiano'], 'pt' => ['pt', 'Português']] as $code => [$flag, $label]): ?>
                                <button type="button" onclick="changeLang('<?= $code ?>')" lang="<?= $code ?>" class="w-full flex items-center gap-3 px-4 py-2.5 text-xs text-slate-300 hover:text-white hover:bg-primary/20 transition-colors">
                                    <img src="https://flagcdn.com/w40/<?= $flag ?>.png" width="20" height="20" loading="lazy" class="w-5 h-5 rounded-full object-cover shrink-0" alt="">
                                    <span><?= e($label) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Botón Menú Hamburguesa (Mobile) -->
            <button type="button" id="mobile-menu-btn" onclick="toggleMobileMenu()" class="md:hidden text-white p-2 focus:outline-none flex items-center justify-center" data-i18n-aria="menu-open" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                <span id="mobile-menu-icon" class="material-symbols-outlined text-3xl transition-transform duration-300" aria-hidden="true">menu</span>
            </button>

        </div>

        <!-- Panel Desplegable Móvil -->
        <div id="mobile-menu" class="hidden md:hidden bg-[#0a0a0a]/98 border-b border-white/10 backdrop-blur-2xl transition-all duration-300 opacity-0 -translate-y-2">
            <div class="px-6 py-6 space-y-6">

                <a href="/" class="flex items-center gap-3 text-sm font-bold uppercase tracking-widest text-white hover:text-primary transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">home</span>
                    <span data-i18n="nav-home">Inicio</span>
                </a>

                <div class="border-t border-white/10 pt-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-3" data-i18n="lang-select">Seleccionar idioma</p>

                    <div class="grid grid-cols-2 gap-2">
                        <?php foreach (['es' => ['co', 'Español'], 'en' => ['us', 'English'], 'fr' => ['fr', 'Français'], 'it' => ['it', 'Italiano'], 'pt' => ['pt', 'Português']] as $code => [$flag, $label]): ?>
                            <button type="button" onclick="selectMobileLang('<?= $code ?>')" lang="<?= $code ?>" class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 border border-white/5 text-xs text-slate-200 hover:bg-primary/20 transition-all<?= $code === 'pt' ? ' col-span-2' : '' ?>">
                                <img src="https://flagcdn.com/w40/<?= $flag ?>.png" width="20" height="20" loading="lazy" class="w-5 h-5 rounded-full object-cover" alt="">
                                <span><?= e($label) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </header>

    <main class="max-w-[1600px] mx-auto px-3 sm:px-4 md:px-12 pt-6 md:pt-10">
        <h1 class="sr-only" data-i18n="page-h1">Galería de Santamarta Beachfront</h1>

        <!-- DESTACADAS + VIDEO -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-6 mb-6 md:mb-10">
            <div class="lg:col-span-8 grid grid-cols-2 gap-2 sm:gap-4 md:gap-6">
                <?php foreach ($heroImages as $i => $n): ?>
                    <div onclick="openGallery(<?= $i ?>)" onkeydown="cardKey(event, <?= $i ?>)" tabindex="0" role="button" class="gallery-card skeleton">
                        <img src="<?= e(imgThumb($n)) ?>"
                            srcset="<?= e(imgThumb($n)) ?> 640w, <?= e(imgFull($n)) ?> 1200w"
                            sizes="(min-width: 1024px) 33vw, 50vw"
                            width="640" height="853"
                            class="lazy-img"
                            <?= $i === 0 ? 'fetchpriority="high"' : '' ?>
                            decoding="async"
                            data-i18n-alt="photo-alt" data-alt-n="<?= $i + 1 ?>"
                            alt="Foto del apartamento <?= $i + 1 ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="lg:col-span-4">
                <div onclick="openGallery(<?= $videoIndex ?>)" onkeydown="cardKey(event, <?= $videoIndex ?>)" tabindex="0" role="button" class="group relative w-full aspect-[4/5] sm:aspect-video lg:aspect-auto lg:h-full lg:min-h-[400px] overflow-hidden rounded-xl sm:rounded-premium bg-black skeleton cursor-pointer shadow-2xl">
                    <!-- El video solo se descarga cuando entra en pantalla -->
                    <video id="hero-video" class="absolute inset-0 w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-1000" muted loop playsinline preload="none" data-src="<?= e(VIDEO_SRC) ?>" aria-hidden="true"></video>
                    <div class="absolute inset-0 bg-black/45"></div>
                    <div class="absolute bottom-5 left-5 right-5 sm:bottom-8 sm:left-8 sm:right-8">
                        <h2 class="text-2xl md:text-3xl font-bold text-white tracking-tighter">Reserva del Mar 1 <span class="text-primary" data-i18n="tower">Torre 4</span></h2>
                        <p class="text-white/60 text-[10px] sm:text-xs font-bold uppercase tracking-widest mt-2" data-i18n="click-expand">Ampliar video</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANORÁMICA -->
        <div class="mb-6 md:mb-10">
            <div onclick="openGallery(<?= $panoramicIndex ?>)" onkeydown="cardKey(event, <?= $panoramicIndex ?>)" tabindex="0" role="button" class="pic-panoramic skeleton h-[170px] sm:h-auto sm:aspect-[1600/359] relative group overflow-hidden">
                <img data-src="<?= e(imgFull($panoramicImage)) ?>"
                    width="1600" height="359"
                    class="lazy-img w-full h-full object-cover group-hover:scale-105 transition-transform duration-1000"
                    decoding="async"
                    data-i18n-alt="pano-alt"
                    alt="Vista panorámica del mar Caribe">
                <noscript><img src="<?= e(imgFull($panoramicImage)) ?>" class="w-full h-full object-cover" alt=""></noscript>
                <div class="absolute inset-0 bg-black/10"></div>
            </div>
        </div>

        <!-- CUADRÍCULA -->
        <div class="grid-symmetric">
            <?php foreach ($gridImages as $i => $n): $index = $gridStart + $i; ?>
                <div onclick="openGallery(<?= $index ?>)" onkeydown="cardKey(event, <?= $index ?>)" tabindex="0" role="button" class="gallery-card skeleton reveal">
                    <img data-src="<?= e(imgThumb($n)) ?>"
                        data-srcset="<?= e(imgThumb($n)) ?> 640w, <?= e(imgFull($n)) ?> 1200w"
                        sizes="(min-width: 1024px) 33vw, 50vw"
                        width="640" height="853"
                        class="lazy-img"
                        decoding="async"
                        data-i18n-alt="photo-alt" data-alt-n="<?= $i + 5 ?>"
                        alt="Foto del apartamento <?= $i + 5 ?>">
                    <noscript><img src="<?= e(imgThumb($n)) ?>" alt=""></noscript>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- LLAMADO A LA ACCIÓN -->
        <section class="mt-14 md:mt-20 mb-20">
            <div class="bg-slate-100 dark:bg-surface border border-transparent dark:border-line rounded-[1.5rem] md:rounded-[2.5rem] p-6 md:p-14 flex flex-col md:flex-row items-center justify-between gap-8 md:gap-12 relative z-10">
                <div class="max-w-xl text-center md:text-left">
                    <h2 class="text-2xl sm:text-3xl md:text-5xl font-bold tracking-tighter mb-4" data-i18n="cta-title">¿Listo para vivir la experiencia?</h2>
                    <p class="text-slate-600 dark:text-muted text-base md:text-lg" data-i18n="cta-desc">Reserva tu estancia en la Torre 4 de Reserva del Mar 1 y despierta frente al mar Caribe.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 w-full md:w-auto">
                    <a href="https://wa.me/573183813381" target="_blank" rel="noopener" class="bg-primary text-black px-8 md:px-10 py-4 md:py-5 rounded-full font-bold uppercase tracking-widest text-[11px] md:text-xs hover:bg-primary-600 transition-all shadow-xl shadow-black/40 text-center" data-i18n="btn-ws">Reservar por WhatsApp</a>
                    <a href="tel:+573183813381" class="bg-white/10 hover:bg-white/20 text-white px-8 md:px-10 py-4 md:py-5 rounded-full font-bold uppercase tracking-widest text-[11px] md:text-xs text-center transition-all" data-i18n="btn-call">Llamar ahora</a>
                </div>
            </div>
        </section>
    </main>

    <!-- footer -->
    <footer class="bg-[#0a0a0a] text-white pt-10 pb-10 mt-[-2rem]" id="contacto">
        <div class="max-w-7xl mx-auto px-6 md:px-10">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-y-14 gap-x-10 xl:gap-x-16 py-16 items-start border-t border-white/5">

                <!-- LOGO -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start text-center md:text-left">
                    <a href="/" class="flex items-center gap-1 group w-fit mb-6">
                        <div class="w-24 h-24 md:w-32 md:h-32 shrink-0">
                            <img src="/public/img/logo-def-Photoroom.png" alt="Santamarta Beachfront" loading="lazy" decoding="async" class="w-full h-full object-contain">
                        </div>
                        <span class="text-xl md:text-2xl font-bold text-white tracking-tighter -ml-2 md:-ml-4">
                            Santamarta<span class="text-primary">beachfront</span>
                        </span>
                    </a>
                    <p class="text-gray-300 text-sm leading-relaxed max-w-xs md:pl-5 md:border-l md:border-primary/25" data-i18n="footer-desc">
                        La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.
                    </p>
                </section>

                <!-- CONTACTO -->
                <section class="lg:col-span-4 flex flex-col items-center md:items-start">
                    <h2 class="font-bold mb-8 text-white uppercase tracking-widest text-xs" data-i18n="footer-contact-title">
                        Información de Contacto
                    </h2>
                    <address class="not-italic">
                        <ul class="space-y-5 text-sm text-gray-300 text-center md:text-left">
                            <li>
                                <a href="mailto:17clouds@gmail.com" class="flex items-center justify-center md:justify-start gap-3 hover:text-primary transition-colors break-all">
                                    <span class="material-symbols-outlined text-primary" aria-hidden="true">mail</span>
                                    17clouds@gmail.com
                                </a>
                            </li>
                            <li>
                                <a href="https://wa.me/573183813381" target="_blank" rel="noopener" class="flex items-center justify-center md:justify-start gap-3 hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined text-primary" aria-hidden="true">call</span>
                                    +57 318 3813381
                                </a>
                            </li>
                            <li class="flex items-start justify-center md:justify-start gap-3">
                                <span class="material-symbols-outlined text-primary shrink-0" aria-hidden="true">location_on</span>
                                <span>
                                    <span data-i18n="addr-apt">Apartamento 1730 - Torre 4</span> - Reserva del Mar 1<br>
                                    Calle 22 # 1 - 67 Playa Salguero,<br>
                                    Santa Marta, Colombia
                                </span>
                            </li>
                        </ul>
                    </address>
                </section>

                <!-- REDES SOCIALES -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start">
                    <h2 class="font-bold mb-8 text-white uppercase tracking-wider text-xs" data-i18n="foo_social_title">
                        Síguenos
                    </h2>
                    <nav data-i18n-aria="aria-social" aria-label="Redes sociales">
                        <ul class="flex gap-4 list-none p-0">
                            <!-- Íconos en SVG: evita descargar toda la librería Font Awesome -->
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-primary hover:border-primary transition-all duration-300 group text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="Instagram">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63a5.9 5.9 0 0 0-2.13 1.38A5.9 5.9 0 0 0 .63 4.14C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.31.79.72 1.46 1.38 2.13a5.9 5.9 0 0 0 2.13 1.38c.76.3 1.64.5 2.91.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.9 5.9 0 0 0 2.13-1.38 5.9 5.9 0 0 0 1.38-2.13c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.9 5.9 0 0 0-1.38-2.13A5.9 5.9 0 0 0 19.86.63C19.1.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.85a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-primary hover:border-primary transition-all duration-300 group text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="X (Twitter)">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.9 1.15h3.68l-8.04 9.19L24 22.85h-7.4l-5.8-7.58-6.64 7.58H.48l8.6-9.83L0 1.15h7.59l5.24 6.93 6.07-6.93zm-1.29 19.5h2.04L6.48 3.24H4.3l13.31 17.41z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-primary hover:border-primary transition-all duration-300 group text-gray-300 hover:text-black" href="#" target="_blank" rel="noopener" aria-label="TikTok">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </section>

                <!-- QR / RESEÑAS -->
                <section class="lg:col-span-2 flex flex-col items-center lg:items-start text-center lg:text-left">
                    <h2 class="font-bold mb-5 text-white uppercase tracking-wider text-xs" data-i18n="qr-title">
                        Comparte y califícanos
                    </h2>
                    <div class="bg-white p-3 rounded-2xl shadow-xl">
                        <div id="qrcode-footer"></div>
                    </div>
                    <p class="text-gray-300 text-xs leading-relaxed mt-4 max-w-[180px]">
                        <span data-i18n="qr-desc-1">Escanea el código QR para visitar nuestro perfil en Google y</span>
                        <span class="text-primary font-semibold block mt-1" data-i18n="qr-desc-2">dejar tu reseña.</span>
                    </p>
                </section>

            </div>

            <!-- PARTE INFERIOR -->
            <aside class="flex flex-col md:flex-row justify-between items-center pt-8 border-t border-line text-xs text-gray-400 text-center gap-4">
                <p>
                    © <time datetime="<?= $year ?>"><?= $year ?></time> Santamarta Beachfront.
                    <span data-i18n="foo_rights">Todos los derechos reservados.</span> |
                    <span data-i18n="foo_made_by">Hecho por</span>
                    <a href="https://richardcastiblanco.xyz/" target="_blank" rel="noopener noreferrer" class="font-bold hover:text-white">Richard Castiblanco</a>
                </p>

                <nav data-i18n-aria="aria-legal" aria-label="Enlaces legales">
                    <ul class="flex flex-wrap justify-center gap-x-8 gap-y-3 list-none p-0">
                        <li>
                            <a class="hover:text-white transition-colors" href="/php/politica-terminos/politica-privacidad.php" data-i18n="foo_privacy">
                                Políticas de Privacidad
                            </a>
                        </li>
                        <li>
                            <a class="hover:text-white transition-colors" href="/php/politica-terminos/politica-privacidad.php" data-i18n="foo_terms">
                                Términos y Condiciones
                            </a>
                        </li>
                    </ul>
                </nav>
            </aside>

        </div>
    </footer>

    <!-- Lista de fotos y video para el visor (generada por PHP) -->
    <script>
        window.GALLERY_ITEMS = <?= json_encode($mediaItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
    </script>

    <!-- LIBRERÍA QR (diferida: no bloquea la página) -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
    <script src="/js/galeria.js?v=<?= filemtime(__DIR__ . '/../js/galeria.js') ?>" defer></script>
</body>

</html>
