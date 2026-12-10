<?php
require_once __DIR__ . '/../../app/bootstrap.php';

$isEmbed = isset($_GET['embed']) && $_GET['embed'] === '1';

// Obtener y asegurar el ID del apartamento por ID o Slug
$id_apartamento = 0;
if (isset($_GET['id'])) {
    // Si viene 'id', lo usamos directamente
    $id_apartamento = intval($_GET['id']);
} elseif (isset($_GET['slug'])) {
    // Si viene 'slug', buscamos el ID correspondiente
    $slug = is_string($_GET['slug']) ? mb_substr($_GET['slug'], 0, 255) : '';
    $stmt_slug = pdo()->prepare("SELECT id FROM apartamentos WHERE slug = ?");
    $stmt_slug->execute([$slug]);
    if ($row_slug = $stmt_slug->fetch()) {
        $id_apartamento = $row_slug['id'];
    }
}


// Inicialización de variables / Variable initialization
$apartamento = null;
$resenas = [];
$resenas_total = 0;
$resenas_fecha_col = 'fecha_creacion';
$puede_resenar = false;
$rangos_ocupados = [];
$imagenes_galeria = [];
$videos_galeria = [];
if ($id_apartamento > 0) {

    // 1. Consultar datos del apartamento y promedio de calificaciones / Query apartment data and average ratings (Sentencia Preparada / Prepared Statement)
    $stmt_apt = pdo()->prepare("SELECT a.*, 
            COALESCE(AVG(r.calificacion), 0) as promedio_calificacion, 
            COUNT(r.id) as total_resenas 
            FROM apartamentos a 
            LEFT JOIN resenas r ON a.id = r.apartamento_id 
            WHERE a.id = ? 
            GROUP BY a.id");
    $stmt_apt->execute([$id_apartamento]);
    $apartamento = $stmt_apt->fetch() ?: null;

    if ($apartamento) {
        // 2. Consultar Reseñas / Query Reviews
        $stmt_res = pdo()->prepare("SELECT r.*, u.nombre, u.apellido, u.imagen
                            FROM resenas r
                            LEFT JOIN usuarios u ON r.usuario_id = u.id
                            WHERE r.apartamento_id = ?
                            ORDER BY r.id DESC"); // Ordena por el ID de la reseña
        $stmt_res->execute([$id_apartamento]);
        $resenas = $stmt_res->fetchAll();
        $resenas_total = count($resenas);

        // 3. Verificar si el usuario puede reseñar / Check if user can review (Seguro contra manipulación de sesión / Secure against session manipulation)
        if (isset($_SESSION['email'])) {
            $email_usuario = $_SESSION['email'];
            $fecha_actual = date('Y-m-d');
            $stmt_p = pdo()->prepare("SELECT COUNT(*) as c FROM reservas
                                      WHERE email_cliente = ?
                                      AND apartamento_id = ?
                                      AND fecha_checkout < ?
                                      AND estado = 'confirmada'");
            $stmt_p->execute([$email_usuario, $id_apartamento, $fecha_actual]);
            $puede_resenar = ((int) $stmt_p->fetchColumn() > 0);
        }

        // 4. Rangos Ocupados para el Calendario / Occupied ranges for the calendar
        $stmt_r = pdo()->prepare("SELECT fecha_checkin, fecha_checkout 
                                  FROM reservas 
                                  WHERE apartamento_id = ? 
                                  AND estado <> 'cancelada' 
                                  AND fecha_checkout > CURDATE()");
        $stmt_r->execute([$id_apartamento]);

        while ($row = $stmt_r->fetch()) {
            $from = $row['fecha_checkin'];
            $to = $row['fecha_checkout'];
            if (!$from || !$to) continue;

            try {
                // Ajuste para que el día de salida aparezca como disponible / Adjustment so the departure day appears as available
                $toMinus = (new DateTime($to))->modify('-1 day')->format('Y-m-d');
                if ($toMinus >= $from) {
                    $rangos_ocupados[] = ['from' => $from, 'to' => $toMinus];
                }
            } catch (Exception $e) {
                continue;
            }
        }

        // 5 y 6. Consultar Galería / Query Gallery (Imagen y Video en una sola consulta / Image and Video in a single query)
        $stmt_g = pdo()->prepare("SELECT ruta, tipo FROM galeria_apartamentos WHERE apartamento_id = ? ORDER BY orden ASC");
        $stmt_g->execute([$id_apartamento]);

        while ($row = $stmt_g->fetch()) {
            if ($row['tipo'] === 'video') {
                $videos_galeria[] = $row['ruta'];
            } else {
                $imagenes_galeria[] = $row['ruta'];
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Idioma y SEO
// El cambio de idioma lo hace js/apartamento-main.js SIN recargar la página.
// Aquí solo se elige el idioma inicial (?lang=xx o cookie "lang" del sitio) para
// <html lang>, el título y la descripción, y se generan las URLs por idioma.
// ---------------------------------------------------------------------------
require_once APP_DIR . '/Lang/i18n.php';

$lang = i18n_detect();
header('Content-Language: ' . $lang);

function apt_h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * Versión WebP optimizada de una foto del apartamento si existe; si no, la original.
 * $ancho = 640 da la miniatura (opt/nombre-640.webp); 0 da la grande (opt/nombre.webp).
 */
function apt_img(string $file, int $ancho = 0): string
{
    $file = basename($file);
    $base = pathinfo($file, PATHINFO_FILENAME);
    foreach ($ancho ? ["$base-$ancho.webp", "$base.webp"] : ["$base.webp"] as $opt) {
        if (is_file(__DIR__ . '/../../assets/img/apartamentos/opt/' . $opt)) {
            return '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        }
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
}

$tituloApt = $apartamento ? trim((string) $apartamento['titulo']) : '';

// URL canónica (amigable si hay slug) y una URL por idioma para hreflang
if ($apartamento && !empty($apartamento['slug'])) {
    $urlBase = SITE_URL . '/apartamento/' . rawurlencode($apartamento['slug']);
} else {
    $urlBase = SITE_URL . '/php/reserva-apartamento/apartamento.php?id=' . (int) $id_apartamento;
}
$aptUrl = static function (string $l) use ($urlBase): string {
    if ($l === I18N_DEFAULT) return $urlBase;
    return $urlBase . (str_contains($urlBase, '?') ? '&' : '?') . 'lang=' . $l;
};

// Título y descripción por idioma (también los usa el JS al cambiar de idioma)
$metaTextos = [
    'es' => ['Apartamento frente al mar en Santa Marta', 'Reserva el {t} en Reserva del Mar 1, Playa Salguero, Santa Marta: vista al mar, piscinas, wifi y seguridad 24/7. Consulta disponibilidad y precios.'],
    'en' => ['Beachfront apartment in Santa Marta', 'Book {t} at Reserva del Mar 1, Playa Salguero, Santa Marta: sea views, pools, wifi and 24/7 security. Check availability and prices.'],
    'fr' => ['Appartement en bord de mer à Santa Marta', 'Réservez {t} à Reserva del Mar 1, Playa Salguero, Santa Marta : vue sur la mer, piscines, wifi et sécurité 24h/24. Consultez disponibilités et tarifs.'],
    'it' => ['Appartamento fronte mare a Santa Marta', 'Prenota {t} a Reserva del Mar 1, Playa Salguero, Santa Marta: vista mare, piscine, wi-fi e sicurezza 24/7. Verifica disponibilità e prezzi.'],
    'pt' => ['Apartamento à beira-mar em Santa Marta', 'Reserve o {t} no Reserva del Mar 1, Playa Salguero, Santa Marta: vista para o mar, piscinas, wi-fi e segurança 24/7. Confira disponibilidade e preços.'],
];
$aptMeta = [];
foreach ($metaTextos as $l => [$tagline, $desc]) {
    $nombre = $tituloApt !== '' ? $tituloApt : 'Apartamento';
    $aptMeta[$l] = [
        'title' => $nombre . ' – ' . $tagline . ' | Santamartabeachfront',
        'desc'  => str_replace('{t}', $nombre, $desc),
    ];
}

$imgPrincipalUrl = ($apartamento && !empty($apartamento['imagen_principal']))
    ? '/assets/img/apartamentos/' . $apartamento['imagen_principal']
    : '/public/img/og-santamartabeachfront.jpg';

// Íconos de Material Symbols que usa esta página: Google Fonts entrega solo
// estos (icon_names), en vez de la fuente completa.
$iconosServicios = [
    "Acomodación y dormitorios" => "bed",
    "Entretenimiento" => "theater_comedy",
    "Aire acondicionado" => "ac_unit",
    "Vistas panorámicas" => "panorama",
    "Agua caliente" => "water_drop",
    "Amenities" => "soap",
    "Lavadora y Secadora" => "local_laundry_service",
    "Atención 24/7" => "support_agent",
    "Seguridad 24/7" => "local_police",
    "Coworking" => "work",
    "Wifi" => "wifi",
    "Televisión" => "tv",
    "Gimnasio" => "fitness_center",
    "Piscinas" => "pool",
    "Vista a la bahía" => "water",
    "Vista a la playa" => "beach_access",
    "Vista a las montañas" => "landscape",
    "Vista al mar" => "sailing",
    "Beneficios para huéspedes" => "loyalty",
    "Admitimos mascotas" => "pets",
    "Estadías largas" => "calendar_month",
    "Limpieza (cargo adicional)" => "cleaning_services",
    "Estacionamiento gratuito" => "local_parking",
    "Cafe · Bar Piso 1" => "coffee",
    "Cafetería Piso 18" => "coffee_maker",
    "Servicio de restaurantes" => "restaurant",
    "Check in 15:00 - 18:00 Hr" => "login",
    "Check out 11:00 Hr" => "logout",
    "Horas de silencio 23:00 - 7:00 Hr" => "volume_off"
];
$iconosPagina = array_merge(array_values($iconosServicios), [
    'add', 'call', 'check_circle', 'chevron_left', 'chevron_right', 'close', 'directions',
    'expand_more', 'fullscreen', 'image', 'location_on', 'login', 'mail', 'menu',
    'person_add', 'photo_library', 'play_arrow', 'play_circle', 'remove', 'share', 'star',
]);
$iconosPagina = array_unique($iconosPagina);
sort($iconosPagina, SORT_STRING);

// Datos estructurados (schema.org) para Google
$jsonLd = null;
if ($apartamento) {
    $fotosAbs = [SITE_URL . $imgPrincipalUrl];
    foreach (array_slice($imagenes_galeria, 0, 8) as $img) {
        $fotosAbs[] = SITE_URL . '/assets/img/apartamentos/' . $img;
    }
    $serviciosLd = [];
    $serviciosArr = json_decode((string) ($apartamento['servicios'] ?? ''), true);
    if (is_array($serviciosArr)) {
        foreach ($serviciosArr as $s) {
            $serviciosLd[] = ['@type' => 'LocationFeatureSpecification', 'name' => (string) $s, 'value' => true];
        }
    }
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            array_filter([
                '@type'       => 'VacationRental',
                '@id'         => $urlBase . '#rental',
                'name'        => $tituloApt,
                'url'         => $urlBase,
                'description' => $aptMeta['es']['desc'],
                'image'       => $fotosAbs,
                'brand'       => ['@type' => 'Brand', 'name' => 'Santamartabeachfront'],
                'address'     => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => 'Calle 22 # 1 - 67, Playa Salguero, Reserva del Mar 1, Torre 4',
                    'addressLocality' => 'Santa Marta',
                    'addressRegion'   => 'Magdalena',
                    'addressCountry'  => 'CO',
                ],
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 11.1909354, 'longitude' => -74.2306332],
                'checkinTime'  => '15:00',
                'checkoutTime' => '11:00',
                'containsPlace' => array_filter([
                    '@type'                 => 'Accommodation',
                    'additionalType'        => 'EntirePlace',
                    'occupancy'             => ['@type' => 'QuantitativeValue', 'value' => (int) $apartamento['capacidad']],
                    'numberOfBedrooms'      => (int) $apartamento['habitaciones'],
                    'numberOfBathroomsTotal' => (int) $apartamento['banos'],
                    'amenityFeature'        => $serviciosLd ?: null,
                ]),
                'aggregateRating' => $apartamento['total_resenas'] > 0 ? [
                    '@type'       => 'AggregateRating',
                    'ratingValue' => round((float) $apartamento['promedio_calificacion'], 1),
                    'reviewCount' => (int) $apartamento['total_resenas'],
                    'bestRating'  => 5,
                ] : null,
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Santamartabeachfront', 'item' => SITE_URL . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $tituloApt, 'item' => $urlBase],
                ],
            ],
        ],
    ];
} else {
    // Apartamento inexistente: 404 real para que Google no lo indexe
    http_response_code(404);
}

// Versión de los archivos estáticos (el navegador los guarda 1 año en caché)
$verJs  = @filemtime(__DIR__ . '/../../js/apartamento-main.js') ?: 1;
$verCss = @filemtime(__DIR__ . '/../../css/apartamento-main.css') ?: 1;
$verTw  = @filemtime(__DIR__ . '/../../css/apartamento-tailwind.min.css') ?: 1;
?>
<!DOCTYPE html>
<html class="dark" lang="<?= $lang ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?= apt_h($apartamento ? $aptMeta[$lang]['title'] : 'Apartamento no encontrado | Santamartabeachfront') ?></title>
    <meta name="description" content="<?= apt_h($aptMeta[$lang]['desc']) ?>">
    <meta name="theme-color" content="#0b0b0b">
    <?php if (!$apartamento || $isEmbed): ?>
        <meta name="robots" content="noindex, follow">
    <?php else: ?>
        <meta name="robots" content="index, follow, max-image-preview:large">
        <link rel="canonical" href="<?= apt_h($aptUrl($lang)) ?>">
        <?php foreach (I18N_LANGS as $code): ?>
            <link rel="alternate" hreflang="<?= $code ?>" href="<?= apt_h($aptUrl($code)) ?>">
        <?php endforeach; ?>
        <link rel="alternate" hreflang="x-default" href="<?= apt_h($aptUrl(I18N_DEFAULT)) ?>">

        <!-- Open Graph / redes sociales -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Santamartabeachfront">
        <meta property="og:url" content="<?= apt_h($aptUrl($lang)) ?>">
        <meta property="og:title" content="<?= apt_h($aptMeta[$lang]['title']) ?>">
        <meta property="og:description" content="<?= apt_h($aptMeta[$lang]['desc']) ?>">
        <meta property="og:image" content="<?= apt_h(SITE_URL . $imgPrincipalUrl) ?>">
        <meta property="og:locale" content="<?= I18N_LOCALES[$lang] ?>">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="<?= apt_h($aptMeta[$lang]['title']) ?>">
        <meta name="twitter:description" content="<?= apt_h($aptMeta[$lang]['desc']) ?>">
        <meta name="twitter:image" content="<?= apt_h(SITE_URL . $imgPrincipalUrl) ?>">
        <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
    <?php endif; ?>

    <link rel="icon" href="/public/img/logo-def-Photoroom.png" type="image/png">
    <link rel="manifest" href="/manifest.json">

    <!-- Conexiones anticipadas -->
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="dns-prefetch" href="https://flagcdn.com">
    <link rel="dns-prefetch" href="https://unpkg.com">
    <link rel="dns-prefetch" href="https://mt1.google.com">

    <?php if ($apartamento): ?>
        <!-- Foto principal (la imagen más grande de la pantalla): se pide primero -->
        <link rel="preload" as="image" href="<?= apt_h(apt_img($apartamento['imagen_principal'], 640)) ?>" type="image/webp" media="(max-width: 767px)" fetchpriority="high">
        <link rel="preload" as="image" href="<?= apt_h(apt_img($apartamento['imagen_principal'])) ?>" type="image/webp" media="(min-width: 768px)" fetchpriority="high">
        <style>.apt-hero-img{background-image:url("<?= apt_h(apt_img($apartamento['imagen_principal'], 640)) ?>")}@media (min-width:768px){.apt-hero-img{background-image:url("<?= apt_h(apt_img($apartamento['imagen_principal'])) ?>")}}</style>
    <?php endif; ?>

    <!-- Tailwind ya compilado (antes se generaba en el navegador con cdn.tailwindcss.com).
         Para regenerarlo: cd build && npm run build:css:apartamento -->
    <link rel="preload" as="font" type="font/woff2" href="/assets/fonts/plus-jakarta-sans-latin.woff2" crossorigin>
    <style>@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:400 800;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2")}<?php readfile(__DIR__ . '/../../css/apartamento-tailwind.min.css'); ?></style>
    <style><?php readfile(__DIR__ . '/../../css/apartamento-main.css'); ?></style>

    <!-- Íconos -->
    <style>
        .material-symbols-outlined{font-family:"Material Symbols Outlined";font-weight:normal;font-style:normal;font-size:24px;line-height:1;letter-spacing:normal;text-transform:none;display:inline-block;white-space:nowrap;word-wrap:normal;direction:ltr;-webkit-font-feature-settings:"liga";font-feature-settings:"liga";-webkit-font-smoothing:antialiased;width:1em;overflow:hidden}
        html:not(.ms-ok) .material-symbols-outlined{color:transparent!important}
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=<?= implode(',', $iconosPagina) ?>&amp;display=block" media="print" data-async-css>
    <script src="/js/pages/apartamento-1.js?v=<?= @filemtime(APP_ROOT . '/js/pages/apartamento-1.js') ?: 1 ?>"></script>

    <!-- Calendario: no bloquea el primer pintado -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css" media="print" data-async-css>
    <noscript>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/dark.css">
    </noscript>

    <!-- Textos por idioma para el cambio sin recarga -->
    <?= page_data('__APT__', ['meta' => $apartamento ? $aptMeta : null]) ?>
    <script src="/js/apartamento-main.js?v=<?= @filemtime(APP_ROOT . '/js/apartamento-main.js') ?: 1 ?>"></script>
</head>

<body class="bg-background-light dark:bg-background-dark text-[#111618] dark:text-white transition-colors duration-300">
    <?php if (!$isEmbed): ?>
        <header class="w-full bg-white dark:bg-background-dark border-b border-solid border-[#f0f3f4] dark:border-neutral-800 px-4 md:px-10 lg:px-40 py-3">
            <div class="flex items-center justify-between max-w-[1280px] mx-auto">
                <div class="flex items-center h-full">
                    <a href="/" class="flex items-center gap-2 logo-container" aria-label="Santamartabeachfront">
                        <img src="/public/img/logo-def-Photoroom-104.webp" alt="" class="h-10 md:h-8 w-auto" width="40" height="40">
                        <span class="hidden md:block brand-text text-neutral-900 dark:text-white text-lg font-black tracking-tighter uppercase">
                            Santamarta<span class="text-gold-400">beachfront</span>
                        </span>
                    </a>
                </div>

                <?php
                $langFlags = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];
                ?>
                <div class="hidden md:flex items-center gap-4 lg:gap-6">
                    <div class="relative" id="lang-selector">
                        <button data-action="toggleLangDesktop" id="lang-toggle-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="lang-dropdown" class="flex items-center gap-2 cursor-pointer px-3 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors">
                            <img id="current-lang-flag" src="https://flagcdn.com/<?= $langFlags[$lang] ?>.svg" class="w-5 h-5 rounded-full object-cover" width="20" height="20" alt="<?= I18N_LANG_LABELS[$lang] ?>">
                            <span class="sr-only" data-i18n="Idioma">Idioma</span>
                            <span id="current-lang-text" class="text-sm font-medium text-neutral-700 dark:text-neutral-200"><?= strtoupper($lang) ?></span>
                            <span class="material-symbols-outlined text-[18px] text-neutral-400" aria-hidden="true">expand_more</span>
                        </button>
                        <div id="lang-dropdown" class="hidden absolute right-0 mt-2 w-44 bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 rounded-xl shadow-xl overflow-hidden z-50">
                            <?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                                <a href="?lang=<?= $code ?>" data-set-lang="<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" aria-current="<?= $code === $lang ? 'true' : 'false' ?>" class="w-full flex items-center gap-3 px-4 py-3 text-sm hover:bg-neutral-50 dark:hover:bg-neutral-700 transition-colors text-neutral-700 dark:text-neutral-200<?= $code === $lang ? ' font-bold' : '' ?>">
                                    <img src="https://flagcdn.com/<?= $langFlags[$code] ?>.svg" class="w-5 h-5 rounded-full object-cover" width="20" height="20" alt="" loading="lazy">
                                    <span><?= $label ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="/auth/login.php" class="px-4 py-2 text-sm font-bold text-neutral-700 dark:text-white hover:text-primary transition-colors" data-i18n="Iniciar sesión">Iniciar sesión</a>
                        <a href="/auth/registro.php" class="px-5 py-2 rounded-lg bg-primary text-black text-sm font-bold hover:bg-primary/90 transition-all shadow-sm" data-i18n="Registrarse">Registrarse</a>
                    </div>
                </div>

                <button data-action="toggleMobileMenu" type="button" class="md:hidden p-2 text-neutral-600 dark:text-neutral-300" aria-controls="mobile-menu" data-i18n-aria="Menú" aria-label="Menú">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">menu</span>
                </button>
            </div>
        </header>

        <div id="mobile-menu" aria-hidden="true" inert class="fixed inset-0 z-[100] bg-white dark:bg-background-dark transform translate-x-full transition-transform duration-300 md:hidden flex flex-col">
            <div class="flex items-center justify-between p-4 border-b border-neutral-100 dark:border-neutral-800">

                <button data-action="toggleMobileMenu" data-args="[false]" type="button" class="p-2 text-neutral-600 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 rounded-full transition-colors" data-i18n-aria="Cerrar" aria-label="Cerrar">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 flex flex-col gap-6">
                <div class="border rounded-xl border-neutral-200 dark:border-neutral-700 p-4">
                    <button data-action="toggleLangMobile" type="button" class="w-full flex items-center justify-between" aria-controls="mobile-lang-options">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-medium text-neutral-500 dark:text-neutral-400" data-i18n="Idioma">Idioma</span>
                            <div class="flex items-center gap-2 px-2 py-1 bg-neutral-100 dark:bg-neutral-800 rounded-lg">
                                <img id="mobile-current-flag" src="https://flagcdn.com/<?= $langFlags[$lang] ?>.svg" class="w-4 h-4 rounded-full object-cover" width="16" height="16" alt="<?= I18N_LANG_LABELS[$lang] ?>">
                                <span id="mobile-current-text" class="text-sm font-bold text-neutral-700 dark:text-neutral-200"><?= strtoupper($lang) ?></span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-neutral-400" aria-hidden="true">expand_more</span>
                    </button>
                    <div id="mobile-lang-options" class="hidden mt-4 space-y-2 border-t border-neutral-100 dark:border-neutral-700 pt-4">
                        <?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                            <a href="?lang=<?= $code ?>" data-set-lang="<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" aria-current="<?= $code === $lang ? 'true' : 'false' ?>" class="w-full flex items-center gap-3 p-3 rounded-lg hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors text-neutral-700 dark:text-neutral-200<?= $code === $lang ? ' font-bold' : '' ?>">
                                <img src="https://flagcdn.com/<?= $langFlags[$code] ?>.svg" class="w-5 h-5 rounded-full object-cover" width="20" height="20" alt="" loading="lazy">
                                <span><?= $label ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <a href="/auth/login.php" class="flex items-center gap-3 p-4 rounded-xl border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-white font-bold hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors">
                        <span class="material-symbols-outlined text-neutral-400" aria-hidden="true">login</span>
                        <span data-i18n="Iniciar sesión">Iniciar sesión</span>
                    </a>
                    <a href="/auth/registro.php" class="flex items-center gap-3 p-4 rounded-xl bg-primary text-black font-bold shadow-lg shadow-black/40 hover:bg-primary/90 transition-all">
                        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                        <span data-i18n="Registrarse">Registrarse</span>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <main class="max-w-[1280px] mx-auto px-4 md:px-10 lg:px-40 py-6">
        <?php if ($apartamento): ?>
            <div class="flex flex-wrap justify-between items-end gap-4 py-4">
                <div class="flex flex-col gap-2">
                    <h1 class="text-[#111618] dark:text-white font-serif text-3xl sm:text-4xl md:text-5xl font-bold leading-tight break-words"><?= apt_h($apartamento['titulo']) ?></h1>
                    <div class="flex items-start gap-2 text-neutral-400 dark:text-neutral-400">
                        <span class="material-symbols-outlined text-sm mt-1" aria-hidden="true">location_on</span>
                        <p class="text-sm sm:text-base font-normal"><?= apt_h($apartamento['ubicacion']) ?> ·
                            <?php if ($apartamento['total_resenas'] > 0): ?>
                                <span class="whitespace-nowrap">★ <?= number_format($apartamento['promedio_calificacion'], 1) ?> (<?= (int) $apartamento['total_resenas'] ?> <span data-i18n="reseñas">reseñas</span>)</span>
                            <?php else: ?>
                                <span class="whitespace-nowrap">★ <span data-i18n="Sin reseñas">Sin reseñas</span></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button data-action="shareApartment" type="button" class="flex items-center gap-2 px-4 py-2 rounded-lg bg-transparent text-gold-300 border border-gold-400/50 text-sm font-bold hover:bg-gold-400/10 transition-colors shadow-lg">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">share</span>
                        <span data-i18n="Compartir">Compartir</span>
                    </button>


                </div>
            </div>

            <?php
            $ruta_img = '/assets/img/apartamentos/' . $apartamento['imagen_principal'];
            ?>

            <div class="grid grid-cols-2 md:grid-cols-4 grid-rows-2 gap-2 sm:gap-3 h-[420px] sm:h-[520px] md:h-[550px] mt-4 rounded-2xl overflow-hidden relative">

                <div data-action="openGallery" class="col-span-2 md:row-span-2 relative group overflow-hidden">
                    <div class="apt-hero-img w-full h-full bg-center bg-no-repeat bg-cover transition-transform duration-700 group-hover:scale-105 cursor-pointer"
                        role="img" aria-label="<?= apt_h($apartamento['titulo']) ?>"
                        ></div>
                    <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-black/20 cursor-pointer">
                        <div class="w-16 h-16 rounded-full bg-white/30 backdrop-blur-md flex items-center justify-center border border-white/50">
                            <span class="material-symbols-outlined text-white text-4xl">fullscreen</span>
                        </div>
                    </div>
                </div>
                <?php
                $media_items = [];
                foreach ($imagenes_galeria as $img) {
                    $media_items[] = ['type' => 'image', 'src' => apt_img($img, 640)];
                }
                foreach ($videos_galeria as $vid) {
                    $media_items[] = ['type' => 'video', 'src' => '/assets/video/apartamentos/' . $vid];
                }

                for ($i = 0; $i < 4; $i++):
                    if (isset($media_items[$i])):
                        $item = $media_items[$i];
                ?>
                        <div data-action="openGallery" class="relative group overflow-hidden cursor-pointer h-full min-h-[120px]">
                            <?php if ($item['type'] == 'image'): ?>
                                <div class="w-full h-full bg-center bg-no-repeat bg-cover transition-transform duration-500 group-hover:scale-105"
                                    role="img" data-i18n-aria="Foto del apartamento" aria-label="Foto del apartamento"
                                    style='background-image: url("<?= apt_h($item['src']) ?>");'></div>
                            <?php else: ?>
                                <div class="w-full h-full bg-black relative">
                                    <video src="<?= apt_h($item['src']) ?>" class="w-full h-full object-cover opacity-80" preload="metadata" muted playsinline></video>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-white text-2xl drop-shadow-lg">play_circle</span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($i == 3): // Botones de conteo 
                            ?>
                                <?php
                                $total_fotos = count($imagenes_galeria) + ($apartamento['imagen_principal'] ? 1 : 0);
                                $total_videos = count($videos_galeria);
                                ?>
                                <div class="absolute bottom-2 right-2 md:bottom-4 md:right-4 flex flex-col gap-1 md:gap-2 z-10">
                                    <button type="button" data-action="openGalleryButton" data-args="[&quot;$event&quot;]" class="bg-black/80 backdrop-blur-sm border border-gold-400/40 px-2 py-1.5 md:px-4 md:py-2.5 rounded-lg md:rounded-xl text-[10px] md:text-xs font-bold flex items-center gap-1 md:gap-2 text-white shadow-xl" title="Ver todas las fotos">
                                        <span class="material-symbols-outlined text-[14px] md:text-[18px]" aria-hidden="true">photo_library</span>
                                        <span><?php echo $total_fotos; ?> <span class="hidden sm:inline" data-i18n="Fotos">Fotos</span></span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="relative group overflow-hidden bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center min-h-[120px]">
                            <span class="material-symbols-outlined text-neutral-300 text-2xl">image</span>
                        </div>
                <?php
                    endif;
                endfor;
                ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-12 py-10">
                <div class="lg:col-span-2">
                    <div class="border-b border-neutral-200 dark:border-neutral-800 pb-6 mb-8">
                        <h2 class="text-xl sm:text-2xl font-bold mb-2"><span data-i18n="Alojamiento completo">Alojamiento completo</span>: <?= apt_h($apartamento['titulo']) ?></h2>
                        <p class="text-neutral-400 dark:text-neutral-400">6 - <?= (int) $apartamento['capacidad'] ?> <span data-i18n="huéspedes">huéspedes</span> · <?= (int) $apartamento['habitaciones'] ?> <span data-i18n="habitaciones">habitaciones</span> · <?= isset($apartamento['cama']) ? (int) $apartamento['cama'] : 0 ?> <span data-i18n="camas">camas</span> · <?= (int) $apartamento['banos'] ?> <span data-i18n="baños">baños</span></p>
                    </div>
                    <section class="mb-10">
                        <h2 class="text-xl font-bold mb-4" data-i18n="Sobre este apartamento">Sobre este apartamento</h2>
                        <p class="text-[#4b5563] dark:text-neutral-300 leading-relaxed break-words">
                            <?= nl2br(e((string) $apartamento['descripcion'])) ?>
                        </p>
                    </section>

                    <section class="mb-10 pt-8 border-t border-neutral-200 dark:border-neutral-800">
                        <h2 class="text-xl font-bold mb-6" data-i18n="Lo que este lugar ofrece">Lo que este lugar ofrece</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php
                            if (!empty($apartamento['servicios'])) {
                                $servicios = json_decode($apartamento['servicios'], true);

                                if (is_array($servicios)) {
                                    $count = 0;
                                    foreach ($servicios as $servicio) {
                                        $count++;
                                        $hiddenClass = ($count > 8) ? 'hidden service-item-extra' : '';
                                        $icono = $iconosServicios[$servicio] ?? 'check_circle';
                            ?>
                                        <div class="flex items-center gap-4 py-2 <?php echo $hiddenClass; ?>">
                                            <span class="material-symbols-outlined text-primary text-2xl" aria-hidden="true"><?= $icono ?></span>
                                            <span class="text-base font-medium" data-i18n="<?= apt_h($servicio) ?>"><?= apt_h($servicio) ?></span>
                                        </div>
                                    <?php
                                    }

                                    if (count($servicios) > 8) {
                                    ?>
                                        <div class="md:col-span-2 mt-4">
                                            <button data-action="toggleServices" type="button" id="toggle-services-btn" data-i18n="Mostrar más" class="border border-neutral-900 dark:border-white text-neutral-900 dark:text-white px-6 py-2.5 rounded-lg font-bold hover:bg-neutral-50 dark:hover:bg-neutral-800 transition-colors text-sm tracking-wide">Mostrar más</button>
                                        </div>
                            <?php
                                    }
                                }
                            } else {
                                echo '<p class="text-neutral-500" data-i18n="No hay servicios especificados.">No hay servicios especificados.</p>';
                            }
                            ?>
                        </div>
                    </section>

                    <div class="max-w-[600px] mx-auto bg-[#131313] rounded-3xl shadow-2xl border border-[#2d2920] overflow-hidden font-sans text-neutral-200">

                        <div class="p-5 sm:p-8 pb-4 sm:pb-6">
                            <h2 id="status-text" data-i18n="Seleccione su llegada" class="text-2xl sm:text-3xl font-bold text-white transition-all duration-300">Seleccione su llegada</h2>
                            <p id="helper-text" class="text-neutral-400 mt-2">Apartamento 1730 Reserva del Mar 1</p>
                        </div>

                        <div class="px-3 sm:px-8 pb-6 sm:pb-8">
                            <div class="flex justify-between items-center mb-4 sm:mb-6 px-2 sm:px-0">
                                <h3 id="calendar-month-year" class="font-bold text-lg text-gold-300 first-letter:uppercase" aria-live="polite"></h3>
                                <div class="flex space-x-2">
                                    <button type="button" id="prev-month" data-i18n-aria="Mes anterior" aria-label="Mes anterior" class="p-2 text-neutral-200 hover:bg-white/10 rounded-full border border-[#2d2920] transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                        </svg>
                                    </button>
                                    <button type="button" id="next-month" data-i18n-aria="Mes siguiente" aria-label="Mes siguiente" class="p-2 text-neutral-200 hover:bg-white/10 rounded-full border border-[#2d2920] transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-7 mb-2 border-b border-[#2d2920] pb-2" id="custom-calendar-weekdays">
                                <?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d): ?>
                                    <div class="text-center text-[10px] sm:text-xs font-bold text-gold-400 uppercase tracking-wider sm:tracking-widest"><?= $d ?></div>
                                <?php endforeach; ?>
                            </div>

                            <div class="grid grid-cols-7" id="custom-calendar-grid">
                                <!-- Generado por JS -->
                            </div>

                            <div class="mt-8 pt-6 border-t border-[#2d2920] flex flex-col gap-3">
                                <div class="flex justify-between items-center">
                                    <button type="button" id="custom-reset-btn" data-i18n="Borrar fechas" class="text-sm font-bold underline text-gold-300 hover:bg-white/5 px-4 py-2 rounded-lg">Borrar fechas</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        /* Estilos Airbnb */
                        .selected-point {
                            background-color: #d4af37 !important;
                            color: #0b0b0b !important;
                        }

                        .range-bg-active {
                            background-color: rgba(212, 175, 55, 0.16) !important;
                            display: block !important;
                        }
                    </style>

                    <!-- Reseñas -->
                    <section class="mb-10 pt-8 border-t border-neutral-200 dark:border-neutral-800">
                        <div class="flex items-center gap-2 mb-6">
                            <span class="material-symbols-outlined text-primary fill-1" aria-hidden="true">star</span>
                            <h2 class="text-xl font-bold" id="resenas-header">
                                <?php if ($apartamento['total_resenas'] > 0): ?>
                                    <?php echo number_format($apartamento['promedio_calificacion'], 1); ?> · <?php echo $apartamento['total_resenas']; ?> <span data-i18n="reseñas">reseñas</span>
                                <?php else: ?>
                                    <span data-i18n="Sin reseñas">Sin reseñas</span>
                                <?php endif; ?>
                            </h2>
                        </div>

                        <?php if ($resenas_total > 0): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8" id="reviews-grid">
                                <?php
                                $max_initial = 4;
                                $index = 0;
                                foreach ($resenas as $resena):
                                    $index++;
                                    $hiddenClass = ($index > $max_initial) ? 'hidden review-item-extra' : '';
                                    $nombre = trim(($resena['nombre'] ?? '') . ' ' . ($resena['apellido'] ?? ''));
                                    $nombreAnonimo = ($nombre === '');
                                    if ($nombreAnonimo) $nombre = 'Huésped';

                                    $img = '';
                                    if (!empty($resena['imagen'])) {
                                        $img = $resena['imagen'];
                                        if (str_starts_with($img, 'assets/')) {
                                            $img = '/' . ltrim($img, '/');
                                        } else {
                                            $img = '/assets/img/usuarios/' . ltrim($img, '/');
                                        }
                                    } else {
                                        $img = '/php/avatar.php?name=' . urlencode($nombre) . '&background=d4af37&color=0b0b0b';
                                    }

                                    $fechaTexto = '';
                                    $fechaIso = '';
                                    if ($resenas_fecha_col && !empty($resena[$resenas_fecha_col])) {
                                        $ts = strtotime($resena[$resenas_fecha_col]);
                                        $fechaTexto = date('m/Y', $ts);
                                        $fechaIso = date('Y-m-d', $ts); // el JS la muestra como "mes año" en el idioma actual
                                    }
                                    $cal = (int)($resena['calificacion'] ?? 0);
                                    if ($cal < 0) $cal = 0;
                                    if ($cal > 5) $cal = 5;
                                    $comentario = htmlspecialchars($resena['comentario'] ?? '');
                                ?>
                                    <div class="flex flex-col gap-3 <?php echo $hiddenClass; ?>">
                                        <div class="flex items-center gap-4">
                                            <img src="<?= apt_h($img) ?>" alt="" width="48" height="48" loading="lazy" decoding="async" class="w-12 h-12 shrink-0 rounded-full object-cover border border-neutral-200 dark:border-neutral-800">
                                            <div class="min-w-0">
                                                <p class="font-bold break-words"<?= $nombreAnonimo ? ' data-i18n="Huésped"' : '' ?>><?= apt_h($nombre) ?></p>
                                                <div class="flex items-center gap-2 text-xs text-neutral-400 dark:text-neutral-400">
                                                    <div class="flex items-center gap-0.5">
                                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                                            <span class="material-symbols-outlined text-[16px] <?php echo $s <= $cal ? 'text-primary' : 'text-neutral-300 dark:text-neutral-600'; ?>">star</span>
                                                        <?php endfor; ?>
                                                    </div>
                                                    <?php if ($fechaTexto !== ''): ?>
                                                        <span class="w-1 h-1 bg-neutral-300 dark:bg-neutral-600 rounded-full"></span>
                                                        <time datetime="<?= apt_h($fechaIso) ?>" data-date="<?= apt_h($fechaIso) ?>"><?= apt_h($fechaTexto) ?></time>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <p class="text-sm text-[#4b5563] dark:text-neutral-300 break-words"><?php echo $comentario; ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($resenas_total > 4): ?>
                                <button data-action="toggleReviews" type="button" id="toggle-reviews-btn" class="mt-8 text-primary font-bold hover:underline" data-i18n="Mostrar todas las reseñas">Mostrar todas las reseñas</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <div id="no-reviews-container" class="p-6 rounded-2xl bg-neutral-50 dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
                                <p class="text-sm text-neutral-600 dark:text-neutral-400" data-i18n="Aún no hay reseñas para este apartamento.">Aún no hay reseñas para este apartamento.</p>
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- inicio del del mapa -->
                    <section class="pt-8 border-t border-neutral-200 dark:border-neutral-800">
                        <h2 class="text-xl font-bold mb-6 text-neutral-900 dark:text-white" data-i18n="Dónde te quedarás">Dónde te quedarás</h2>

                        <div class="relative w-full h-64 sm:h-80 rounded-2xl overflow-hidden shadow-inner border border-neutral-200 dark:border-neutral-700 bg-neutral-200 dark:bg-neutral-800">
                            <div id="map" class="w-full h-full z-0"></div>

                            <a href="https://www.google.com/maps/dir/?api=1&amp;destination=11.1909354,-74.2306332"
                                target="_blank" rel="noopener"
                                class="absolute bottom-4 right-4 z-[1000] bg-white/90 backdrop-blur-sm dark:bg-neutral-900/90 text-neutral-800 dark:text-white px-4 py-2 rounded-xl shadow-lg text-xs font-bold flex items-center gap-2 hover:bg-white transition-all border border-neutral-100 dark:border-neutral-800">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">directions</span>
                                <span data-i18n="Cómo llegar">Cómo llegar</span>
                            </a>
                        </div>

                        <div class="mt-5 flex items-start gap-3">
                            <span class="material-symbols-outlined text-gold-400 mt-1" aria-hidden="true">location_on</span>
                            <div>
                                <p class="font-bold text-lg text-neutral-900 dark:text-white leading-tight">Apartamento 1730 - Torre 4 - Reserva del Mar 1</p>
                                <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">
                                    Calle 22 # 1 - 67 Playa Salguero, Santa Marta
                                </p>
                            </div>
                        </div>
                    </section>

                    <script src="/js/pages/apartamento-4.js?v=<?= @filemtime(APP_ROOT . '/js/pages/apartamento-4.js') ?: 1 ?>"></script>
                    <!-- Fin del mapa -->
                </div>

                <!-- Sidebar de Reserva -->
                <div class="lg:col-span-1">
                    <div class="sticky top-28 bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-2xl p-6">
                        <div class="flex justify-between items-baseline mb-6">
                            <div>
                                <span class="text-2xl font-black">$<?php echo number_format($apartamento['precio'], 0, ',', '.'); ?></span>
                                <span class="text-neutral-400 text-base" data-i18n="/ noche"> / noche</span>
                            </div>
                            <div class="flex items-center gap-1 text-sm font-semibold">
                                <span class="material-symbols-outlined text-primary text-[18px] fill-1">star</span> <?php echo $apartamento['total_resenas'] > 0 ? number_format($apartamento['promedio_calificacion'], 1) : '0'; ?>
                            </div>
                        </div>
                        <div class="rounded-xl border border-neutral-300 dark:border-neutral-700 mb-4 relative">
                            <div class="grid grid-cols-2 border-b border-neutral-300 dark:border-neutral-700">
                                <div class="p-3 border-r border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 cursor-pointer relative rounded-tl-xl">
                                    <p class="text-[10px] font-black uppercase text-[#111618] dark:text-white" data-i18n="Llegada">Llegada</p>
                                    <input id="checkin-input" type="text" placeholder="Agrega fecha" data-i18n-placeholder="Agrega fecha" class="w-full bg-transparent border-none p-0 text-sm font-medium focus:ring-0 placeholder:text-neutral-500" />
                                </div>
                                <div class="p-3 hover:bg-neutral-50 dark:hover:bg-neutral-800 cursor-pointer relative rounded-tr-xl" id="checkout-container">
                                    <p class="text-[10px] font-black uppercase text-[#111618] dark:text-white" data-i18n="Salida">Salida</p>
                                    <input id="checkout-input" type="text" placeholder="Agrega fecha" data-i18n-placeholder="Agrega fecha" class="w-full bg-transparent border-none p-0 text-sm font-medium focus:ring-0 placeholder:text-neutral-500" readonly />
                                </div>
                            </div>
                            <div class="relative">
                                <div id="guest-selector-trigger" class="p-3 hover:bg-neutral-50 dark:hover:bg-neutral-800 cursor-pointer flex justify-between items-center rounded-b-xl">
                                    <div>
                                        <p class="text-[10px] font-black uppercase text-[#111618] dark:text-white" data-i18n="Huéspedes">Huéspedes</p>
                                        <p id="guest-summary" class="text-sm font-medium text-neutral-700 dark:text-neutral-300">1 <span data-i18n="Huésped">Huésped</span></p>
                                    </div>
                                    <span class="material-symbols-outlined text-neutral-500">expand_more</span>
                                </div>

                                <div id="guest-dropdown" class="absolute top-full left-0 w-full bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-700 rounded-xl shadow-xl p-4 mt-2 z-20 hidden">
                                    <div class="flex justify-between items-center mb-4">
                                        <div>
                                            <p class="font-bold text-sm" data-i18n="Adultos">Adultos</p>
                                            <p class="text-xs text-neutral-500" data-i18n="Edad 13+">Edad 13+</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <button data-action="updateGuest" data-args="[&quot;adults&quot;, -1]" id="btn-adults-minus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300">
                                                <span class="material-symbols-outlined text-base">remove</span>
                                            </button>
                                            <span id="count-adults" class="w-4 text-center font-medium">1</span>
                                            <button data-action="updateGuest" data-args="[&quot;adults&quot;, 1]" id="btn-adults-plus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300">
                                                <span class="material-symbols-outlined text-base">add</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center mb-4">
                                        <div>
                                            <p class="font-bold text-sm" data-i18n="Niños">Niños</p>
                                            <p class="text-xs text-neutral-500" data-i18n="Edad 2-12">Edad 2-12</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <button data-action="updateGuest" data-args="[&quot;children&quot;, -1]" id="btn-children-minus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300" disabled>
                                                <span class="material-symbols-outlined text-base">remove</span>
                                            </button>
                                            <span id="count-children" class="w-4 text-center font-medium">0</span>
                                            <button data-action="updateGuest" data-args="[&quot;children&quot;, 1]" id="btn-children-plus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300">
                                                <span class="material-symbols-outlined text-base">add</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center mb-4">
                                        <div>
                                            <p class="font-bold text-sm" data-i18n="Bebés">Bebés</p>
                                            <p class="text-xs text-neutral-500" data-i18n="Menos de 2 años">Menos de 2 años</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <button data-action="updateGuest" data-args="[&quot;infants&quot;, -1]" id="btn-infants-minus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300" disabled>
                                                <span class="material-symbols-outlined text-base">remove</span>
                                            </button>
                                            <span id="count-infants" class="w-4 text-center font-medium">0</span>
                                            <button data-action="updateGuest" data-args="[&quot;infants&quot;, 1]" id="btn-infants-plus" class="w-8 h-8 rounded-full border border-neutral-300 flex items-center justify-center hover:border-black disabled:opacity-30 disabled:hover:border-neutral-300">
                                                <span class="material-symbols-outlined text-base">add</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center mb-4">
                                        <div>
                                            <p class="font-bold text-sm" data-i18n="Perro de guía">Perro de guía</p>
                                            <p class="text-xs text-neutral-500" data-i18n="¿Tienes un perro de guía?">¿Tienes un perro de guía?</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input type="checkbox" id="guide-dog-toggle" class="sr-only peer" data-on="change" data-action="toggleGuideDog" data-args="[&quot;$checked&quot;]">
                                                <div class="w-11 h-6 bg-neutral-200 peer-focus:outline-none rounded-full peer dark:bg-neutral-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-neutral-600 peer-checked:bg-primary"></div>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <button data-action="closeGuestDropdown" class="text-sm font-bold underline hover:text-primary" data-i18n="Cerrar">Cerrar</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button data-action="goToReservation" class="w-full py-4 bg-primary text-black rounded-xl font-bold text-lg hover:bg-primary/90 transition-all shadow-lg shadow-black/40 mb-4" data-i18n="Reservar ahora">
                            Reservar ahora
                        </button>
                        <p class="text-center text-sm text-neutral-400 mb-6" data-i18n="No se te cobrará nada todavía">No se te cobrará nada todavía</p>

                        <div id="price-breakdown" class="hidden space-y-3 mb-6">
                            <div class="flex justify-between text-base">
                                <span class="underline text-[#4b5563] dark:text-neutral-300">$<span id="base-price-display">0</span> x <span id="nights-display">0</span> <span id="nights-text" data-i18n="noches">noches</span></span>
                                <span class="font-medium">$<span id="subtotal-display">0</span></span>
                            </div>
                            <div class="flex justify-between text-base">
                                <span class="underline text-[#4b5563] dark:text-neutral-300" data-i18n="Tarifa de limpieza">Tarifa de limpieza</span>
                                <span class="font-medium">$<span id="cleaning-fee-display">0</span></span>
                            </div>

                            <div class="pt-4 border-t border-neutral-200 dark:border-neutral-800 flex justify-between items-center font-bold text-lg">
                                <span data-i18n="Total">Total</span>
                                <span>$<span id="total-display">0</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="text-center py-20">
                <h1 class="text-3xl font-bold mb-4" data-i18n="Apartamento no encontrado">Apartamento no encontrado</h1>
                <p class="mb-8" data-i18n="El apartamento que buscas no existe o ha sido eliminado.">El apartamento que buscas no existe o ha sido eliminado.</p>
                <a href="/" class="bg-primary text-black px-6 py-3 rounded-lg font-bold" data-i18n="Volver al inicio">Volver al inicio</a>
            </div>
        <?php endif; ?>
    </main>

    <?php if ($apartamento): ?>


        <!-- footer -->
        <footer class="bg-[#0a0a0a] text-white pt-10 pb-10 mt-[-2rem]" id="contacto">
            <div class="max-w-7xl mx-auto px-6 md:px-10">

                <!-- CONTENIDO PRINCIPAL -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-y-14 gap-x-10 xl:gap-x-16 py-16 items-start border-t border-white/5">

                    <!-- LOGO -->
                    <section class="lg:col-span-4 flex flex-col items-center md:items-start text-center md:text-left">
                        <a href="/" class="flex items-center gap-1 group w-fit mb-6">

                            <div class="w-24 h-24 md:w-32 md:h-32 shrink-0">
                                <img
                                    src="/public/img/logo-def-Photoroom-104.webp"
                                    alt=""
                                    width="128" height="128" loading="lazy" decoding="async"
                                    class="w-full h-full object-contain">
                            </div>

                            <span class="text-xl md:text-2xl font-bold text-white tracking-tighter -ml-2 md:-ml-4">
                                Santamarta<span class="text-gold-400">beachfront</span>
                            </span>

                        </a>

                        <p
                            class="text-neutral-300 text-sm leading-relaxed max-w-xs md:pl-5 md:border-l md:border-gold-400/20"
                            data-i18n="footer-desc">
                            La plataforma líder en alquileres vacacionales de lujo en Santa Marta.
                            Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.
                        </p>
                    </section>


                    <!-- CONTACTO -->
                    <section class="lg:col-span-4 flex flex-col items-center md:items-start">

                        <h2
                            class="font-bold mb-8 text-white uppercase tracking-widest text-xs"
                            data-i18n="footer-contact-title">
                            Información de Contacto
                        </h2>

                        <address class="not-italic">

                            <ul class="space-y-5 text-sm text-neutral-300 text-center md:text-left">

                                <li>
                                    <a
                                        href="mailto:17clouds@gmail.com"
                                        class="flex items-center justify-center md:justify-start gap-3 hover:text-gold-400 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400">
                                            mail
                                        </span>

                                        17clouds@gmail.com
                                    </a>
                                </li>

                                <li>
                                    <a
                                        href="https://wa.me/573183813381"
                                        class="flex items-center justify-center md:justify-start gap-3 hover:text-gold-400 transition-colors">
                                        <span class="material-symbols-outlined text-gold-400">
                                            call
                                        </span>

                                        +57 318 3813381
                                    </a>
                                </li>

                                <li class="flex items-start justify-center md:justify-start gap-3">

                                    <span class="material-symbols-outlined text-gold-400 shrink-0">
                                        location_on
                                    </span>

                                    <span>
                                        Apartamento 1730 - Torre 4 - Reserva del Mar 1<br>
                                        Calle 22 # 1 - 67 Playa Salguero,<br>
                                        Santa Marta, Colombia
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
                            Síguenos
                        </h2>

                        <nav aria-label="Redes sociales">

                            <ul class="flex gap-4 list-none p-0">

                                <li>
                                    <a
                                        class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                        href="#"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Instagram">
                                        <svg class="w-5 h-5 text-neutral-300 group-hover:text-black transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                                    </a>
                                </li>

                                <li>
                                    <a
                                        class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                        href="#"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Twitter">
                                        <svg class="w-5 h-5 text-neutral-300 group-hover:text-black transition-colors" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                    </a>
                                </li>

                                <li>
                                    <a
                                        class="w-12 h-12 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center hover:bg-gold-400 hover:border-gold-400 transition-all duration-300 group"
                                        href="#"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="TikTok">
                                        <svg class="w-5 h-5 text-neutral-300 group-hover:text-black transition-colors" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 0 1-2.59 2.5 2.6 2.6 0 0 1-2.6-2.6 2.6 2.6 0 0 1 3.35-2.49V9.64a5.73 5.73 0 0 0-.75-.05A5.69 5.69 0 0 0 4.17 15.3 5.69 5.69 0 0 0 9.86 21a5.69 5.69 0 0 0 5.69-5.69V9.01a7.35 7.35 0 0 0 4.3 1.38V7.3a4.3 4.3 0 0 1-3.25-1.48z"/></svg>
                                    </a>
                                </li>

                            </ul>

                        </nav>

                    </section>


                    <!-- QR / RESEÑAS -->
                    <section class="lg:col-span-2 flex flex-col items-center lg:items-start text-center lg:text-left">

                        <h2 class="font-bold mb-5 text-white uppercase tracking-wider text-xs" data-i18n="Comparte y califícanos">Comparte y califícanos</h2>

                        <div class="bg-white p-3 rounded-2xl shadow-xl">
                            <div id="qrcode-footer" class="w-[150px] h-[150px]"></div>
                        </div>

                        <p class="text-neutral-300 text-xs leading-relaxed mt-4 max-w-[180px]" data-i18n="qr_text_html">Escanea el código QR para visitar nuestro perfil en Google y <span class="text-gold-400 font-semibold">dejar tu reseña.</span></p>



                    </section>

                </div>


                <!-- PARTE INFERIOR -->
                <aside
                    class="flex flex-col md:flex-row justify-between items-center pt-8 border-t border-neutral-800 text-xs text-neutral-400 text-center gap-4">

                    <p>
                        ©
                        <time id="current-year" datetime="2026">2026</time>
                        Santamarta Beachfront.

                        <span data-i18n="foo_rights">
                            Todos los derechos reservados.
                        </span>
                        |
                        <span data-i18n="Hecho por">Hecho por</span>
                        <a
                            href="https://richardcastiblanco.xyz/"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-bold hover:text-white">
                            Richard Castiblanco
                        </a>
                    </p>


                    <nav aria-label="Enlaces legales">

                        <ul class="flex flex-wrap justify-center gap-x-8 gap-y-3 list-none p-0">

                            <li>
                                <a
                                    class="hover:text-white transition-colors"
                                    href="/php/politica-terminos/politica-privacidad.php"
                                    data-i18n="foo_privacy">Políticas de Privacidad
                                </a>
                            </li>

                            <li>
                                <a
                                    class="hover:text-white transition-colors"
                                    href="/php/politica-terminos/politica-privacidad.php"
                                    data-i18n="foo_terms">Términos y Condiciones
                                </a>
                            </li>

                        </ul>

                    </nav>

                </aside>

            </div>

        </footer>

        <!-- GENERACIÓN DEL QR: la librería se descarga solo cuando el pie de página se acerca -->
        <script src="/js/pages/apartamento-5.js?v=<?= @filemtime(APP_ROOT . '/js/pages/apartamento-5.js') ?: 1 ?>"></script>

        <script src="/js/pages/apartamento-6.js?v=<?= @filemtime(APP_ROOT . '/js/pages/apartamento-6.js') ?: 1 ?>"></script>

        <div id="gallery-modal" class="fixed inset-0 z-[100] bg-black/95 backdrop-blur-xl hidden flex-col transition-all duration-300">
            <div class="p-4 flex justify-between items-center text-white border-b border-white/10 bg-black/20 sticky top-0 w-full z-20">
                <button data-action="closeGallery" type="button" class="p-2 hover:bg-white/10 rounded-full transition-all group" data-i18n-aria="Cerrar" aria-label="Cerrar">
                    <span class="material-symbols-outlined group-hover:rotate-90 transition-transform" aria-hidden="true">close</span>
                </button>
                <div class="flex flex-col items-center">
                    <span class="font-bold text-lg tracking-wide" data-i18n="Galería del Apartamento">Galería del Apartamento</span>
                    <span class="text-xs text-white/50 uppercase tracking-widest" data-i18n="Explora los espacios">Explora los espacios</span>
                </div>
                <div class="w-10"></div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 md:p-8 lg:p-12">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 max-w-7xl mx-auto auto-rows-[150px] md:auto-rows-[200px]">
                    <?php $globalIndex = 0; ?>

                    <?php if ($apartamento['imagen_principal']): ?>
                        <div data-action="openLightbox" data-args="[<?php echo $globalIndex++; ?>]" class="col-span-2 row-span-2 relative rounded-2xl overflow-hidden cursor-pointer group shadow-2xl"
                           >
                            <img src="<?= apt_h(apt_img($apartamento['imagen_principal'])) ?>"
                                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
                                loading="lazy" decoding="async"
                                data-i18n-alt="Vista principal" alt="Vista principal">
                            <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end p-6">
                                <p class="text-white text-sm font-light" data-i18n="Vista principal">Vista principal</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($imagenes_galeria as $img): ?>
                        <div data-action="openLightbox" data-args="[<?php echo $globalIndex++; ?>]" class="relative rounded-xl md:rounded-2xl overflow-hidden cursor-pointer group shadow-lg"
                           >
                            <img src="<?= apt_h(apt_img($img, 640)) ?>"
                                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                loading="lazy" decoding="async"
                                data-i18n-alt="Foto del apartamento" alt="Foto del apartamento">
                            <div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition-colors"></div>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($videos_galeria as $vid): ?>
                        <div data-action="openLightbox" data-args="[<?php echo $globalIndex++; ?>]" class="relative rounded-xl md:rounded-2xl overflow-hidden bg-neutral-900 cursor-pointer group shadow-lg border border-white/5"
                           >
                            <video src="/assets/video/apartamentos/<?= apt_h($vid) ?>" preload="none" muted playsinline
                                class="w-full h-full object-cover opacity-60 group-hover:opacity-100 transition-opacity"></video>

                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <div class="w-12 h-12 flex items-center justify-center rounded-full bg-white/10 backdrop-blur-md border border-white/30 group-hover:scale-110 group-hover:bg-white/20 transition-all">
                                    <span class="material-symbols-outlined text-white text-3xl">play_arrow</span>
                                </div>
                                <span class="text-[10px] text-white/70 mt-2 font-bold tracking-tighter uppercase" data-i18n="Video Tour">Video Tour</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="py-20 text-center">
                    <p class="text-white/20 text-sm italic" data-i18n="Fin de la galería">Fin de la galería</p>
                </div>
            </div>
        </div>

        <!-- Modal para ver imagen/video individual en grande -->
        <div id="lightbox-modal" class="fixed inset-0 z-[110] bg-black/95 hidden flex justify-center items-center p-4">
            <button data-action="closeLightbox" type="button" class="absolute top-4 right-4 p-2 text-white hover:bg-white/20 rounded-full transition-colors z-30" data-i18n-aria="Cerrar" aria-label="Cerrar">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">close</span>
            </button>

            <button data-action="changeSlide" data-args="[-1]" type="button" class="absolute left-1 md:left-4 p-1 md:p-2 text-white bg-black/30 md:bg-transparent hover:bg-white/20 rounded-full transition-colors z-30" data-i18n-aria="Anterior" aria-label="Anterior">
                <span class="material-symbols-outlined text-4xl md:text-5xl" aria-hidden="true">chevron_left</span>
            </button>

            <div id="lightbox-content" class="w-full max-w-6xl h-full flex justify-center items-center relative p-2 md:p-4">
                <!-- Contenido dinámico -->
            </div>

            <button data-action="changeSlide" data-args="[1]" type="button" class="absolute right-1 md:right-4 p-1 md:p-2 text-white bg-black/30 md:bg-transparent hover:bg-white/20 rounded-full transition-colors z-30" data-i18n-aria="Siguiente" aria-label="Siguiente">
                <span class="material-symbols-outlined text-4xl md:text-5xl" aria-hidden="true">chevron_right</span>
            </button>
        </div>


    <?php endif; ?>

    <?php if ($apartamento): ?>
    <!-- Calendario (flatpickr): al final del body para no bloquear el primer pintado -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <?php
    $galeriaJs = [];
    if ($apartamento['imagen_principal']) $galeriaJs[] = ['type' => 'image', 'src' => apt_img($apartamento['imagen_principal'])];
    foreach ($imagenes_galeria as $img) $galeriaJs[] = ['type' => 'image', 'src' => apt_img($img)];
    foreach ($videos_galeria as $vid) $galeriaJs[] = ['type' => 'video', 'src' => '/assets/video/apartamentos/' . rawurlencode(basename((string) $vid))];
    echo page_data('__APT_PAGE__', [
        'id' => (int) $id_apartamento,
        'titulo' => $apartamento['titulo'] ?? 'Apartamento',
        'precio' => (float) $apartamento['precio'],
        'limpieza' => App\Models\Reserva::TARIFA_LIMPIEZA,
        'ocupadas' => $rangos_ocupados,
        'galeria' => $galeriaJs,
        'embed' => (bool) $isEmbed,
    ]);
    ?>
    <script src="/js/pages/apartamento.js?v=<?= @filemtime(APP_ROOT . '/js/pages/apartamento.js') ?: 1 ?>"></script>
    <?php endif; ?>

</body>

</html>
