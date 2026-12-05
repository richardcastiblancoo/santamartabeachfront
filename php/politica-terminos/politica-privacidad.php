<?php
declare(strict_types=1);

/*
 * Política de Privacidad y Términos – Santamartabeachfront (PHP 8.5).
 *
 * - Se pinta en el servidor en el idioma de la visita (es, en, fr, it, pt):
 *   ?lang=xx → cookie "lang" → español. Cada idioma tiene su URL (bueno para SEO).
 * - Los textos están en ./lang/{idioma}.php; solo se carga el idioma pedido.
 * - Sin Tailwind por CDN ni fuentes de iconos: CSS propio en línea e iconos SVG,
 *   así la página pesa poco y se pinta al instante.
 */

require __DIR__ . '/../../include/i18n.php';

const LEGAL_EMAIL = '17clouds@gmail.com';
const LEGAL_PATH  = '/php/politica-terminos/politica-privacidad.php';

/** Bandera de cada idioma (igual que js/i18n.js). */
const LEGAL_FLAGS = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];

function flag(string $lang, int $size = 24, bool $lazy = true): string
{
    $cc = LEGAL_FLAGS[$lang] ?? 'co';
    return '<img class="flag" src="/assets/img/flags/' . $cc . '-40.png" srcset="/assets/img/flags/' . $cc . '-80.png 2x" width="' . $size . '" height="' . $size . '" alt="" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
}

$lang = i18n_detect();
i18n_lang($lang);

// Recordar la elección para el resto del sitio (mismo formato que js/i18n.js)
if (isset($_GET['lang']) && ($_COOKIE['lang'] ?? '') !== $lang) {
    setcookie('lang', $lang, [
        'expires'  => time() + 31_536_000,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
}

/** @var array<string, mixed> $L */
$L = require __DIR__ . "/lang/{$lang}.php";

$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');

/** Texto escapado; {email} se convierte en enlace. */
$txt = static fn(string $s): string => str_replace(
    '{email}',
    '<a href="mailto:' . LEGAL_EMAIL . '">' . LEGAL_EMAIL . '</a>',
    $e($s),
);

$url = static fn(string $l): string => SITE_URL . LEGAL_PATH . ($l === I18N_DEFAULT ? '' : '?lang=' . $l);

/** Iconos SVG en línea (trazo). */
function icon(string $name, string $class = 'ico'): string
{
    $paths = [
        'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'badge'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16h10"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/><path d="M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>',
        'target'   => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'cookie'   => '<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5h.01M16 15.5h.01M12 12h.01M11 17h.01M7 14h.01"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'refund'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'key'      => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'child'    => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
        'alert'    => '<path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3z"/><path d="M12 9v4M12 17h.01"/>',
        'gavel'    => '<path d="m14 13-7.5 7.5a2.1 2.1 0 0 1-3-3L11 10"/><path d="m16 16 6-6M8 8l6-6M9 7l8 8M21 11l-8-8"/>',
        'scale'    => '<path d="M12 3v18M7 21h10M3 7h18"/><path d="m6 7-3 7a3 3 0 0 0 6 0zM18 7l-3 7a3 3 0 0 0 6 0z"/>',
        'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'print'    => '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'home'     => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
        'globe'    => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20"/>',
        'chevron'  => '<path d="m6 9 6 6 6-6"/>',
        'up'       => '<path d="m18 15-6-6-6 6"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'    => '<path d="M18 6 6 18M6 6l12 12"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    ];
    return '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? $paths['info']) . '</svg>';
}

/** Pinta un bloque de contenido. */
$block = static function (array $b) use ($e, $txt): string {
    return match ($b['type']) {
        'p'     => '<p>' . $txt($b['text']) . '</p>',
        'note'  => '<p class="note">' . icon('info') . '<span>' . $txt($b['text']) . '</span></p>',
        'ul'    => '<ul class="checks">' . implode('', array_map(
            static fn(string $i): string => '<li>' . icon('check') . '<span>' . $txt($i) . '</span></li>',
            $b['items'],
        )) . '</ul>',
        'cards' => '<div class="cards">' . implode('', array_map(
            static fn(array $c): string => '<div class="card"><p class="card-t">' . $e($c[0]) . '</p><p>' . $txt($c[1]) . '</p></div>',
            $b['items'],
        )) . '</div>',
        'table' => '<div class="table-wrap"><table><thead><tr><th scope="col">' . $e($b['head'][0]) . '</th><th scope="col">'
            . $e($b['head'][1]) . '</th></tr></thead><tbody>' . implode('', array_map(
                static fn(array $r): string => '<tr><td>' . $e($r[0]) . '</td><td><span class="pill pill-' . $e($r[2]) . '">' . $e($r[1]) . '</span></td></tr>',
                $b['rows'],
            )) . '</tbody></table></div>',
        default => '',
    };
};

header('Content-Type: text/html; charset=utf-8');
header('Content-Language: ' . $lang);
header('Cache-Control: no-cache'); // siempre revalida: los cambios se ven al instante
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Comprime el HTML (~45 KB → ~10 KB) si el servidor no lo hace ya
if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}

$n = 0;
?>
<!DOCTYPE html>
<html lang="<?= $e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($L['meta_title']) ?></title>
    <meta name="description" content="<?= $e($L['meta_desc']) ?>">
    <meta name="author" content="Santamartabeachfront">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="canonical" href="<?= $e($url($lang)) ?>">
<?php foreach (I18N_LANGS as $l): ?>
    <link rel="alternate" hreflang="<?= $l ?>" href="<?= $e($url($l)) ?>">
<?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= $e($url(I18N_DEFAULT)) ?>">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Santamartabeachfront">
    <meta property="og:locale" content="<?= I18N_LOCALES[$lang] ?>">
    <meta property="og:url" content="<?= $e($url($lang)) ?>">
    <meta property="og:title" content="<?= $e($L['meta_title']) ?>">
    <meta property="og:description" content="<?= $e($L['meta_desc']) ?>">
    <meta property="og:image" content="<?= SITE_URL ?>/public/img/og-santamartabeachfront.jpg">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="/public/img/logo-def-Photoroom.png" type="image/png">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/playfair-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/public/img/logo-def-Photoroom-104.webp" as="image" type="image/webp">

    <script>
        // Si el visitante eligió otro idioma en otra página del sitio, mostrar ese.
        (function () {
            var cur = "<?= $lang ?>", langs = <?= json_encode(I18N_LANGS) ?>, saved = null;
            try { saved = (localStorage.getItem("preferredLang") || "").toLowerCase(); } catch (e) {}
            if (!/[?&]lang=/.test(location.search) && saved && saved !== cur && langs.indexOf(saved) > -1) {
                location.replace("?lang=" + saved + location.hash);
                return;
            }
            try { localStorage.setItem("preferredLang", cur); } catch (e) {}
            document.cookie = "lang=" + cur + "; path=/; max-age=31536000; SameSite=Lax";
        })();
    </script>

    <?php ob_start(); ?><style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 400 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        @font-face { font-family: "Playfair Display"; font-style: normal; font-weight: 400 900; font-display: optional; src: url(/assets/fonts/playfair-display-latin.woff2) format("woff2"); }
        :root {
            --bg: #f8f6f1; --surface: #fff; --surface-2: #f3efe6; --border: #e6dfcf;
            --text: #141414; --muted: #5c564b;
            --primary: #8a6d24; --primary-600: #6b5419; --primary-soft: #f6efdc;
            --sand: #d4af37; --hero-1: #0b0b0b; --serif: "Playfair Display", Georgia, "Times New Roman", serif;
            --ok: #047857; --ok-bg: #d1fae5; --mid: #a16207; --mid-bg: #fef3c7; --no: #b91c1c; --no-bg: #fee2e2;
            --radius: 18px; --shadow: 0 1px 2px rgba(20, 20, 20, .04), 0 8px 24px rgba(20, 20, 20, .06);
            --header-h: 68px;
            color-scheme: light dark;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0a0a0a; --surface: #131313; --surface-2: #1b1a17; --border: #2d2920;
                --text: #f2ede3; --muted: #a9a191;
                --primary: #d4af37; --primary-600: #e6c766; --primary-soft: rgba(212, 175, 55, .12);
                --ok: #34d399; --ok-bg: rgba(52, 211, 153, .12); --mid: #fbbf24; --mid-bg: rgba(251, 191, 36, .12); --no: #f87171; --no-bg: rgba(248, 113, 113, .12);
                --shadow: 0 1px 2px rgba(0, 0, 0, .3);
            }
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: calc(var(--header-h) + 16px); -webkit-text-size-adjust: 100%; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { transition: none !important; } }
        body {
            margin: 0; background: var(--bg); color: var(--text);
            font: 400 16px/1.7 "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        /* Barra de desplazamiento dorada */
        html { scrollbar-color: var(--primary) var(--surface-2); }
        ::-webkit-scrollbar { width: 12px; height: 12px; }
        ::-webkit-scrollbar-track { background: var(--surface-2); }
        ::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 999px; border: 3px solid var(--surface-2); }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary-600); }
        a { color: var(--primary); text-underline-offset: 3px; }
        a:hover { color: var(--primary-600); }
        :focus-visible { outline: 3px solid var(--sand); outline-offset: 2px; border-radius: 6px; }
        .ico { width: 20px; height: 20px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .skip { position: absolute; left: -999px; top: 8px; z-index: 100; background: var(--surface); padding: 8px 14px; border-radius: 8px; }
        .skip:focus { left: 8px; }

        /* Barra de progreso */
        #progress { position: fixed; top: 0; left: 0; height: 3px; width: 100%; transform-origin: 0 50%; transform: scaleX(0); background: var(--sand); z-index: 60; }

        /* Header */
        .header { position: sticky; top: 0; z-index: 50; height: var(--header-h); background: color-mix(in srgb, var(--surface) 88%, transparent); backdrop-filter: saturate(160%) blur(12px); -webkit-backdrop-filter: saturate(160%) blur(12px); border-bottom: 1px solid var(--border); }
        .header .wrap { height: 100%; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); min-width: 0; }
        .brand img { width: 52px; height: 52px; object-fit: contain; }
        .brand b { font-weight: 800; letter-spacing: -.02em; text-transform: uppercase; font-size: 17px; white-space: nowrap; }
        .brand b span { color: var(--primary); }
        .actions { display: flex; align-items: center; gap: 8px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 16px; border-radius: 999px; font: 600 14px/1 inherit; font-family: inherit; text-decoration: none; border: 1px solid var(--border); background: var(--surface); color: var(--text); cursor: pointer; transition: background .2s, border-color .2s, transform .2s; }
        .btn:hover { border-color: var(--primary); color: var(--text); }
        .btn.btn-primary { background: var(--primary); border-color: var(--primary); color: #fff; }
        .btn.btn-primary:hover { background: var(--primary-600); color: #fff; }
        @media (prefers-color-scheme: dark) { .btn.btn-primary, .btn.btn-primary:hover, .burger[aria-expanded="true"] { color: #0b0b0b; } }

        /* Selector de idioma (sin JS: <details>) */
        .lang { position: relative; }
        .lang summary { list-style: none; }
        .lang summary::-webkit-details-marker { display: none; }
        .lang[open] summary .chev { transform: rotate(180deg); }
        .chev { width: 16px; height: 16px; transition: transform .2s; }
        .lang-menu { position: absolute; right: 0; top: calc(100% + 8px); min-width: 190px; margin: 0; padding: 6px; list-style: none; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; box-shadow: 0 16px 40px rgba(0, 0, 0, .18); }
        .lang-menu a, .mnav li a { display: flex; align-items: center; gap: 16px; padding: 11px 16px; border-radius: 10px; color: var(--text); text-decoration: none; font-size: 16px; font-weight: 400; transition: background .15s; }
        .lang-menu a:hover, .mnav li a:hover { background: var(--surface-2); }
        .lang-menu .lbl { flex: 1; }
        .flag { flex: none; border-radius: 50%; object-fit: cover; box-shadow: 0 0 0 1px var(--border); background: var(--surface-2); }
        .foot nav a { display: inline-flex; align-items: center; gap: 6px; }

        /* Hero */
        .hero { position: relative; overflow: hidden; color: #fff; background: var(--hero-1); border-bottom: 1px solid rgba(212, 175, 55, .35); }
        .hero::after { content: ""; position: absolute; inset: auto 0 -1px 0; height: 48px; background: var(--bg); clip-path: ellipse(75% 100% at 50% 100%); }
        .hero .wrap { position: relative; z-index: 1; padding-top: 56px; padding-bottom: 88px; }
        .kicker { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; border: 1px solid rgba(212, 175, 55, .45); background: transparent; color: var(--sand); font-size: 12px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
        .hero h1 { margin: 18px 0 14px; font-family: var(--serif); font-size: clamp(32px, 5vw, 56px); line-height: 1.1; font-weight: 700; letter-spacing: -.01em; max-width: 18ch; }
        .hero h1::after { content: ""; display: block; width: 64px; height: 2px; margin-top: 18px; background: var(--sand); }
        .hero .lead { margin: 0; max-width: 62ch; color: #cfc7b6; font-size: clamp(15px, 1.6vw, 18px); }
        .meta { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .chip { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; border: 1px solid rgba(212, 175, 55, .35); font-size: 13px; color: #ece5d4; background: transparent; font-family: inherit; }
        button.chip { cursor: pointer; }
        button.chip:hover { background: rgba(212, 175, 55, .14); border-color: var(--sand); }
        .chip .ico { width: 16px; height: 16px; }

        /* Diseño principal */
        .layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 28px;padding-top: 8px; padding-bottom: 64px; }
        @media (min-width: 1024px) { .layout { grid-template-columns: 280px minmax(0, 1fr); gap: 40px; } }

        /* Índice */
        .toc { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); }
        .toc summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 16px 18px; font-weight: 800; cursor: pointer; list-style: none; }
        .toc summary::-webkit-details-marker { display: none; }
        .toc[open] summary .chev { transform: rotate(180deg); }
        .toc nav { padding: 0 10px 12px; max-height: 60vh; overflow: auto; }
        .toc .part { margin: 12px 10px 6px; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .toc a { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; font-size: 14px; line-height: 1.35; color: var(--text); text-decoration: none; transition: background .15s, color .15s; }
        .toc a .ico { width: 18px; height: 18px; color: var(--primary); }
        .toc a:hover { background: var(--surface-2); }
        .toc a.active { background: var(--primary-soft); color: var(--primary); font-weight: 600; }
        .help { margin: 0 16px 16px; padding: 16px; border-radius: 14px; background: var(--primary-soft); border: 1px solid var(--border); font-size: 14px; }
        .help b { display: block; color: var(--primary); }
        .help p { margin: 4px 0 12px; color: var(--muted); }
        .help .btn { width: 100%; justify-content: center; }
        @media (min-width: 1024px) {
            .toc { position: sticky; top: calc(var(--header-h) + 20px); max-height: calc(100vh - var(--header-h) - 40px); display: flex; flex-direction: column; }
            .toc summary { pointer-events: none; }
            .toc summary .chev { display: none; }
            .toc nav { max-height: none; flex: 1; }
        }

        /* Contenido */
        .part-title { display: flex; align-items: center; gap: 12px; margin: 8px 0 16px; font-family: var(--serif); font-size: clamp(24px, 3vw, 30px); font-weight: 700; letter-spacing: 0; }
        .part-title::after { content: ""; flex: 1; height: 1px; background: color-mix(in srgb, var(--sand) 45%, transparent); }
        .part + .part { margin-top: 48px; }
        .sec { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); padding: clamp(20px, 4vw, 36px); margin-bottom: 18px; }
        .sec h2 { display: flex; align-items: center; gap: 14px; margin: 0 0 16px; font-family: var(--serif); font-size: clamp(20px, 2.4vw, 24px); line-height: 1.3; font-weight: 700; letter-spacing: 0; }
        .num { display: inline-grid; place-items: center; width: 40px; height: 40px; flex: none; border-radius: 12px; background: var(--primary-soft); color: var(--primary); }
        .num .ico { width: 20px; height: 20px; }
        .num-text { color: var(--muted); font-weight: 600; margin-right: 2px; }
        .sec p { margin: 0 0 14px; color: var(--muted); }
        .sec p:last-child { margin-bottom: 0; }
        .checks { list-style: none; margin: 0 0 14px; padding: 0; display: grid; gap: 10px; color: var(--muted); }
        .checks:last-child { margin-bottom: 0; }
        .checks li { display: flex; gap: 12px; align-items: flex-start; }
        .checks .ico { width: 18px; height: 18px; margin-top: 4px; color: var(--ok); stroke-width: 2.5; }
        .note { display: flex; gap: 12px; padding: 14px 16px; border-radius: 12px; background: var(--primary-soft); border-left: 4px solid var(--primary); color: var(--text) !important; font-size: 15px; }
        .note .ico { color: var(--primary); margin-top: 3px; }
        .cards { display: grid; gap: 12px; margin-bottom: 14px; }
        .cards:last-child { margin-bottom: 0; }
        @media (min-width: 640px) { .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } .card:last-child:nth-child(odd) { grid-column: 1 / -1; } }
        .card { padding: 16px 18px; border-radius: 14px; background: var(--surface-2); border: 1px solid var(--border); }
        .card p { margin: 0; font-size: 14.5px; overflow-wrap: anywhere; }
        .card .card-t { color: var(--text); font-weight: 800; margin-bottom: 4px; }
        .table-wrap { overflow-x: auto; margin: 4px 0 18px; border: 1px solid var(--border); border-radius: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        th { text-align: left; padding: 12px 18px; background: var(--surface-2); font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        td { padding: 14px 18px; border-top: 1px solid var(--border); color: var(--text); }
        .pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 800; white-space: nowrap; }
        .pill-ok { color: var(--ok); background: var(--ok-bg); }
        .pill-mid { color: var(--mid); background: var(--mid-bg); }
        .pill-no { color: var(--no); background: var(--no-bg); }

        /* Pie */
        .foot { border-top: 1px solid var(--border); padding: 28px 0; text-align: center; color: var(--muted); font-size: 14px; }
        .foot nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 16px; margin-bottom: 10px; }
        .foot a { color: var(--muted); text-decoration: none; font-weight: 600; }
        .foot a[aria-current], .foot a:hover { color: var(--primary); }
        #toTop { position: fixed; right: 18px; bottom: 18px; width: 48px; height: 48px; border-radius: 50%; border: 0; display: grid; place-items: center; background: var(--primary); color: #fff; box-shadow: 0 10px 24px rgba(0, 0, 0, .3); cursor: pointer; opacity: 0; visibility: hidden; transform: translateY(10px); transition: opacity .25s, transform .25s, visibility .25s; z-index: 40; }
        @media (prefers-color-scheme: dark) { #toTop { color: #0b0b0b; } }
        #toTop.show { opacity: 1; visibility: visible; transform: none; }

        /* Menú hamburguesa (móvil y tablet) */
        .burger { display: none; width: 44px; height: 44px; padding: 0; justify-content: center; border-radius: 12px; }
        .burger .i-close, .burger[aria-expanded="true"] .i-menu { display: none; }
        .burger[aria-expanded="true"] .i-close { display: block; }
        .burger[aria-expanded="true"] { background: var(--primary); border-color: var(--primary); color: #fff; }
        .mnav-backdrop { position: fixed; inset: var(--header-h) 0 0 0; z-index: 45; background: rgba(0, 0, 0, .5); opacity: 0; visibility: hidden; transition: opacity .25s, visibility .25s; }
        .mnav { position: fixed; top: var(--header-h); left: 0; right: 0; z-index: 46; max-height: calc(100dvh - var(--header-h)); overflow-y: auto; padding: 18px 20px 24px; background: var(--surface); border-bottom: 1px solid var(--border); box-shadow: 0 24px 48px rgba(0, 0, 0, .2); transform: translateY(-12px); opacity: 0; visibility: hidden; transition: transform .25s, opacity .25s, visibility .25s; }
        .mnav.open, .mnav.open + .mnav-backdrop { opacity: 1; visibility: visible; transform: none; }
        .mnav .btn { width: 100%; height: 50px; justify-content: center; font-size: 15px; border-radius: 14px; }
        .mnav-title { margin: 22px 4px 8px; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .mnav ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 2px; }
        body.menu-open { overflow: hidden; }
        @media (max-width: 768px) {
            .actions { display: none; }
            .burger { display: inline-flex; }
        }
        @media (min-width: 769px) { .mnav, .mnav-backdrop { display: none; } }

        /* Móvil */
        @media (max-width: 640px) {
            :root { --header-h: 60px; }
            .brand img { width: 42px; height: 42px; }
            .brand b, .btn .label { display: none; }
            .btn { padding: 0 12px; }
            .hero .wrap { padding-top: 36px; padding-bottom: 72px; }
            .sec h2 { gap: 10px; }
            .num { width: 34px; height: 34px; border-radius: 10px; }
            th, td { padding: 12px 14px; }
        }
        @media (max-width: 360px) { .wrap { padding: 0 14px; } }

        /* Impresión / PDF */
        @media print {
            .header, .mnav, .mnav-backdrop, .toc, #toTop, #progress, .meta button, .skip { display: none !important; }
            body, .sec { background: #fff; color: #000; }
            .hero { background: none; color: #000; }
            .hero::after { display: none; }
            .hero .lead, .kicker { color: #333; }
            .layout { display: block; }
            .sec { box-shadow: none; break-inside: avoid; border-color: #ccc; }
        }
    </style><?= preg_replace(['~/\*.*?\*/~s', '~\s+~', '~\s*([{};,>])\s*~', '~\s*:\s*~', '~;}~'], ['', ' ', '$1', ':', '}'], ob_get_clean()) ?>

</head>
<body>
    <a class="skip" href="#contenido"><?= $e($L['skip']) ?></a>
    <div id="progress" aria-hidden="true"></div>

    <header class="header">
        <div class="wrap">
            <a href="/<?= $lang === I18N_DEFAULT ? '' : '?lang=' . $lang ?>" class="brand" aria-label="Santamartabeachfront">
                <picture>
                    <source srcset="/public/img/logo-def-Photoroom-104.webp" type="image/webp">
                    <img src="/public/img/logo-def-Photoroom.png" alt="" width="52" height="52" decoding="async">
                </picture>
                <b>Santamarta<span>beachfront</span></b>
            </a>
            <div class="actions">
                <a class="btn btn-primary" href="/<?= $lang === I18N_DEFAULT ? '' : '?lang=' . $lang ?>"><?= icon('home') ?><span class="label"><?= $e($L['nav_home']) ?></span></a>
                <details class="lang">
                    <summary class="btn" aria-label="<?= $e($L['lang_label']) ?>: <?= strtoupper($lang) ?>">
                        <?= flag($lang, 24, false) ?><span><?= strtoupper($lang) ?></span><?= icon('chevron', 'ico chev') ?>
                    </summary>
                    <ul class="lang-menu">
<?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                        <li><a href="?lang=<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= flag($code, 26) ?><span class="lbl"><?= $e($label) ?></span></a></li>
<?php endforeach; ?>
                    </ul>
                </details>
            </div>
            <button type="button" class="btn burger" id="menuBtn" aria-controls="mnav" aria-expanded="false" aria-label="<?= $e($L['menu_open']) ?>">
                <?= icon('menu', 'ico i-menu') ?><?= icon('close', 'ico i-close') ?>
            </button>
        </div>
    </header>

    <nav class="mnav" id="mnav" aria-label="Menú">
        <a class="btn btn-primary" href="/<?= $lang === I18N_DEFAULT ? '' : '?lang=' . $lang ?>"><?= icon('home') ?><?= $e($L['nav_home']) ?></a>
        <p class="mnav-title"><?= $e($L['lang_label']) ?></p>
        <ul>
<?php foreach (I18N_LANG_LABELS as $code => $label): ?>
            <li><a href="?lang=<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= flag($code, 26) ?><span class="lbl"><?= $e($label) ?></span></a></li>
<?php endforeach; ?>
        </ul>
    </nav>
    <div class="mnav-backdrop" id="mnavBackdrop" aria-hidden="true"></div>

    <section class="hero">
        <div class="wrap">
            <span class="kicker"><?= icon('shield') ?><?= $e($L['kicker']) ?></span>
            <h1><?= $e($L['title']) ?></h1>
            <p class="lead"><?= $e($L['lead']) ?></p>
            <div class="meta">
                <span class="chip"><?= icon('calendar') ?><?= $e($L['updated']) ?></span>
                <span class="chip"><?= icon('clock') ?><?= $e($L['reading']) ?></span>
                <button type="button" class="chip" onclick="window.print()"><?= icon('print') ?><?= $e($L['print']) ?></button>
            </div>
        </div>
    </section>

    <div class="wrap layout">
        <aside>
            <details class="toc" id="toc" open>
                <summary><span style="display:flex;align-items:center;gap:10px"><?= icon('list') ?><?= $e($L['toc_title']) ?></span><?= icon('chevron', 'ico chev') ?></summary>
                <nav aria-label="<?= $e($L['toc_title']) ?>">
<?php $i = 0; foreach ($L['parts'] as $part): ?>
                    <p class="part"><?= $e($part['title']) ?></p>
<?php foreach ($part['sections'] as $s): $i++; ?>
                    <a href="#<?= $e($s['id']) ?>"><?= icon($s['icon']) ?><span><?= $i ?>. <?= $e($s['title']) ?></span></a>
<?php endforeach; endforeach; ?>
                </nav>
                <div class="help">
                    <b><?= $e($L['help_title']) ?></b>
                    <p><?= $e($L['help_desc']) ?></p>
                    <a class="btn btn-primary" href="mailto:<?= LEGAL_EMAIL ?>"><?= icon('mail') ?><?= LEGAL_EMAIL ?></a>
                </div>
            </details>
        </aside>

        <main id="contenido">
<?php foreach ($L['parts'] as $part): ?>
            <div class="part" id="<?= $e($part['id']) ?>">
                <h2 class="part-title"><?= $e($part['title']) ?></h2>
<?php foreach ($part['sections'] as $s): $n++; ?>
                <section class="sec" id="<?= $e($s['id']) ?>" aria-labelledby="h-<?= $e($s['id']) ?>">
                    <h2 id="h-<?= $e($s['id']) ?>"><span class="num"><?= icon($s['icon']) ?></span><span><span class="num-text"><?= $n ?>.</span> <?= $e($s['title']) ?></span></h2>
                    <?= implode("\n                    ", array_map($block, $s['blocks'])) ?>

                </section>
<?php endforeach; ?>
            </div>
<?php endforeach; ?>
        </main>
    </div>

    <footer class="foot">
        <div class="wrap">
            <nav aria-label="<?= $e($L['lang_label']) ?>">
<?php foreach (I18N_LANG_LABELS as $code => $label): ?>
                <a href="?lang=<?= $code ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= flag($code, 18) ?><?= $e($label) ?></a>
<?php endforeach; ?>
            </nav>
            © <?= date('Y') ?> Santamartabeachfront — <?= $e($L['rights']) ?>
        </div>
    </footer>

    <button id="toTop" type="button" aria-label="<?= $e($L['back_top']) ?>"><?= icon('up') ?></button>

    <script>
        (function () {
            var progress = document.getElementById("progress"),
                toTop = document.getElementById("toTop"),
                toc = document.getElementById("toc"),
                links = toc.querySelectorAll("nav a"),
                lang = document.querySelector(".lang"),
                desktop = matchMedia("(min-width: 1024px)"),
                ticking = false;

            // En móvil el índice empieza cerrado; en escritorio siempre abierto
            function syncToc() { toc.open = desktop.matches; }
            syncToc();
            desktop.addEventListener("change", syncToc);

            // Barra de progreso + botón "volver arriba" (un solo cálculo por frame)
            function onScroll() {
                var h = document.documentElement, max = h.scrollHeight - h.clientHeight;
                progress.style.transform = "scaleX(" + (max > 0 ? h.scrollTop / max : 0) + ")";
                toTop.classList.toggle("show", h.scrollTop > 600);
                ticking = false;
            }
            addEventListener("scroll", function () {
                if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
            }, { passive: true });
            requestAnimationFrame(onScroll);
            toTop.addEventListener("click", function () { scrollTo({ top: 0 }); });

            // Resaltar la sección visible en el índice
            var byId = {};
            links.forEach(function (a) { byId[a.hash.slice(1)] = a; });
            if ("IntersectionObserver" in window) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (!en.isIntersecting) return;
                        links.forEach(function (a) { a.classList.remove("active"); a.removeAttribute("aria-current"); });
                        var a = byId[en.target.id];
                        if (a) { a.classList.add("active"); a.setAttribute("aria-current", "location"); }
                    });
                }, { rootMargin: "-20% 0px -70% 0px" });
                document.querySelectorAll(".sec").forEach(function (s) { io.observe(s); });
            }

            // En móvil cerrar el índice al elegir una sección
            links.forEach(function (a) {
                a.addEventListener("click", function () { if (!desktop.matches) toc.open = false; });
            });

            // Menú hamburguesa (móvil/tablet): Inicio + idiomas
            var menuBtn = document.getElementById("menuBtn"),
                mnav = document.getElementById("mnav"),
                backdrop = document.getElementById("mnavBackdrop");
            function setMenu(open) {
                mnav.classList.toggle("open", open);
                menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
                document.body.classList.toggle("menu-open", open);
            }
            menuBtn.addEventListener("click", function () { setMenu(!mnav.classList.contains("open")); });
            backdrop.addEventListener("click", function () { setMenu(false); });
            matchMedia("(min-width: 769px)").addEventListener("change", function (m) { if (m.matches) setMenu(false); });
            document.addEventListener("keydown", function (e) {
                if (e.key === "Escape" && mnav.classList.contains("open")) { setMenu(false); menuBtn.focus(); }
            });

            // Cerrar el menú de idioma al hacer clic fuera o con Escape
            document.addEventListener("click", function (e) { if (lang.open && !lang.contains(e.target)) lang.open = false; });
            document.addEventListener("keydown", function (e) { if (e.key === "Escape") lang.open = false; });
        })();
    </script>
</body>
</html>
