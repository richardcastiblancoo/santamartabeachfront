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
        footer_note: "En tu correo electrónico llegará la confirmación de tu reserva. ¿Tienes alguna duda o necesitas más información?",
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
        footer_note: "You will receive your booking confirmation by email. Any questions or need more information?",
        btn_panel: "Back to Panel",
        btn_home: "Finish and Return"
    },
    fr: {
        status_title: "État de la demande",
        success_h1: "Demande envoyée !",
        success_greeting: "Bonjour",
        success_msg: "votre demande pour",
        success_received: "a bien été reçue.",
        label_id: "N° de demande",
        label_arrival: "Arrivée :",
        label_departure: "Départ :",
        label_total: "Total estimé :",
        footer_note: "Vous recevrez la confirmation de votre réservation par e-mail. Une question ou besoin de plus d'informations ?",
        btn_panel: "Retour au panneau",
        btn_home: "Terminer et revenir"
    },
    it: {
        status_title: "Stato della richiesta",
        success_h1: "Richiesta inviata!",
        success_greeting: "Ciao",
        success_msg: "la tua richiesta per",
        success_received: "è stata ricevuta.",
        label_id: "ID richiesta",
        label_arrival: "Arrivo:",
        label_departure: "Partenza:",
        label_total: "Totale stimato:",
        footer_note: "Riceverai la conferma della prenotazione via e-mail. Hai domande o ti servono altre informazioni?",
        btn_panel: "Torna al pannello",
        btn_home: "Termina e torna"
    },
    pt: {
        status_title: "Status da solicitação",
        success_h1: "Solicitação enviada!",
        success_greeting: "Olá",
        success_msg: "sua solicitação para",
        success_received: "foi recebida.",
        label_id: "ID da solicitação",
        label_arrival: "Chegada:",
        label_departure: "Saída:",
        label_total: "Total estimado:",
        footer_note: "Você receberá a confirmação da sua reserva por e-mail. Tem alguma dúvida ou precisa de mais informações?",
        btn_panel: "Voltar ao painel",
        btn_home: "Concluir e voltar"
    }
};

function setLanguage(lang) {
    if (!translations[lang]) lang = 'es';
    Object.keys(translations).forEach(code => {
        document.getElementById('btn-' + code)?.classList.toggle('active', code === lang);
    });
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

