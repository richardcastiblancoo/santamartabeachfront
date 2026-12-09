// Extraído de app/Views/partials/header.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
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
