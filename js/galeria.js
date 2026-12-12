// =====================================================================
//  Galería Santamarta Beachfront
//  - Visor de fotos / video (teclado + deslizar en móvil)
//  - Carga progresiva de imágenes al hacer scroll
//  - Traducciones (ES, EN, FR, IT, PT)
// =====================================================================

// 1. Elementos del visor: los genera PHP (bienvenidosantamarta.php) en el
//    mismo orden en que aparecen en la página.
const mediaItems = Array.isArray(window.GALLERY_ITEMS) ? window.GALLERY_ITEMS : [];

let currentIndex = 0;
let lastFocused = null;

function openGallery(index) {
  if (!mediaItems.length) return;
  currentIndex = index;
  lastFocused = document.activeElement;
  updateModal();
  const modal = document.getElementById("gallery-modal");
  if (modal) {
    modal.classList.remove("hidden");
    document.body.classList.add("modal-active");
  }
  pauseHeroVideo();
}

// Abrir con Enter / Espacio desde el teclado
function cardKey(e, index) {
  if (e.key === "Enter" || e.key === " ") {
    e.preventDefault();
    openGallery(index);
  }
}

function updateModal() {
  const item = mediaItems[currentIndex];
  const content = document.getElementById("modal-content");
  if (!content || !item) return;

  content.style.opacity = "0";

  setTimeout(() => {
    content.innerHTML = "";
    if (item.type === "image") {
      const img = document.createElement("img");
      img.src = item.src;
      img.alt = t("photo-alt") + " " + (currentIndex + 1);
      img.decoding = "async";
      img.className =
        "max-w-[95vw] max-h-[80vh] lg:max-h-[85vh] object-contain animate-zoom rounded-xl shadow-2xl select-none";
      img.draggable = false;
      content.appendChild(img);
    } else {
      const video = document.createElement("video");
      video.controls = true;
      video.autoplay = true;
      video.playsInline = true;
      video.className = "max-w-[95vw] max-h-[75vh] lg:max-h-[80vh] rounded-xl shadow-2xl";
      video.src = item.src;
      content.appendChild(video);
    }
    content.style.opacity = "1";
    updateCounter();
    preloadNeighbors();
  }, 150);
}

function updateCounter() {
  const counter = document.getElementById("modal-counter");
  if (counter) counter.textContent = `${currentIndex + 1} / ${mediaItems.length}`;
}

// Precarga la foto siguiente y la anterior para que la navegación sea instantánea
function preloadNeighbors() {
  [1, -1].forEach((step) => {
    const item = mediaItems[(currentIndex + step + mediaItems.length) % mediaItems.length];
    if (item && item.type === "image") {
      const img = new Image();
      img.src = item.src;
    }
  });
}

function nextMedia() {
  currentIndex = (currentIndex + 1) % mediaItems.length;
  updateModal();
}

function prevMedia() {
  currentIndex = (currentIndex - 1 + mediaItems.length) % mediaItems.length;
  updateModal();
}

function closeModal() {
  const modal = document.getElementById("gallery-modal");
  if (!modal) return;
  modal.classList.add("hidden");
  document.body.classList.remove("modal-active");
  document.getElementById("modal-content").innerHTML = "";
  resumeHeroVideo();
  if (lastFocused && typeof lastFocused.focus === "function") lastFocused.focus();
}

// Atajos de teclado para la galería
document.addEventListener("keydown", (e) => {
  const modal = document.getElementById("gallery-modal");
  if (!modal || modal.classList.contains("hidden")) return;
  if (e.key === "Escape") closeModal();
  if (e.key === "ArrowRight") nextMedia();
  if (e.key === "ArrowLeft") prevMedia();
});

// Deslizar con el dedo en móvil / tablet
(function setupSwipe() {
  const modal = document.getElementById("gallery-modal");
  if (!modal) return;
  let startX = 0;
  let startY = 0;

  modal.addEventListener(
    "touchstart",
    (e) => {
      startX = e.changedTouches[0].clientX;
      startY = e.changedTouches[0].clientY;
    },
    { passive: true }
  );

  modal.addEventListener(
    "touchend",
    (e) => {
      const dx = e.changedTouches[0].clientX - startX;
      const dy = e.changedTouches[0].clientY - startY;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) {
        dx < 0 ? nextMedia() : prevMedia();
      } else if (dy > 90 && Math.abs(dy) > Math.abs(dx)) {
        closeModal(); // deslizar hacia abajo cierra
      }
    },
    { passive: true }
  );

  // Click en el fondo oscuro cierra el visor
  modal.addEventListener("click", (e) => {
    if (e.target === modal || e.target.id === "modal-content") closeModal();
  });
})();

// =====================================================================
//  Carga progresiva (lazy load) de imágenes y video
// =====================================================================

function markLoaded(img) {
  img.classList.add("is-loaded");
  const card = img.closest(".skeleton");
  if (card) card.classList.add("is-done");
}

function loadImage(img) {
  if (img.dataset.srcset) {
    img.srcset = img.dataset.srcset;
    img.removeAttribute("data-srcset");
  }
  if (img.dataset.src) {
    img.src = img.dataset.src;
    img.removeAttribute("data-src");
  }
}

function setupLazyImages() {
  const images = document.querySelectorAll("img.lazy-img");

  images.forEach((img) => {
    if (img.complete && img.naturalWidth > 0) {
      markLoaded(img);
    } else {
      img.addEventListener("load", () => markLoaded(img), { once: true });
      img.addEventListener("error", () => markLoaded(img), { once: true });
    }
  });

  const pending = document.querySelectorAll("img[data-src]");
  if (!("IntersectionObserver" in window)) {
    pending.forEach(loadImage);
    return;
  }

  // Empieza a descargar un poco antes de que la foto entre en pantalla
  const imgObserver = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        loadImage(entry.target);
        obs.unobserve(entry.target);
      });
    },
    { rootMargin: "250px 0px" }
  );
  pending.forEach((img) => imgObserver.observe(img));
}

// Las tarjetas aparecen con un pequeño desplazamiento al entrar en pantalla
function setupReveal() {
  const cards = document.querySelectorAll(".reveal");
  if (!("IntersectionObserver" in window)) {
    cards.forEach((c) => c.classList.add("is-visible"));
    return;
  }
  const revealObserver = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const card = entry.target;
        // Escalonado por columna (0, 80, 160 ms)
        const col = Array.from(card.parentNode.children).indexOf(card) % 3;
        card.style.transitionDelay = `${col * 80}ms`;
        card.classList.add("is-visible");
        obs.unobserve(card);
      });
    },
    { rootMargin: "0px 0px -40px 0px", threshold: 0.05 }
  );
  cards.forEach((c) => revealObserver.observe(c));
}

// El video (12 MB) solo se descarga cuando se ve, y se pausa fuera de pantalla
let heroVideoInView = false;

function setupHeroVideo() {
  const video = document.getElementById("hero-video");
  if (!video) return;

  // Quita el brillo de carga cuando el video ya se está reproduciendo
  video.addEventListener(
    "playing",
    () => {
      const box = video.closest(".skeleton");
      if (box) box.classList.add("is-done");
    },
    { once: true }
  );

  const start = () => {
    if (video.dataset.src) {
      video.src = video.dataset.src;
      video.removeAttribute("data-src");
    }
    const p = video.play();
    if (p && p.catch) p.catch(() => {});
  };

  if (!("IntersectionObserver" in window)) {
    start();
    return;
  }

  new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        heroVideoInView = entry.isIntersecting;
        const modalOpen = document.body.classList.contains("modal-active");
        if (entry.isIntersecting && !modalOpen) start();
        else if (!entry.isIntersecting) video.pause();
      });
    },
    { threshold: 0.2 }
  ).observe(video);
}

function pauseHeroVideo() {
  const video = document.getElementById("hero-video");
  if (video) video.pause();
}

function resumeHeroVideo() {
  const video = document.getElementById("hero-video");
  if (video && heroVideoInView && !video.dataset.src) {
    const p = video.play();
    if (p && p.catch) p.catch(() => {});
  }
}

// =====================================================================
//  Idiomas
// =====================================================================
const langData = {
  es: { flag: "https://flagcdn.com/w40/co.png", label: "Español" },
  en: { flag: "https://flagcdn.com/w40/us.png", label: "English" },
  fr: { flag: "https://flagcdn.com/w40/fr.png", label: "Français" },
  it: { flag: "https://flagcdn.com/w40/it.png", label: "Italiano" },
  pt: { flag: "https://flagcdn.com/w40/pt.png", label: "Português" },
};

const translations = {
  es: {
    "page-title": "Santamarta Beachfront | Galería",
    "page-h1": "Galería de Santamarta Beachfront",
    "nav-home": "Inicio",
    "lang-select": "Seleccionar idioma",
    "menu-open": "Abrir menú",
    "menu-close": "Cerrar menú",
    "modal-close": "Cerrar",
    "modal-prev": "Anterior",
    "modal-next": "Siguiente",
    "photo-alt": "Foto del apartamento",
    "pano-alt": "Vista panorámica del mar Caribe",
    tower: "Torre 4",
    "click-expand": "Ampliar video",
    "cta-title": "¿Listo para vivir la experiencia?",
    "cta-desc":
      "Reserva tu estancia en la Torre 4 de Reserva del Mar 1 y despierta frente al mar Caribe.",
    "btn-ws": "Reservar por WhatsApp",
    "btn-call": "Llamar ahora",
    "footer-contact-title": "Información de Contacto",
    "footer-desc":
      "La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.",
    "addr-apt": "Apartamento 1730 - Torre 4",
    "aria-social": "Redes sociales",
    "aria-legal": "Enlaces legales",
    foo_social_title: "Síguenos",
    "qr-title": "Comparte y califícanos",
    "qr-desc-1": "Escanea el código QR para visitar nuestro perfil en Google y",
    "qr-desc-2": "dejar tu reseña.",
    foo_made_by: "Hecho por",
    foo_rights: "Todos los derechos reservados.",
    foo_privacy: "Políticas de Privacidad",
    foo_terms: "Términos y Condiciones",
  },
  en: {
    "page-title": "Santamarta Beachfront | Gallery",
    "page-h1": "Santamarta Beachfront Gallery",
    "nav-home": "Home",
    "lang-select": "Select language",
    "menu-open": "Open menu",
    "menu-close": "Close menu",
    "modal-close": "Close",
    "modal-prev": "Previous",
    "modal-next": "Next",
    "photo-alt": "Apartment photo",
    "pano-alt": "Panoramic view of the Caribbean Sea",
    tower: "Tower 4",
    "click-expand": "Expand video",
    "cta-title": "Ready to live the experience?",
    "cta-desc":
      "Book your stay at Tower 4 of Reserva del Mar 1 and wake up facing the Caribbean Sea.",
    "btn-ws": "Book via WhatsApp",
    "btn-call": "Call now",
    "footer-contact-title": "Contact Information",
    "footer-desc":
      "The leading platform for luxury vacation rentals in Santa Marta. Unique experiences, superior comfort, and the best views of the Colombian Caribbean.",
    "addr-apt": "Apartment 1730 - Tower 4",
    "aria-social": "Social media",
    "aria-legal": "Legal links",
    foo_social_title: "Follow us",
    "qr-title": "Share and rate us",
    "qr-desc-1": "Scan the QR code to visit our Google profile and",
    "qr-desc-2": "leave your review.",
    foo_made_by: "Made by",
    foo_rights: "All rights reserved.",
    foo_privacy: "Privacy Policy",
    foo_terms: "Terms and Conditions",
  },
  fr: {
    "page-title": "Santamarta Beachfront | Galerie",
    "page-h1": "Galerie Santamarta Beachfront",
    "nav-home": "Accueil",
    "lang-select": "Choisir la langue",
    "menu-open": "Ouvrir le menu",
    "menu-close": "Fermer le menu",
    "modal-close": "Fermer",
    "modal-prev": "Précédent",
    "modal-next": "Suivant",
    "photo-alt": "Photo de l'appartement",
    "pano-alt": "Vue panoramique sur la mer des Caraïbes",
    tower: "Tour 4",
    "click-expand": "Agrandir la vidéo",
    "cta-title": "Prêt à vivre l'expérience ?",
    "cta-desc":
      "Réservez votre séjour dans la Tour 4 de Reserva del Mar 1 et réveillez-vous face à la mer des Caraïbes.",
    "btn-ws": "Réserver via WhatsApp",
    "btn-call": "Appeler maintenant",
    "footer-contact-title": "Coordonnées",
    "footer-desc":
      "La plateforme leader pour les locations de vacances de luxe à Santa Marta. Des expériences uniques, un confort supérieur et les plus belles vues des Caraïbes colombiennes.",
    "addr-apt": "Appartement 1730 - Tour 4",
    "aria-social": "Réseaux sociaux",
    "aria-legal": "Liens légaux",
    foo_social_title: "Suivez-nous",
    "qr-title": "Partagez et notez-nous",
    "qr-desc-1": "Scannez le code QR pour visiter notre profil Google et",
    "qr-desc-2": "laisser votre avis.",
    foo_made_by: "Réalisé par",
    foo_rights: "Tous droits réservés.",
    foo_privacy: "Politique de confidentialité",
    foo_terms: "Conditions générales",
  },
  it: {
    "page-title": "Santamarta Beachfront | Galleria",
    "page-h1": "Galleria Santamarta Beachfront",
    "nav-home": "Home",
    "lang-select": "Seleziona la lingua",
    "menu-open": "Apri il menu",
    "menu-close": "Chiudi il menu",
    "modal-close": "Chiudi",
    "modal-prev": "Precedente",
    "modal-next": "Successiva",
    "photo-alt": "Foto dell'appartamento",
    "pano-alt": "Vista panoramica sul Mar dei Caraibi",
    tower: "Torre 4",
    "click-expand": "Ingrandisci il video",
    "cta-title": "Pronto a vivere l'esperienza?",
    "cta-desc":
      "Prenota il tuo soggiorno nella Torre 4 di Reserva del Mar 1 e svegliati di fronte al Mar dei Caraibi.",
    "btn-ws": "Prenota su WhatsApp",
    "btn-call": "Chiama ora",
    "footer-contact-title": "Informazioni di contatto",
    "footer-desc":
      "La piattaforma leader per gli affitti vacanze di lusso a Santa Marta. Esperienze uniche, comfort superiore e le migliori viste dei Caraibi colombiani.",
    "addr-apt": "Appartamento 1730 - Torre 4",
    "aria-social": "Social network",
    "aria-legal": "Link legali",
    foo_social_title: "Seguici",
    "qr-title": "Condividi e valutaci",
    "qr-desc-1": "Scansiona il codice QR per visitare il nostro profilo Google e",
    "qr-desc-2": "lasciare la tua recensione.",
    foo_made_by: "Realizzato da",
    foo_rights: "Tutti i diritti riservati.",
    foo_privacy: "Informativa sulla privacy",
    foo_terms: "Termini e condizioni",
  },
  pt: {
    "page-title": "Santamarta Beachfront | Galeria",
    "page-h1": "Galeria Santamarta Beachfront",
    "nav-home": "Início",
    "lang-select": "Selecionar idioma",
    "menu-open": "Abrir menu",
    "menu-close": "Fechar menu",
    "modal-close": "Fechar",
    "modal-prev": "Anterior",
    "modal-next": "Próxima",
    "photo-alt": "Foto do apartamento",
    "pano-alt": "Vista panorâmica do mar do Caribe",
    tower: "Torre 4",
    "click-expand": "Ampliar vídeo",
    "cta-title": "Pronto para viver a experiência?",
    "cta-desc":
      "Reserve sua estadia na Torre 4 do Reserva del Mar 1 e acorde de frente para o mar do Caribe.",
    "btn-ws": "Reservar pelo WhatsApp",
    "btn-call": "Ligar agora",
    "footer-contact-title": "Informações de contato",
    "footer-desc":
      "A plataforma líder em aluguéis de temporada de luxo em Santa Marta. Experiências únicas, conforto superior e as melhores vistas do Caribe colombiano.",
    "addr-apt": "Apartamento 1730 - Torre 4",
    "aria-social": "Redes sociais",
    "aria-legal": "Links legais",
    foo_social_title: "Siga-nos",
    "qr-title": "Compartilhe e avalie-nos",
    "qr-desc-1": "Escaneie o código QR para visitar nosso perfil no Google e",
    "qr-desc-2": "deixar sua avaliação.",
    foo_made_by: "Feito por",
    foo_rights: "Todos os direitos reservados.",
    foo_privacy: "Política de Privacidade",
    foo_terms: "Termos e Condições",
  },
};

let currentLang = "es";

// Texto traducido para una clave (con respaldo en español)
function t(key) {
  return (translations[currentLang] && translations[currentLang][key]) || translations.es[key] || "";
}

// --- Control del Menú Desplegable ---
function toggleLangMenu() {
  const dropdown = document.getElementById("lang-dropdown");
  const arrow = document.getElementById("lang-arrow");
  const btn = document.getElementById("lang-menu-btn");
  if (!dropdown) return;

  if (dropdown.classList.contains("hidden")) {
    dropdown.classList.remove("hidden");
    setTimeout(() => {
      dropdown.classList.remove("opacity-0", "scale-95");
      dropdown.classList.add("opacity-100", "scale-100");
    }, 10);
    if (arrow) arrow.style.transform = "rotate(180deg)";
    if (btn) btn.setAttribute("aria-expanded", "true");
  } else {
    closeLangMenu();
  }
}

function closeLangMenu() {
  const dropdown = document.getElementById("lang-dropdown");
  const arrow = document.getElementById("lang-arrow");
  const btn = document.getElementById("lang-menu-btn");
  if (!dropdown || dropdown.classList.contains("hidden")) return;

  dropdown.classList.remove("opacity-100", "scale-100");
  dropdown.classList.add("opacity-0", "scale-95");
  setTimeout(() => dropdown.classList.add("hidden"), 200);

  if (arrow) arrow.style.transform = "rotate(0deg)";
  if (btn) btn.setAttribute("aria-expanded", "false");
}

// Cerrar menú al hacer click afuera
document.addEventListener("click", (e) => {
  const btn = document.getElementById("lang-menu-btn");
  const dropdown = document.getElementById("lang-dropdown");
  if (btn && dropdown && !btn.contains(e.target) && !dropdown.contains(e.target)) {
    closeLangMenu();
  }
});

// --- Menú móvil ---
function toggleMobileMenu() {
  const menu = document.getElementById("mobile-menu");
  const icon = document.getElementById("mobile-menu-icon");
  const btn = document.getElementById("mobile-menu-btn");
  if (!menu || !icon) return;

  const opening = menu.classList.contains("hidden");
  if (opening) {
    menu.classList.remove("hidden");
    setTimeout(() => {
      menu.classList.remove("opacity-0", "-translate-y-2");
      menu.classList.add("opacity-100", "translate-y-0");
    }, 10);
    icon.textContent = "close";
  } else {
    menu.classList.remove("opacity-100", "translate-y-0");
    menu.classList.add("opacity-0", "-translate-y-2");
    setTimeout(() => menu.classList.add("hidden"), 300);
    icon.textContent = "menu";
  }

  if (btn) {
    btn.setAttribute("aria-expanded", String(opening));
    btn.setAttribute("aria-label", t(opening ? "menu-close" : "menu-open"));
  }
}

function selectMobileLang(lang) {
  changeLang(lang);
  toggleMobileMenu(); // Cierra el menú al seleccionar un idioma
}

// --- Cambiar Idioma ---
function changeLang(lang) {
  currentLang = translations[lang] ? lang : "es";
  try {
    localStorage.setItem("preferredLang", currentLang);
  } catch (_) {
    /* modo privado: se ignora */
  }

  // Textos
  document.querySelectorAll("[data-i18n]").forEach((el) => {
    const text = t(el.getAttribute("data-i18n"));
    if (text) el.textContent = text;
  });

  // Texto alternativo de las imágenes
  document.querySelectorAll("[data-i18n-alt]").forEach((el) => {
    const text = t(el.getAttribute("data-i18n-alt"));
    if (text) el.alt = el.dataset.altN ? `${text} ${el.dataset.altN}` : text;
  });

  // Etiquetas para lectores de pantalla (aria-label)
  document.querySelectorAll("[data-i18n-aria]").forEach((el) => {
    const text = t(el.getAttribute("data-i18n-aria"));
    if (text) el.setAttribute("aria-label", text);
  });

  // Título de la pestaña
  document.title = t("page-title");

  // Botón principal (bandera y nombre)
  const activeFlag = document.getElementById("active-flag");
  const activeText = document.getElementById("active-lang-text");
  if (activeFlag) activeFlag.src = langData[currentLang].flag;
  if (activeText) activeText.textContent = langData[currentLang].label;

  document.documentElement.lang = currentLang;
  closeLangMenu();
}

// --- Código QR del footer ---
function renderQR() {
  const qrContainer = document.getElementById("qrcode-footer");
  if (!qrContainer || typeof QRCode === "undefined") return;
  new QRCode(qrContainer, {
    text: "https://share.google/7p47kpoNR6FN3WJRe",
    width: 150,
    height: 150,
    colorDark: "#101c22",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H,
  });
}

// --- Inicio ---
function initGallery() {
  let savedLang = "es";
  try {
    savedLang = localStorage.getItem("preferredLang") || "es";
  } catch (_) {
    /* sin acceso a localStorage */
  }
  changeLang(savedLang);
  setupLazyImages();
  setupReveal();
  setupHeroVideo();
  renderQR();
}

// El script se carga con "defer", así que el DOM ya está listo
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initGallery);
} else {
  initGallery();
}
