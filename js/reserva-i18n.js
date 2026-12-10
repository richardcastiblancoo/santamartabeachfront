/*
 * Traducciones de los formularios de reserva (ES, EN, FR, IT, PT).
 * Lo usan: php/reserva-apartamento/reservar.php y php/dashboard-huesped/vista_reserva_express.php
 *
 *   data-key="clave"  → cambia el texto del elemento
 *   data-ph="clave"   → cambia el placeholder del campo
 *
 * El idioma se comparte con el resto del sitio (localStorage "preferredLang" + cookie "lang").
 * Si el formulario está dentro de un iframe (dashboard del huésped), cambia solo cuando
 * el panel cambia de idioma, gracias al evento "storage".
 */
(function () {
  "use strict";

  var LANGS = ["es", "en", "fr", "it", "pt"];
  var FLAGS = { es: "co", en: "us", fr: "fr", it: "it", pt: "pt" };
  var LOCALES = { es: "es-CO", en: "en-US", fr: "fr-FR", it: "it-IT", pt: "pt-BR" };

  var I18N = {
    es: {
      // Navegación y pasos
      btn_back_nav: "Regresar",
      step_1: "Contacto",
      step_2: "Acompañantes",
      step_3: "Garantía",
      st_dates: "Fechas",
      st_data: "Datos",
      st_payment: "Pago",
      per_night: "/ noche",

      // Fechas y huéspedes (reserva express)
      h_dates: "Selecciona tus fechas",
      lbl_arrival: "Llegada",
      lbl_departure: "Salida",
      ph_select: "Seleccionar",
      legend_available: "Disponible",
      legend_selected: "Seleccionado",
      legend_booked: "Ocupado",
      min_stay: "Estancia mínima: 1 noche",
      h_guests_count: "Huéspedes",
      g_adults: "Adultos",
      g_adults_age: "Edad 13+",
      g_children: "Niños",
      g_children_age: "Edad 2-12",
      g_infants: "Bebés",
      g_infants_age: "Menos de 2 años",
      g_dog: "¿Perro guía?",
      g_dog_desc: "Servicio de asistencia",
      err_dates_taken: "Las fechas seleccionadas no están disponibles. Por favor selecciona otras.",
      alert_dates: "Por favor selecciona las fechas de llegada y salida.",
      alert_required: "Por favor completa los campos obligatorios.",

      // Información personal
      h2_personal: "Información personal",
      h_your_data: "Tus datos",
      p_personal_desc: "Usamos estos datos para tu registro de llegada, tal como lo exige la ley colombiana.",
      label_name: "Nombre",
      label_lastname: "Apellido",
      label_email: "Correo electrónico",
      label_phone: "Teléfono / WhatsApp",
      label_country_code: "Indicativo",
      ph_phone: "300 123 4567",
      label_doc_type: "Tipo de documento",
      doc_cc: "Cédula de ciudadanía",
      doc_ce: "Cédula de extranjería",
      doc_passport: "Pasaporte",
      doc_ti: "Tarjeta de identidad",
      doc_ppt: "PPT / PEP",
      doc_other: "Otro",
      label_id_passport: "Número de documento",
      ph_id: "Ingresa tu número de documento",
      label_nationality: "Nacionalidad",
      ph_nationality: "Ej: Colombiana",
      label_birthdate: "Fecha de nacimiento",
      label_residence: "Ciudad y país de residencia",
      ph_residence: "Ej: Medellín, Colombia",
      label_arrival_time: "Hora estimada de llegada",
      opt_arrival_unknown: "Aún no lo sé",
      opt_morning: "Mañana (8:00 – 12:00)",
      opt_afternoon: "Tarde (12:00 – 18:00)",
      opt_night: "Noche (18:00 – 22:00)",
      opt_late: "Después de las 22:00",
      label_trip_reason: "Motivo del viaje",
      reason_vacation: "Vacaciones",
      reason_family: "Visita familiar",
      reason_work: "Trabajo",
      reason_event: "Evento o celebración",
      reason_other: "Otro",
      label_comments: "Solicitudes especiales (opcional)",
      ph_comments: "Ej: cuna para bebé, llegada tarde, celebración…",
      select_ph: "Selecciona…",
      btn_next: "Siguiente paso",
      btn_next_short: "Siguiente",

      // Acompañantes
      h2_guests: "Lista de acompañantes (en tu grupo)",
      p_guests_desc: "Escribe el nombre completo de cada persona.",
      h_companions: "Acompañantes",
      btn_add: "Agregar",
      p_companions_opt: "Opcional. Escribe el nombre completo de tus acompañantes.",
      placeholder_guest: "Nombre completo",
      btn_back: "Atrás",
      btn_continue: "Continuar",

      // Pago
      h2_security: "Garantía y pago",
      h_payment_method: "Método de pago",
      label_payment_method: "¿Cómo prefieres pagar tu reserva?",
      pay_cash_only: "Efectivo",
      pay_transfer: "Transferencia bancaria",
      h_bank_details: "Detalles del banco",
      p_bank_details: "Indícanos desde dónde harás el pago para identificarlo más rápido.",
      label_bank_name: "Banco o entidad",
      ph_bank: "Ej: Bancolombia, Davivienda, BBVA…",
      label_bank_product: "Medio de pago",
      prod_savings: "Cuenta de ahorros",
      prod_checking: "Cuenta corriente",
      prod_credit: "Tarjeta de crédito",
      prod_debit: "Tarjeta débito",
      prod_wallet: "Billetera digital (Nequi, Daviplata)",
      label_bank_holder: "Titular del pago",
      ph_holder: "Nombre como aparece en el banco",
      label_last4: "Últimos 4 dígitos (opcional)",
      card_safety: "Por tu seguridad, nunca te pediremos el número completo de tu tarjeta, la fecha de vencimiento ni el código CVV.",
      notice_bold: "IMPORTANTE:",
      notice_text: "Al enviar esta solicitud, nos comunicaremos contigo para enviarte los datos según tu método de pago elegido.",

      // Documentos
      h_docs: "Documentos y garantía",
      label_id_photo: "Foto de cédula o pasaporte (puedes subir varios archivos o PDF)",
      file_upload_text: "Sube tus documentos aquí",
      files_selected: "archivo(s) seleccionado(s)",

      // Cuenta para devoluciones
      h_refund: "Cuenta bancaria para devoluciones",
      refund_desc: "Si corresponde un reembolso o la devolución del depósito, lo enviaremos a esta cuenta.",
      label_refund_bank: "Banco",
      label_refund_type: "Tipo de cuenta",
      acc_savings: "Ahorros",
      acc_checking: "Corriente",
      acc_credit: "Crédito",
      label_refund_number: "Número de cuenta",
      label_refund_holder: "Titular de la cuenta",
      label_refund_doc: "Documento del titular",

      // Envío y resumen
      btn_back_2: "Atrás",
      accept_pre: "Acepto la ",
      accept_link: "política de privacidad y los términos y condiciones",
      err_accept: "Debes aceptar la política de privacidad y los términos para enviar tu reserva.",
      err_captcha: "Confirma que no eres un robot.",
      btn_submit: "Enviar mi reserva",
      btn_confirm: "Confirmar reserva",
      no_charge: "No se te cobrará nada todavía",
      total_to_pay: "Total a pagar",
      summary_arrival: "Llegada",
      summary_departure: "Salida",
      summary_nights: "noches",
      summary_cleaning: "Tarifa de limpieza",
      summary_total: "Total",
    },

    en: {
      btn_back_nav: "Back",
      step_1: "Contact",
      step_2: "Guests",
      step_3: "Guarantee",
      st_dates: "Dates",
      st_data: "Details",
      st_payment: "Payment",
      per_night: "/ night",

      h_dates: "Select your dates",
      lbl_arrival: "Check-in",
      lbl_departure: "Check-out",
      ph_select: "Select",
      legend_available: "Available",
      legend_selected: "Selected",
      legend_booked: "Booked",
      min_stay: "Minimum stay: 1 night",
      h_guests_count: "Guests",
      g_adults: "Adults",
      g_adults_age: "Ages 13+",
      g_children: "Children",
      g_children_age: "Ages 2-12",
      g_infants: "Infants",
      g_infants_age: "Under 2",
      g_dog: "Guide dog?",
      g_dog_desc: "Assistance animal",
      err_dates_taken: "The selected dates are not available. Please choose different ones.",
      alert_dates: "Please select your check-in and check-out dates.",
      alert_required: "Please fill in the required fields.",

      h2_personal: "Personal information",
      h_your_data: "Your details",
      p_personal_desc: "We use this information for your check-in registration, as required by Colombian law.",
      label_name: "First name",
      label_lastname: "Last name",
      label_email: "Email",
      label_phone: "Phone / WhatsApp",
      label_country_code: "Country code",
      ph_phone: "300 123 4567",
      label_doc_type: "Document type",
      doc_cc: "Colombian ID (Cédula)",
      doc_ce: "Foreigner ID (Cédula de extranjería)",
      doc_passport: "Passport",
      doc_ti: "Minor's ID (Tarjeta de identidad)",
      doc_ppt: "PPT / PEP",
      doc_other: "Other",
      label_id_passport: "Document number",
      ph_id: "Enter your document number",
      label_nationality: "Nationality",
      ph_nationality: "e.g. American",
      label_birthdate: "Date of birth",
      label_residence: "City and country of residence",
      ph_residence: "e.g. Miami, USA",
      label_arrival_time: "Estimated arrival time",
      opt_arrival_unknown: "I don't know yet",
      opt_morning: "Morning (8:00 – 12:00)",
      opt_afternoon: "Afternoon (12:00 – 18:00)",
      opt_night: "Evening (18:00 – 22:00)",
      opt_late: "After 22:00",
      label_trip_reason: "Purpose of trip",
      reason_vacation: "Vacation",
      reason_family: "Visiting family",
      reason_work: "Work",
      reason_event: "Event or celebration",
      reason_other: "Other",
      label_comments: "Special requests (optional)",
      ph_comments: "e.g. baby crib, late arrival, celebration…",
      select_ph: "Select…",
      btn_next: "Next step",
      btn_next_short: "Next",

      h2_guests: "Guest list (in your group)",
      p_guests_desc: "Write the full name of each person.",
      h_companions: "Companions",
      btn_add: "Add",
      p_companions_opt: "Optional. Write the full name of the people traveling with you.",
      placeholder_guest: "Full name",
      btn_back: "Back",
      btn_continue: "Continue",

      h2_security: "Payment & guarantee",
      h_payment_method: "Payment method",
      label_payment_method: "How would you like to pay?",
      pay_cash_only: "Cash",
      pay_transfer: "Bank transfer",
      h_bank_details: "Bank details",
      p_bank_details: "Tell us where you will pay from so we can identify your payment faster.",
      label_bank_name: "Bank or provider",
      ph_bank: "e.g. Bank of America, Bancolombia…",
      label_bank_product: "Payment source",
      prod_savings: "Savings account",
      prod_checking: "Checking account",
      prod_credit: "Credit card",
      prod_debit: "Debit card",
      prod_wallet: "Digital wallet (Nequi, Daviplata)",
      label_bank_holder: "Account holder",
      ph_holder: "Name as it appears at the bank",
      label_last4: "Last 4 digits (optional)",
      card_safety: "For your security, we will never ask for your full card number, expiration date or CVV code.",
      notice_bold: "IMPORTANT:",
      notice_text: "After sending this request, we will contact you with the payment details based on your selection.",

      h_docs: "Documents & guarantee",
      label_id_photo: "ID or passport photo (you can upload several files or a PDF)",
      file_upload_text: "Upload your documents here",
      files_selected: "file(s) selected",

      h_refund: "Bank account for refunds",
      refund_desc: "If a refund or deposit return applies, we will send it to this account.",
      label_refund_bank: "Bank",
      label_refund_type: "Account type",
      acc_savings: "Savings",
      acc_checking: "Checking",
      acc_credit: "Credit",
      label_refund_number: "Account number",
      label_refund_holder: "Account holder",
      label_refund_doc: "Holder's ID number",

      btn_back_2: "Back",
      accept_pre: "I accept the ",
      accept_link: "privacy policy and terms and conditions",
      err_accept: "You must accept the privacy policy and terms to send your booking.",
      err_captcha: "Please confirm you are not a robot.",
      btn_submit: "Send my booking",
      btn_confirm: "Confirm booking",
      no_charge: "You won't be charged yet",
      total_to_pay: "Total to pay",
      summary_arrival: "Check-in",
      summary_departure: "Check-out",
      summary_nights: "nights",
      summary_cleaning: "Cleaning fee",
      summary_total: "Total",
    },

    fr: {
      // Navegación y pasos
      btn_back_nav: "Retour",
      step_1: "Contact",
      step_2: "Accompagnants",
      step_3: "Garantie",
      st_dates: "Dates",
      st_data: "Informations",
      st_payment: "Paiement",
      per_night: "/ nuit",

      // Fechas y huéspedes (reserva express)
      h_dates: "Sélectionnez vos dates",
      lbl_arrival: "Arrivée",
      lbl_departure: "Départ",
      ph_select: "Sélectionner",
      legend_available: "Disponible",
      legend_selected: "Sélectionné",
      legend_booked: "Réservé",
      min_stay: "Séjour minimum : 1 nuit",
      h_guests_count: "Voyageurs",
      g_adults: "Adultes",
      g_adults_age: "13 ans et +",
      g_children: "Enfants",
      g_children_age: "2 à 12 ans",
      g_infants: "Bébés",
      g_infants_age: "Moins de 2 ans",
      g_dog: "Chien guide ?",
      g_dog_desc: "Animal d’assistance",
      err_dates_taken: "Les dates sélectionnées ne sont pas disponibles. Veuillez en choisir d’autres.",
      alert_dates: "Veuillez sélectionner vos dates d’arrivée et de départ.",
      alert_required: "Veuillez remplir les champs obligatoires.",

      // Información personal
      h2_personal: "Informations personnelles",
      h_your_data: "Vos informations",
      p_personal_desc: "Nous utilisons ces informations pour votre enregistrement à l’arrivée, comme l’exige la loi colombienne.",
      label_name: "Prénom",
      label_lastname: "Nom",
      label_email: "E-mail",
      label_phone: "Téléphone / WhatsApp",
      label_country_code: "Indicatif",
      ph_phone: "300 123 4567",
      label_doc_type: "Type de document",
      doc_cc: "Carte d’identité colombienne (Cédula)",
      doc_ce: "Carte d’étranger (Cédula de extranjería)",
      doc_passport: "Passeport",
      doc_ti: "Carte d’identité de mineur (Tarjeta de identidad)",
      doc_ppt: "PPT / PEP",
      doc_other: "Autre",
      label_id_passport: "Numéro de document",
      ph_id: "Saisissez votre numéro de document",
      label_nationality: "Nationalité",
      ph_nationality: "Ex. : Française",
      label_birthdate: "Date de naissance",
      label_residence: "Ville et pays de résidence",
      ph_residence: "Ex. : Paris, France",
      label_arrival_time: "Heure d’arrivée estimée",
      opt_arrival_unknown: "Je ne sais pas encore",
      opt_morning: "Matin (8:00 – 12:00)",
      opt_afternoon: "Après-midi (12:00 – 18:00)",
      opt_night: "Soir (18:00 – 22:00)",
      opt_late: "Après 22:00",
      label_trip_reason: "Motif du voyage",
      reason_vacation: "Vacances",
      reason_family: "Visite familiale",
      reason_work: "Travail",
      reason_event: "Événement ou fête",
      reason_other: "Autre",
      label_comments: "Demandes spéciales (facultatif)",
      ph_comments: "Ex. : lit bébé, arrivée tardive, fête…",
      select_ph: "Sélectionner…",
      btn_next: "Étape suivante",
      btn_next_short: "Suivant",

      // Acompañantes
      h2_guests: "Liste des accompagnants (de votre groupe)",
      p_guests_desc: "Saisissez le nom complet de chaque personne.",
      h_companions: "Accompagnants",
      btn_add: "Ajouter",
      p_companions_opt: "Facultatif. Saisissez le nom complet des personnes qui voyagent avec vous.",
      placeholder_guest: "Nom complet",
      btn_back: "Retour",
      btn_continue: "Continuer",

      // Pago
      h2_security: "Garantie et paiement",
      h_payment_method: "Mode de paiement",
      label_payment_method: "Comment souhaitez-vous payer ?",
      pay_cash_only: "Espèces",
      pay_transfer: "Virement bancaire",
      h_bank_details: "Coordonnées bancaires",
      p_bank_details: "Indiquez-nous d’où vous effectuerez le paiement afin que nous puissions l’identifier plus vite.",
      label_bank_name: "Banque ou organisme",
      ph_bank: "Ex. : Bancolombia, Davivienda, BBVA…",
      label_bank_product: "Moyen de paiement",
      prod_savings: "Compte d’épargne",
      prod_checking: "Compte courant",
      prod_credit: "Carte de crédit",
      prod_debit: "Carte de débit",
      prod_wallet: "Portefeuille numérique (Nequi, Daviplata)",
      label_bank_holder: "Titulaire du paiement",
      ph_holder: "Nom tel qu’il apparaît à la banque",
      label_last4: "4 derniers chiffres (facultatif)",
      card_safety: "Pour votre sécurité, nous ne vous demanderons jamais le numéro complet de votre carte, sa date d’expiration ni le code CVV.",
      notice_bold: "IMPORTANT :",
      notice_text: "Après l’envoi de cette demande, nous vous contacterons pour vous communiquer les informations selon le mode de paiement choisi.",

      // Documentos
      h_docs: "Documents et garantie",
      label_id_photo: "Photo de la pièce d’identité ou du passeport (vous pouvez joindre plusieurs fichiers ou un PDF)",
      file_upload_text: "Téléversez vos documents ici",
      files_selected: "fichier(s) sélectionné(s)",

      // Cuenta para devoluciones
      h_refund: "Compte bancaire pour les remboursements",
      refund_desc: "Si un remboursement ou la restitution du dépôt est dû, nous l’enverrons sur ce compte.",
      label_refund_bank: "Banque",
      label_refund_type: "Type de compte",
      acc_savings: "Épargne",
      acc_checking: "Courant",
      acc_credit: "Crédit",
      label_refund_number: "Numéro de compte",
      label_refund_holder: "Titulaire du compte",
      label_refund_doc: "Pièce d’identité du titulaire",

      // Envío y resumen
      btn_back_2: "Retour",
      accept_pre: "J'accepte la ",
      accept_link: "politique de confidentialité et les conditions générales",
      err_accept: "Vous devez accepter la politique de confidentialité et les conditions pour envoyer votre réservation.",
      err_captcha: "Confirmez que vous n'êtes pas un robot.",
      btn_submit: "Envoyer ma réservation",
      btn_confirm: "Confirmer la réservation",
      no_charge: "Aucun montant ne sera débité pour le moment",
      total_to_pay: "Total à payer",
      summary_arrival: "Arrivée",
      summary_departure: "Départ",
      summary_nights: "nuits",
      summary_cleaning: "Frais de ménage",
      summary_total: "Total",
    },

    it: {
      // Navegación y pasos
      btn_back_nav: "Indietro",
      step_1: "Contatto",
      step_2: "Accompagnatori",
      step_3: "Garanzia",
      st_dates: "Date",
      st_data: "Dati",
      st_payment: "Pagamento",
      per_night: "/ notte",

      // Fechas y huéspedes (reserva express)
      h_dates: "Seleziona le tue date",
      lbl_arrival: "Arrivo",
      lbl_departure: "Partenza",
      ph_select: "Seleziona",
      legend_available: "Disponibile",
      legend_selected: "Selezionato",
      legend_booked: "Occupato",
      min_stay: "Soggiorno minimo: 1 notte",
      h_guests_count: "Ospiti",
      g_adults: "Adulti",
      g_adults_age: "13+ anni",
      g_children: "Bambini",
      g_children_age: "2-12 anni",
      g_infants: "Neonati",
      g_infants_age: "Meno di 2 anni",
      g_dog: "Cane guida?",
      g_dog_desc: "Animale di assistenza",
      err_dates_taken: "Le date selezionate non sono disponibili. Scegline altre.",
      alert_dates: "Seleziona le date di arrivo e di partenza.",
      alert_required: "Compila i campi obbligatori.",

      // Información personal
      h2_personal: "Dati personali",
      h_your_data: "I tuoi dati",
      p_personal_desc: "Usiamo questi dati per la tua registrazione all’arrivo, come richiesto dalla legge colombiana.",
      label_name: "Nome",
      label_lastname: "Cognome",
      label_email: "E-mail",
      label_phone: "Telefono / WhatsApp",
      label_country_code: "Prefisso",
      ph_phone: "300 123 4567",
      label_doc_type: "Tipo di documento",
      doc_cc: "Carta d’identità colombiana (Cédula)",
      doc_ce: "Carta per stranieri (Cédula de extranjería)",
      doc_passport: "Passaporto",
      doc_ti: "Carta d’identità per minori (Tarjeta de identidad)",
      doc_ppt: "PPT / PEP",
      doc_other: "Altro",
      label_id_passport: "Numero del documento",
      ph_id: "Inserisci il numero del documento",
      label_nationality: "Nazionalità",
      ph_nationality: "Es: Italiana",
      label_birthdate: "Data di nascita",
      label_residence: "Città e paese di residenza",
      ph_residence: "Es: Roma, Italia",
      label_arrival_time: "Orario di arrivo stimato",
      opt_arrival_unknown: "Non lo so ancora",
      opt_morning: "Mattina (8:00 – 12:00)",
      opt_afternoon: "Pomeriggio (12:00 – 18:00)",
      opt_night: "Sera (18:00 – 22:00)",
      opt_late: "Dopo le 22:00",
      label_trip_reason: "Motivo del viaggio",
      reason_vacation: "Vacanza",
      reason_family: "Visita ai familiari",
      reason_work: "Lavoro",
      reason_event: "Evento o festa",
      reason_other: "Altro",
      label_comments: "Richieste speciali (facoltativo)",
      ph_comments: "Es: culla per neonato, arrivo tardi, festa…",
      select_ph: "Seleziona…",
      btn_next: "Passo successivo",
      btn_next_short: "Avanti",

      // Acompañantes
      h2_guests: "Elenco degli accompagnatori (del tuo gruppo)",
      p_guests_desc: "Scrivi il nome completo di ogni persona.",
      h_companions: "Accompagnatori",
      btn_add: "Aggiungi",
      p_companions_opt: "Facoltativo. Scrivi il nome completo delle persone che viaggiano con te.",
      placeholder_guest: "Nome completo",
      btn_back: "Indietro",
      btn_continue: "Continua",

      // Pago
      h2_security: "Garanzia e pagamento",
      h_payment_method: "Metodo di pagamento",
      label_payment_method: "Come preferisci pagare?",
      pay_cash_only: "Contanti",
      pay_transfer: "Bonifico bancario",
      h_bank_details: "Dati della banca",
      p_bank_details: "Indicaci da dove effettuerai il pagamento, così potremo identificarlo più rapidamente.",
      label_bank_name: "Banca o ente",
      ph_bank: "Es: Bancolombia, Davivienda, BBVA…",
      label_bank_product: "Mezzo di pagamento",
      prod_savings: "Conto di risparmio",
      prod_checking: "Conto corrente",
      prod_credit: "Carta di credito",
      prod_debit: "Carta di debito",
      prod_wallet: "Portafoglio digitale (Nequi, Daviplata)",
      label_bank_holder: "Titolare del pagamento",
      ph_holder: "Nome come appare in banca",
      label_last4: "Ultime 4 cifre (facoltativo)",
      card_safety: "Per la tua sicurezza, non ti chiederemo mai il numero completo della carta, la data di scadenza né il codice CVV.",
      notice_bold: "IMPORTANTE:",
      notice_text: "Dopo l’invio della richiesta, ti contatteremo per comunicarti i dati in base al metodo di pagamento scelto.",

      // Documentos
      h_docs: "Documenti e garanzia",
      label_id_photo: "Foto del documento d’identità o del passaporto (puoi caricare più file o un PDF)",
      file_upload_text: "Carica qui i tuoi documenti",
      files_selected: "file selezionato/i",

      // Cuenta para devoluciones
      h_refund: "Conto bancario per i rimborsi",
      refund_desc: "Se spetta un rimborso o la restituzione del deposito, lo invieremo a questo conto.",
      label_refund_bank: "Banca",
      label_refund_type: "Tipo di conto",
      acc_savings: "Risparmio",
      acc_checking: "Corrente",
      acc_credit: "Credito",
      label_refund_number: "Numero di conto",
      label_refund_holder: "Intestatario del conto",
      label_refund_doc: "Documento dell’intestatario",

      // Envío y resumen
      btn_back_2: "Indietro",
      accept_pre: "Accetto la ",
      accept_link: "politica sulla privacy e i termini e condizioni",
      err_accept: "Devi accettare la politica sulla privacy e i termini per inviare la prenotazione.",
      err_captcha: "Conferma di non essere un robot.",
      btn_submit: "Invia la mia prenotazione",
      btn_confirm: "Conferma prenotazione",
      no_charge: "Non ti verrà addebitato nulla per ora",
      total_to_pay: "Totale da pagare",
      summary_arrival: "Arrivo",
      summary_departure: "Partenza",
      summary_nights: "notti",
      summary_cleaning: "Spese di pulizia",
      summary_total: "Totale",
    },

    pt: {
      // Navegación y pasos
      btn_back_nav: "Voltar",
      step_1: "Contato",
      step_2: "Acompanhantes",
      step_3: "Garantia",
      st_dates: "Datas",
      st_data: "Dados",
      st_payment: "Pagamento",
      per_night: "/ noite",

      // Fechas y huéspedes (reserva express)
      h_dates: "Selecione suas datas",
      lbl_arrival: "Chegada",
      lbl_departure: "Saída",
      ph_select: "Selecionar",
      legend_available: "Disponível",
      legend_selected: "Selecionado",
      legend_booked: "Ocupado",
      min_stay: "Estadia mínima: 1 noite",
      h_guests_count: "Hóspedes",
      g_adults: "Adultos",
      g_adults_age: "13+ anos",
      g_children: "Crianças",
      g_children_age: "2-12 anos",
      g_infants: "Bebês",
      g_infants_age: "Menos de 2 anos",
      g_dog: "Cão-guia?",
      g_dog_desc: "Animal de assistência",
      err_dates_taken: "As datas selecionadas não estão disponíveis. Por favor, escolha outras.",
      alert_dates: "Por favor, selecione as datas de chegada e saída.",
      alert_required: "Por favor, preencha os campos obrigatórios.",

      // Información personal
      h2_personal: "Informações pessoais",
      h_your_data: "Seus dados",
      p_personal_desc: "Usamos esses dados para o seu registro de chegada, conforme exige a lei colombiana.",
      label_name: "Nome",
      label_lastname: "Sobrenome",
      label_email: "E-mail",
      label_phone: "Telefone / WhatsApp",
      label_country_code: "Código do país",
      ph_phone: "300 123 4567",
      label_doc_type: "Tipo de documento",
      doc_cc: "Documento de identidade colombiano (Cédula)",
      doc_ce: "Documento de estrangeiro (Cédula de extranjería)",
      doc_passport: "Passaporte",
      doc_ti: "Documento de identidade de menor (Tarjeta de identidad)",
      doc_ppt: "PPT / PEP",
      doc_other: "Outro",
      label_id_passport: "Número do documento",
      ph_id: "Digite o número do seu documento",
      label_nationality: "Nacionalidade",
      ph_nationality: "Ex: Brasileira",
      label_birthdate: "Data de nascimento",
      label_residence: "Cidade e país de residência",
      ph_residence: "Ex: São Paulo, Brasil",
      label_arrival_time: "Horário estimado de chegada",
      opt_arrival_unknown: "Ainda não sei",
      opt_morning: "Manhã (8:00 – 12:00)",
      opt_afternoon: "Tarde (12:00 – 18:00)",
      opt_night: "Noite (18:00 – 22:00)",
      opt_late: "Após as 22:00",
      label_trip_reason: "Motivo da viagem",
      reason_vacation: "Férias",
      reason_family: "Visita a familiares",
      reason_work: "Trabalho",
      reason_event: "Evento ou comemoração",
      reason_other: "Outro",
      label_comments: "Pedidos especiais (opcional)",
      ph_comments: "Ex: berço para bebê, chegada tardia, comemoração…",
      select_ph: "Selecione…",
      btn_next: "Próxima etapa",
      btn_next_short: "Próximo",

      // Acompañantes
      h2_guests: "Lista de acompanhantes (do seu grupo)",
      p_guests_desc: "Escreva o nome completo de cada pessoa.",
      h_companions: "Acompanhantes",
      btn_add: "Adicionar",
      p_companions_opt: "Opcional. Escreva o nome completo das pessoas que viajam com você.",
      placeholder_guest: "Nome completo",
      btn_back: "Voltar",
      btn_continue: "Continuar",

      // Pago
      h2_security: "Garantia e pagamento",
      h_payment_method: "Forma de pagamento",
      label_payment_method: "Como você prefere pagar?",
      pay_cash_only: "Dinheiro",
      pay_transfer: "Transferência bancária",
      h_bank_details: "Dados do banco",
      p_bank_details: "Informe de onde você fará o pagamento para que possamos identificá-lo mais rápido.",
      label_bank_name: "Banco ou instituição",
      ph_bank: "Ex: Bancolombia, Davivienda, BBVA…",
      label_bank_product: "Meio de pagamento",
      prod_savings: "Conta poupança",
      prod_checking: "Conta corrente",
      prod_credit: "Cartão de crédito",
      prod_debit: "Cartão de débito",
      prod_wallet: "Carteira digital (Nequi, Daviplata)",
      label_bank_holder: "Titular do pagamento",
      ph_holder: "Nome como aparece no banco",
      label_last4: "Últimos 4 dígitos (opcional)",
      card_safety: "Para a sua segurança, nunca pediremos o número completo do seu cartão, a data de validade nem o código CVV.",
      notice_bold: "IMPORTANTE:",
      notice_text: "Após o envio desta solicitação, entraremos em contato para enviar os dados conforme a forma de pagamento escolhida.",

      // Documentos
      h_docs: "Documentos e garantia",
      label_id_photo: "Foto do documento de identidade ou passaporte (você pode enviar vários arquivos ou um PDF)",
      file_upload_text: "Envie seus documentos aqui",
      files_selected: "arquivo(s) selecionado(s)",

      // Cuenta para devoluciones
      h_refund: "Conta bancária para reembolsos",
      refund_desc: "Se houver reembolso ou devolução do depósito, enviaremos para esta conta.",
      label_refund_bank: "Banco",
      label_refund_type: "Tipo de conta",
      acc_savings: "Poupança",
      acc_checking: "Corrente",
      acc_credit: "Crédito",
      label_refund_number: "Número da conta",
      label_refund_holder: "Titular da conta",
      label_refund_doc: "Documento do titular",

      // Envío y resumen
      btn_back_2: "Voltar",
      accept_pre: "Aceito a ",
      accept_link: "política de privacidade e os termos e condições",
      err_accept: "Você deve aceitar a política de privacidade e os termos para enviar sua reserva.",
      err_captcha: "Confirme que você não é um robô.",
      btn_submit: "Enviar minha reserva",
      btn_confirm: "Confirmar reserva",
      no_charge: "Você ainda não será cobrado",
      total_to_pay: "Total a pagar",
      summary_arrival: "Chegada",
      summary_departure: "Saída",
      summary_nights: "noites",
      summary_cleaning: "Taxa de limpeza",
      summary_total: "Total",
    },
  };

  function valid(lang) {
    return LANGS.indexOf(lang) > -1 && I18N[lang] ? lang : "es";
  }

  function stored() {
    var l = null;
    try {
      l = (localStorage.getItem("preferredLang") || "").toLowerCase();
    } catch (e) {}
    if (!l) {
      var m = document.cookie.match(/(?:^|; )lang=([a-z]{2})/);
      l = m ? m[1] : "es";
    }
    return valid(l);
  }

  var current = stored();

  function t(key, lang) {
    var d = I18N[lang || current] || I18N.es;
    return d[key] != null ? d[key] : I18N.es[key] != null ? I18N.es[key] : key;
  }

  function apply(lang) {
    current = valid(lang);
    document.querySelectorAll("[data-key]").forEach(function (el) {
      var k = el.getAttribute("data-key");
      if (I18N.es[k] != null) el.textContent = t(k);
    });
    document.querySelectorAll("[data-ph]").forEach(function (el) {
      el.placeholder = t(el.getAttribute("data-ph"));
    });
    document.querySelectorAll("img[data-lang-flag]").forEach(function (img) {
      img.src = "/assets/img/flags/" + FLAGS[current] + "-40.png";
    });
    document.querySelectorAll("[data-set-lang]").forEach(function (el) {
      el.setAttribute("aria-current", el.getAttribute("data-set-lang") === current ? "true" : "false");
    });
    document.querySelectorAll("[data-lang-code]").forEach(function (el) {
      el.textContent = current.toUpperCase();
    });
    document.documentElement.lang = current;
    document.dispatchEvent(new CustomEvent("reserva:lang", { detail: { lang: current } }));
  }

  function set(lang) {
    lang = valid(lang);
    try {
      localStorage.setItem("preferredLang", lang);
    } catch (e) {}
    document.cookie = "lang=" + lang + "; path=/; max-age=31536000; SameSite=Lax";
    apply(lang);
  }

  // Selector de idioma: cualquier elemento con data-set-lang="xx"
  document.addEventListener("click", function (e) {
    var el = e.target.closest && e.target.closest("[data-set-lang]");
    if (!el) return;
    e.preventDefault();
    set(el.getAttribute("data-set-lang"));
    var menu = el.closest("details");
    if (menu) menu.open = false;
  });

  // Otra pestaña o el panel que contiene este iframe cambió el idioma
  window.addEventListener("storage", function (e) {
    if (e.key === "preferredLang" && e.newValue) apply(e.newValue.toLowerCase());
  });
  window.addEventListener("message", function (e) {
    if (e.origin === location.origin && e.data && e.data.type === "set_lang") apply(e.data.lang);
  });

  window.ReservaI18n = {
    LANGS: LANGS,
    FLAGS: FLAGS,
    dict: I18N,
    t: t,
    set: set,
    apply: apply,
    get lang() {
      return current;
    },
    get locale() {
      return LOCALES[current];
    },
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      apply(current);
    });
  } else {
    apply(current);
  }
})();
