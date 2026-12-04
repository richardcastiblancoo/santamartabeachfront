<?php
declare(strict_types=1);

/*
 * Informativa sulla privacy e termini – ITALIANO.
 * Stessa struttura della versione base in spagnolo (es.php).
 *
 * Blocchi disponibili in 'blocks':
 *   ['type' => 'p',     'text'  => '...']
 *   ['type' => 'ul',    'items' => ['...', '...']]
 *   ['type' => 'cards', 'items' => [['Titolo', 'Descrizione'], ...]]
 *   ['type' => 'table', 'head'  => ['Col 1', 'Col 2'], 'rows' => [['a', 'b', 'ok|mid|no'], ...]]
 *   ['type' => 'note',  'text'  => '...']
 * In qualsiasi testo, {email} viene convertito nel link all’indirizzo e-mail di contatto.
 */

return [
    'meta_title' => 'Informativa sulla Privacy e Termini | Santamartabeachfront',
    'meta_desc'  => 'Informativa sul trattamento dei dati personali, termini e condizioni di prenotazione, cancellazioni e regole di soggiorno degli appartamenti fronte mare di Santamartabeachfront a Santa Marta.',

    'nav_home'     => 'Home',
    'lang_label'   => 'Lingua',
    'menu_open'    => 'Apri il menu',
    'skip'         => 'Vai al contenuto',

    'kicker'       => 'Informazioni legali',
    'title'        => 'Informativa sulla Privacy e Termini',
    'lead'         => 'Qui spieghiamo con chiarezza come tuteliamo i tuoi dati personali e quali sono le condizioni per prenotare e godere dei nostri appartamenti fronte mare a Santa Marta.',
    'updated'      => 'Ultimo aggiornamento: 4 dicembre 2026',
    'reading'      => 'Lettura di 8 minuti',

    'toc_title'    => 'Indice',
    'help_title'   => 'Hai dei dubbi?',
    'help_desc'    => 'Scrivici e ti risponderemo il prima possibile.',
    'print'        => 'Stampa / salva in PDF',
    'back_top'     => 'Torna su',
    'rights'       => 'Tutti i diritti riservati.',

    'parts' => [
        [
            'id'    => 'privacidad',
            'title' => 'Informativa sulla privacy',
            'sections' => [
                [
                    'id' => 'intro', 'icon' => 'info',
                    'title' => 'Introduzione e accettazione',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Benvenuto su Santamartabeachfront. Questo documento riunisce la nostra Informativa sul Trattamento dei Dati Personali e i Termini e Condizioni che regolano l’uso di questo sito web e le prenotazioni dei nostri appartamenti turistici fronte mare a Santa Marta, in Colombia.'],
                        ['type' => 'p', 'text' => 'Navigando sul sito, inviando una richiesta di prenotazione o soggiornando in una delle nostre proprietà, dichiari di aver letto e accettato queste condizioni. Se non sei d’accordo con qualcuna di esse, ti chiediamo di non utilizzare i nostri servizi.'],
                        ['type' => 'note', 'text' => 'Il presente accordo si applica a tutte le prenotazioni effettuate sul nostro sito web, tramite WhatsApp, via e-mail o attraverso piattaforme di terzi. Quando prenoti tramite una piattaforma esterna, si applicheranno anche le sue condizioni.'],
                    ],
                ],
                [
                    'id' => 'responsable', 'icon' => 'badge',
                    'title' => 'Titolare del trattamento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Santamartabeachfront è il titolare del trattamento dei dati personali che riceve attraverso i propri canali, in conformità alla Legge Statutaria 1581 del 2012, al Decreto 1377 del 2013 (compilato nel Decreto 1074 del 2015) e alle altre norme colombiane in materia di protezione dei dati.'],
                        ['type' => 'cards', 'items' => [
                            ['Sede', 'Santa Marta, Magdalena, Colombia.'],
                            ['E-mail di contatto', '{email}'],
                            ['Canale di assistenza', 'E-mail e WhatsApp, dal lunedì alla domenica.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'datos', 'icon' => 'database',
                    'title' => 'Dati che raccogliamo',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Richiediamo solo le informazioni necessarie per gestire in modo sicuro la tua prenotazione e il tuo soggiorno:'],
                        ['type' => 'ul', 'items' => [
                            'Dati identificativi: nome e cognome, tipo e numero di documento o passaporto, nazionalità e data di nascita.',
                            'Dati di contatto: indirizzo e-mail, numero di telefono o WhatsApp e città o paese di residenza.',
                            'Dati della prenotazione: date di arrivo e partenza, numero di ospiti, appartamento scelto e richieste speciali.',
                            'Dati di pagamento: ricevute di bonifico o di pagamento. Non conserviamo i numeri completi delle carte; questi sono elaborati dall’istituto finanziario o dal gateway di pagamento competente.',
                            'Dati di navigazione: indirizzo IP, tipo di dispositivo e browser, lingua preferita e pagine visitate, ottenuti tramite cookie.',
                            'Opinioni e recensioni che decidi di pubblicare volontariamente sul sito.',
                        ]],
                        ['type' => 'note', 'text' => 'Non richiediamo dati sensibili (salute, origine etnica, convinzioni, dati biometrici, ecc.). I dati dei minori vengono trattati solo quando sono forniti dai genitori o dai rappresentanti legali per registrare il loro alloggio, nel rispetto sempre del superiore interesse del minore.'],
                    ],
                ],
                [
                    'id' => 'finalidades', 'icon' => 'target',
                    'title' => 'Finalità del trattamento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Utilizziamo i tuoi dati esclusivamente per:'],
                        ['type' => 'ul', 'items' => [
                            'Gestire, confermare, modificare o cancellare le prenotazioni ed elaborare i relativi pagamenti.',
                            'Comunicare con te in merito al tuo arrivo, alle istruzioni di accesso, alle novità sul soggiorno e alla gestione delle richieste.',
                            'Registrare gli ospiti presso l’amministratore dell’edificio e adempiere agli obblighi di legge, come la segnalazione degli stranieri a Migración Colombia (SIRE) e la registrazione alberghiera.',
                            'Gestire petizioni, reclami, rivendicazioni e suggerimenti (PQRS).',
                            'Inviarti informazioni commerciali o promozioni, solo se lo autorizzi; puoi revocare questa autorizzazione in qualsiasi momento.',
                            'Migliorare il sito web, misurarne le prestazioni e prevenire frodi o usi impropri.',
                        ]],
                    ],
                ],
                [
                    'id' => 'derechos', 'icon' => 'shield',
                    'title' => 'I tuoi diritti (Habeas Data)',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'In qualità di titolare dei dati hai il diritto di:'],
                        ['type' => 'cards', 'items' => [
                            ['Conoscere e accedere', 'Sapere quali tuoi dati abbiamo e per quali scopi li utilizziamo, gratuitamente.'],
                            ['Aggiornare e rettificare', 'Correggere dati inesatti, incompleti o non aggiornati.'],
                            ['Cancellare e revocare', 'Chiedere la cancellazione dei tuoi dati o revocare la tua autorizzazione, quando non sussiste un obbligo legale o contrattuale di conservarli.'],
                            ['Presentare reclami', 'Rivolgerti alla Superintendencia de Industria y Comercio una volta esaurita la procedura con noi.'],
                        ]],
                        ['type' => 'p', 'text' => 'Per esercitarli, scrivi a {email} indicando il tuo nome, il documento, la richiesta specifica e un recapito per la risposta. Le consultazioni vengono evase entro un massimo di 10 giorni lavorativi e i reclami entro un massimo di 15 giorni lavorativi, prorogabili nei termini di legge.'],
                    ],
                ],
                [
                    'id' => 'seguridad', 'icon' => 'lock',
                    'title' => 'Sicurezza, conservazione e trasferimento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Adottiamo misure tecniche e organizzative ragionevoli per proteggere le tue informazioni da perdita, accesso non autorizzato o alterazione: connessione cifrata (HTTPS), password protette e accesso limitato al personale che ne ha necessità.'],
                        ['type' => 'p', 'text' => 'Conserviamo i dati per tutta la durata del rapporto con te e per il periodo previsto dalle norme contabili, fiscali e turistiche. Successivamente li eliminiamo o li rendiamo anonimi.'],
                        ['type' => 'p', 'text' => 'Non vendiamo né affittiamo i tuoi dati. Li condividiamo con terzi solo quando è necessario per erogare il servizio (amministrazione dell’edificio, istituti di pagamento, fornitori di posta elettronica, hosting web e messaggistica come WhatsApp) o quando lo richiede un’autorità competente. Alcuni di questi fornitori possono conservare le informazioni al di fuori della Colombia, sempre con livelli di protezione adeguati.'],
                    ],
                ],
                [
                    'id' => 'cookies', 'icon' => 'cookie',
                    'title' => 'Cookie',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Utilizziamo cookie e l’archiviazione locale del browser per ricordare la tua lingua, mantenere attiva la tua sessione e capire come viene usato il sito.'],
                        ['type' => 'ul', 'items' => [
                            'Necessari: consentono di accedere, prenotare e salvare le tue preferenze. Senza di essi il sito non funziona correttamente.',
                            'Di analisi: ci aiutano a misurare le visite e a migliorare le prestazioni, in forma aggregata.',
                            'Di terze parti: mappe, video o pulsanti dei social network possono installare i propri cookie.',
                        ]],
                        ['type' => 'p', 'text' => 'Puoi bloccare o eliminare i cookie dalle impostazioni del tuo browser; tieni presente che alcune funzioni potrebbero non essere più disponibili.'],
                    ],
                ],
            ],
        ],
        [
            'id'    => 'terminos',
            'title' => 'Termini e condizioni',
            'sections' => [
                [
                    'id' => 'reservas', 'icon' => 'calendar',
                    'title' => 'Prenotazioni e pagamenti',
                    'blocks' => [
                        ['type' => 'ul', 'items' => [
                            'La prenotazione è confermata solo quando ricevi la nostra conferma scritta (e-mail o WhatsApp) e l’anticipo concordato è stato incassato.',
                            'Le tariffe sono espresse in pesos colombiani (COP), salvo diversa indicazione di valuta, e possono variare in base alla stagione, al numero di ospiti e alla durata del soggiorno.',
                            'Il saldo residuo deve essere pagato prima o al momento del check-in, secondo quanto indicato nella conferma.',
                            'Le tariffe pubblicate possono cambiare senza preavviso, ma il prezzo di una prenotazione confermata viene rispettato.',
                            'Per prenotare devi essere maggiorenne (almeno 18 anni) e fornire informazioni veritiere. Possiamo annullare le prenotazioni con dati falsi o incompleti.',
                        ]],
                    ],
                ],
                [
                    'id' => 'cancelaciones', 'icon' => 'refund',
                    'title' => 'Cancellazioni e rimborsi',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Il rimborso dipende dal preavviso con cui ci avvisi, calcolato a partire dalla data di arrivo:'],
                        ['type' => 'table', 'head' => ['Preavviso', 'Rimborso'], 'rows' => [
                            ['30 giorni o più', 'Rimborsabile al 100 %', 'ok'],
                            ['Da 15 a 29 giorni', 'Rimborsabile al 50 %', 'mid'],
                            ['Meno di 15 giorni o mancata presentazione', 'Non rimborsabile', 'no'],
                        ]],
                        ['type' => 'ul', 'items' => [
                            'La cancellazione deve essere richiesta per iscritto a {email} o tramite WhatsApp.',
                            'I rimborsi vengono effettuati con lo stesso mezzo di pagamento entro un massimo di 15 giorni lavorativi; le spese bancarie o di bonifico sono a carico dell’ospite.',
                            'I cambi di data sono soggetti a disponibilità e possono comportare differenze di tariffa.',
                            'Una partenza anticipata non dà diritto al rimborso delle notti non utilizzate.',
                            'Le prenotazioni effettuate su piattaforme di terzi sono regolate dalla politica di cancellazione di tale piattaforma.',
                        ]],
                    ],
                ],
                [
                    'id' => 'estancia', 'icon' => 'key',
                    'title' => 'Check-in, check-out e regole di soggiorno',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Gli orari di arrivo e di partenza sono indicati nella conferma della tua prenotazione. Gli arrivi anticipati o le partenze posticipate dipendono dalla disponibilità e possono comportare un costo aggiuntivo.'],
                        ['type' => 'ul', 'items' => [
                            'Tutti gli ospiti, compresi i minori, devono presentare un documento d’identità o il passaporto all’arrivo.',
                            'Occorre rispettare il regolamento condominiale dell’edificio: orari della piscina, uso delle aree comuni e dei parcheggi.',
                            'È vietato fumare all’interno dell’appartamento e sui balconi.',
                            'Occorre rispettare gli orari di riposo ed evitare rumori che disturbino i vicini. Non sono ammessi feste né eventi.',
                            'Le visite e gli animali domestici sono consentiti solo se autorizzati preventivamente per iscritto.',
                            'Alla partenza, occorre riconsegnare le chiavi o le tessere di accesso e lasciare l’appartamento in ragionevoli condizioni di ordine.',
                        ]],
                    ],
                ],
                [
                    'id' => 'responsabilidades', 'icon' => 'user',
                    'title' => 'Responsabilità dell’ospite',
                    'blocks' => [
                        ['type' => 'cards', 'items' => [
                            ['Cura dell’immobile', 'Mantenere in buono stato l’arredamento, gli elettrodomestici e gli impianti durante il soggiorno.'],
                            ['Capacità massima', 'Non superare il numero di persone registrate nella prenotazione né la capacità dell’appartamento.'],
                            ['Danni e mancanze', 'Rispondere dei danni, delle perdite o delle mancanze causati dagli ospiti o dai loro visitatori.'],
                            ['Effetti personali', 'Custodire i propri effetti e oggetti di valore; non rispondiamo di perdite a noi non imputabili.'],
                            ['Sicurezza', 'Sorvegliare i minori, in particolare in piscina, sui balconi e in spiaggia, e seguire le indicazioni dell’edificio.'],
                            ['Uso lecito', 'Utilizzare l’appartamento solo come alloggio turistico e nel rispetto della legge colombiana.'],
                        ]],
                        ['type' => 'p', 'text' => 'Possiamo richiedere un deposito cauzionale rimborsabile, che viene restituito dopo la verifica dello stato dell’appartamento. La grave violazione di queste regole può comportare la cessazione del soggiorno senza rimborso.'],
                    ],
                ],
                [
                    'id' => 'menores', 'icon' => 'child',
                    'title' => 'Tutela di bambini e adolescenti',
                    'blocks' => [
                        ['type' => 'note', 'text' => 'Santamartabeachfront rifiuta ogni forma di sfruttamento e abuso sessuale di bambini e adolescenti. In ottemperanza alla Legge 679 del 2001 e alla Legge 1336 del 2009, avvertiamo che lo sfruttamento e l’abuso sessuale di minori in Colombia sono sanzionati penalmente e amministrativamente.'],
                        ['type' => 'p', 'text' => 'I minori devono alloggiare accompagnati dai genitori o da un adulto autorizzato, con i documenti che attestino la parentela o l’autorizzazione. Denunceremo alle autorità qualsiasi situazione sospetta. Linea nazionale di segnalazione dell’ICBF: 141.'],
                    ],
                ],
                [
                    'id' => 'limitacion', 'icon' => 'alert',
                    'title' => 'Limitazione di responsabilità e forza maggiore',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Facciamo tutto il possibile affinché il tuo soggiorno sia perfetto, ma non siamo responsabili per interruzioni dei servizi pubblici (acqua, energia, internet), lavori o decisioni dell’amministrazione dell’edificio, né per eventi di forza maggiore o caso fortuito quali fenomeni meteorologici, emergenze sanitarie, chiusure stradali o decisioni delle autorità.'],
                        ['type' => 'p', 'text' => 'Se, per cause a noi non imputabili, non fossimo in grado di consegnare l’appartamento prenotato, ti offriremo un’alternativa di qualità simile o il rimborso integrale di quanto versato.'],
                        ['type' => 'p', 'text' => 'Le fotografie e le descrizioni del sito sono puramente illustrative; ci impegniamo affinché siano fedeli alla realtà, ma possono esserci piccole differenze di arredamento o dotazioni.'],
                    ],
                ],
                [
                    'id' => 'propiedad', 'icon' => 'gavel',
                    'title' => 'Proprietà intellettuale',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Tutti i contenuti di questo sito web, inclusi testi, loghi, fotografie, video e grafica, sono di proprietà di Santamartabeachfront o sono utilizzati con l’autorizzazione dei rispettivi titolari. È vietata la loro riproduzione, distribuzione o modifica, totale o parziale, senza espressa autorizzazione scritta.'],
                    ],
                ],
                [
                    'id' => 'cambios', 'icon' => 'scale',
                    'title' => 'Modifiche, legge applicabile e contatti',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Possiamo aggiornare queste condizioni in qualsiasi momento; la versione in vigore è quella pubblicata in questa pagina con la relativa data di aggiornamento. Le prenotazioni già confermate sono regolate dalle condizioni vigenti al momento della conferma.'],
                        ['type' => 'p', 'text' => 'Questi termini sono regolati dalle leggi della Repubblica di Colombia, incluso lo Statuto del Consumatore (Legge 1480 del 2011). Qualsiasi controversia verrà innanzitutto risolta in via diretta e amichevole; in caso contrario, sarà di competenza dei giudici di Santa Marta.'],
                        ['type' => 'p', 'text' => 'Per qualsiasi domanda, richiesta, reclamo o contestazione, scrivici a {email}.'],
                    ],
                ],
            ],
        ],
    ],
];
