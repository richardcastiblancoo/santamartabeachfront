// Extraído de php/reserva-apartamento/reserva_exitosa.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
const translations = {
    es: {
        status_title: "Estado de Solicitud",
        success_h1: "¡Solicitud Enviada!",
        success_greeting: "Hola",
        success_msg: "tu solicitud para",
        success_received: "ha sido recibida.",
        label_id: "ID de Solicitud",
        label_arrival: "Llegada:",
        label_departure: "Salida:",
        label_total: "Total estimado:",
        footer_note: "El administrador revisará la disponibilidad y te contactará al correo proporcionado.",
        btn_panel: "Volver al Panel",
        btn_home: "Finalizar y Volver"
    },
    en: {
        status_title: "Request Status",
        success_h1: "Request Sent!",
        success_greeting: "Hi",
        success_msg: "your request for",
        success_received: "has been received.",
        label_id: "Request ID",
        label_arrival: "Arrival:",
        label_departure: "Departure:",
        label_total: "Estimated Total:",
        footer_note: "The admin will review availability and contact you via the email provided.",
        btn_panel: "Back to Panel",
        btn_home: "Finish and Return"
    }
};

function setLanguage(lang) {
    if (!translations[lang]) lang = 'es';
    document.getElementById('btn-es').classList.toggle('active', lang === 'es');
    document.getElementById('btn-en').classList.toggle('active', lang === 'en');
    document.documentElement.lang = lang;

    document.querySelectorAll('[data-key]').forEach(el => {
        const key = el.getAttribute('data-key');
        if (translations[lang][key]) el.innerText = translations[lang][key];
    });
    localStorage.setItem('preferredLang', lang);
}

function notifyParentAndClose() {
    if (window.parent) {
        window.parent.postMessage({
            type: 'reservation_completed',
            id: window.__RESERVA_OK__.id
        }, window.location.origin);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const savedLang = localStorage.getItem('preferredLang') || 'es';
    setLanguage(savedLang);
    if (window.__RESERVA_OK__.embed) setTimeout(notifyParentAndClose, 5000);
});

