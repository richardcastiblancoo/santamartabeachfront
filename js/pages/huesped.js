// Extraído de php/dashboard-huesped/huesped.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
window.addEventListener('message', (event) => {
    if (!event || !event.data) return;
    if (event.origin !== window.location.origin) return;
    if (event.data.type === 'reservation_completed') {
        closeApartmentModal();
        switchTab('upcoming');
        window.location.reload();
    }
});

function switchTab(tab) {
    const upcomingContent = document.getElementById('upcoming-bookings');
    const pastContent = document.getElementById('past-bookings');
    const apartmentsContent = document.getElementById('apartments-content');

    const upcomingTab = document.getElementById('tab-upcoming');
    const pastTab = document.getElementById('tab-past');
    const apartmentsTab = document.getElementById('tab-apartments');

    const contents = {
        upcoming: upcomingContent,
        past: pastContent,
        apartments: apartmentsContent
    };

    const tabs = {
        upcoming: upcomingTab,
        past: pastTab,
        apartments: apartmentsTab
    };

    Object.values(contents).forEach(el => el.classList.add('hidden'));
    Object.values(tabs).forEach(el => {
        el.classList.remove('border-b-primary');
        el.classList.add('border-b-transparent');
        el.setAttribute('aria-selected', 'false');
        el.querySelector('p')?.classList.replace('text-white', 'text-neutral-400');
    });

    if (contents[tab]) {
        contents[tab].classList.remove('hidden');
    }
    if (tabs[tab]) {
        tabs[tab].classList.add('border-b-primary');
        tabs[tab].classList.remove('border-b-transparent', 'border-transparent');
        tabs[tab].setAttribute('aria-selected', 'true');
        tabs[tab].querySelector('p')?.classList.replace('text-neutral-400', 'text-white');
    }
}

function openBookingModal(apartmentId, title) {
    const modal = document.getElementById('apartment-modal');
    const iframe = document.getElementById('apartment-modal-iframe');
    const modalTitleText = document.getElementById('apartment-modal-title-text');
    const modalIcon = modal.querySelector('.material-symbols-outlined.text-primary');

    modalTitleText.textContent = 'Solicitud de Reserva: ' + title;
    modalIcon.textContent = 'calendar_month';

    // Usamos la nueva vista express para huéspedes logueados
    iframe.src = `vista_reserva_express.php?id=${apartmentId}`;

    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closeApartmentModal() {
    const modal = document.getElementById('apartment-modal');
    const iframe = document.getElementById('apartment-modal-iframe');
    iframe.src = 'about:blank';
    modal.classList.add('hidden');
    modal.style.display = 'none';
}



function openPQRModal() {
    const modal = document.getElementById('new-pqr-modal');
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closePQRModal() {
    const modal = document.getElementById('new-pqr-modal');
    modal.classList.add('hidden');
    modal.style.display = 'none';
}

function closeViewPQRModal() {
    const modal = document.getElementById('view-pqr-modal');
    modal.classList.add('hidden');
    modal.style.display = 'none';
}

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function verDetallePQR(id) {
    const modal = document.getElementById('view-pqr-modal');
    const content = document.getElementById('pqr-detail-content');

    modal.classList.remove('hidden');
    modal.style.display = 'flex';

    // Mostrar loader
    content.innerHTML = `
        <div class="flex justify-center p-10">
            <span class="material-symbols-outlined animate-spin text-primary text-4xl">progress_activity</span>
        </div>
    `;

    // Fetch data
    fetch(`obtener_detalle_pqr.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                content.innerHTML = `<p class="text-red-500 text-center">${esc(data.error)}</p>`;
                return;
            }

            const pqr = data.pqr;
            const respuestas = data.respuestas;

            let estadoColor = 'text-red-400 bg-red-500/15';
            if (pqr.estado === 'En Progreso') estadoColor = 'text-gold-300 bg-gold-400/15';
            if (pqr.estado === 'Resuelto') estadoColor = 'text-emerald-400 bg-emerald-500/15';

            let html = `
                <div class="flex flex-col gap-4">
                    <div class="bg-[#1b1a17] p-4 rounded-xl border border-[#2d2920]">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-neutral-400 uppercase tracking-wider">Solicitud #${pqr.id}</span>
                                <span class="text-[10px] font-medium bg-[#1b1a17] text-neutral-300 px-2 py-0.5 rounded border border-[#2d2920] uppercase tracking-wider">${esc(pqr.tipo || 'Petición')}</span>
                            </div>
                            <span class="${estadoColor} text-xs px-2 py-0.5 rounded-full font-bold uppercase">${esc(pqr.estado)}</span>
                        </div>
                        <h4 class="text-lg font-bold text-white mb-2">${esc(pqr.asunto)}</h4>
                        <p class="text-sm text-neutral-300 leading-relaxed">${esc(pqr.mensaje)}</p>
                        <p class="text-xs text-neutral-400 mt-2 text-right">${new Date(pqr.fecha_creacion).toLocaleString()}</p>
                    </div>
            `;

            if (respuestas.length > 0) {
                html += `<div class="relative pl-4 border-l-2 border-[#2d2920] space-y-6 mt-4">`;

                respuestas.forEach(res => {
                    let adminImg = '/php/avatar.php?name=' + encodeURIComponent(res.nombre + ' ' + res.apellido) + '&background=d4af37&color=0b0b0b';
                    if (res.imagen && res.imagen.trim() !== '') {
                        adminImg = res.imagen.startsWith('assets/') ? '../../' + res.imagen : '../../assets/img/usuarios/' + res.imagen;
                    }

                    html += `
                        <div class="relative">
                            <div class="absolute -left-[25px] top-0 w-4 h-4 rounded-full bg-primary border-2 border-[#0b0b0b]"></div>
                            <div class="flex gap-3">
                                <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0 border border-[#2d2920]" style="background-image: url('${esc(adminImg).replace(/[()']/g, "")}');"></div>
                                <div class="flex-1">
                                    <div class="flex items-baseline justify-between mb-1">
                                        <span class="text-sm font-bold text-white">${esc(res.nombre)} ${esc(res.apellido)} <span class="text-xs font-normal text-neutral-400">(Admin)</span></span>
                                        <span class="text-xs text-neutral-400">${new Date(res.fecha_respuesta).toLocaleString()}</span>
                                    </div>
                                    <div class="bg-[#1b1a17] p-3 rounded-lg rounded-tl-none border border-[#2d2920] shadow-sm">
                                        <p class="text-sm text-neutral-200">${esc(res.mensaje)}</p>
                                        ${res.archivo ? `
                                            <a href="/${encodeURI(String(res.archivo).replace(/^\/+/, "").replace(/\.\.\//g, ""))}" target="_blank" class="flex items-center gap-2 mt-3 p-2 bg-[#1b1a17] rounded border border-[#2d2920] hover:bg-white/10 transition-colors group">
                                                <span class="material-symbols-outlined text-red-500 group-hover:scale-110 transition-transform">description</span>
                                                <span class="text-xs font-bold text-neutral-300">Ver archivo adjunto</span>
                                            </a>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                html += `</div>`;
            } else {
                html += `
                    <div class="flex flex-col items-center justify-center p-8 text-center text-neutral-400 border-t border-[#2d2920] mt-2">
                        <span class="material-symbols-outlined text-4xl mb-2 opacity-50">schedule</span>
                        <p class="text-sm">Aún no hay respuestas del administrador.</p>
                    </div>
                `;
            }

            html += `</div>`;
            content.innerHTML = html;
        })
        .catch(err => {
            content.innerHTML = `<p class="text-red-500 text-center">Error al cargar la información.</p>`;
            console.error(err);
        });
}

const translations = {
    es: {
        "welcome-user": "Hola, " + window.__HUESPED__.nombreHtml,
        "next-arrival": "Tu próxima llegada",
        "days-left": "días",
        "arrive-today": "¡Es hoy!",
        "welcome-sub": "Bienvenido a tu panel de control. Tu próxima aventura te espera.",
        "checkin-days": "Check-in: 3 Días",
        "hero-title": "Tu escapada a Santa Marta",
        "hero-sub": "Apartamento Reserva del Mar 1 - Edificio Torre 4. Todo está listo para tu llegada.",
        "btn-arrival": "Ver detalles de llegada",
        "btn-guide": "Guía de la casa",
        "tab-upcoming": "Mi reserva actual",
        "tab-past": "Historial de reservas",
        "tab-apartments": "Apartamentos",
        "status-confirmed": "Confirmada",
        "card1-title": "Apartamento de Lujo en Pozos Colorados",
        "card1-guests": "2 Huéspedes",
        "btn-review": "Escribir reseña",
        "btn-manage": "Gestionar reserva",
        "side-services": "Servicios del Apartamento",
        "service-ac": "Aire Acondicionado",
        "service-pool": "Piscina",
        "service-parking": "Estacionamiento",
        "pqr-title": "Mis Solicitudes (PQR)",
        "pqr-active": "1 Activa",
        "btn-new-pqr": "Nueva Solicitud",
        "available-apartments": "Apartamentos disponibles",
        "no-apartments": "No hay apartamentos disponibles",
        "menu-profile": "Mi Perfil",
        "menu-settings": "Ver configuración",
        "menu-notifications": "Notificaciones",
        "menu-language": "Idioma",
        "menu-logout": "Cerrar Sesión",
        "view-details": "Ver detalles",
        "btn-new-booking": "Nueva reserva",
        "status-pending": "Pendiente",
        "status-cancelled": "Cancelada",
        "status-finished": "Finalizada",
        "lbl-checkin": "Llegada",
        "lbl-checkout": "Salida",
        "lbl-guests": "Huéspedes",
        "lbl-nights": "noches",
        "lbl-total": "Total",
        "lbl-booked-on": "Reservado el",
        "no-upcoming-title": "No tienes próximas reservas",
        "no-upcoming-desc": "Explora nuestros apartamentos y planifica tu próxima escapada a Santa Marta.",
        "btn-see-apartments": "Ver apartamentos",
        "history-title": "Historial de reservas",
        "history-count": "Reservas guardadas",
        "btn-download-history": "Descargar historial (Excel)",
        "btn-book-again": "Reservar de nuevo",
        "history-empty-title": "Aún no tienes reservas guardadas",
        "history-empty-desc": "Cada reserva que hagas quedará registrada aquí, con su estado y sus detalles."
    },
    en: {
        "welcome-user": "Hello, " + window.__HUESPED__.nombreHtml,
        "next-arrival": "Your next arrival",
        "days-left": "days",
        "arrive-today": "It’s today!",
        "welcome-sub": "Welcome to your dashboard. Your next adventure awaits.",
        "checkin-days": "Check-in: 3 Days",
        "hero-title": "Your Santa Marta Getaway",
        "hero-sub": "Reserva del Mar 1 Apartment - Tower 4. Everything is ready for your arrival.",
        "btn-arrival": "View Arrival Details",
        "btn-guide": "House Guide",
        "tab-upcoming": "My Current Booking",
        "tab-past": "Booking history",
        "tab-apartments": "Apartments",
        "status-confirmed": "Confirmed",
        "card1-title": "Luxury Apartment in Pozos Colorados",
        "card1-guests": "2 Guests",
        "btn-review": "Write a Review",
        "btn-manage": "Manage Booking",
        "side-services": "Apartment Amenities",
        "service-ac": "Air Conditioning",
        "service-pool": "Swimming Pool",
        "service-parking": "Parking Lot",
        "pqr-title": "My Requests (PQR)",
        "pqr-active": "1 Active",
        "btn-new-pqr": "New Request",
        "available-apartments": "Available Apartments",
        "no-apartments": "No apartments available at the moment.",
        "view-details": "View Details",
        "menu-profile": "My Profile",
        "menu-settings": "View settings",
        "menu-notifications": "Notifications",
        "menu-language": "Language",
        "menu-logout": "Log out",
        "btn-new-booking": "New booking",
        "status-pending": "Pending",
        "status-cancelled": "Cancelled",
        "status-finished": "Completed",
        "lbl-checkin": "Check-in",
        "lbl-checkout": "Check-out",
        "lbl-guests": "Guests",
        "lbl-nights": "nights",
        "lbl-total": "Total",
        "lbl-booked-on": "Booked on",
        "no-upcoming-title": "You have no upcoming bookings",
        "no-upcoming-desc": "Explore our apartments and plan your next getaway to Santa Marta.",
        "btn-see-apartments": "See apartments",
        "history-title": "Booking history",
        "history-count": "Saved bookings",
        "btn-download-history": "Download history (Excel)",
        "btn-book-again": "Book again",
        "history-empty-title": "You have no saved bookings yet",
        "history-empty-desc": "Every booking you make will be recorded here, with its status and details."
    },
    fr: {
        "welcome-user": "Bonjour, " + window.__HUESPED__.nombreHtml,
        "next-arrival": "Votre prochaine arrivée",
        "days-left": "jours",
        "arrive-today": "C’est aujourd’hui !",
        "welcome-sub": "Bienvenue dans votre espace. Votre prochaine aventure vous attend.",
        "checkin-days": "Arrivée : 3 jours",
        "hero-title": "Votre escapade à Santa Marta",
        "hero-sub": "Appartement vue mer - Résidence Reserva del Mar 1, Tour 4. Tout est prêt pour votre arrivée.",
        "btn-arrival": "Voir les détails d’arrivée",
        "btn-guide": "Guide de la maison",
        "tab-upcoming": "Ma réservation actuelle",
        "tab-past": "Historique des réservations",
        "tab-apartments": "Appartements",
        "status-confirmed": "Confirmée",
        "card1-title": "Appartement de luxe à Pozos Colorados",
        "card1-guests": "2 voyageurs",
        "btn-review": "Écrire un avis",
        "btn-manage": "Gérer la réservation",
        "side-services": "Services de l’appartement",
        "service-ac": "Climatisation",
        "service-pool": "Piscine",
        "service-parking": "Parking",
        "pqr-title": "Mes demandes (PQR)",
        "pqr-active": "1 active",
        "btn-new-pqr": "Nouvelle demande",
        "available-apartments": "Appartements disponibles",
        "no-apartments": "Aucun appartement disponible pour le moment.",
        "view-details": "Voir les détails",
        "menu-profile": "Mon profil",
        "menu-settings": "Voir les paramètres",
        "menu-notifications": "Notifications",
        "menu-language": "Langue",
        "menu-logout": "Se déconnecter",
        "btn-new-booking": "Nouvelle réservation",
        "status-pending": "En attente",
        "status-cancelled": "Annulée",
        "status-finished": "Terminée",
        "lbl-checkin": "Arrivée",
        "lbl-checkout": "Départ",
        "lbl-guests": "Voyageurs",
        "lbl-nights": "nuits",
        "lbl-total": "Total",
        "lbl-booked-on": "Réservé le",
        "no-upcoming-title": "Vous n’avez aucune réservation à venir",
        "no-upcoming-desc": "Découvrez nos appartements et planifiez votre prochaine escapade à Santa Marta.",
        "btn-see-apartments": "Voir les appartements",
        "history-title": "Historique des réservations",
        "history-count": "Réservations enregistrées",
        "btn-download-history": "Télécharger l’historique (Excel)",
        "btn-book-again": "Réserver à nouveau",
        "history-empty-title": "Aucune réservation enregistrée pour le moment",
        "history-empty-desc": "Chaque réservation que vous effectuez sera enregistrée ici, avec son statut et ses détails."
    },
    it: {
        "welcome-user": "Ciao, " + window.__HUESPED__.nombreHtml,
        "next-arrival": "Il tuo prossimo arrivo",
        "days-left": "giorni",
        "arrive-today": "È oggi!",
        "welcome-sub": "Benvenuto nel tuo pannello. La tua prossima avventura ti aspetta.",
        "checkin-days": "Check-in: 3 giorni",
        "hero-title": "La tua fuga a Santa Marta",
        "hero-sub": "Appartamento vista mare - Reserva del Mar 1, Torre 4. Tutto è pronto per il tuo arrivo.",
        "btn-arrival": "Vedi dettagli di arrivo",
        "btn-guide": "Guida della casa",
        "tab-upcoming": "La mia prenotazione attuale",
        "tab-past": "Storico prenotazioni",
        "tab-apartments": "Appartamenti",
        "status-confirmed": "Confermata",
        "card1-title": "Appartamento di lusso a Pozos Colorados",
        "card1-guests": "2 ospiti",
        "btn-review": "Scrivi una recensione",
        "btn-manage": "Gestisci prenotazione",
        "side-services": "Servizi dell’appartamento",
        "service-ac": "Aria condizionata",
        "service-pool": "Piscina",
        "service-parking": "Parcheggio",
        "pqr-title": "Le mie richieste (PQR)",
        "pqr-active": "1 attiva",
        "btn-new-pqr": "Nuova richiesta",
        "available-apartments": "Appartamenti disponibili",
        "no-apartments": "Nessun appartamento disponibile al momento.",
        "view-details": "Vedi dettagli",
        "menu-profile": "Il mio profilo",
        "menu-settings": "Vedi impostazioni",
        "menu-notifications": "Notifiche",
        "menu-language": "Lingua",
        "menu-logout": "Esci",
        "btn-new-booking": "Nuova prenotazione",
        "status-pending": "In attesa",
        "status-cancelled": "Annullata",
        "status-finished": "Completata",
        "lbl-checkin": "Arrivo",
        "lbl-checkout": "Partenza",
        "lbl-guests": "Ospiti",
        "lbl-nights": "notti",
        "lbl-total": "Totale",
        "lbl-booked-on": "Prenotato il",
        "no-upcoming-title": "Non hai prenotazioni in arrivo",
        "no-upcoming-desc": "Scopri i nostri appartamenti e pianifica la tua prossima fuga a Santa Marta.",
        "btn-see-apartments": "Vedi appartamenti",
        "history-title": "Storico prenotazioni",
        "history-count": "Prenotazioni salvate",
        "btn-download-history": "Scarica lo storico (Excel)",
        "btn-book-again": "Prenota di nuovo",
        "history-empty-title": "Non hai ancora prenotazioni salvate",
        "history-empty-desc": "Ogni prenotazione che fai verrà registrata qui, con il suo stato e i dettagli."
    },
    pt: {
        "welcome-user": "Olá, " + window.__HUESPED__.nombreHtml,
        "next-arrival": "Sua próxima chegada",
        "days-left": "dias",
        "arrive-today": "É hoje!",
        "welcome-sub": "Bem-vindo ao seu painel. Sua próxima aventura espera por você.",
        "checkin-days": "Check-in: 3 dias",
        "hero-title": "Sua escapada em Santa Marta",
        "hero-sub": "Apartamento com vista para o mar - Reserva del Mar 1, Torre 4. Tudo está pronto para sua chegada.",
        "btn-arrival": "Ver detalhes da chegada",
        "btn-guide": "Guia da casa",
        "tab-upcoming": "Minha reserva atual",
        "tab-past": "Histórico de reservas",
        "tab-apartments": "Apartamentos",
        "status-confirmed": "Confirmada",
        "card1-title": "Apartamento de luxo em Pozos Colorados",
        "card1-guests": "2 hóspedes",
        "btn-review": "Escrever avaliação",
        "btn-manage": "Gerenciar reserva",
        "side-services": "Comodidades do apartamento",
        "service-ac": "Ar-condicionado",
        "service-pool": "Piscina",
        "service-parking": "Estacionamento",
        "pqr-title": "Minhas solicitações (PQR)",
        "pqr-active": "1 ativa",
        "btn-new-pqr": "Nova solicitação",
        "available-apartments": "Apartamentos disponíveis",
        "no-apartments": "Nenhum apartamento disponível no momento.",
        "view-details": "Ver detalhes",
        "menu-profile": "Meu perfil",
        "menu-settings": "Ver configurações",
        "menu-notifications": "Notificações",
        "menu-language": "Idioma",
        "menu-logout": "Sair",
        "btn-new-booking": "Nova reserva",
        "status-pending": "Pendente",
        "status-cancelled": "Cancelada",
        "status-finished": "Concluída",
        "lbl-checkin": "Chegada",
        "lbl-checkout": "Saída",
        "lbl-guests": "Hóspedes",
        "lbl-nights": "noites",
        "lbl-total": "Total",
        "lbl-booked-on": "Reservado em",
        "no-upcoming-title": "Você não tem próximas reservas",
        "no-upcoming-desc": "Explore nossos apartamentos e planeje sua próxima viagem a Santa Marta.",
        "btn-see-apartments": "Ver apartamentos",
        "history-title": "Histórico de reservas",
        "history-count": "Reservas salvas",
        "btn-download-history": "Baixar histórico (Excel)",
        "btn-book-again": "Reservar novamente",
        "history-empty-title": "Você ainda não tem reservas salvas",
        "history-empty-desc": "Cada reserva que você fizer ficará registrada aqui, com seu status e detalhes."
    }
};

window.addEventListener('message', (event) => {
    if (!event || !event.data) return;
    if (event.origin !== window.location.origin) return;
    if (event.data.type === 'reservation_completed') {
        closeApartmentModal();
        switchTab('upcoming');
        window.location.reload();
    }
    if (event.data.type === 'close_apartment_modal') {
        closeApartmentModal();
    }
});

const LANG_FLAGS = { es: 'co', en: 'us', fr: 'fr', it: 'it', pt: 'pt' };

function changeLanguage(lang) {
    if (!translations[lang]) lang = 'es';
    const dict = translations[lang];

    // Cambiar textos (si falta una clave, se usa el español)
    document.querySelectorAll('[data-key]').forEach(el => {
        const key = el.getAttribute('data-key');
        const text = dict[key] || translations.es[key];
        if (text) el.innerText = text;
    });

    // Bandera y código del idioma actual
    document.querySelectorAll('img[data-lang-flag]').forEach(img => img.src = '/assets/img/flags/' + LANG_FLAGS[lang] + '-40.png');
    document.querySelectorAll('[data-lang-code]').forEach(el => el.textContent = lang.toUpperCase());
    document.querySelectorAll('[data-lang-btn]').forEach(btn => {
        const active = btn.dataset.langBtn === lang;
        btn.setAttribute('aria-current', active ? 'true' : 'false');
        btn.classList.toggle('font-bold', active);
    });
    document.documentElement.lang = lang;

    // Recordar el idioma en todo el sitio
    try { localStorage.setItem('preferredLang', lang); } catch (e) {}
    document.cookie = 'lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax';

    // Avisar al formulario de reserva abierto en el iframe
    document.querySelectorAll('iframe').forEach(fr => {
        try { fr.contentWindow.postMessage({ type: 'set_lang', lang }, location.origin); } catch (e) {}
    });

    const menu = document.getElementById('lang-desktop');
    if (menu) menu.open = false;
}

// Idioma guardado al cargar el panel
document.addEventListener('DOMContentLoaded', () => {
    let saved = 'es';
    try { saved = (localStorage.getItem('preferredLang') || 'es').toLowerCase(); } catch (e) {}
    changeLanguage(saved);
});

// Cerrar el menú de idioma al hacer clic fuera
document.addEventListener('click', (e) => {
    const menu = document.getElementById('lang-desktop');
    if (menu && menu.open && !menu.contains(e.target)) menu.open = false;
});
function openConfigModal() {
    const modal = document.getElementById('config-modal');
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closeConfigModal() {
    const modal = document.getElementById('config-modal');
    modal.classList.add('hidden');
    modal.style.display = 'none';
}

// ---------- Alerta animada del perfil / foto ----------
const PERFIL_TXT = {
    es: { foto: ['¡Foto actualizada!', 'Tu nueva foto de perfil ya está lista. ¡Te ves genial!'], ok: ['¡Perfil actualizado!', 'Tus datos se guardaron correctamente.'], dup: ['Ya está en uso', 'Ese usuario o correo pertenece a otra cuenta. Prueba con otro.'], grande: ['Foto muy pesada', 'La imagen supera los 5 MB. Elige una más liviana.'], tipo: ['Formato no válido', 'Usa una imagen JPG, PNG, WEBP o GIF.'], error: ['Algo salió mal', 'No pudimos guardar los cambios. Inténtalo de nuevo.'], btn: 'Entendido', lista: 'Foto lista — pulsa «Guardar» para aplicarla' },
    en: { foto: ['Photo updated!', 'Your new profile photo is ready. Looking great!'], ok: ['Profile updated!', 'Your details were saved successfully.'], dup: ['Already in use', 'That username or email belongs to another account. Try another one.'], grande: ['Photo too large', 'The image is over 5 MB. Please choose a lighter one.'], tipo: ['Invalid format', 'Please use a JPG, PNG, WEBP or GIF image.'], error: ['Something went wrong', 'We could not save your changes. Please try again.'], btn: 'Got it', lista: 'Photo ready — press "Save" to apply it' },
    fr: { foto: ['Photo mise à jour !', 'Votre nouvelle photo de profil est prête. Superbe !'], ok: ['Profil mis à jour !', 'Vos informations ont été enregistrées.'], dup: ['Déjà utilisé', 'Ce nom d’utilisateur ou e-mail appartient à un autre compte.'], grande: ['Photo trop lourde', 'L’image dépasse 5 Mo. Choisissez-en une plus légère.'], tipo: ['Format non valide', 'Utilisez une image JPG, PNG, WEBP ou GIF.'], error: ['Une erreur est survenue', 'Impossible d’enregistrer les modifications. Réessayez.'], btn: 'Compris', lista: 'Photo prête — cliquez sur « Enregistrer »' },
    it: { foto: ['Foto aggiornata!', 'La tua nuova foto profilo è pronta. Stai benissimo!'], ok: ['Profilo aggiornato!', 'I tuoi dati sono stati salvati.'], dup: ['Già in uso', 'Questo utente o email appartiene a un altro account.'], grande: ['Foto troppo pesante', 'L’immagine supera i 5 MB. Scegline una più leggera.'], tipo: ['Formato non valido', 'Usa un’immagine JPG, PNG, WEBP o GIF.'], error: ['Qualcosa è andato storto', 'Non è stato possibile salvare le modifiche. Riprova.'], btn: 'Capito', lista: 'Foto pronta — premi «Salva» per applicarla' },
    pt: { foto: ['Foto atualizada!', 'Sua nova foto de perfil está pronta. Ficou ótima!'], ok: ['Perfil atualizado!', 'Seus dados foram salvos com sucesso.'], dup: ['Já está em uso', 'Esse usuário ou e-mail pertence a outra conta.'], grande: ['Foto muito pesada', 'A imagem passa de 5 MB. Escolha uma mais leve.'], tipo: ['Formato inválido', 'Use uma imagem JPG, PNG, WEBP ou GIF.'], error: ['Algo deu errado', 'Não foi possível salvar as alterações. Tente novamente.'], btn: 'Entendi', lista: 'Foto pronta — clique em «Salvar» para aplicar' }
};
// Avisos de seguridad del perfil
Object.entries({
    es: { pass_actual: ['Contraseña actual incorrecta', 'Para cambiar tu correo o contraseña escribe tu contraseña actual.'], pass_debil: ['Contraseña débil', 'Usa al menos 8 caracteres con letras y números.'], datos: ['Revisa tus datos', 'El nombre, usuario o correo no son válidos.'] },
    en: { pass_actual: ['Wrong current password', 'To change your email or password, type your current password.'], pass_debil: ['Weak password', 'Use at least 8 characters with letters and numbers.'], datos: ['Check your details', 'The name, username or email is not valid.'] },
    fr: { pass_actual: ['Mot de passe actuel incorrect', 'Pour changer votre e-mail ou mot de passe, saisissez votre mot de passe actuel.'], pass_debil: ['Mot de passe faible', 'Au moins 8 caractères avec lettres et chiffres.'], datos: ['Vérifiez vos données', 'Le nom, l’utilisateur ou l’e-mail ne sont pas valides.'] },
    it: { pass_actual: ['Password attuale errata', 'Per cambiare email o password inserisci la password attuale.'], pass_debil: ['Password debole', 'Almeno 8 caratteri con lettere e numeri.'], datos: ['Controlla i tuoi dati', 'Nome, utente o email non validi.'] },
    pt: { pass_actual: ['Senha atual incorreta', 'Para mudar seu e-mail ou senha, digite sua senha atual.'], pass_debil: ['Senha fraca', 'Use pelo menos 8 caracteres com letras e números.'], datos: ['Verifique seus dados', 'O nome, usuário ou e-mail não são válidos.'] },
}).forEach(([l, t]) => Object.assign(PERFIL_TXT[l] || (PERFIL_TXT[l] = {}), t));
const AVISOS_TXT = {
    es: { pqr_ok: ['¡Solicitud enviada!', 'Recibimos tu PQR. Te responderemos muy pronto; verás la respuesta en «Mis Solicitudes».'], sug_ok: ['¡Gracias por tu idea!', 'Tu sugerencia llegó al equipo. Nos ayuda a mejorar tu estadía.'], res_ok: ['¡Gracias por tu reseña!', 'Tu opinión ya está guardada y ayuda a otros viajeros a elegir.'], falta: ['Faltan datos', 'Completa todos los campos antes de enviar.'], estrellas: ['Elige tu calificación', 'Toca de 1 a 5 estrellas antes de enviar tu reseña.'] },
    en: { pqr_ok: ['Request sent!', 'We received your request. We will reply soon; you will see it under "My Requests".'], sug_ok: ['Thanks for your idea!', 'Your suggestion reached our team. It helps us improve your stay.'], res_ok: ['Thanks for your review!', 'Your review is saved and helps other travelers choose.'], falta: ['Missing information', 'Please fill in every field before sending.'], estrellas: ['Choose your rating', 'Tap 1 to 5 stars before sending your review.'] },
    fr: { pqr_ok: ['Demande envoyée !', 'Nous avons reçu votre demande. Réponse très bientôt dans « Mes demandes ».'], sug_ok: ['Merci pour votre idée !', 'Votre suggestion est arrivée à l’équipe. Elle nous aide à améliorer votre séjour.'], res_ok: ['Merci pour votre avis !', 'Votre avis est enregistré et aide d’autres voyageurs à choisir.'], falta: ['Informations manquantes', 'Remplissez tous les champs avant d’envoyer.'], estrellas: ['Choisissez votre note', 'Touchez de 1 à 5 étoiles avant d’envoyer votre avis.'] },
    it: { pqr_ok: ['Richiesta inviata!', 'Abbiamo ricevuto la tua richiesta. Ti risponderemo presto in «Le mie richieste».'], sug_ok: ['Grazie per la tua idea!', 'Il tuo suggerimento è arrivato al team. Ci aiuta a migliorare il tuo soggiorno.'], res_ok: ['Grazie per la recensione!', 'La tua recensione è salvata e aiuta altri viaggiatori a scegliere.'], falta: ['Dati mancanti', 'Compila tutti i campi prima di inviare.'], estrellas: ['Scegli la valutazione', 'Tocca da 1 a 5 stelle prima di inviare la recensione.'] },
    pt: { pqr_ok: ['Solicitação enviada!', 'Recebemos sua solicitação. Responderemos em breve em «Minhas Solicitações».'], sug_ok: ['Obrigado pela ideia!', 'Sua sugestão chegou à equipe. Ela nos ajuda a melhorar sua estadia.'], res_ok: ['Obrigado pela avaliação!', 'Sua avaliação foi salva e ajuda outros viajantes a escolher.'], falta: ['Faltam dados', 'Preencha todos os campos antes de enviar.'], estrellas: ['Escolha sua nota', 'Toque de 1 a 5 estrelas antes de enviar sua avaliação.'] }
};
Object.keys(AVISOS_TXT).forEach(l => Object.assign(PERFIL_TXT[l], AVISOS_TXT[l]));

function perfilTxt() {
    const l = (document.documentElement.lang || 'es').slice(0, 2);
    return PERFIL_TXT[l] || PERFIL_TXT.es;
}

// Formulario de reseña: exige estrellas y las recuerda para el mensaje de agradecimiento
function validarResena() {
    const v = document.getElementById('input_estrellas_valor').value;
    if (!v) { showPerfilAlert('estrellas'); return false; }
    try { sessionStorage.setItem('resenaEstrellas', v); } catch (e) {}
}

function showPerfilAlert(code) {
    const T = perfilTxt();
    if (!T[code]) return;
    const exito = ['ok', 'foto', 'pqr_ok', 'sug_ok', 'res_ok'].includes(code);
    const color = exito ? '#d4af37' : '#dc2626';
    const wrap = document.createElement('div');
    wrap.className = 'pa-wrap';
    wrap.style.setProperty('--pa', color);
    wrap.setAttribute('role', 'alertdialog');
    wrap.setAttribute('aria-modal', 'true');
    wrap.setAttribute('aria-labelledby', 'pa-title');

    const check = '<svg class="pa-svg" width="40" height="40" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    const cross = '<svg class="pa-svg" width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg>';
    const avatar = document.getElementById('preview-image');
    let top;
    if (code === 'foto' && avatar) {
        const sparks = Array.from({ length: 10 }, (_, i) => '<span class="pa-spark" style="--r:' + (i * 36) + 'deg"></span>').join('');
        top = '<div class="pa-avatar">' + sparks + '<span class="pa-ring"></span><img alt="" src="' + avatar.src.replace(/"/g, '&quot;') + '"><span class="pa-badge"><svg class="pa-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>';
    } else if (code === 'pqr_ok') {
        // Avión de papel que entra volando
        top = '<div class="pa-icon"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path class="pa-trail" d="M2 20c3-1 5-3 7-6" stroke="#0b0b0b" stroke-width="1.6" stroke-linecap="round"/><g class="pa-fly"><path d="M21.5 3.5L3 11l6.5 2.5L12 20l9.5-16.5z" fill="#0b0b0b"/><path d="M9.5 13.5L21.5 3.5" stroke="#d4af37" stroke-width="1.4"/></g></svg></div>';
    } else if (code === 'sug_ok') {
        // Bombillo que se enciende
        top = '<div class="pa-icon pa-glow"><svg width="42" height="42" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 18h6M10 21h4" stroke="#0b0b0b" stroke-width="2" stroke-linecap="round"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z" fill="#0b0b0b"/><path class="pa-svg" d="M12 7v4M10 9h4" stroke="#e6c766" stroke-width="1.8" stroke-linecap="round"/></svg></div>';
    } else if (code === 'res_ok') {
        // Cinco estrellas que aparecen una tras otra
        const n = Math.min(5, Math.max(1, parseInt(sessionStorage.getItem('resenaEstrellas') || '5', 10)));
        sessionStorage.removeItem('resenaEstrellas');
        top = '<div class="pa-stars">' + Array.from({ length: 5 }, (_, i) =>
            '<svg width="34" height="34" viewBox="0 0 24 24" style="animation-delay:' + (0.2 + i * 0.12) + 's" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z" fill="' + (i < n ? '#d4af37' : '#2d2920') + '"/></svg>').join('') + '</div>';
    } else {
        top = '<div class="pa-icon">' + (exito ? check : cross) + '</div>';
    }
    const dur = 4500;
    wrap.innerHTML = '<div class="pa-card">' + top +
        '<h2 class="pa-title" id="pa-title"></h2><span class="pa-line"></span><p class="pa-msg"></p>' +
        '<button type="button" class="pa-btn"></button>' +
        (exito ? '<span class="pa-bar" style="animation-duration:' + dur + 'ms"></span>' : '') + '</div>';
    wrap.querySelector('.pa-title').textContent = T[code][0];
    wrap.querySelector('.pa-msg').textContent = T[code][1];
    const btn = wrap.querySelector('.pa-btn');
    btn.textContent = T.btn;

    let timer;
    const cerrar = () => {
        clearTimeout(timer);
        document.removeEventListener('keydown', onKey);
        wrap.classList.remove('show');
        setTimeout(() => wrap.remove(), 300);
    };
    const onKey = (e) => { if (e.key === 'Escape') cerrar(); };
    btn.addEventListener('click', cerrar);
    wrap.addEventListener('click', (e) => { if (e.target === wrap) cerrar(); });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(wrap);
    requestAnimationFrame(() => requestAnimationFrame(() => wrap.classList.add('show')));
    btn.focus({ preventScroll: true });
    if (exito) timer = setTimeout(cerrar, dur);
}

function showPerfilToast(texto, color) {
    document.querySelectorAll('.pa-toast').forEach(t => t.remove());
    const t = document.createElement('div');
    t.className = 'pa-toast';
    t.setAttribute('role', 'status');
    t.style.setProperty('--pa', color || '#d4af37');
    t.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" style="color:var(--pa)"/><path d="M8 12.5l2.5 2.5L16 9.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--pa)"/></svg><span></span>';
    t.querySelector('span').textContent = texto;
    document.body.appendChild(t);
    requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 450); }, 3500);
}

// Mostrar la alerta que dejó actualizar_perfil_be.php (?perfil=...)
document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(location.search);
    const code = params.get('aviso') || params.get('perfil');
    if (!code) return;
    params.delete('aviso');
    params.delete('perfil');
    const limpio = location.pathname + (params.toString() ? '?' + params : '') + location.hash;
    history.replaceState(null, '', limpio);
    // Esperar a que se aplique el idioma guardado
    setTimeout(() => showPerfilAlert(code), 250);
});

function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const T = perfilTxt();
    const okTipo = /^image\/(jpe?g|png|gif|webp)$/i.test(file.type);
    if (!okTipo || file.size > 5 * 1024 * 1024) {
        input.value = '';
        showPerfilAlert(okTipo ? 'grande' : 'tipo');
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.getElementById('preview-image');
        img.src = e.target.result;
        const box = img.parentElement;
        box.classList.remove('pa-avatar-bump');
        void box.offsetWidth;
        box.classList.add('pa-avatar-bump');
        box.style.borderColor = '#d4af37';
        showPerfilToast(T.lista);
    };
    reader.readAsDataURL(file);
}

// Notificaciones y Alertas
let lastNotificationCountHuesped = 0;
let currentNotificationsHuesped = [];

function requestNotificationPermission() {
    if ("Notification" in window && Notification.permission !== "granted") {
        Notification.requestPermission();
    }
}

function checkNotificationsHuesped() {
    fetch('check_notifications_huesped.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById('notification-badge');
                const list = document.getElementById('notification-list');

                // Actualizar badge
                if (data.count > 0) {
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }

                // Alerta y Notificación del sistema
                // Nota: Para mejorar la experiencia, en un sistema real deberíamos rastrear IDs de notificaciones ya vistas
                // Aquí usamos un contador simple que funciona si llegan nuevas y el total aumenta
                if (data.count > lastNotificationCountHuesped) {
                    // Reproducir sonido
                    try {
                        const audio = new Audio('../../assets/sounds/notification.mp3');
                        audio.play().catch(e => {});
                    } catch (e) {}

                    // Mostrar notificación nativa
                    if ("Notification" in window && Notification.permission === "granted") {
                        const newResp = data.notifications[0];
                        if (newResp) {
                            let adminImg = '/php/avatar.php?name=' + encodeURIComponent(newResp.nombre + ' ' + newResp.apellido) + '&background=d4af37&color=0b0b0b';
                            if (newResp.imagen && newResp.imagen.trim() !== '') {
                                adminImg = newResp.imagen.startsWith('assets/') ? '../../' + newResp.imagen : '../../assets/img/usuarios/' + newResp.imagen;
                            }

                            new Notification("Nueva respuesta de soporte", {
                                body: `${newResp.nombre} ha respondido a tu PQR: ${newResp.asunto}`,
                                icon: adminImg,
                                image: adminImg
                            });
                        }
                    }
                }
                lastNotificationCountHuesped = data.count;
                currentNotificationsHuesped = data.notifications;

                // Actualizar lista dropdown
                if (data.notifications.length > 0) {
                    let html = '';
                    data.notifications.forEach((notif, index) => {
                        let adminImg = '/php/avatar.php?name=' + encodeURIComponent(notif.nombre + ' ' + notif.apellido) + '&background=d4af37&color=0b0b0b';
                        if (notif.imagen && notif.imagen.trim() !== '') {
                            adminImg = notif.imagen.startsWith('assets/') ? '../../' + notif.imagen : '../../assets/img/usuarios/' + notif.imagen;
                        }

                        const time = new Date(notif.fecha_respuesta).toLocaleTimeString('es-ES', {
                            hour: '2-digit',
                            minute: '2-digit'
                        });

                        html += `
                            <div class="p-3 border-b border-[#2d2920] hover:bg-white/5 cursor-pointer transition-colors" data-action="abrirNotificacionHuesped" data-args="[${index}]">
                                <div class="flex gap-3">
                                    <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0" style="background-image: url('${esc(adminImg).replace(/[()']/g, "")}');"></div>
                                    <div class="flex-1 overflow-hidden">
                                        <div class="flex justify-between items-start">
                                            <p class="text-sm font-bold text-white truncate">${esc(notif.nombre)} ${esc(notif.apellido)}</p>
                                            <span class="text-[10px] text-neutral-400">${time}</span>
                                        </div>
                                        <p class="text-xs text-primary font-medium mb-0.5">Respuesta a PQR #${notif.pqr_id}</p>
                                        <p class="text-xs text-neutral-400 truncate">${esc(notif.mensaje)}</p>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    list.innerHTML = html;
                } else {
                    list.innerHTML = '<div class="p-4 text-center text-xs text-neutral-400">No tienes notificaciones nuevas</div>';
                }
            }
        })
        .catch(err => console.error('Error notifications:', err));
}

function abrirNotificacionHuesped(index) {
    const notif = currentNotificationsHuesped[index];
    if (notif) {
        verDetallePQR(notif.pqr_id);
        toggleNotifications();
    }
}

function toggleNotifications() {
    const dropdown = document.getElementById('notification-dropdown');
    // El permiso de notificaciones del sistema se pide cuando el huésped abre la campana
    if (!dropdown.classList.toggle('hidden')) requestNotificationPermission();
}

function markAllRead() {
    document.getElementById('notification-badge').classList.add('hidden');
}

// Iniciar al cargar
document.addEventListener('DOMContentLoaded', () => {
    checkNotificationsHuesped();
    // Consulta cada 10 s, solo si la pestaña está visible
    setInterval(() => { if (!document.hidden) checkNotificationsHuesped(); }, 10000);

    // Iniciar tour si no se ha visto (versión 2)
    if (!localStorage.getItem('huesped_tour_v2')) {
        // Pequeño retraso para asegurar que la UI esté lista y evitar sensación de "precarga" bloqueante
        setTimeout(startTour, 1500);
    }
});

function loadTourLib() {
    if (window.driver && window.driver.js) return Promise.resolve();
    return new Promise((ok, fail) => {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css';
        document.head.appendChild(css);
        const js = document.createElement('script');
        js.src = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js';
        js.onload = ok;
        js.onerror = fail;
        document.head.appendChild(js);
    });
}

function startTour() {
    loadTourLib().then(runTour).catch(() => {});
}

function runTour() {
    const driver = window.driver.js.driver;

    const driverObj = driver({
        showProgress: true,
        animate: true,
        steps: [{
                element: '#welcome-section',
                popover: {
                    title: '¡Bienvenido!',
                    description: 'Este es tu panel de control principal donde podrás gestionar toda tu estancia.',
                    side: "bottom",
                    align: 'start'
                }
            },
            {
                element: '#hero-section',
                popover: {
                    title: 'Próxima Aventura',
                    description: 'Aquí verás los detalles más importantes de tu próxima llegada o reserva activa.',
                    side: "bottom",
                    align: 'start'
                }
            },
            {
                element: '#tabs-navigation',
                popover: {
                    title: 'Navegación',
                    description: 'Alterna entre tus reservas futuras, historial de viajes y explora nuevos apartamentos.',
                    side: "bottom",
                    align: 'start'
                }
            },
            {
                element: '#notification-btn',
                popover: {
                    title: 'Notificaciones',
                    description: 'Recibe alertas sobre tus reservas y respuestas a tus solicitudes aquí.',
                    side: "bottom",
                    align: 'end'
                }
            },
            {
                element: '#profile-btn',
                popover: {
                    title: 'Tu Perfil',
                    description: 'Configura tu cuenta, verifica tu correo y actualiza tus datos personales.',
                    side: "bottom",
                    align: 'end'
                }
            },
            {
                element: '#pqr-section',
                popover: {
                    title: 'Centro de Ayuda (PQR)',
                    description: '¿Tienes alguna duda o inconveniente? Crea solicitudes de soporte aquí mismo.',
                    side: "top",
                    align: 'start'
                }
            },
            {
                element: '#pqr-section',
                popover: {
                    title: 'Contacto Directo',
                    description: 'Si tienes dificultad o necesitas comunicarte, contáctanos:<br><strong>Email:</strong> 17clouds@gmail.com<br><strong>Tel:</strong> +57 318 3813381',
                    side: "top",
                    align: 'start'
                }
            }
        ],
        onDestroyed: () => {
            localStorage.setItem('huesped_tour_v2', 'true');
        }
    });

    driverObj.drive();
}

