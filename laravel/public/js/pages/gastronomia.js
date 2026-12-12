// Extraído de php/gastronomia.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Direcciones traducidas (generadas por PHP, mismo orden que las tarjetas)
const restaurantAddr = window.__RESTAURANTES__;

const flags = {
    es: "https://flagcdn.com/w40/co.png",
    en: "https://flagcdn.com/w40/us.png",
    fr: "https://flagcdn.com/w40/fr.png",
    it: "https://flagcdn.com/w40/it.png",
    pt: "https://flagcdn.com/w40/pt.png"
};

const translations = {
    es: {
        "page-title": "Santamartabeachfront - Lugares Recomendados",
        "nav-home": "Inicio",
        "lang-select": "Seleccionar idioma",
        "menu-open": "Abrir menú",
        "menu-close": "Cerrar menú",
        "hero-title": "Lugares Recomendados",
        "hero-subtitle": "Selección exclusiva de experiencias gastronómicas en Santa Marta.",
        "no-phone": "Sin teléfono",
        "see-map": "Ver en el mapa",
        foo_desc: "La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.",
        foo_contact_title: "Información de Contacto",
        foo_addr_apt: "Apartamento 1730 - Torre 4",
        foo_addr_street: "Calle 22 # 1 - 67, Playa Salguero",
        foo_country: "Colombia",
        foo_social_title: "Síguenos",
        foo_qr_title: "Comparte y califícanos",
        foo_qr_desc_1: "Escanea el código QR para visitar nuestro perfil en Google y",
        foo_qr_desc_2: "dejar tu reseña.",
        foo_rights: "Todos los derechos reservados.",
        foo_made: "Hecho por",
        foo_privacy: "Políticas de Privacidad",
        foo_terms: "Términos y Condiciones",
        "aria-social": "Redes sociales",
        "aria-legal": "Enlaces legales",
    },
    en: {
        "page-title": "Santamartabeachfront - Recommended Places",
        "nav-home": "Home",
        "lang-select": "Select language",
        "menu-open": "Open menu",
        "menu-close": "Close menu",
        "hero-title": "Recommended Places",
        "hero-subtitle": "An exclusive selection of dining experiences in Santa Marta.",
        "no-phone": "No phone",
        "see-map": "View on map",
        foo_desc: "The leading luxury vacation rental platform in Santa Marta. Unique experiences, superior comfort, and the best views of the Colombian Caribbean.",
        foo_contact_title: "Contact Information",
        foo_addr_apt: "Apartment 1730 - Tower 4",
        foo_addr_street: "22nd St # 1 - 67, Salguero Beach",
        foo_country: "Colombia",
        foo_social_title: "Follow Us",
        foo_qr_title: "Share & Rate Us",
        foo_qr_desc_1: "Scan the QR code to visit our Google profile and",
        foo_qr_desc_2: "leave a review.",
        foo_rights: "All rights reserved.",
        foo_made: "Made by",
        foo_privacy: "Privacy Policy",
        foo_terms: "Terms and Conditions",
        "aria-social": "Social media",
        "aria-legal": "Legal links",
    },
    fr: {
        "page-title": "Santamartabeachfront - Lieux Recommandés",
        "nav-home": "Accueil",
        "lang-select": "Choisir la langue",
        "menu-open": "Ouvrir le menu",
        "menu-close": "Fermer le menu",
        "hero-title": "Lieux Recommandés",
        "hero-subtitle": "Une sélection exclusive d'expériences gastronomiques à Santa Marta.",
        "no-phone": "Pas de téléphone",
        "see-map": "Voir sur la carte",
        foo_desc: "La plateforme leader de locations de vacances de luxe à Santa Marta. Des expériences uniques, un confort supérieur et les plus belles vues des Caraïbes colombiennes.",
        foo_contact_title: "Coordonnées",
        foo_addr_apt: "Appartement 1730 - Tour 4",
        foo_addr_street: "Rue 22 # 1 - 67, Plage Salguero",
        foo_country: "Colombie",
        foo_social_title: "Suivez-nous",
        foo_qr_title: "Partagez et évaluez-nous",
        foo_qr_desc_1: "Scannez le code QR pour visiter notre profil Google et",
        foo_qr_desc_2: "laisser un avis.",
        foo_rights: "Tous droits réservés.",
        foo_made: "Réalisé par",
        foo_privacy: "Politique de confidentialité",
        foo_terms: "Conditions générales",
        "aria-social": "Réseaux sociaux",
        "aria-legal": "Liens légaux",
    },
    it: {
        "page-title": "Santamartabeachfront - Luoghi Consigliati",
        "nav-home": "Home",
        "lang-select": "Seleziona la lingua",
        "menu-open": "Apri il menu",
        "menu-close": "Chiudi il menu",
        "hero-title": "Luoghi Consigliati",
        "hero-subtitle": "Una selezione esclusiva di esperienze gastronomiche a Santa Marta.",
        "no-phone": "Nessun telefono",
        "see-map": "Vedi sulla mappa",
        foo_desc: "La piattaforma leader per gli affitti vacanze di lusso a Santa Marta. Esperienze uniche, comfort superiore e le migliori viste dei Caraibi colombiani.",
        foo_contact_title: "Informazioni di contatto",
        foo_addr_apt: "Appartamento 1730 - Torre 4",
        foo_addr_street: "Via 22 # 1 - 67, Spiaggia Salguero",
        foo_country: "Colombia",
        foo_social_title: "Seguici",
        foo_qr_title: "Condividi e valutaci",
        foo_qr_desc_1: "Scansiona il codice QR per visitare il nostro profilo Google e",
        foo_qr_desc_2: "lasciare una recensione.",
        foo_rights: "Tutti i diritti riservati.",
        foo_made: "Realizzato da",
        foo_privacy: "Informativa sulla privacy",
        foo_terms: "Termini e condizioni",
        "aria-social": "Social network",
        "aria-legal": "Link legali",
    },
    pt: {
        "page-title": "Santamartabeachfront - Locais Recomendados",
        "nav-home": "Início",
        "lang-select": "Selecionar idioma",
        "menu-open": "Abrir menu",
        "menu-close": "Fechar menu",
        "hero-title": "Locais Recomendados",
        "hero-subtitle": "Uma seleção exclusiva de experiências gastronômicas em Santa Marta.",
        "no-phone": "Sem telefone",
        "see-map": "Ver no mapa",
        foo_desc: "A plataforma líder em aluguéis de temporada de luxo em Santa Marta. Experiências únicas, conforto superior e as melhores vistas do Caribe colombiano.",
        foo_contact_title: "Informações de contato",
        foo_addr_apt: "Apartamento 1730 - Torre 4",
        foo_addr_street: "Rua 22 # 1 - 67, Praia Salguero",
        foo_country: "Colômbia",
        foo_social_title: "Siga-nos",
        foo_qr_title: "Compartilhe e avalie-nos",
        foo_qr_desc_1: "Escaneie o código QR para visitar nosso perfil no Google e",
        foo_qr_desc_2: "deixar sua avaliação.",
        foo_rights: "Todos os direitos reservados.",
        foo_made: "Feito por",
        foo_privacy: "Política de Privacidade",
        foo_terms: "Termos e Condições",
        "aria-social": "Redes sociais",
        "aria-legal": "Links legais",
    },
};

let currentLang = "es";

function t(key) {
    return (translations[currentLang] && translations[currentLang][key]) || translations.es[key] || "";
}

// --- Menú móvil ---
function setMobileMenu(open) {
    const menu = document.getElementById("mobile-menu");
    const icon = document.getElementById("menu-icon");
    const btn = document.getElementById("menu-btn");
    if (!menu) return;
    menu.classList.toggle("hidden", !open);
    if (icon) icon.textContent = open ? "close" : "menu";
    if (btn) {
        btn.setAttribute("aria-expanded", String(open));
        btn.setAttribute("aria-label", t(open ? "menu-close" : "menu-open"));
    }
}

function toggleMobileMenu() {
    const menu = document.getElementById("mobile-menu");
    setMobileMenu(menu && menu.classList.contains("hidden"));
}

// --- Menú de idiomas (escritorio) ---
function setDeskLang(open) {
    const dropdown = document.getElementById("dropdown-desk");
    const btn = document.getElementById("lang-btn-desk");
    if (dropdown) dropdown.classList.toggle("hidden", !open);
    if (btn) btn.setAttribute("aria-expanded", String(open));
}

function toggleDeskLang() {
    const dropdown = document.getElementById("dropdown-desk");
    setDeskLang(dropdown && dropdown.classList.contains("hidden"));
}

// Cerrar menús al hacer click afuera o con Escape
document.addEventListener("click", (e) => {
    const deskBtn = document.getElementById("lang-btn-desk");
    const dropdown = document.getElementById("dropdown-desk");
    if (deskBtn && dropdown && !deskBtn.contains(e.target) && !dropdown.contains(e.target)) setDeskLang(false);

    const menuBtn = document.getElementById("menu-btn");
    const menu = document.getElementById("mobile-menu");
    if (menuBtn && menu && !menu.classList.contains("hidden") && !menuBtn.contains(e.target) && !menu.contains(e.target)) setMobileMenu(false);
});

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        setDeskLang(false);
        setMobileMenu(false);
    }
});

// --- Cambiar idioma ---
function selectLanguage(lang) {
    currentLang = translations[lang] ? lang : "es";
    try {
        // Misma clave que el resto del sitio, para recordar el idioma entre páginas
        localStorage.setItem("preferredLang", currentLang);
    } catch (_) {}

    document.querySelectorAll("[data-key]").forEach((el) => {
        const text = t(el.getAttribute("data-key"));
        if (text) el.textContent = text;
    });

    document.querySelectorAll("[data-key-aria]").forEach((el) => {
        const text = t(el.getAttribute("data-key-aria"));
        if (text) el.setAttribute("aria-label", text);
    });

    // Direcciones de los restaurantes
    const addrs = restaurantAddr[currentLang] || restaurantAddr.es;
    document.querySelectorAll(".js-addr").forEach((el) => {
        const i = Number(el.dataset.index);
        if (addrs[i]) el.textContent = addrs[i];
    });

    document.title = t("page-title");
    document.documentElement.lang = currentLang;

    const flagDesk = document.getElementById("flag-desk");
    const labelDesk = document.getElementById("label-desk");
    if (flagDesk) flagDesk.src = flags[currentLang];
    if (labelDesk) labelDesk.textContent = currentLang.toUpperCase();

    setDeskLang(false);
    setMobileMenu(false);
}

// --- Animación de tarjetas al hacer scroll ---
function initReveal() {
    const cards = document.querySelectorAll(".restaurant-card");
    if (!("IntersectionObserver" in window)) {
        cards.forEach((c) => c.classList.add("visible"));
        return;
    }
    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const card = entry.target;
            const cols = window.innerWidth >= 1024 ? 3 : (window.innerWidth >= 640 ? 2 : 1);
            const col = Array.from(card.parentNode.children).indexOf(card) % cols;
            card.style.transitionDelay = `${col * 80}ms`;
            card.classList.add("visible");
            // Quita el retraso después de aparecer para que el hover responda al instante
            setTimeout(() => (card.style.transitionDelay = ""), 700 + col * 80);
            obs.unobserve(card);
        });
    }, { rootMargin: "0px 0px -40px 0px", threshold: 0.05 });
    cards.forEach((c) => observer.observe(c));
}

// --- Código QR (cuando la librería diferida ya cargó) ---
function initQRCode() {
    const qrContainer = document.getElementById("qrcode-footer");
    if (!qrContainer || typeof QRCode === "undefined") return;
    qrContainer.innerHTML = "";
    new QRCode(qrContainer, {
        text: "https://share.google/7p47kpoNR6FN3WJRe",
        width: 130,
        height: 130,
        colorDark: "#0a0a0a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H,
    });
}

document.addEventListener("DOMContentLoaded", () => {
    let saved = "es";
    try {
        saved = localStorage.getItem("preferredLang") || localStorage.getItem("preferred_language") || "es";
    } catch (_) {}
    selectLanguage(saved);
    initReveal();
    initQRCode();
});

