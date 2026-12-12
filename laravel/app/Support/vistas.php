<?php

/*
 * Funciones y constantes que usan las vistas públicas.
 * Son las mismas que estaban al principio de cada página del sitio anterior
 * (index, apartamento, gastronomía, galería y política); aquí se declaran una sola vez.
 */

// ---------- Página principal ----------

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
    if (is_file(public_path($opt))) {
        return '/' . implode('/', array_map('rawurlencode', explode('/', $opt)));
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
}

// ---------- Apartamento ----------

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
        if (is_file(public_path('assets/img/apartamentos/opt/' . $opt))) {
            return '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        }
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
}

// ---------- Gastronomía ----------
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

// ---------- Galería (bienvenidosantamarta) ----------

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

// ---------- Política de privacidad y términos ----------

const LEGAL_EMAIL = '17clouds@gmail.com';
const LEGAL_PATH  = '/php/politica-terminos/politica-privacidad.php';

/** Bandera de cada idioma (igual que js/i18n.js). */
const LEGAL_FLAGS = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];

function flag(string $lang, int $size = 24, bool $lazy = true): string
{
    $cc = LEGAL_FLAGS[$lang] ?? 'co';
    return '<img class="flag" src="/assets/img/flags/' . $cc . '-40.png" srcset="/assets/img/flags/' . $cc . '-80.png 2x" width="' . $size . '" height="' . $size . '" alt="" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
}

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

// ---------- Panel del huésped ----------

/** Estado para mostrar: una reserva confirmada cuya salida ya pasó se ve como finalizada. */
function estadoReserva(array $r, string $hoy): string
{
    $estado = strtolower((string) $r['estado']);
    if ($estado === 'confirmada' && !empty($r['f_out']) && $r['f_out'] < $hoy) {
        return 'finalizada';
    }
    return in_array($estado, ['pendiente', 'confirmada', 'cancelada', 'finalizada'], true) ? $estado : 'pendiente';
}

const ESTADOS_RESERVA = [
    'pendiente'  => ['bg-gold-400 text-black', 'status-pending', 'Pendiente'],
    'confirmada' => ['bg-emerald-400 text-black', 'status-confirmed', 'Confirmada'],
    'cancelada'  => ['bg-red-600 text-white', 'status-cancelled', 'Cancelada'],
    'finalizada' => ['bg-neutral-600 text-white', 'status-finished', 'Finalizada'],
];
