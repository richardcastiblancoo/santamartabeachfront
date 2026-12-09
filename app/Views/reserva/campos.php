<?php
declare(strict_types=1);

/*
 * Campos compartidos de los formularios de reserva (PHP 8.5).
 * Los usan reservar.php y dashboard-huesped/vista_reserva_express.php,
 * y procesar_reserva.php para validar y armar el correo al administrador.
 *
 * Los textos se traducen en el navegador con js/reserva-i18n.js (data-key / data-ph).
 * $c = clases CSS de cada página: ['label' => ..., 'input' => ..., 'box' => ...]
 */

const RF_TIPOS_DOC = [
    'CC'        => 'doc_cc',
    'CE'        => 'doc_ce',
    'Pasaporte' => 'doc_passport',
    'TI'        => 'doc_ti',
    'PPT/PEP'   => 'doc_ppt',
    'Otro'      => 'doc_other',
];

const RF_INDICATIVOS = [
    '+57'  => 'CO +57',  '+1'   => 'US/CA +1', '+52'  => 'MX +52', '+34'  => 'ES +34',
    '+33'  => 'FR +33',  '+39'  => 'IT +39',   '+351' => 'PT +351', '+55' => 'BR +55',
    '+54'  => 'AR +54',  '+56'  => 'CL +56',   '+51'  => 'PE +51', '+593' => 'EC +593',
    '+58'  => 'VE +58',  '+507' => 'PA +507',  '+506' => 'CR +506', '+44' => 'UK +44',
    '+49'  => 'DE +49',  '+31'  => 'NL +31',   '+41'  => 'CH +41',
];

const RF_HORAS_LLEGADA = [
    'Aún no lo sé'           => 'opt_arrival_unknown',
    'Mañana (8:00-12:00)'    => 'opt_morning',
    'Tarde (12:00-18:00)'    => 'opt_afternoon',
    'Noche (18:00-22:00)'    => 'opt_night',
    'Después de las 22:00'   => 'opt_late',
];

const RF_MOTIVOS = [
    'Vacaciones'          => 'reason_vacation',
    'Visita familiar'     => 'reason_family',
    'Trabajo'             => 'reason_work',
    'Evento/celebración'  => 'reason_event',
    'Otro'                => 'reason_other',
];

const RF_PRODUCTOS_PAGO = [
    'Cuenta de ahorros'  => 'prod_savings',
    'Cuenta corriente'   => 'prod_checking',
    'Tarjeta de crédito' => 'prod_credit',
    'Tarjeta débito'     => 'prod_debit',
    'Billetera digital'  => 'prod_wallet',
];

const RF_TIPOS_CUENTA = [
    'Ahorros'          => 'acc_savings',
    'Corriente'        => 'acc_checking',
    'Nequi/Daviplata'  => 'acc_wallet',
];

const RF_BANCOS = [
    'Bancolombia', 'Davivienda', 'Banco de Bogotá', 'BBVA Colombia', 'Banco de Occidente',
    'Banco Popular', 'Banco AV Villas', 'Scotiabank Colpatria', 'Banco Caja Social', 'Itaú',
    'Banco Falabella', 'Banco Agrario', 'Nequi', 'Daviplata', 'Nu Colombia', 'Lulo Bank',
];

function rf_e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Enlaza cada <label> con el siguiente campo (for / id = "rf-<name>").
 * Salta los campos que ya tienen aria-label (p. ej. el indicativo del teléfono).
 */
function rf_enlazar(string $html): string
{
    return preg_replace_callback(
        '~<label class="([^"]*)"((?: data-key="[^"]*")?)>(.*?)</label>(.*?)<(input|select|textarea)\b(?![^>]*aria-label)([^>]*?)\bname="([\w-]+)"~s',
        static function (array $m): string {
            $id = 'rf-' . $m[7];
            return '<label for="' . $id . '" class="' . $m[1] . '"' . $m[2] . '>' . $m[3] . '</label>'
                . $m[4] . '<' . $m[5] . ' id="' . $id . '"' . $m[6] . 'name="' . $m[7] . '"';
        },
        $html,
    ) ?? $html;
}

/** <select> con opciones traducibles (valor guardado en español). */
function rf_select(string $name, array $opciones, string $cls, bool $required = false, string $selected = ''): string
{
    $html = '<select name="' . $name . '" class="' . $cls . '"' . ($required ? ' required' : '') . '>'
        . '<option value="" data-key="select_ph">Selecciona…</option>';
    foreach ($opciones as $valor => $clave) {
        $html .= '<option value="' . rf_e((string) $valor) . '" data-key="' . $clave . '"'
            . ((string) $valor === $selected ? ' selected' : '') . '>' . rf_e((string) $valor) . '</option>';
    }
    return $html . '</select>';
}

/** Lista de bancos para autocompletar (una sola vez por página). */
function rf_bancos_datalist(): string
{
    return '<datalist id="rf-bancos">' . implode('', array_map(
        static fn(string $b): string => '<option value="' . rf_e($b) . '">',
        RF_BANCOS,
    )) . '</datalist>';
}

/** Teléfono con indicativo de país. */
function rf_telefono(array $c, string $valor = ''): string
{
    $sel = '<select name="indicativo" aria-label="Indicativo" class="' . $c['input'] . ' rf-cc">';
    foreach (RF_INDICATIVOS as $code => $label) {
        $sel .= '<option value="' . $code . '">' . $label . '</option>';
    }
    $sel .= '</select>';

    return rf_enlazar('<div class="rf-field rf-full"><label class="' . $c['label'] . '" data-key="label_phone">Teléfono / WhatsApp</label>'
        . '<div class="rf-phone">' . $sel
        . '<input type="tel" name="telefono" required inputmode="tel" autocomplete="tel-national" value="' . rf_e($valor) . '" data-ph="ph_phone" placeholder="300 123 4567" class="' . $c['input'] . '">'
        . '</div></div>');
}

/** Documento + datos de registro del huésped (Migración Colombia / registro hotelero). */
function rf_datos_personales(array $c, string $identificacion = ''): string
{
    $l = $c['label'];
    $i = $c['input'];
    $_ = static fn(string $s): string => $s; // permite llamar funciones dentro del heredoc
    $hoy = date('Y-m-d');

    return rf_enlazar(<<<HTML
    <div class="rf-grid">
        <div class="rf-field">
            <label class="{$l}" data-key="label_doc_type">Tipo de documento</label>
            {$_(rf_select('tipo_documento', RF_TIPOS_DOC, $i, true))}
        </div>
        <div class="rf-field">
            <label class="{$l}" data-key="label_id_passport">Número de documento</label>
            <input type="text" name="identificacion" required maxlength="30" autocomplete="off" value="{$_(rf_e($identificacion))}" data-ph="ph_id" placeholder="Ingresa tu número de documento" class="{$i}">
        </div>
        <div class="rf-field">
            <label class="{$l}" data-key="label_nationality">Nacionalidad</label>
            <input type="text" name="nacionalidad" required maxlength="60" autocomplete="country-name" data-ph="ph_nationality" placeholder="Ej: Colombiana" class="{$i}">
        </div>
        <div class="rf-field">
            <label class="{$l}" data-key="label_birthdate">Fecha de nacimiento</label>
            <input type="date" name="fecha_nacimiento" required max="{$hoy}" min="1900-01-01" autocomplete="bday" class="{$i}">
        </div>
        <div class="rf-field rf-full">
            <label class="{$l}" data-key="label_residence">Ciudad y país de residencia</label>
            <input type="text" name="residencia" required maxlength="100" autocomplete="address-level2" data-ph="ph_residence" placeholder="Ej: Medellín, Colombia" class="{$i}">
        </div>
        <div class="rf-field">
            <label class="{$l}" data-key="label_arrival_time">Hora estimada de llegada</label>
            {$_(rf_select('hora_llegada', RF_HORAS_LLEGADA, $i))}
        </div>
        <div class="rf-field">
            <label class="{$l}" data-key="label_trip_reason">Motivo del viaje</label>
            {$_(rf_select('motivo_viaje', RF_MOTIVOS, $i))}
        </div>
        <div class="rf-field rf-full">
            <label class="{$l}" data-key="label_comments">Solicitudes especiales (opcional)</label>
            <textarea name="comentarios" rows="3" maxlength="600" data-ph="ph_comments" placeholder="Ej: cuna para bebé, llegada tarde, celebración…" class="{$i}"></textarea>
        </div>
    </div>
    HTML);
}

/** Detalles del banco desde el que paga (solo si elige transferencia). Nunca el número completo de tarjeta. */
function rf_detalles_banco(array $c): string
{
    $l = $c['label'];
    $i = $c['input'];
    $_ = static fn(string $s): string => $s; // permite llamar funciones dentro del heredoc

    return rf_enlazar(<<<HTML
    <div id="bank-input-container" class="rf-bank hidden {$c['box']}">
        <p class="rf-title" data-key="h_bank_details">Detalles del banco</p>
        <p class="rf-help" data-key="p_bank_details">Indícanos desde dónde harás el pago para identificarlo más rápido.</p>
        <div class="rf-grid">
            <div class="rf-field">
                <label class="{$l}" data-key="label_bank_name">Banco o entidad</label>
                <input type="text" name="banco_nombre" list="rf-bancos" maxlength="60" data-ph="ph_bank" placeholder="Ej: Bancolombia, Davivienda, Nequi…" class="{$i}" data-req-transfer>
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_bank_product">Medio de pago</label>
                {$_(str_replace('<select ', '<select data-req-transfer ', rf_select('banco_producto', RF_PRODUCTOS_PAGO, $i)))}
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_bank_holder">Titular del pago</label>
                <input type="text" name="banco_titular" maxlength="80" autocomplete="cc-name" data-ph="ph_holder" placeholder="Nombre como aparece en el banco" class="{$i}" data-req-transfer>
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_last4">Últimos 4 dígitos (opcional)</label>
                <input type="text" name="banco_ultimos4" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off" placeholder="••••" class="{$i}">
            </div>
        </div>
        <p class="rf-safe">🔒 <span data-key="card_safety">Por tu seguridad, nunca te pediremos el número completo de tu tarjeta, la fecha de vencimiento ni el código CVV.</span></p>
    </div>
    HTML);
}

/** Cuenta del cliente para reembolsos / devolución del depósito. */
function rf_cuenta_devolucion(array $c): string
{
    $l = $c['label'];
    $i = $c['input'];
    $_ = static fn(string $s): string => $s; // permite llamar funciones dentro del heredoc

    return rf_enlazar(<<<HTML
    <div class="rf-refund">
        <p class="rf-title" data-key="h_refund">Cuenta bancaria para devoluciones</p>
        <p class="rf-help" data-key="refund_desc">Si corresponde un reembolso o la devolución del depósito, lo enviaremos a esta cuenta.</p>
        <div class="rf-grid">
            <div class="rf-field">
                <label class="{$l}" data-key="label_refund_bank">Banco</label>
                <input type="text" name="dev_banco" list="rf-bancos" maxlength="60" data-ph="ph_bank" placeholder="Ej: Bancolombia, Davivienda, Nequi…" class="{$i}">
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_refund_type">Tipo de cuenta</label>
                {$_(rf_select('dev_tipo', RF_TIPOS_CUENTA, $i))}
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_refund_number">Número de cuenta</label>
                <input type="text" name="dev_numero" inputmode="numeric" maxlength="30" autocomplete="off" class="{$i}">
            </div>
            <div class="rf-field">
                <label class="{$l}" data-key="label_refund_holder">Titular de la cuenta</label>
                <input type="text" name="dev_titular" maxlength="80" class="{$i}">
            </div>
            <div class="rf-field rf-full">
                <label class="{$l}" data-key="label_refund_doc">Documento del titular</label>
                <input type="text" name="dev_documento" maxlength="30" autocomplete="off" class="{$i}">
            </div>
        </div>
    </div>
    HTML);
}

/** Estilos mínimos de los campos compartidos (se suman al Tailwind de cada página). */
function rf_estilos(): string
{
    return <<<HTML
    <style>
        .rf-grid { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
        @media (min-width: 640px) { .rf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rf-full { grid-column: 1 / -1; } }
        .rf-field { display: flex; flex-direction: column; gap: .4rem; min-width: 0; }
        .rf-field select, .rf-field input, .rf-field textarea { width: 100%; }
        .rf-phone { display: flex; gap: .5rem; }
        .rf-phone .rf-cc { width: 7.5rem; flex: none; }
        .rf-title { font-weight: 800; font-size: 1rem; margin: 0; }
        .rf-help { font-size: .8rem; opacity: .7; margin: .15rem 0 1rem; }
        .rf-safe { font-size: .75rem; margin: 1rem 0 0; padding: .7rem .9rem; border-radius: .75rem; background: rgba(22, 163, 74, .1); color: #15803d; }
        .dark .rf-safe { color: #4ade80; }
        .rf-bank { margin-top: 1rem; padding: 1.25rem; border-radius: 1rem; border: 1px solid rgba(19, 164, 236, .35); background: rgba(19, 164, 236, .06); }
        .rf-bank.hidden { display: none; }
        .rf-refund { padding-top: .5rem; }
        .rf-flags { position: relative; }
        .rf-flags summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: .5rem; }
        .rf-flags summary::-webkit-details-marker { display: none; }
        .rf-flags img { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; flex: none; }
        .rf-flags ul { position: absolute; right: 0; top: calc(100% + .5rem); z-index: 60; min-width: 190px; margin: 0; padding: .4rem; list-style: none; border-radius: 1rem; background: #fff; border: 1px solid #e2e8f0; box-shadow: 0 16px 40px rgba(15, 23, 42, .18); }
        .dark .rf-flags ul { background: #111d2b; border-color: #1f3346; }
        .rf-flags li a { display: flex; align-items: center; gap: 1rem; padding: .65rem 1rem; border-radius: .6rem; text-decoration: none; color: inherit; font-size: 1rem; }
        .rf-flags li a:hover { background: rgba(148, 163, 184, .15); }
    </style>
    HTML;
}

/** Selector de idioma con banderas (sin JS propio: <details>). */
function rf_selector_idioma(string $clsBoton = ''): string
{
    $labels = ['es' => 'Español', 'en' => 'English', 'fr' => 'Français', 'it' => 'Italiano', 'pt' => 'Português'];
    $flags  = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];
    $items = '';
    foreach ($labels as $code => $label) {
        $items .= '<li><a href="#" data-set-lang="' . $code . '" lang="' . $code . '"><img src="/assets/img/flags/' . $flags[$code]
            . '-40.png" alt="" width="26" height="26" decoding="async">' . $label . '</a></li>';
    }
    return '<details class="rf-flags"><summary class="' . $clsBoton . '">'
        . '<span class="sr-only">Idioma</span>'
        . '<img data-lang-flag src="/assets/img/flags/co-40.png" alt="" width="26" height="26">'
        . '<span data-lang-code class="text-xs font-black">ES</span>'
        . '<span class="material-symbols-outlined text-base opacity-60" aria-hidden="true">expand_more</span></summary>'
        . '<ul>' . $items . '</ul></details>';
}

/* ---------- Servidor: leer y armar los datos recibidos ---------- */

/** Texto del POST limpio y recortado. */
function rf_post(string $key, int $max = 120): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    $v = preg_replace('/\s+/u', ' ', $v) ?? '';
    return mb_substr($v, 0, $max);
}

/** Valor del POST solo si es una de las opciones permitidas. */
function rf_post_opcion(string $key, array $permitidas): string
{
    $v = (string) ($_POST[$key] ?? '');
    return array_key_exists($v, $permitidas) ? $v : '';
}

/**
 * Lee todos los campos nuevos y devuelve:
 *  - telefono / identificacion / banco_detalle / cuenta_devolucion listos para la BD
 *  - extra: datos adicionales para el correo del administrador
 */
function rf_leer_formulario(): array
{
    $indicativo = array_key_exists($_POST['indicativo'] ?? '', RF_INDICATIVOS) ? $_POST['indicativo'] : '+57';
    $telefono   = preg_replace('/[^\d ]/', '', rf_post('telefono', 25)) ?? '';
    $tipoDoc    = rf_post_opcion('tipo_documento', RF_TIPOS_DOC);
    $numDoc     = rf_post('identificacion', 30);

    $metodo = in_array($_POST['metodo_pago'] ?? '', ['efectivo', 'transferencia'], true) ? $_POST['metodo_pago'] : 'No especificado';

    $banco = [];
    if ($metodo === 'transferencia') {
        $ult4 = preg_match('/^\d{4}$/', (string) ($_POST['banco_ultimos4'] ?? '')) ? $_POST['banco_ultimos4'] : '';
        $banco = array_filter([
            'Banco o entidad'  => rf_post('banco_nombre', 60) ?: rf_post('banco_detalle', 120),
            'Medio de pago'    => rf_post_opcion('banco_producto', RF_PRODUCTOS_PAGO),
            'Titular del pago' => rf_post('banco_titular', 80),
            'Últimos 4 dígitos' => $ult4 !== '' ? '•••• ' . $ult4 : '',
        ]);
    }

    $devolucion = array_filter([
        'Banco'          => rf_post('dev_banco', 60),
        'Tipo de cuenta' => rf_post_opcion('dev_tipo', RF_TIPOS_CUENTA),
        'Número'         => preg_replace('/[^\d\- ]/', '', rf_post('dev_numero', 30)) ?? '',
        'Titular'        => rf_post('dev_titular', 80),
        'Documento'      => rf_post('dev_documento', 30),
    ]);
    // Compatibilidad con el campo de texto anterior
    if (!$devolucion && rf_post('cuenta_devolucion') !== '') {
        $devolucion = ['Cuenta' => rf_post('cuenta_devolucion')];
    }

    $join = static fn(array $a): string => implode(' | ', array_map(
        static fn($k, $v) => "$k: $v",
        array_keys($a),
        $a,
    ));

    $nacimiento = (string) ($_POST['fecha_nacimiento'] ?? '');
    $nacimiento = preg_match('/^\d{4}-\d{2}-\d{2}$/', $nacimiento) ? $nacimiento : '';

    return [
        'metodo_pago'       => $metodo,
        'telefono'          => mb_substr($indicativo . str_replace(' ', '', $telefono), 0, 20), // columna varchar(20)
        'whatsapp'          => ltrim($indicativo, '+') . preg_replace('/\D/', '', $telefono),
        'identificacion'    => mb_substr(trim(($tipoDoc !== '' ? $tipoDoc . ' ' : '') . $numDoc), 0, 50),
        'banco'             => $banco,
        'banco_detalle'     => mb_substr(implode(' · ', $banco), 0, 100), // columna varchar(100); el detalle completo va en el correo
        'devolucion'        => $devolucion,
        'cuenta_devolucion' => mb_substr($join($devolucion), 0, 255),
        'extra' => array_filter([
            'Nacionalidad'           => rf_post('nacionalidad', 60),
            'Fecha de nacimiento'    => $nacimiento,
            'Residencia'             => rf_post('residencia', 100),
            'Hora estimada de llegada' => rf_post_opcion('hora_llegada', RF_HORAS_LLEGADA),
            'Motivo del viaje'       => rf_post_opcion('motivo_viaje', RF_MOTIVOS),
            'Solicitudes especiales' => rf_post('comentarios', 600),
        ]),
    ];
}
