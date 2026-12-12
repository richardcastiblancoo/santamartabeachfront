<?php
declare(strict_types=1);

/*
 * Traducciones del index (ES, EN, FR, IT, PT) – compatible con PHP 8.5.
 *
 * Un solo archivo sirve para las dos cosas:
 *  1. PHP pinta la página ya traducida (bueno para SEO: Google ve cada idioma
 *     en /?lang=en, /?lang=fr, …, sin crear otros index).
 *  2. /lang/i18n.php devuelve estas mismas frases en JSON para que el
 *     navegador cambie de idioma al instante, sin recargar la página.
 *
 * Claves terminadas en "_html" pueden llevar etiquetas (<br>, <span>, <strong>).
 */

const I18N_LANGS   = ['es', 'en', 'fr', 'it', 'pt'];
const I18N_DEFAULT = 'es';
const SITE_URL     = 'https://santamartabeachfront.com';

const I18N_LOCALES = [
    'es' => 'es_CO',
    'en' => 'en_US',
    'fr' => 'fr_FR',
    'it' => 'it_IT',
    'pt' => 'pt_BR',
];

const I18N_LANG_LABELS = [
    'es' => 'Español',
    'en' => 'English',
    'fr' => 'Français',
    'it' => 'Italiano',
    'pt' => 'Português',
];

function i18n_strings(): array
{
    static $strings = null;
    if ($strings !== null) {
        return $strings;
    }

    $strings = [
        'es' => [
            // SEO
            'meta_title' => 'Santamartabeachfront - Reserva del Mar 1 | Apartamentos frente al mar en Santa Marta',
            'meta_desc'  => 'Reserva del Mar 1: Apartamentos de lujo frente al mar en Playa Salguero, Santa Marta. Piscina infinita, acceso directo a la playa y confort total. ¡Reserva ya!',
            'og_title'   => 'Reserva del Mar 1 | Apartamentos de Lujo Frente al Mar',
            'og_desc'    => 'Vive la mejor experiencia en Santa Marta. Apartamentos exclusivos en Playa Salguero con piscina infinita, acceso directo al mar y vistas espectaculares al Caribe.',

            // Menú
            'nav_welcome'  => '¡Bienvenidos a Santa Marta!',
            'nav_apartment'=> 'Apartamento',
            'nav_location' => 'Ubicación',
            'nav_food'     => 'Guía Gastronómica',
            'nav_login'    => 'Inicio Sesión',
            'menu_open'    => 'Abrir menú',
            'menu_close'   => 'Cerrar menú',
            'lang_label'   => 'Idioma',

            // Portada
            'hero_title_html' => 'Vive&nbsp;&nbsp;y&nbsp;&nbsp;<span class="text-gold-400 italic">Disfruta</span> la experiencia en<br><span class="text-gold-300">Santa Marta frente al mar</span>',
            'hero_sub'        => 'Exclusividad y Confort en los Mejores Apartamentos de la Costa Caribeña Colombiana.',
            'video_label'     => 'Video aéreo del Parque Tayrona en Santa Marta',
            'hero_img_alt'    => 'Vista aérea de Santa Marta frente al mar',

            // Formulario de reserva
            'book_title'    => 'Reserva tu estancia',
            'f_name'        => 'Nombre Completo',
            'f_name_ph'     => 'Tu nombre',
            'f_whatsapp'    => 'WhatsApp',
            'f_email'       => 'Correo',
            'f_email_ph'    => 'tu@email.com',
            'f_accom'       => 'Alojamiento',
            'f_accom_opt'   => 'Apartamentos 1730 - Torre 4 - Reserva del Mar 1',
            'f_dates'       => 'Llegada | Salida',
            'f_dates_ph'    => 'Selecciona las fechas',
            'f_submit'      => 'Enviar a WhatsApp',
            'cal_arrival'   => 'Elige tu llegada',
            'cal_departure' => 'Elige tu salida',
            'cal_ready'     => '¡Todo listo!',

            // Amenidades
            'am_tag'      => 'Amenidades',
            'am_title'    => '¿Por qué elegirnos?',
            'am_subtitle' => 'Disfruta de una experiencia inigualable con instalaciones de clase mundial diseñadas para tu confort y bienestar frente al Caribe.',
            'am_card1_t'  => 'Salida directa al mar',
            'am_card1_d'  => 'Acceso privado a la playa. Sal de tu apartamento y pisa la arena dorada al instante.',
            'am_card2_t'  => 'Piscinas de Adultos y Niños',
            'am_card2_d'  => 'Piscina principal con vistas panorámicas y área infantil segura diseñada para la diversión familiar.',
            'am_card3_t'  => 'Jacuzzi y Bienestar',
            'am_card3_d'  => 'Relajación total con hidromasaje, sauna finlandesa y baño turco de lujo para tu salud y bienestar.',
            'am_card6_t'  => 'Gimnasio 24/7',
            'am_card6_d'  => 'Equipamiento moderno de cardio y fuerza disponible a cualquier hora del día.',
            'am_card7_t'  => 'Bar en la Azotea',
            'am_card7_d'  => 'Bar en la azotea con coctelería premium y la mejor vista panorámica de la costa.',
            'am_card8_t'  => 'Seguridad 24/7',
            'am_card8_d'  => 'Vigilancia profesional y control de acceso constante para tu total tranquilidad.',
            'am_wifi'     => 'WiFi Fibra Óptica',
            'am_parking'  => 'Parking Incluido',
            'am_bbq'      => 'Zona BBQ',
            'am_games'    => 'Salón de Juegos',

            // Disponibilidad
            'av_tag'         => 'Planifica tu viaje',
            'av_title'       => 'Consulta disponibilidad en tiempo real',
            'av_desc'        => 'Nuestros apartamentos son muy solicitados. Revisa el calendario para asegurar y reservar tus fechas ideales.',
            'av_available'   => 'Fechas Disponibles',
            'av_unavailable' => 'No Disponible / Pasado',
            'av_btn'         => 'Reservar por WhatsApp',
            'av_prev'        => 'Mes anterior',
            'av_next'        => 'Mes siguiente',

            // Apartamentos
            'apt_title'    => '¡Apartamentos Extraordinarios!',
            'apt_sub'      => 'Nuestras mejores propiedades para una estancia inolvidable',
            'apt_book_now' => 'Reservar Ahora',
            'apt_rooms'    => 'Habitaciones',
            'apt_baths'    => 'Baños',
            'apt_people'   => 'Huéspedes',
            'apt_beds'     => 'Camas',
            'apt_night'    => '/noche',
            'apt_eyebrow'  => 'Colección exclusiva',
            'apt_new'      => 'Nuevo',
            'apt_from'     => 'Desde',
            'apt_gallery'  => 'Ver Galería',
            'apt_none'     => 'No hay apartamentos disponibles en este momento.',
            'apt_photo'    => 'Foto del apartamento',

            // Reseñas
            'rev_tag'   => 'Airbnb Reseñas',
            'rev_title' => 'Experiencias de Huéspedes',
            'rev_1'  => 'Excelente estancia. El alojamiento es muy cómodo, limpio y cumplió plenamente con lo ofrecido.',
            'rev_2'  => 'Una experiencia increíble. El apartamento está decorado con mucho gusto. El punto culminante fue la piscina privada y el acceso directo a la playa.',
            'rev_3'  => '¿Estás listo para que te mimen? No puedes igualar esa vista y el valor que tiene este apartamento; es como un mini resort.',
            'rev_4'  => 'Todo tal cual la descripción, la ubicación es muy buena, las áreas comunes del edificio son excelentes, el servicio es oportuno y rápido.',
            'rev_5'  => '¡Qué joya de lugar! El apartamento lo tiene todo y más. Las fotos no le hacen justicia. Desayunamos frente al mar todos los días.',
            'rev_6'  => 'Nos encantó el apartamento, especialmente la cocina. El lugar estaba impecable y la señora que nos recibió fue muy amable.',
            'rev_7'  => 'El apartamento es superior. Perfectamente limpio, bien equipado y comunicación instantánea. El anfitrión cumplió con todas las solicitudes.',
            'rev_8'  => 'Excelente apartamento, cómodo, hermoso y muy acogedor.',
            'rev_9'  => 'Excepcional. La propiedad tiene todas las comodidades, acceso directo al mar y anfitriones atentos. Perfecto para relajarse.',
            'rev_10' => 'Un lugar tal cual las fotos. Olvidamos un computador y nos ayudaron inmensamente a recuperarlo. Lo tendremos en cuenta para la próxima.',
            'rev_11' => 'Maravilloso apartamento, mucho mejor que en las fotos. El condominio es espectacular, no necesitas salir para pasar los mejores días.',
            'place_ny' => 'Nueva York, USA',

            // Ubicación
            'loc_tag'        => 'Ubicación Privilegiada',
            'loc_title_html' => 'Playa Salguero: <br><span class="text-gold-400">El corazón de Santa Marta</span>',
            'loc_desc_html'  => 'Descubre la tranquilidad de <strong>Reserva del Mar 1</strong>, ubicado en la zona más exclusiva y con acceso directo al mar.',
            'loc_tower'      => 'Reserva del Mar 1- Torre 4',
            'loc_apt'        => 'Apartamento 1730',
            'loc_city'       => 'Santa Marta, Colombia',
            'loc_b1'         => 'A solo 30 metros de la playa',
            'loc_b2'         => '15 min del Aeropuerto Internacional',
            'loc_b3'         => '5 min de la Zona Gastronómica',
            'loc_btn'        => '¿Cómo llegar? (Google Maps)',
            'map_init'       => 'Cargando el mapa…',
            'map_1'          => 'Planeta Tierra',
            'map_2'          => 'Latinoamérica',
            'map_3'          => 'Colombia',
            'map_4'          => 'Santa Marta',
            'map_5'          => 'Reserva del Mar 1',
            'map_popup'      => 'Torre 4 - Apto 1730',
            'map_label'      => 'Mapa con la ubicación de Reserva del Mar 1',
            'map_dest_tag'   => 'Tu destino',
            'map_replay'     => 'Repetir recorrido',
            'map_fallback'   => 'Tu navegador no puede mostrar el mapa 3D.',

            // Pie de página
            'footer-desc'          => 'La plataforma líder en alquileres vacacionales de lujo en Santa Marta. Experiencias únicas, confort superior y las mejores vistas del Caribe colombiano.',
            'footer-contact-title' => 'Información de Contacto',
            'foo_addr_apt'         => 'Apartamento 1730 - Torre 4 - Reserva del Mar 1',
            'foo_addr_street'      => 'Calle 22 # 1 - 67 Playa Salguero,',
            'foo_country'          => 'Santa Marta, Colombia',
            'foo_social_title'     => 'Síguenos',
            'qr_title'             => 'Comparte y califícanos',
            'qr_desc_1'            => 'Escanea el código QR para visitar nuestro perfil en Google y',
            'qr_desc_2'            => 'dejar tu reseña.',
            'foo_rights'           => 'Todos los derechos reservados.',
            'foo_made'             => 'Hecho por',
            'foo_privacy'          => 'Políticas de Privacidad',
            'foo_terms'            => 'Términos y Condiciones',
            'aria_social'          => 'Redes sociales',
            'aria_legal'           => 'Enlaces legales',
        ],

        'en' => [
            'meta_title' => 'Santamartabeachfront - Reserva del Mar 1 | Beachfront apartments in Santa Marta',
            'meta_desc'  => 'Reserva del Mar 1: luxury beachfront apartments in Playa Salguero, Santa Marta. Infinity pool, direct beach access and complete comfort. Book now!',
            'og_title'   => 'Reserva del Mar 1 | Luxury Beachfront Apartments',
            'og_desc'    => 'Live the best experience in Santa Marta. Exclusive apartments in Playa Salguero with an infinity pool, direct sea access and spectacular Caribbean views.',

            'nav_welcome'  => 'Welcome to Santa Marta!',
            'nav_apartment'=> 'Apartment',
            'nav_location' => 'Location',
            'nav_food'     => 'Food Guide',
            'nav_login'    => 'Log In',
            'menu_open'    => 'Open menu',
            'menu_close'   => 'Close menu',
            'lang_label'   => 'Language',

            'hero_title_html' => 'Live&nbsp;&nbsp;and&nbsp;&nbsp;<span class="text-gold-400 italic">Enjoy</span> the experience in<br><span class="text-gold-300">Santa Marta by the sea</span>',
            'hero_sub'        => 'Exclusivity and Comfort in the Finest Apartments on the Colombian Caribbean Coast.',
            'video_label'     => 'Aerial video of Tayrona Park in Santa Marta',
            'hero_img_alt'    => 'Aerial view of Santa Marta by the sea',

            'book_title'    => 'Book your stay',
            'f_name'        => 'Full Name',
            'f_name_ph'     => 'Your name',
            'f_whatsapp'    => 'WhatsApp',
            'f_email'       => 'Email',
            'f_email_ph'    => 'you@email.com',
            'f_accom'       => 'Accommodation',
            'f_accom_opt'   => 'Apartment 1730 - Tower 4 - Reserva del Mar 1',
            'f_dates'       => 'Check-in | Check-out',
            'f_dates_ph'    => 'Select your dates',
            'f_submit'      => 'Send via WhatsApp',
            'cal_arrival'   => 'Choose your check-in',
            'cal_departure' => 'Choose your check-out',
            'cal_ready'     => 'All set!',

            'am_tag'      => 'Amenities',
            'am_title'    => 'Why choose us?',
            'am_subtitle' => 'Enjoy an unmatched experience with world-class facilities designed for your comfort and well-being on the Caribbean.',
            'am_card1_t'  => 'Direct beach access',
            'am_card1_d'  => 'Private beach access. Step out of your apartment and onto the golden sand in moments.',
            'am_card2_t'  => 'Adult and Kids Pools',
            'am_card2_d'  => 'Main pool with panoramic views and a safe children’s area designed for family fun.',
            'am_card3_t'  => 'Jacuzzi and Wellness',
            'am_card3_d'  => 'Total relaxation with hydromassage, a Finnish sauna and a luxury Turkish bath for your health and well-being.',
            'am_card6_t'  => '24/7 Gym',
            'am_card6_d'  => 'Modern cardio and strength equipment available at any time of day.',
            'am_card7_t'  => 'Sky Bar',
            'am_card7_d'  => 'Rooftop bar with premium cocktails and the best panoramic view of the coast.',
            'am_card8_t'  => '24/7 Security',
            'am_card8_d'  => 'Professional surveillance and constant access control for your complete peace of mind.',
            'am_wifi'     => 'Fiber-Optic WiFi',
            'am_parking'  => 'Parking Included',
            'am_bbq'      => 'BBQ Area',
            'am_games'    => 'Game Room',

            'av_tag'         => 'Plan your trip',
            'av_title'       => 'Check availability in real time',
            'av_desc'        => 'Our apartments are in high demand. Check the calendar to secure and book your ideal dates.',
            'av_available'   => 'Available Dates',
            'av_unavailable' => 'Unavailable / Past',
            'av_btn'         => 'Book via WhatsApp',
            'av_prev'        => 'Previous month',
            'av_next'        => 'Next month',

            'apt_title'    => 'Extraordinary Apartments!',
            'apt_sub'      => 'Our finest properties for an unforgettable stay',
            'apt_book_now' => 'Book Now',
            'apt_rooms'    => 'Rooms',
            'apt_baths'    => 'Baths',
            'apt_people'   => 'Guests',
            'apt_beds'     => 'Beds',
            'apt_night'    => '/night',
            'apt_eyebrow'  => 'Exclusive collection',
            'apt_new'      => 'New',
            'apt_from'     => 'From',
            'apt_gallery'  => 'View Gallery',
            'apt_none'     => 'No apartments are available at the moment.',
            'apt_photo'    => 'Apartment photo',

            'rev_tag'   => 'Airbnb Reviews',
            'rev_title' => 'Guest Experiences',
            'rev_1'  => 'Excellent stay. The place is very comfortable, clean and fully lived up to what was offered.',
            'rev_2'  => 'An incredible experience. The apartment is tastefully decorated. The highlight was the private pool and direct beach access.',
            'rev_3'  => 'Are you ready to be pampered? You can’t beat that view and the value of this apartment; it’s like a mini resort.',
            'rev_4'  => 'Everything exactly as described, the location is great, the building’s common areas are excellent, and the service is timely and fast.',
            'rev_5'  => 'What a gem! The apartment has everything and more. The photos don’t do it justice. We had breakfast facing the sea every day.',
            'rev_6'  => 'We loved the apartment, especially the kitchen. The place was spotless and the lady who welcomed us was very kind.',
            'rev_7'  => 'The apartment is superior. Perfectly clean, well equipped and instant communication. The host met every request.',
            'rev_8'  => 'Excellent apartment, comfortable, beautiful and very cozy.',
            'rev_9'  => 'Exceptional. The property has every amenity, direct sea access and attentive hosts. Perfect for relaxing.',
            'rev_10' => 'Exactly like the photos. We forgot a computer and they helped us enormously to get it back. We’ll keep it in mind for next time.',
            'rev_11' => 'Wonderful apartment, much better than in the photos. The condominium is spectacular; you don’t need to leave to have the best days.',
            'place_ny' => 'New York, USA',

            'loc_tag'        => 'Prime Location',
            'loc_title_html' => 'Playa Salguero: <br><span class="text-gold-400">The heart of Santa Marta</span>',
            'loc_desc_html'  => 'Discover the tranquility of <strong>Reserva del Mar 1</strong>, located in the most exclusive area with direct access to the sea.',
            'loc_tower'      => 'Reserva del Mar 1 - Tower 4',
            'loc_apt'        => 'Apartment 1730',
            'loc_city'       => 'Santa Marta, Colombia',
            'loc_b1'         => 'Just 30 meters from the beach',
            'loc_b2'         => '15 min from the International Airport',
            'loc_b3'         => '5 min from the Dining District',
            'loc_btn'        => 'How to get there? (Google Maps)',
            'map_init'       => 'Loading map…',
            'map_1'          => 'Planet Earth',
            'map_2'          => 'Latin America',
            'map_3'          => 'Colombia',
            'map_4'          => 'Santa Marta',
            'map_5'          => 'Reserva del Mar 1',
            'map_popup'      => 'Tower 4 - Apt 1730',
            'map_label'      => 'Map showing the location of Reserva del Mar 1',
            'map_dest_tag'   => 'Your destination',
            'map_replay'     => 'Replay tour',
            'map_fallback'   => 'Your browser can\'t display the 3D map.',

            'footer-desc'          => 'The leading luxury vacation rental platform in Santa Marta. Unique experiences, superior comfort and the best views of the Colombian Caribbean.',
            'footer-contact-title' => 'Contact Information',
            'foo_addr_apt'         => 'Apartment 1730 - Tower 4 - Reserva del Mar 1',
            'foo_addr_street'      => '22nd Street # 1 - 67, Playa Salguero,',
            'foo_country'          => 'Santa Marta, Colombia',
            'foo_social_title'     => 'Follow us',
            'qr_title'             => 'Share and rate us',
            'qr_desc_1'            => 'Scan the QR code to visit our Google profile and',
            'qr_desc_2'            => 'leave your review.',
            'foo_rights'           => 'All rights reserved.',
            'foo_made'             => 'Made by',
            'foo_privacy'          => 'Privacy Policy',
            'foo_terms'            => 'Terms and Conditions',
            'aria_social'          => 'Social media',
            'aria_legal'           => 'Legal links',
        ],

        'fr' => [
            'meta_title' => 'Santamartabeachfront - Reserva del Mar 1 | Appartements en bord de mer à Santa Marta',
            'meta_desc'  => 'Reserva del Mar 1 : appartements de luxe en bord de mer à Playa Salguero, Santa Marta. Piscine à débordement, accès direct à la plage et confort total. Réservez dès maintenant !',
            'og_title'   => 'Reserva del Mar 1 | Appartements de luxe en bord de mer',
            'og_desc'    => 'Vivez la meilleure expérience à Santa Marta. Appartements exclusifs à Playa Salguero avec piscine à débordement, accès direct à la mer et vues spectaculaires sur les Caraïbes.',

            'nav_welcome'  => 'Bienvenue à Santa Marta !',
            'nav_apartment'=> 'Appartement',
            'nav_location' => 'Emplacement',
            'nav_food'     => 'Guide gastronomique',
            'nav_login'    => 'Connexion',
            'menu_open'    => 'Ouvrir le menu',
            'menu_close'   => 'Fermer le menu',
            'lang_label'   => 'Langue',

            'hero_title_html' => 'Vivez&nbsp;&nbsp;et&nbsp;&nbsp;<span class="text-gold-400 italic">Profitez</span> de l’expérience à<br><span class="text-gold-300">Santa Marta face à la mer</span>',
            'hero_sub'        => 'Exclusivité et confort dans les meilleurs appartements de la côte caraïbe colombienne.',
            'video_label'     => 'Vidéo aérienne du parc Tayrona à Santa Marta',
            'hero_img_alt'    => 'Vue aérienne de Santa Marta en bord de mer',

            'book_title'    => 'Réservez votre séjour',
            'f_name'        => 'Nom complet',
            'f_name_ph'     => 'Votre nom',
            'f_whatsapp'    => 'WhatsApp',
            'f_email'       => 'E-mail',
            'f_email_ph'    => 'vous@email.com',
            'f_accom'       => 'Logement',
            'f_accom_opt'   => 'Appartement 1730 - Tour 4 - Reserva del Mar 1',
            'f_dates'       => 'Arrivée | Départ',
            'f_dates_ph'    => 'Choisissez vos dates',
            'f_submit'      => 'Envoyer sur WhatsApp',
            'cal_arrival'   => 'Choisissez votre arrivée',
            'cal_departure' => 'Choisissez votre départ',
            'cal_ready'     => 'Tout est prêt !',

            'am_tag'      => 'Équipements',
            'am_title'    => 'Pourquoi nous choisir ?',
            'am_subtitle' => 'Profitez d’une expérience incomparable avec des installations de classe mondiale conçues pour votre confort et votre bien-être face aux Caraïbes.',
            'am_card1_t'  => 'Accès direct à la mer',
            'am_card1_d'  => 'Accès privé à la plage. Sortez de votre appartement et foulez le sable doré en un instant.',
            'am_card2_t'  => 'Piscines adultes et enfants',
            'am_card2_d'  => 'Piscine principale avec vue panoramique et espace enfants sécurisé conçu pour s’amuser en famille.',
            'am_card3_t'  => 'Jacuzzi et bien-être',
            'am_card3_d'  => 'Détente totale avec hydromassage, sauna finlandais et hammam de luxe pour votre santé et votre bien-être.',
            'am_card6_t'  => 'Salle de sport 24h/24',
            'am_card6_d'  => 'Équipements modernes de cardio et de musculation disponibles à toute heure.',
            'am_card7_t'  => 'Bar sur le Toit',
            'am_card7_d'  => 'Bar sur le toit avec cocktails premium et la plus belle vue panoramique sur la côte.',
            'am_card8_t'  => 'Sécurité 24h/24',
            'am_card8_d'  => 'Surveillance professionnelle et contrôle d’accès permanent pour votre totale tranquillité.',
            'am_wifi'     => 'WiFi fibre optique',
            'am_parking'  => 'Parking inclus',
            'am_bbq'      => 'Espace barbecue',
            'am_games'    => 'Salle de jeux',

            'av_tag'         => 'Planifiez votre voyage',
            'av_title'       => 'Consultez les disponibilités en temps réel',
            'av_desc'        => 'Nos appartements sont très demandés. Consultez le calendrier pour réserver vos dates idéales.',
            'av_available'   => 'Dates disponibles',
            'av_unavailable' => 'Indisponible / Passé',
            'av_btn'         => 'Réserver sur WhatsApp',
            'av_prev'        => 'Mois précédent',
            'av_next'        => 'Mois suivant',

            'apt_title'    => 'Des appartements extraordinaires !',
            'apt_sub'      => 'Nos meilleures propriétés pour un séjour inoubliable',
            'apt_book_now' => 'Réserver',
            'apt_rooms'    => 'Chambres',
            'apt_baths'    => 'Salles de bain',
            'apt_people'   => 'Personnes',
            'apt_beds'     => 'Lits',
            'apt_night'    => '/nuit',
            'apt_eyebrow'  => 'Collection exclusive',
            'apt_new'      => 'Nouveau',
            'apt_from'     => 'À partir de',
            'apt_gallery'  => 'Voir la galerie',
            'apt_none'     => 'Aucun appartement n’est disponible pour le moment.',
            'apt_photo'    => 'Photo de l’appartement',

            'rev_tag'   => 'Avis Airbnb',
            'rev_title' => 'Expériences de nos hôtes',
            'rev_1'  => 'Excellent séjour. Le logement est très confortable, propre et correspond parfaitement à l’offre.',
            'rev_2'  => 'Une expérience incroyable. L’appartement est décoré avec beaucoup de goût. Le point fort : la piscine privée et l’accès direct à la plage.',
            'rev_3'  => 'Prêt à être chouchouté ? Impossible de rivaliser avec cette vue et le rapport qualité-prix de cet appartement ; c’est comme un mini resort.',
            'rev_4'  => 'Tout est conforme à la description, l’emplacement est très bon, les espaces communs de l’immeuble sont excellents, le service est rapide et efficace.',
            'rev_5'  => 'Quel bijou ! L’appartement a tout et plus encore. Les photos ne lui rendent pas justice. Nous avons pris le petit-déjeuner face à la mer tous les jours.',
            'rev_6'  => 'Nous avons adoré l’appartement, surtout la cuisine. L’endroit était impeccable et la dame qui nous a accueillis était très aimable.',
            'rev_7'  => 'L’appartement est supérieur. Parfaitement propre, bien équipé et communication instantanée. L’hôte a répondu à toutes nos demandes.',
            'rev_8'  => 'Excellent appartement, confortable, magnifique et très accueillant.',
            'rev_9'  => 'Exceptionnel. La propriété dispose de tout le confort, d’un accès direct à la mer et d’hôtes attentionnés. Parfait pour se détendre.',
            'rev_10' => 'Un lieu conforme aux photos. Nous avons oublié un ordinateur et ils nous ont énormément aidés à le récupérer. Nous y penserons pour la prochaine fois.',
            'rev_11' => 'Appartement merveilleux, bien mieux qu’en photo. La résidence est spectaculaire, pas besoin de sortir pour passer les meilleurs jours.',
            'place_ny' => 'New York, USA',

            'loc_tag'        => 'Emplacement privilégié',
            'loc_title_html' => 'Playa Salguero : <br><span class="text-gold-400">Le cœur de Santa Marta</span>',
            'loc_desc_html'  => 'Découvrez la tranquillité de <strong>Reserva del Mar 1</strong>, situé dans le quartier le plus exclusif avec un accès direct à la mer.',
            'loc_tower'      => 'Reserva del Mar 1 - Tour 4',
            'loc_apt'        => 'Appartement 1730',
            'loc_city'       => 'Santa Marta, Colombie',
            'loc_b1'         => 'À seulement 30 mètres de la plage',
            'loc_b2'         => 'À 15 min de l’aéroport international',
            'loc_b3'         => 'À 5 min du quartier gastronomique',
            'loc_btn'        => 'Comment venir ? (Google Maps)',
            'map_init'       => 'Chargement de la carte…',
            'map_1'          => 'Planète Terre',
            'map_2'          => 'Amérique latine',
            'map_3'          => 'Colombie',
            'map_4'          => 'Santa Marta',
            'map_5'          => 'Reserva del Mar 1',
            'map_popup'      => 'Tour 4 - Appt 1730',
            'map_label'      => 'Carte indiquant l’emplacement de Reserva del Mar 1',
            'map_dest_tag'   => 'Votre destination',
            'map_replay'     => 'Revoir le parcours',
            'map_fallback'   => 'Votre navigateur ne peut pas afficher la carte 3D.',

            'footer-desc'          => 'La plateforme leader de la location de vacances de luxe à Santa Marta. Des expériences uniques, un confort supérieur et les plus belles vues des Caraïbes colombiennes.',
            'footer-contact-title' => 'Coordonnées',
            'foo_addr_apt'         => 'Appartement 1730 - Tour 4 - Reserva del Mar 1',
            'foo_addr_street'      => 'Rue 22 # 1 - 67, Playa Salguero,',
            'foo_country'          => 'Santa Marta, Colombie',
            'foo_social_title'     => 'Suivez-nous',
            'qr_title'             => 'Partagez et notez-nous',
            'qr_desc_1'            => 'Scannez le code QR pour visiter notre profil Google et',
            'qr_desc_2'            => 'laisser votre avis.',
            'foo_rights'           => 'Tous droits réservés.',
            'foo_made'             => 'Réalisé par',
            'foo_privacy'          => 'Politique de confidentialité',
            'foo_terms'            => 'Conditions générales',
            'aria_social'          => 'Réseaux sociaux',
            'aria_legal'           => 'Liens légaux',
        ],

        'it' => [
            'meta_title' => 'Santamartabeachfront - Reserva del Mar 1 | Appartamenti fronte mare a Santa Marta',
            'meta_desc'  => 'Reserva del Mar 1: appartamenti di lusso fronte mare a Playa Salguero, Santa Marta. Piscina a sfioro, accesso diretto alla spiaggia e comfort totale. Prenota ora!',
            'og_title'   => 'Reserva del Mar 1 | Appartamenti di lusso fronte mare',
            'og_desc'    => 'Vivi la migliore esperienza a Santa Marta. Appartamenti esclusivi a Playa Salguero con piscina a sfioro, accesso diretto al mare e viste spettacolari sui Caraibi.',

            'nav_welcome'  => 'Benvenuti a Santa Marta!',
            'nav_apartment'=> 'Appartamento',
            'nav_location' => 'Posizione',
            'nav_food'     => 'Guida gastronomica',
            'nav_login'    => 'Accedi',
            'menu_open'    => 'Apri il menu',
            'menu_close'   => 'Chiudi il menu',
            'lang_label'   => 'Lingua',

            'hero_title_html' => 'Vivi&nbsp;&nbsp;e&nbsp;&nbsp;<span class="text-gold-400 italic">Goditi</span> l’esperienza a<br><span class="text-gold-300">Santa Marta fronte mare</span>',
            'hero_sub'        => 'Esclusività e comfort nei migliori appartamenti della costa caraibica colombiana.',
            'video_label'     => 'Video aereo del Parco Tayrona a Santa Marta',
            'hero_img_alt'    => 'Vista aerea di Santa Marta sul mare',

            'book_title'    => 'Prenota il tuo soggiorno',
            'f_name'        => 'Nome completo',
            'f_name_ph'     => 'Il tuo nome',
            'f_whatsapp'    => 'WhatsApp',
            'f_email'       => 'E-mail',
            'f_email_ph'    => 'tu@email.com',
            'f_accom'       => 'Alloggio',
            'f_accom_opt'   => 'Appartamento 1730 - Torre 4 - Reserva del Mar 1',
            'f_dates'       => 'Arrivo | Partenza',
            'f_dates_ph'    => 'Seleziona le date',
            'f_submit'      => 'Invia su WhatsApp',
            'cal_arrival'   => 'Scegli il tuo arrivo',
            'cal_departure' => 'Scegli la tua partenza',
            'cal_ready'     => 'Tutto pronto!',

            'am_tag'      => 'Servizi',
            'am_title'    => 'Perché sceglierci?',
            'am_subtitle' => 'Goditi un’esperienza impareggiabile con strutture di livello mondiale pensate per il tuo comfort e benessere sui Caraibi.',
            'am_card1_t'  => 'Accesso diretto al mare',
            'am_card1_d'  => 'Accesso privato alla spiaggia. Esci dal tuo appartamento e calpesta subito la sabbia dorata.',
            'am_card2_t'  => 'Piscine per adulti e bambini',
            'am_card2_d'  => 'Piscina principale con vista panoramica e area bambini sicura pensata per il divertimento in famiglia.',
            'am_card3_t'  => 'Jacuzzi e benessere',
            'am_card3_d'  => 'Relax totale con idromassaggio, sauna finlandese e bagno turco di lusso per la tua salute e il tuo benessere.',
            'am_card6_t'  => 'Palestra 24/7',
            'am_card6_d'  => 'Attrezzature moderne per cardio e forza disponibili a qualsiasi ora del giorno.',
            'am_card7_t'  => 'Bar sulla Terrazza',
            'am_card7_d'  => 'Bar sul tetto con cocktail premium e la migliore vista panoramica sulla costa.',
            'am_card8_t'  => 'Sicurezza 24/7',
            'am_card8_d'  => 'Vigilanza professionale e controllo degli accessi costante per la tua totale tranquillità.',
            'am_wifi'     => 'WiFi in fibra ottica',
            'am_parking'  => 'Parcheggio incluso',
            'am_bbq'      => 'Area barbecue',
            'am_games'    => 'Sala giochi',

            'av_tag'         => 'Pianifica il tuo viaggio',
            'av_title'       => 'Verifica la disponibilità in tempo reale',
            'av_desc'        => 'I nostri appartamenti sono molto richiesti. Consulta il calendario per assicurarti e prenotare le tue date ideali.',
            'av_available'   => 'Date disponibili',
            'av_unavailable' => 'Non disponibile / Passato',
            'av_btn'         => 'Prenota su WhatsApp',
            'av_prev'        => 'Mese precedente',
            'av_next'        => 'Mese successivo',

            'apt_title'    => 'Appartamenti straordinari!',
            'apt_sub'      => 'Le nostre migliori proprietà per un soggiorno indimenticabile',
            'apt_book_now' => 'Prenota ora',
            'apt_rooms'    => 'Camere',
            'apt_baths'    => 'Bagni',
            'apt_people'   => 'Ospiti',
            'apt_beds'     => 'Letti',
            'apt_night'    => '/notte',
            'apt_eyebrow'  => 'Collezione esclusiva',
            'apt_new'      => 'Nuovo',
            'apt_from'     => 'Da',
            'apt_gallery'  => 'Vedi galleria',
            'apt_none'     => 'Al momento non ci sono appartamenti disponibili.',
            'apt_photo'    => 'Foto dell’appartamento',

            'rev_tag'   => 'Recensioni Airbnb',
            'rev_title' => 'Esperienze degli ospiti',
            'rev_1'  => 'Soggiorno eccellente. L’alloggio è molto comodo, pulito e ha rispettato pienamente quanto offerto.',
            'rev_2'  => 'Un’esperienza incredibile. L’appartamento è arredato con molto gusto. Il punto forte è stata la piscina privata e l’accesso diretto alla spiaggia.',
            'rev_3'  => 'Pronto a farti coccolare? Non c’è niente di paragonabile a quella vista e al valore di questo appartamento; è come un mini resort.',
            'rev_4'  => 'Tutto come da descrizione, la posizione è ottima, le aree comuni dell’edificio sono eccellenti, il servizio è puntuale e rapido.',
            'rev_5'  => 'Che gioiello! L’appartamento ha tutto e di più. Le foto non gli rendono giustizia. Abbiamo fatto colazione davanti al mare ogni giorno.',
            'rev_6'  => 'Ci è piaciuto molto l’appartamento, soprattutto la cucina. Il posto era impeccabile e la signora che ci ha accolti è stata molto gentile.',
            'rev_7'  => 'L’appartamento è superiore. Perfettamente pulito, ben attrezzato e comunicazione immediata. L’host ha soddisfatto ogni richiesta.',
            'rev_8'  => 'Appartamento eccellente, comodo, bellissimo e molto accogliente.',
            'rev_9'  => 'Eccezionale. La struttura ha tutti i comfort, accesso diretto al mare e host attenti. Perfetto per rilassarsi.',
            'rev_10' => 'Un posto identico alle foto. Abbiamo dimenticato un computer e ci hanno aiutato moltissimo a recuperarlo. Lo terremo presente per la prossima volta.',
            'rev_11' => 'Appartamento meraviglioso, molto meglio che nelle foto. Il condominio è spettacolare, non serve uscire per passare i giorni migliori.',
            'place_ny' => 'New York, USA',

            'loc_tag'        => 'Posizione privilegiata',
            'loc_title_html' => 'Playa Salguero: <br><span class="text-gold-400">Il cuore di Santa Marta</span>',
            'loc_desc_html'  => 'Scopri la tranquillità di <strong>Reserva del Mar 1</strong>, situato nella zona più esclusiva e con accesso diretto al mare.',
            'loc_tower'      => 'Reserva del Mar 1 - Torre 4',
            'loc_apt'        => 'Appartamento 1730',
            'loc_city'       => 'Santa Marta, Colombia',
            'loc_b1'         => 'A soli 30 metri dalla spiaggia',
            'loc_b2'         => 'A 15 min dall’Aeroporto Internazionale',
            'loc_b3'         => 'A 5 min dalla zona gastronomica',
            'loc_btn'        => 'Come arrivare? (Google Maps)',
            'map_init'       => 'Caricamento della mappa…',
            'map_1'          => 'Pianeta Terra',
            'map_2'          => 'America Latina',
            'map_3'          => 'Colombia',
            'map_4'          => 'Santa Marta',
            'map_5'          => 'Reserva del Mar 1',
            'map_popup'      => 'Torre 4 - Appartamento 1730',
            'map_label'      => 'Mappa con la posizione di Reserva del Mar 1',
            'map_dest_tag'   => 'La tua destinazione',
            'map_replay'     => 'Ripeti il percorso',
            'map_fallback'   => 'Il tuo browser non può mostrare la mappa 3D.',

            'footer-desc'          => 'La piattaforma leader per gli affitti vacanze di lusso a Santa Marta. Esperienze uniche, comfort superiore e le migliori viste dei Caraibi colombiani.',
            'footer-contact-title' => 'Informazioni di contatto',
            'foo_addr_apt'         => 'Appartamento 1730 - Torre 4 - Reserva del Mar 1',
            'foo_addr_street'      => 'Via 22 # 1 - 67, Playa Salguero,',
            'foo_country'          => 'Santa Marta, Colombia',
            'foo_social_title'     => 'Seguici',
            'qr_title'             => 'Condividi e valutaci',
            'qr_desc_1'            => 'Scansiona il codice QR per visitare il nostro profilo Google e',
            'qr_desc_2'            => 'lasciare la tua recensione.',
            'foo_rights'           => 'Tutti i diritti riservati.',
            'foo_made'             => 'Realizzato da',
            'foo_privacy'          => 'Informativa sulla privacy',
            'foo_terms'            => 'Termini e condizioni',
            'aria_social'          => 'Social network',
            'aria_legal'           => 'Link legali',
        ],

        'pt' => [
            'meta_title' => 'Santamartabeachfront - Reserva del Mar 1 | Apartamentos de frente para o mar em Santa Marta',
            'meta_desc'  => 'Reserva del Mar 1: apartamentos de luxo de frente para o mar em Playa Salguero, Santa Marta. Piscina de borda infinita, acesso direto à praia e conforto total. Reserve já!',
            'og_title'   => 'Reserva del Mar 1 | Apartamentos de luxo de frente para o mar',
            'og_desc'    => 'Viva a melhor experiência em Santa Marta. Apartamentos exclusivos em Playa Salguero com piscina de borda infinita, acesso direto ao mar e vistas espetaculares do Caribe.',

            'nav_welcome'  => 'Bem-vindos a Santa Marta!',
            'nav_apartment'=> 'Apartamento',
            'nav_location' => 'Localização',
            'nav_food'     => 'Guia gastronômico',
            'nav_login'    => 'Entrar',
            'menu_open'    => 'Abrir menu',
            'menu_close'   => 'Fechar menu',
            'lang_label'   => 'Idioma',

            'hero_title_html' => 'Viva&nbsp;&nbsp;e&nbsp;&nbsp;<span class="text-gold-400 italic">Aproveite</span> a experiência em<br><span class="text-gold-300">Santa Marta de frente para o mar</span>',
            'hero_sub'        => 'Exclusividade e conforto nos melhores apartamentos da costa caribenha colombiana.',
            'video_label'     => 'Vídeo aéreo do Parque Tayrona em Santa Marta',
            'hero_img_alt'    => 'Vista aérea de Santa Marta à beira-mar',

            'book_title'    => 'Reserve sua estadia',
            'f_name'        => 'Nome completo',
            'f_name_ph'     => 'Seu nome',
            'f_whatsapp'    => 'WhatsApp',
            'f_email'       => 'E-mail',
            'f_email_ph'    => 'voce@email.com',
            'f_accom'       => 'Hospedagem',
            'f_accom_opt'   => 'Apartamento 1730 - Torre 4 - Reserva del Mar 1',
            'f_dates'       => 'Chegada | Saída',
            'f_dates_ph'    => 'Selecione as datas',
            'f_submit'      => 'Enviar pelo WhatsApp',
            'cal_arrival'   => 'Escolha sua chegada',
            'cal_departure' => 'Escolha sua saída',
            'cal_ready'     => 'Tudo pronto!',

            'am_tag'      => 'Comodidades',
            'am_title'    => 'Por que nos escolher?',
            'am_subtitle' => 'Desfrute de uma experiência incomparável com instalações de classe mundial pensadas para o seu conforto e bem-estar de frente para o Caribe.',
            'am_card1_t'  => 'Acesso direto ao mar',
            'am_card1_d'  => 'Acesso privativo à praia. Saia do seu apartamento e pise na areia dourada em instantes.',
            'am_card2_t'  => 'Piscinas para adultos e crianças',
            'am_card2_d'  => 'Piscina principal com vista panorâmica e área infantil segura, pensada para a diversão da família.',
            'am_card3_t'  => 'Jacuzzi e bem-estar',
            'am_card3_d'  => 'Relaxamento total com hidromassagem, sauna finlandesa e banho turco de luxo para sua saúde e bem-estar.',
            'am_card6_t'  => 'Academia 24/7',
            'am_card6_d'  => 'Equipamentos modernos de cardio e musculação disponíveis a qualquer hora do dia.',
            'am_card7_t'  => 'Bar na Cobertura',
            'am_card7_d'  => 'Bar na cobertura com coquetéis premium e a melhor vista panorâmica da costa.',
            'am_card8_t'  => 'Segurança 24/7',
            'am_card8_d'  => 'Vigilância profissional e controle de acesso constante para sua total tranquilidade.',
            'am_wifi'     => 'Wi-Fi de fibra óptica',
            'am_parking'  => 'Estacionamento incluído',
            'am_bbq'      => 'Área de churrasco',
            'am_games'    => 'Salão de jogos',

            'av_tag'         => 'Planeje sua viagem',
            'av_title'       => 'Consulte a disponibilidade em tempo real',
            'av_desc'        => 'Nossos apartamentos são muito procurados. Confira o calendário para garantir e reservar suas datas ideais.',
            'av_available'   => 'Datas disponíveis',
            'av_unavailable' => 'Indisponível / Passado',
            'av_btn'         => 'Reservar pelo WhatsApp',
            'av_prev'        => 'Mês anterior',
            'av_next'        => 'Próximo mês',

            'apt_title'    => 'Apartamentos extraordinários!',
            'apt_sub'      => 'Nossas melhores propriedades para uma estadia inesquecível',
            'apt_book_now' => 'Reservar agora',
            'apt_rooms'    => 'Quartos',
            'apt_baths'    => 'Banheiros',
            'apt_people'   => 'Hóspedes',
            'apt_beds'     => 'Camas',
            'apt_night'    => '/noite',
            'apt_eyebrow'  => 'Coleção exclusiva',
            'apt_new'      => 'Novo',
            'apt_from'     => 'A partir de',
            'apt_gallery'  => 'Ver galeria',
            'apt_none'     => 'Não há apartamentos disponíveis no momento.',
            'apt_photo'    => 'Foto do apartamento',

            'rev_tag'   => 'Avaliações Airbnb',
            'rev_title' => 'Experiências dos hóspedes',
            'rev_1'  => 'Excelente estadia. A hospedagem é muito confortável, limpa e cumpriu plenamente o que foi oferecido.',
            'rev_2'  => 'Uma experiência incrível. O apartamento é decorado com muito bom gosto. O ponto alto foi a piscina privativa e o acesso direto à praia.',
            'rev_3'  => 'Está pronto para ser mimado? Nada se compara àquela vista e ao valor deste apartamento; é como um mini resort.',
            'rev_4'  => 'Tudo exatamente como na descrição, a localização é muito boa, as áreas comuns do prédio são excelentes e o atendimento é ágil e rápido.',
            'rev_5'  => 'Que joia de lugar! O apartamento tem tudo e mais um pouco. As fotos não fazem jus. Tomamos café da manhã de frente para o mar todos os dias.',
            'rev_6'  => 'Adoramos o apartamento, principalmente a cozinha. O lugar estava impecável e a senhora que nos recebeu foi muito gentil.',
            'rev_7'  => 'O apartamento é superior. Perfeitamente limpo, bem equipado e com comunicação instantânea. O anfitrião atendeu a todos os pedidos.',
            'rev_8'  => 'Excelente apartamento, confortável, lindo e muito aconchegante.',
            'rev_9'  => 'Excepcional. A propriedade tem todas as comodidades, acesso direto ao mar e anfitriões atenciosos. Perfeito para relaxar.',
            'rev_10' => 'Um lugar igual às fotos. Esquecemos um computador e eles nos ajudaram imensamente a recuperá-lo. Vamos lembrar dele na próxima vez.',
            'rev_11' => 'Apartamento maravilhoso, muito melhor do que nas fotos. O condomínio é espetacular, você não precisa sair para ter os melhores dias.',
            'place_ny' => 'Nova York, EUA',

            'loc_tag'        => 'Localização privilegiada',
            'loc_title_html' => 'Playa Salguero: <br><span class="text-gold-400">O coração de Santa Marta</span>',
            'loc_desc_html'  => 'Descubra a tranquilidade do <strong>Reserva del Mar 1</strong>, localizado na área mais exclusiva e com acesso direto ao mar.',
            'loc_tower'      => 'Reserva del Mar 1 - Torre 4',
            'loc_apt'        => 'Apartamento 1730',
            'loc_city'       => 'Santa Marta, Colômbia',
            'loc_b1'         => 'A apenas 30 metros da praia',
            'loc_b2'         => 'A 15 min do Aeroporto Internacional',
            'loc_b3'         => 'A 5 min da zona gastronômica',
            'loc_btn'        => 'Como chegar? (Google Maps)',
            'map_init'       => 'Carregando o mapa…',
            'map_1'          => 'Planeta Terra',
            'map_2'          => 'América Latina',
            'map_3'          => 'Colômbia',
            'map_4'          => 'Santa Marta',
            'map_5'          => 'Reserva del Mar 1',
            'map_popup'      => 'Torre 4 - Apto 1730',
            'map_label'      => 'Mapa com a localização do Reserva del Mar 1',
            'map_dest_tag'   => 'Seu destino',
            'map_replay'     => 'Repetir percurso',
            'map_fallback'   => 'Seu navegador não consegue exibir o mapa 3D.',

            'footer-desc'          => 'A plataforma líder em aluguéis de temporada de luxo em Santa Marta. Experiências únicas, conforto superior e as melhores vistas do Caribe colombiano.',
            'footer-contact-title' => 'Informações de contato',
            'foo_addr_apt'         => 'Apartamento 1730 - Torre 4 - Reserva del Mar 1',
            'foo_addr_street'      => 'Rua 22 # 1 - 67, Playa Salguero,',
            'foo_country'          => 'Santa Marta, Colômbia',
            'foo_social_title'     => 'Siga-nos',
            'qr_title'             => 'Compartilhe e avalie-nos',
            'qr_desc_1'            => 'Escaneie o código QR para visitar nosso perfil no Google e',
            'qr_desc_2'            => 'deixar sua avaliação.',
            'foo_rights'           => 'Todos os direitos reservados.',
            'foo_made'             => 'Feito por',
            'foo_privacy'          => 'Política de Privacidade',
            'foo_terms'            => 'Termos e Condições',
            'aria_social'          => 'Redes sociais',
            'aria_legal'           => 'Links legais',
        ],
    ];

    return $strings;
}

/**
 * Idioma de la visita: ?lang=xx (enlaces que Google puede indexar) →
 * cookie "lang" (lo que eligió el visitante antes) → español.
 */
function i18n_detect(): string
{
    $fromQuery = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($fromQuery, I18N_LANGS, true)) {
        return $fromQuery;
    }
    $fromCookie = strtolower((string) ($_COOKIE['lang'] ?? ''));
    if (in_array($fromCookie, I18N_LANGS, true)) {
        return $fromCookie;
    }
    return I18N_DEFAULT;
}

/** Idioma actual de la página (se fija una vez). */
function i18n_lang(?string $set = null): string
{
    static $lang = I18N_DEFAULT;
    if ($set !== null && in_array($set, I18N_LANGS, true)) {
        $lang = $set;
    }
    return $lang;
}

/** Texto crudo para una clave (respaldo en español). */
function t_raw(string $key, ?string $lang = null): string
{
    $all  = i18n_strings();
    $lang ??= i18n_lang();
    return $all[$lang][$key] ?? $all[I18N_DEFAULT][$key] ?? $key;
}

/** Texto escapado listo para imprimir en HTML. */
function t(string $key): string
{
    return htmlspecialchars(t_raw($key), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Texto con etiquetas permitidas (solo claves *_html, que escribimos nosotros). */
function t_html(string $key): string
{
    return t_raw($key);
}

/** URL pública de la página en un idioma (para hreflang y canonical). */
function i18n_url(string $lang): string
{
    return SITE_URL . '/' . ($lang === I18N_DEFAULT ? '' : '?lang=' . $lang);
}
