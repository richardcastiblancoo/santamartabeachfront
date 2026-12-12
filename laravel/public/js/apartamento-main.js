/**
 * Página del apartamento: traducciones (ES, EN, FR, IT, PT) y selector de idioma.
 *
 * El cambio de idioma es instantáneo: NO recarga la página. Se reemplazan los
 * textos marcados en el HTML y la URL pasa a ?lang=xx con history.replaceState
 * (así el enlace se puede compartir y Google ve cada idioma).
 *
 * Atributos que entiende:
 *   data-i18n="clave"         → texto (o HTML si la traducción lleva etiquetas)
 *   data-i18n-placeholder="…" → placeholder
 *   data-i18n-aria="clave"    → aria-label
 *   data-i18n-alt="clave"     → alt
 *   data-date="AAAA-MM-DD"    → fecha "mes año" en el idioma actual
 *
 * Cuando cambia el idioma se lanza el evento "langchange" en document
 * (detail.lang) para que la página actualice lo que genera por JS.
 *
 * La elección se comparte con el resto del sitio: localStorage "preferredLang"
 * y la cookie "lang" (la misma que usa el index).
 */

const LANGS = ["es", "en", "fr", "it", "pt"];
const LANG_DEFAULT = "es";
const LANG_FLAGS = { es: "co", en: "us", fr: "fr", it: "it", pt: "pt" };
const LANG_NAMES = { es: "Español", en: "English", fr: "Français", it: "Italiano", pt: "Português" };
const LANG_LOCALES = { es: "es-CO", en: "en-US", fr: "fr-FR", it: "it-IT", pt: "pt-BR" };

// 1. Diccionario. En español el texto ES la clave (salvo las claves "técnicas").
const translations = {
  es: {
    "/ noche": " / noche",
    "footer-desc":
      "La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.",
    "footer-contact-title": "Información de Contacto",
    foo_social_title: "Síguenos",
    foo_rights: "Todos los derechos reservados.",
    foo_privacy: "Políticas de Privacidad",
    foo_terms: "Términos y Condiciones",
    qr_text_html:
      'Escanea el código QR para visitar nuestro perfil en Google y <span class="text-gold-400 font-semibold">dejar tu reseña.</span>',
    error_sistema_reservas:
      "Error: El sistema de reservas no se ha cargado correctamente. Por favor recarga la página.",
    error_procesar: "Ocurrió un error al procesar la solicitud. Intenta nuevamente.",
  },
  en: {
    "Iniciar sesión": "Log in",
    Registrarse: "Sign up",
    Menú: "Menu",
    Idioma: "Language",
    Compartir: "Share",
    reseñas: "reviews",
    "Sin reseñas": "No reviews",
    "Escribir reseña": "Write a review",
    "Escribir Reseña": "Write a review",
    Comentario: "Comment",
    "Comparte tu experiencia...": "Share your experience...",
    "Enviar Reseña": "Send review",
    Huésped: "Guest",
    Huéspedes: "Guests",
    huéspedes: "guests",
    "Mostrar todas las reseñas": "Show all reviews",
    "Aún no hay reseñas para este apartamento.": "There are no reviews for this apartment yet.",
    "Dónde te quedarás": "Where you'll stay",
    "Cómo llegar": "Get directions",
    "/ noche": " / night",
    Llegada: "Check-in",
    Salida: "Check-out",
    "Agrega fecha": "Add date",
    Adultos: "Adults",
    "Edad 13+": "Age 13+",
    Niños: "Children",
    "Edad 2-12": "Ages 2-12",
    Bebés: "Infants",
    Bebé: "Infant",
    "Menos de 2 años": "Under 2",
    "Perro de guía": "Guide dog",
    "¿Tienes un perro de guía?": "Do you have a guide dog?",
    Cerrar: "Close",
    "Reservar ahora": "Book now",
    "No se te cobrará nada todavía": "You won't be charged yet",
    "Tarifa de limpieza": "Cleaning fee",
    Total: "Total",
    noche: "night",
    noches: "nights",
    "footer-desc":
      "The leading platform for luxury vacation rentals in Santa Marta. Unique experiences, superior comfort and the best views of the Colombian Caribbean.",
    "footer-contact-title": "Contact information",
    foo_social_title: "Follow us",
    foo_rights: "All rights reserved.",
    foo_privacy: "Privacy Policy",
    foo_terms: "Terms and Conditions",
    "Comparte y califícanos": "Share and rate us",
    qr_text_html:
      'Scan the QR code to visit our Google profile and <span class="text-gold-400 font-semibold">leave your review.</span>',
    "Hecho por": "Made by",
    Fotos: "Photos",
    "Alojamiento completo": "Entire place",
    habitaciones: "bedrooms",
    camas: "beds",
    baños: "bathrooms",
    "Sobre este apartamento": "About this apartment",
    "Mostrar más": "Show more",
    "Mostrar menos": "Show less",
    "Lo que este lugar ofrece": "What this place offers",
    "No hay servicios especificados.": "No amenities listed.",
    "Acomodación y dormitorios": "Accommodation and bedrooms",
    Entretenimiento: "Entertainment",
    "Aire acondicionado": "Air conditioning",
    "Vistas panorámicas": "Panoramic views",
    "Agua caliente": "Hot water",
    Amenities: "Amenities",
    "Lavadora y Secadora": "Washer and dryer",
    "Atención 24/7": "24/7 support",
    "Seguridad 24/7": "24/7 security",
    Coworking: "Coworking",
    Wifi: "Wifi",
    Televisión: "TV",
    Gimnasio: "Gym",
    Piscinas: "Pools",
    "Vista a la bahía": "Bay view",
    "Vista a la playa": "Beach view",
    "Vista a las montañas": "Mountain view",
    "Vista al mar": "Sea view",
    "Beneficios para huéspedes": "Guest benefits",
    "Admitimos mascotas": "Pets allowed",
    "Estadías largas": "Long stays",
    "Limpieza (cargo adicional)": "Cleaning (extra charge)",
    "Estacionamiento gratuito": "Free parking",
    "Cafe · Bar Piso 1": "Café · Bar 1st floor",
    "Cafetería Piso 18": "Coffee shop 18th floor",
    "Servicio de restaurantes": "Restaurant service",
    "Check in 15:00 - 18:00 Hr": "Check-in 15:00 - 18:00",
    "Check out 11:00 Hr": "Check-out 11:00",
    "Horas de silencio 23:00 - 7:00 Hr": "Quiet hours 23:00 - 7:00",
    "Seleccione su llegada": "Select your check-in",
    "Seleccione su salida": "Select your check-out",
    "¡Listo!": "All set!",
    "Borrar fechas": "Clear dates",
    "Mes anterior": "Previous month",
    "Mes siguiente": "Next month",
    "Apartamento no encontrado": "Apartment not found",
    "El apartamento que buscas no existe o ha sido eliminado.":
      "The apartment you are looking for does not exist or has been removed.",
    "Volver al inicio": "Back to home",
    "Galería del Apartamento": "Apartment gallery",
    "Explora los espacios": "Explore the spaces",
    "Vista principal": "Main view",
    "Video Tour": "Video tour",
    "Fin de la galería": "End of gallery",
    "Foto del apartamento": "Apartment photo",
    "Ver todas las fotos": "Show all photos",
    Anterior: "Previous",
    Siguiente: "Next",
    "¡Enlace copiado al portapapeles!": "Link copied to clipboard!",
    "Por favor, selecciona las fechas de llegada y salida.": "Please select your check-in and check-out dates.",
    "Por favor selecciona una calificación": "Please select a rating",
    "Error: No se pudo guardar la reseña": "Error: Could not save the review",
    "Ocurrió un error al enviar la reseña": "An error occurred while sending the review",
    "Mira este increíble apartamento en Santa Marta": "Check out this amazing apartment in Santa Marta",
    error_sistema_reservas: "Error: The booking system did not load correctly. Please reload the page.",
    error_procesar: "An error occurred while processing the request. Please try again.",
    "Torre 4": "Tower 4",
  },
  fr: {
    "Iniciar sesión": "Se connecter",
    Registrarse: "S'inscrire",
    Menú: "Menu",
    Idioma: "Langue",
    Compartir: "Partager",
    reseñas: "avis",
    "Sin reseñas": "Aucun avis",
    "Escribir reseña": "Écrire un avis",
    "Escribir Reseña": "Écrire un avis",
    Comentario: "Commentaire",
    "Comparte tu experiencia...": "Partagez votre expérience...",
    "Enviar Reseña": "Envoyer l'avis",
    Huésped: "Voyageur",
    Huéspedes: "Voyageurs",
    huéspedes: "voyageurs",
    "Mostrar todas las reseñas": "Afficher tous les avis",
    "Aún no hay reseñas para este apartamento.": "Il n'y a pas encore d'avis pour cet appartement.",
    "Dónde te quedarás": "Où vous logerez",
    "Cómo llegar": "Itinéraire",
    "/ noche": " / nuit",
    Llegada: "Arrivée",
    Salida: "Départ",
    "Agrega fecha": "Ajouter une date",
    Adultos: "Adultes",
    "Edad 13+": "13 ans et plus",
    Niños: "Enfants",
    "Edad 2-12": "De 2 à 12 ans",
    Bebés: "Bébés",
    Bebé: "Bébé",
    "Menos de 2 años": "Moins de 2 ans",
    "Perro de guía": "Chien guide",
    "¿Tienes un perro de guía?": "Avez-vous un chien guide ?",
    Cerrar: "Fermer",
    "Reservar ahora": "Réserver maintenant",
    "No se te cobrará nada todavía": "Vous ne serez pas débité pour le moment",
    "Tarifa de limpieza": "Frais de ménage",
    Total: "Total",
    noche: "nuit",
    noches: "nuits",
    "footer-desc":
      "La plateforme de référence pour les locations de vacances de luxe à Santa Marta. Des expériences uniques, un confort supérieur et les plus belles vues sur les Caraïbes colombiennes.",
    "footer-contact-title": "Informations de contact",
    foo_social_title: "Suivez-nous",
    foo_rights: "Tous droits réservés.",
    foo_privacy: "Politique de confidentialité",
    foo_terms: "Conditions générales",
    "Comparte y califícanos": "Partagez et notez-nous",
    qr_text_html:
      'Scannez le code QR pour visiter notre profil Google et <span class="text-gold-400 font-semibold">laisser votre avis.</span>',
    "Hecho por": "Réalisé par",
    Fotos: "Photos",
    "Alojamiento completo": "Logement entier",
    habitaciones: "chambres",
    camas: "lits",
    baños: "salles de bain",
    "Sobre este apartamento": "À propos de cet appartement",
    "Mostrar más": "Afficher plus",
    "Mostrar menos": "Afficher moins",
    "Lo que este lugar ofrece": "Ce que propose ce logement",
    "No hay servicios especificados.": "Aucun équipement indiqué.",
    "Acomodación y dormitorios": "Hébergement et chambres",
    Entretenimiento: "Divertissement",
    "Aire acondicionado": "Climatisation",
    "Vistas panorámicas": "Vues panoramiques",
    "Agua caliente": "Eau chaude",
    Amenities: "Produits d'accueil",
    "Lavadora y Secadora": "Lave-linge et sèche-linge",
    "Atención 24/7": "Assistance 24h/24",
    "Seguridad 24/7": "Sécurité 24h/24",
    Coworking: "Espace de coworking",
    Wifi: "Wifi",
    Televisión: "Télévision",
    Gimnasio: "Salle de sport",
    Piscinas: "Piscines",
    "Vista a la bahía": "Vue sur la baie",
    "Vista a la playa": "Vue sur la plage",
    "Vista a las montañas": "Vue sur les montagnes",
    "Vista al mar": "Vue sur la mer",
    "Beneficios para huéspedes": "Avantages pour les voyageurs",
    "Admitimos mascotas": "Animaux acceptés",
    "Estadías largas": "Longs séjours",
    "Limpieza (cargo adicional)": "Ménage (en supplément)",
    "Estacionamiento gratuito": "Parking gratuit",
    "Cafe · Bar Piso 1": "Café · Bar 1er étage",
    "Cafetería Piso 18": "Cafétéria 18e étage",
    "Servicio de restaurantes": "Service de restauration",
    "Check in 15:00 - 18:00 Hr": "Arrivée 15h00 - 18h00",
    "Check out 11:00 Hr": "Départ 11h00",
    "Horas de silencio 23:00 - 7:00 Hr": "Heures de silence 23h00 - 7h00",
    "Seleccione su llegada": "Sélectionnez votre arrivée",
    "Seleccione su salida": "Sélectionnez votre départ",
    "¡Listo!": "C'est prêt !",
    "Borrar fechas": "Effacer les dates",
    "Mes anterior": "Mois précédent",
    "Mes siguiente": "Mois suivant",
    "Apartamento no encontrado": "Appartement introuvable",
    "El apartamento que buscas no existe o ha sido eliminado.":
      "L'appartement que vous recherchez n'existe pas ou a été supprimé.",
    "Volver al inicio": "Retour à l'accueil",
    "Galería del Apartamento": "Galerie de l'appartement",
    "Explora los espacios": "Découvrez les espaces",
    "Vista principal": "Vue principale",
    "Video Tour": "Visite vidéo",
    "Fin de la galería": "Fin de la galerie",
    "Foto del apartamento": "Photo de l'appartement",
    "Ver todas las fotos": "Voir toutes les photos",
    Anterior: "Précédent",
    Siguiente: "Suivant",
    "¡Enlace copiado al portapapeles!": "Lien copié dans le presse-papiers !",
    "Por favor, selecciona las fechas de llegada y salida.":
      "Veuillez sélectionner vos dates d'arrivée et de départ.",
    "Por favor selecciona una calificación": "Veuillez choisir une note",
    "Error: No se pudo guardar la reseña": "Erreur : impossible d'enregistrer l'avis",
    "Ocurrió un error al enviar la reseña": "Une erreur s'est produite lors de l'envoi de l'avis",
    "Mira este increíble apartamento en Santa Marta": "Découvrez cet appartement incroyable à Santa Marta",
    error_sistema_reservas:
      "Erreur : le système de réservation ne s'est pas chargé correctement. Veuillez recharger la page.",
    error_procesar: "Une erreur s'est produite lors du traitement de la demande. Veuillez réessayer.",
    "Torre 4": "Tour 4",
  },
  it: {
    "Iniciar sesión": "Accedi",
    Registrarse: "Registrati",
    Menú: "Menu",
    Idioma: "Lingua",
    Compartir: "Condividi",
    reseñas: "recensioni",
    "Sin reseñas": "Nessuna recensione",
    "Escribir reseña": "Scrivi una recensione",
    "Escribir Reseña": "Scrivi una recensione",
    Comentario: "Commento",
    "Comparte tu experiencia...": "Condividi la tua esperienza...",
    "Enviar Reseña": "Invia recensione",
    Huésped: "Ospite",
    Huéspedes: "Ospiti",
    huéspedes: "ospiti",
    "Mostrar todas las reseñas": "Mostra tutte le recensioni",
    "Aún no hay reseñas para este apartamento.": "Non ci sono ancora recensioni per questo appartamento.",
    "Dónde te quedarás": "Dove alloggerai",
    "Cómo llegar": "Come arrivare",
    "/ noche": " / notte",
    Llegada: "Arrivo",
    Salida: "Partenza",
    "Agrega fecha": "Aggiungi data",
    Adultos: "Adulti",
    "Edad 13+": "Età 13+",
    Niños: "Bambini",
    "Edad 2-12": "Età 2-12",
    Bebés: "Neonati",
    Bebé: "Neonato",
    "Menos de 2 años": "Meno di 2 anni",
    "Perro de guía": "Cane guida",
    "¿Tienes un perro de guía?": "Hai un cane guida?",
    Cerrar: "Chiudi",
    "Reservar ahora": "Prenota ora",
    "No se te cobrará nada todavía": "Non ti verrà ancora addebitato nulla",
    "Tarifa de limpieza": "Costo di pulizia",
    Total: "Totale",
    noche: "notte",
    noches: "notti",
    "footer-desc":
      "La piattaforma leader negli affitti per vacanze di lusso a Santa Marta. Esperienze uniche, comfort superiore e le migliori viste sui Caraibi colombiani.",
    "footer-contact-title": "Informazioni di contatto",
    foo_social_title: "Seguici",
    foo_rights: "Tutti i diritti riservati.",
    foo_privacy: "Informativa sulla privacy",
    foo_terms: "Termini e condizioni",
    "Comparte y califícanos": "Condividi e valutaci",
    qr_text_html:
      'Scansiona il codice QR per visitare il nostro profilo Google e <span class="text-gold-400 font-semibold">lasciare la tua recensione.</span>',
    "Hecho por": "Realizzato da",
    Fotos: "Foto",
    "Alojamiento completo": "Intero alloggio",
    habitaciones: "camere",
    camas: "letti",
    baños: "bagni",
    "Sobre este apartamento": "Informazioni su questo appartamento",
    "Mostrar más": "Mostra di più",
    "Mostrar menos": "Mostra meno",
    "Lo que este lugar ofrece": "Cosa offre questo alloggio",
    "No hay servicios especificados.": "Nessun servizio indicato.",
    "Acomodación y dormitorios": "Sistemazione e camere da letto",
    Entretenimiento: "Intrattenimento",
    "Aire acondicionado": "Aria condizionata",
    "Vistas panorámicas": "Viste panoramiche",
    "Agua caliente": "Acqua calda",
    Amenities: "Set di cortesia",
    "Lavadora y Secadora": "Lavatrice e asciugatrice",
    "Atención 24/7": "Assistenza 24/7",
    "Seguridad 24/7": "Sicurezza 24/7",
    Coworking: "Coworking",
    Wifi: "Wi-fi",
    Televisión: "Televisione",
    Gimnasio: "Palestra",
    Piscinas: "Piscine",
    "Vista a la bahía": "Vista sulla baia",
    "Vista a la playa": "Vista sulla spiaggia",
    "Vista a las montañas": "Vista sulle montagne",
    "Vista al mar": "Vista mare",
    "Beneficios para huéspedes": "Vantaggi per gli ospiti",
    "Admitimos mascotas": "Animali ammessi",
    "Estadías largas": "Soggiorni lunghi",
    "Limpieza (cargo adicional)": "Pulizia (costo aggiuntivo)",
    "Estacionamiento gratuito": "Parcheggio gratuito",
    "Cafe · Bar Piso 1": "Caffè · Bar 1° piano",
    "Cafetería Piso 18": "Caffetteria 18° piano",
    "Servicio de restaurantes": "Servizio ristorante",
    "Check in 15:00 - 18:00 Hr": "Check-in 15:00 - 18:00",
    "Check out 11:00 Hr": "Check-out 11:00",
    "Horas de silencio 23:00 - 7:00 Hr": "Ore di silenzio 23:00 - 7:00",
    "Seleccione su llegada": "Seleziona l'arrivo",
    "Seleccione su salida": "Seleziona la partenza",
    "¡Listo!": "Fatto!",
    "Borrar fechas": "Cancella date",
    "Mes anterior": "Mese precedente",
    "Mes siguiente": "Mese successivo",
    "Apartamento no encontrado": "Appartamento non trovato",
    "El apartamento que buscas no existe o ha sido eliminado.":
      "L'appartamento che cerchi non esiste o è stato eliminato.",
    "Volver al inicio": "Torna alla home",
    "Galería del Apartamento": "Galleria dell'appartamento",
    "Explora los espacios": "Esplora gli spazi",
    "Vista principal": "Vista principale",
    "Video Tour": "Video tour",
    "Fin de la galería": "Fine della galleria",
    "Foto del apartamento": "Foto dell'appartamento",
    "Ver todas las fotos": "Mostra tutte le foto",
    Anterior: "Precedente",
    Siguiente: "Successivo",
    "¡Enlace copiado al portapapeles!": "Link copiato negli appunti!",
    "Por favor, selecciona las fechas de llegada y salida.": "Seleziona le date di arrivo e partenza.",
    "Por favor selecciona una calificación": "Seleziona una valutazione",
    "Error: No se pudo guardar la reseña": "Errore: impossibile salvare la recensione",
    "Ocurrió un error al enviar la reseña": "Si è verificato un errore durante l'invio della recensione",
    "Mira este increíble apartamento en Santa Marta": "Guarda questo fantastico appartamento a Santa Marta",
    error_sistema_reservas: "Errore: il sistema di prenotazione non si è caricato correttamente. Ricarica la pagina.",
    error_procesar: "Si è verificato un errore durante l'elaborazione della richiesta. Riprova.",
    "Torre 4": "Torre 4",
  },
  pt: {
    "Iniciar sesión": "Entrar",
    Registrarse: "Cadastre-se",
    Menú: "Menu",
    Idioma: "Idioma",
    Compartir: "Compartilhar",
    reseñas: "avaliações",
    "Sin reseñas": "Sem avaliações",
    "Escribir reseña": "Escrever uma avaliação",
    "Escribir Reseña": "Escrever uma avaliação",
    Comentario: "Comentário",
    "Comparte tu experiencia...": "Compartilhe sua experiência...",
    "Enviar Reseña": "Enviar avaliação",
    Huésped: "Hóspede",
    Huéspedes: "Hóspedes",
    huéspedes: "hóspedes",
    "Mostrar todas las reseñas": "Mostrar todas as avaliações",
    "Aún no hay reseñas para este apartamento.": "Ainda não há avaliações para este apartamento.",
    "Dónde te quedarás": "Onde você vai ficar",
    "Cómo llegar": "Como chegar",
    "/ noche": " / noite",
    Llegada: "Check-in",
    Salida: "Check-out",
    "Agrega fecha": "Adicionar data",
    Adultos: "Adultos",
    "Edad 13+": "13 anos ou mais",
    Niños: "Crianças",
    "Edad 2-12": "De 2 a 12 anos",
    Bebés: "Bebês",
    Bebé: "Bebê",
    "Menos de 2 años": "Menos de 2 anos",
    "Perro de guía": "Cão-guia",
    "¿Tienes un perro de guía?": "Você tem um cão-guia?",
    Cerrar: "Fechar",
    "Reservar ahora": "Reservar agora",
    "No se te cobrará nada todavía": "Você ainda não será cobrado",
    "Tarifa de limpieza": "Taxa de limpeza",
    Total: "Total",
    noche: "noite",
    noches: "noites",
    "footer-desc":
      "A plataforma líder em aluguéis de temporada de luxo em Santa Marta. Experiências únicas, conforto superior e as melhores vistas do Caribe colombiano.",
    "footer-contact-title": "Informações de contato",
    foo_social_title: "Siga-nos",
    foo_rights: "Todos os direitos reservados.",
    foo_privacy: "Política de Privacidade",
    foo_terms: "Termos e Condições",
    "Comparte y califícanos": "Compartilhe e avalie-nos",
    qr_text_html:
      'Escaneie o código QR para visitar nosso perfil no Google e <span class="text-gold-400 font-semibold">deixar sua avaliação.</span>',
    "Hecho por": "Feito por",
    Fotos: "Fotos",
    "Alojamiento completo": "Espaço inteiro",
    habitaciones: "quartos",
    camas: "camas",
    baños: "banheiros",
    "Sobre este apartamento": "Sobre este apartamento",
    "Mostrar más": "Mostrar mais",
    "Mostrar menos": "Mostrar menos",
    "Lo que este lugar ofrece": "O que este lugar oferece",
    "No hay servicios especificados.": "Nenhuma comodidade informada.",
    "Acomodación y dormitorios": "Acomodação e quartos",
    Entretenimiento: "Entretenimento",
    "Aire acondicionado": "Ar-condicionado",
    "Vistas panorámicas": "Vistas panorâmicas",
    "Agua caliente": "Água quente",
    Amenities: "Amenidades",
    "Lavadora y Secadora": "Lavadora e secadora",
    "Atención 24/7": "Atendimento 24/7",
    "Seguridad 24/7": "Segurança 24/7",
    Coworking: "Coworking",
    Wifi: "Wi-fi",
    Televisión: "Televisão",
    Gimnasio: "Academia",
    Piscinas: "Piscinas",
    "Vista a la bahía": "Vista para a baía",
    "Vista a la playa": "Vista para a praia",
    "Vista a las montañas": "Vista para as montanhas",
    "Vista al mar": "Vista para o mar",
    "Beneficios para huéspedes": "Benefícios para hóspedes",
    "Admitimos mascotas": "Aceitamos animais de estimação",
    "Estadías largas": "Estadias longas",
    "Limpieza (cargo adicional)": "Limpeza (taxa adicional)",
    "Estacionamiento gratuito": "Estacionamento gratuito",
    "Cafe · Bar Piso 1": "Café · Bar 1º andar",
    "Cafetería Piso 18": "Cafeteria 18º andar",
    "Servicio de restaurantes": "Serviço de restaurante",
    "Check in 15:00 - 18:00 Hr": "Check-in 15:00 - 18:00",
    "Check out 11:00 Hr": "Check-out 11:00",
    "Horas de silencio 23:00 - 7:00 Hr": "Horário de silêncio 23:00 - 7:00",
    "Seleccione su llegada": "Selecione sua chegada",
    "Seleccione su salida": "Selecione sua saída",
    "¡Listo!": "Pronto!",
    "Borrar fechas": "Limpar datas",
    "Mes anterior": "Mês anterior",
    "Mes siguiente": "Próximo mês",
    "Apartamento no encontrado": "Apartamento não encontrado",
    "El apartamento que buscas no existe o ha sido eliminado.":
      "O apartamento que você procura não existe ou foi removido.",
    "Volver al inicio": "Voltar ao início",
    "Galería del Apartamento": "Galeria do apartamento",
    "Explora los espacios": "Explore os espaços",
    "Vista principal": "Vista principal",
    "Video Tour": "Tour em vídeo",
    "Fin de la galería": "Fim da galeria",
    "Foto del apartamento": "Foto do apartamento",
    "Ver todas las fotos": "Ver todas as fotos",
    Anterior: "Anterior",
    Siguiente: "Próximo",
    "¡Enlace copiado al portapapeles!": "Link copiado para a área de transferência!",
    "Por favor, selecciona las fechas de llegada y salida.": "Selecione as datas de chegada e saída.",
    "Por favor selecciona una calificación": "Selecione uma avaliação",
    "Error: No se pudo guardar la reseña": "Erro: não foi possível salvar a avaliação",
    "Ocurrió un error al enviar la reseña": "Ocorreu um erro ao enviar a avaliação",
    "Mira este increíble apartamento en Santa Marta": "Confira este apartamento incrível em Santa Marta",
    error_sistema_reservas: "Erro: o sistema de reservas não carregou corretamente. Recarregue a página.",
    error_procesar: "Ocorreu um erro ao processar a solicitação. Tente novamente.",
    "Torre 4": "Torre 4",
  },
};

// 2. Idioma actual: ?lang=xx → elección guardada → cookie del sitio → español
function readStoredLang() {
  try {
    const fromUrl = new URLSearchParams(window.location.search).get("lang");
    if (fromUrl && LANGS.includes(fromUrl.toLowerCase())) return fromUrl.toLowerCase();
  } catch (_) {}
  try {
    const stored = localStorage.getItem("preferredLang");
    if (stored && LANGS.includes(stored)) return stored;
  } catch (_) {}
  const m = document.cookie.match(/(?:^|;\s*)lang=([a-z]{2})/);
  if (m && LANGS.includes(m[1])) return m[1];
  return LANG_DEFAULT;
}

let currentLang = readStoredLang();

/** Traducción de una clave en el idioma actual (o en el indicado). */
function t(key, lang) {
  const l = lang || currentLang;
  const dict = translations[l] || {};
  if (dict[key] !== undefined) return dict[key];
  if (translations.es[key] !== undefined) return translations.es[key];
  return key; // en español el texto es la propia clave
}

function getLang() {
  return currentLang;
}

function rememberLang(lang) {
  try {
    localStorage.setItem("preferredLang", lang);
  } catch (_) {}
  document.cookie = "lang=" + lang + "; path=/; max-age=31536000; SameSite=Lax";
}

function updateUrlLang(lang) {
  try {
    const url = new URL(window.location.href);
    if (lang === LANG_DEFAULT) url.searchParams.delete("lang");
    else url.searchParams.set("lang", lang);
    history.replaceState(history.state, "", url.pathname + url.search + url.hash);
  } catch (_) {}
}

function setMeta(selector, value) {
  const el = document.querySelector(selector);
  if (el && value) el.setAttribute("content", value);
}

// 3. Aplica el idioma a todo lo marcado en el HTML (sin recargar)
function applyTranslations(lang) {
  if (!LANGS.includes(lang)) lang = LANG_DEFAULT;
  currentLang = lang;

  document.querySelectorAll("[data-i18n]").forEach((el) => {
    const key = el.getAttribute("data-i18n");
    const value = t(key, lang);
    // Solo se inserta HTML si viene del diccionario de traducciones (nunca la clave cruda,
    // que puede ser un dato de la base de datos, p. ej. el nombre de un servicio)
    const esDelDiccionario = (translations[lang] && translations[lang][key] !== undefined) || translations.es[key] !== undefined;
    if (esDelDiccionario && value.indexOf("<") !== -1) {
      if (el.innerHTML !== value) el.innerHTML = value;
    } else if (el.textContent !== value) {
      el.textContent = value;
    }
  });
  document.querySelectorAll("[data-i18n-placeholder]").forEach((el) => {
    el.placeholder = t(el.getAttribute("data-i18n-placeholder"), lang);
  });
  document.querySelectorAll("[data-i18n-aria]").forEach((el) => {
    el.setAttribute("aria-label", t(el.getAttribute("data-i18n-aria"), lang));
  });
  document.querySelectorAll("[data-i18n-alt]").forEach((el) => {
    el.setAttribute("alt", t(el.getAttribute("data-i18n-alt"), lang));
  });

  // Fechas de las reseñas ("diciembre de 2026", "December 2026", …)
  const monthFmt = new Intl.DateTimeFormat(LANG_LOCALES[lang], { month: "long", year: "numeric" });
  document.querySelectorAll("[data-date]").forEach((el) => {
    const d = new Date(el.getAttribute("data-date") + "T12:00:00");
    if (!isNaN(d)) el.textContent = monthFmt.format(d);
  });

  // Idioma del documento, título y descripción (SEO / pestaña)
  document.documentElement.lang = lang;
  const meta = window.__APT__ && window.__APT__.meta && window.__APT__.meta[lang];
  if (meta) {
    document.title = meta.title;
    setMeta('meta[name="description"]', meta.desc);
    setMeta('meta[property="og:title"]', meta.title);
    setMeta('meta[property="og:description"]', meta.desc);
    setMeta('meta[name="twitter:title"]', meta.title);
    setMeta('meta[name="twitter:description"]', meta.desc);
  }
  setMeta('meta[property="og:locale"]', LANG_LOCALES[lang].replace("-", "_"));

  updateLangSelectorUI(lang);
}

// 4. Selector de idioma (escritorio y móvil)
function updateLangSelectorUI(lang) {
  const flagUrl = "https://flagcdn.com/" + LANG_FLAGS[lang] + ".svg";
  [
    ["current-lang-text", "current-lang-flag"],
    ["mobile-current-text", "mobile-current-flag"],
  ].forEach(([textId, flagId]) => {
    const text = document.getElementById(textId);
    const flag = document.getElementById(flagId);
    if (text) text.textContent = lang.toUpperCase();
    if (flag) {
      flag.src = flagUrl;
      flag.alt = LANG_NAMES[lang];
    }
  });
  document.querySelectorAll("[data-set-lang]").forEach((btn) => {
    const active = btn.getAttribute("data-set-lang") === lang;
    btn.setAttribute("aria-current", active ? "true" : "false");
    btn.classList.toggle("font-bold", active);
  });
}

/** Cambia el idioma al instante (sin recargar la página). */
function setLanguage(lang) {
  lang = String(lang || "").toLowerCase();
  if (!LANGS.includes(lang)) lang = LANG_DEFAULT;
  rememberLang(lang);
  updateUrlLang(lang);
  if (lang !== currentLang || document.documentElement.lang !== lang) {
    applyTranslations(lang);
    document.dispatchEvent(new CustomEvent("langchange", { detail: { lang } }));
  }
}

// Compatibilidad con el código anterior: selectLang('EN', urlBandera)
function selectLang(lang) {
  setLanguage(lang);
  closeLangMenus();
}

function closeLangMenus() {
  const dropdown = document.getElementById("lang-dropdown");
  if (dropdown) dropdown.classList.add("hidden");
  const btn = document.getElementById("lang-toggle-btn");
  if (btn) btn.setAttribute("aria-expanded", "false");
  const mobileOptions = document.getElementById("mobile-lang-options");
  if (mobileOptions) mobileOptions.classList.add("hidden");
}

function toggleLangDesktop() {
  const dropdown = document.getElementById("lang-dropdown");
  if (!dropdown) return;
  const willOpen = dropdown.classList.contains("hidden");
  dropdown.classList.toggle("hidden", !willOpen);
  const btn = document.getElementById("lang-toggle-btn");
  if (btn) btn.setAttribute("aria-expanded", willOpen ? "true" : "false");
}

function toggleMobileMenu(force) {
  const menu = document.getElementById("mobile-menu");
  if (!menu) return;
  const isClosed = menu.classList.contains("translate-x-full");
  const open = typeof force === "boolean" ? force : isClosed;
  menu.classList.toggle("translate-x-full", !open);
  menu.setAttribute("aria-hidden", open ? "false" : "true");
  menu.inert = !open; // cerrado: sus botones no reciben foco
  document.body.style.overflow = open ? "hidden" : "";
}

function toggleLangMobile() {
  const options = document.getElementById("mobile-lang-options");
  if (options) options.classList.toggle("hidden");
}

// Clics: botones de idioma y cierre del menú al hacer clic fuera
document.addEventListener("click", (e) => {
  const langBtn = e.target.closest("[data-set-lang]");
  if (langBtn) {
    e.preventDefault();
    setLanguage(langBtn.getAttribute("data-set-lang"));
    closeLangMenus();
    if (langBtn.closest("#mobile-menu")) toggleMobileMenu(false);
    return;
  }
  const dropdown = document.getElementById("lang-dropdown");
  if (dropdown && !dropdown.classList.contains("hidden") && !e.target.closest("#lang-selector")) {
    closeLangMenus();
  }
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeLangMenus();
});

// Carga un script externo una sola vez (mapa, QR, idiomas del calendario…)
const _loadedScripts = {};
function loadScript(src) {
  if (!_loadedScripts[src]) {
    _loadedScripts[src] = new Promise((resolve, reject) => {
      const s = document.createElement("script");
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = () => {
        delete _loadedScripts[src];
        reject(new Error("No se pudo cargar " + src));
      };
      document.head.appendChild(s);
    });
  }
  return _loadedScripts[src];
}

// 5. Primera aplicación: lo antes posible para no mostrar el español un instante
document.addEventListener("DOMContentLoaded", () => {
  rememberLang(currentLang);
  applyTranslations(currentLang);
});
