<?php
declare(strict_types=1);

/*
 * Politique de confidentialité et conditions – FRANÇAIS.
 * Même structure que es.php (langue de base).
 *
 * Blocs disponibles dans 'blocks' :
 *   ['type' => 'p',     'text'  => '...']
 *   ['type' => 'ul',    'items' => ['...', '...']]
 *   ['type' => 'cards', 'items' => [['Titre', 'Description'], ...]]
 *   ['type' => 'table', 'head'  => ['Col 1', 'Col 2'], 'rows' => [['a', 'b', 'ok|mid|no'], ...]]
 *   ['type' => 'note',  'text'  => '...']
 * Dans tout texte, {email} devient le lien vers l’adresse e-mail de contact.
 */

return [
    'meta_title' => 'Politique de confidentialité et conditions | Santamartabeachfront',
    'meta_desc'  => 'Politique de traitement des données personnelles, conditions de réservation, d’annulation et règles de séjour des appartements en bord de mer de Santamartabeachfront à Santa Marta.',

    'nav_home'     => 'Accueil',
    'lang_label'   => 'Langue',
    'menu_open'    => 'Ouvrir le menu',
    'skip'         => 'Aller au contenu',

    'kicker'       => 'Informations légales',
    'title'        => 'Politique de confidentialité et conditions',
    'lead'         => 'Nous expliquons ici clairement comment nous protégeons vos données personnelles et quelles sont les conditions pour réserver et profiter de nos appartements en bord de mer à Santa Marta.',
    'updated'      => 'Dernière mise à jour : 4 décembre 2026',
    'reading'      => 'Lecture de 8 minutes',

    'toc_title'    => 'Sommaire',
    'help_title'   => 'Des questions ?',
    'help_desc'    => 'Écrivez-nous et nous vous répondrons dès que possible.',
    'print'        => 'Imprimer / enregistrer en PDF',
    'back_top'     => 'Retour en haut',
    'rights'       => 'Tous droits réservés.',

    'parts' => [
        [
            'id'    => 'privacidad',
            'title' => 'Politique de confidentialité',
            'sections' => [
                [
                    'id' => 'intro', 'icon' => 'info',
                    'title' => 'Introduction et acceptation',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Bienvenue chez Santamartabeachfront. Ce document réunit notre Politique de traitement des données personnelles ainsi que les Conditions générales qui régissent l’utilisation de ce site web et la réservation de nos appartements touristiques en bord de mer à Santa Marta, en Colombie.'],
                        ['type' => 'p', 'text' => 'En naviguant sur le site, en envoyant une demande de réservation ou en séjournant dans l’une de nos propriétés, vous déclarez avoir lu et accepté ces conditions. Si vous n’êtes pas d’accord avec l’une d’entre elles, nous vous demandons de ne pas utiliser nos services.'],
                        ['type' => 'note', 'text' => 'Cet accord s’applique à toutes les réservations effectuées sur notre site web, par WhatsApp, par e-mail ou via des plateformes tierces. Lorsque vous réservez par l’intermédiaire d’une plateforme externe, ses propres conditions s’appliquent également.'],
                    ],
                ],
                [
                    'id' => 'responsable', 'icon' => 'badge',
                    'title' => 'Responsable du traitement',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Santamartabeachfront est responsable du traitement des données personnelles qu’elle reçoit par ses différents canaux, conformément à la Loi statutaire 1581 de 2012, au Décret 1377 de 2013 (codifié dans le Décret 1074 de 2015) et aux autres normes colombiennes de protection des données.'],
                        ['type' => 'cards', 'items' => [
                            ['Siège', 'Santa Marta, Magdalena, Colombie.'],
                            ['E-mail de contact', '{email}'],
                            ['Canal de service', 'E-mail et WhatsApp, du lundi au dimanche.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'datos', 'icon' => 'database',
                    'title' => 'Données que nous collectons',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous ne demandons que les informations nécessaires pour gérer votre réservation et votre séjour en toute sécurité :'],
                        ['type' => 'ul', 'items' => [
                            'Données d’identification : nom complet, type et numéro de pièce d’identité ou de passeport, nationalité et date de naissance.',
                            'Données de contact : adresse e-mail, numéro de téléphone ou WhatsApp, et ville ou pays de résidence.',
                            'Données de réservation : dates d’arrivée et de départ, nombre de voyageurs, appartement choisi et demandes particulières.',
                            'Données de paiement : justificatifs de virement ou de paiement. Nous ne conservons pas les numéros complets de cartes bancaires ; ceux-ci sont traités par l’établissement financier ou la passerelle de paiement concernés.',
                            'Données de navigation : adresse IP, type d’appareil et de navigateur, langue préférée et pages consultées, obtenues au moyen de cookies.',
                            'Avis et commentaires que vous choisissez de publier volontairement sur le site.',
                        ]],
                        ['type' => 'note', 'text' => 'Nous ne demandons pas de données sensibles (santé, origine ethnique, convictions, données biométriques, etc.). Les données des mineurs ne sont traitées que lorsque leurs parents ou représentants légaux les fournissent pour enregistrer leur hébergement, et toujours dans le respect de l’intérêt supérieur de l’enfant.'],
                    ],
                ],
                [
                    'id' => 'finalidades', 'icon' => 'target',
                    'title' => 'Finalités du traitement',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous utilisons vos données exclusivement pour :'],
                        ['type' => 'ul', 'items' => [
                            'Gérer, confirmer, modifier ou annuler les réservations et traiter les paiements correspondants.',
                            'Communiquer avec vous au sujet de votre arrivée, des instructions d’accès, des informations relatives à votre séjour et du suivi de vos demandes.',
                            'Enregistrer les voyageurs auprès de l’administrateur de l’immeuble et respecter les obligations légales, comme la déclaration des étrangers auprès de Migración Colombia (SIRE) et le registre hôtelier.',
                            'Traiter les demandes, plaintes, réclamations et suggestions (PQRS).',
                            'Vous envoyer des informations commerciales ou des promotions, uniquement si vous y consentez ; vous pouvez retirer ce consentement à tout moment.',
                            'Améliorer le site web, mesurer ses performances et prévenir les fraudes ou les usages abusifs.',
                        ]],
                    ],
                ],
                [
                    'id' => 'derechos', 'icon' => 'shield',
                    'title' => 'Vos droits (Habeas Data)',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'En tant que titulaire des données, vous avez le droit de :'],
                        ['type' => 'cards', 'items' => [
                            ['Connaître et accéder', 'Savoir quelles données vous concernant nous détenons et à quelles fins nous les utilisons, gratuitement.'],
                            ['Mettre à jour et rectifier', 'Corriger les données inexactes, incomplètes ou obsolètes.'],
                            ['Supprimer et révoquer', 'Demander la suppression de vos données ou retirer votre consentement, lorsqu’aucune obligation légale ou contractuelle ne nous impose de les conserver.'],
                            ['Déposer une plainte', 'Saisir la Superintendencia de Industria y Comercio une fois la procédure épuisée auprès de nous.'],
                        ]],
                        ['type' => 'p', 'text' => 'Pour exercer ces droits, écrivez à {email} en indiquant votre nom, votre pièce d’identité, votre demande précise et un moyen de réponse. Les consultations sont traitées dans un délai maximal de 10 jours ouvrables et les réclamations dans un délai maximal de 15 jours ouvrables, prorogeables dans les conditions prévues par la loi.'],
                    ],
                ],
                [
                    'id' => 'seguridad', 'icon' => 'lock',
                    'title' => 'Sécurité, conservation et transfert',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous appliquons des mesures techniques et administratives raisonnables pour protéger vos informations contre la perte, l’accès non autorisé ou l’altération : connexion chiffrée (HTTPS), mots de passe protégés et accès limité au personnel qui en a besoin.'],
                        ['type' => 'p', 'text' => 'Nous conservons les données pendant toute la durée de notre relation et pendant la période exigée par les normes comptables, fiscales et touristiques. Nous les supprimons ou les anonymisons ensuite.'],
                        ['type' => 'p', 'text' => 'Nous ne vendons ni ne louons vos données. Nous ne les partageons avec des tiers que lorsque cela est nécessaire à la prestation du service (administration de l’immeuble, organismes de paiement, fournisseurs de courrier électronique, d’hébergement web et de messagerie instantanée comme WhatsApp) ou lorsqu’une autorité compétente l’exige. Certains de ces prestataires peuvent stocker des informations en dehors de la Colombie, toujours avec des niveaux de protection adéquats.'],
                    ],
                ],
                [
                    'id' => 'cookies', 'icon' => 'cookie',
                    'title' => 'Cookies',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous utilisons des cookies et le stockage local du navigateur pour mémoriser votre langue, maintenir votre session ouverte et comprendre comment le site est utilisé.'],
                        ['type' => 'ul', 'items' => [
                            'Nécessaires : ils permettent de vous connecter, de réserver et d’enregistrer vos préférences. Sans eux, le site ne fonctionne pas correctement.',
                            'D’analyse : ils nous aident à mesurer la fréquentation et à améliorer les performances, de manière agrégée.',
                            'Tiers : les cartes, vidéos ou boutons de réseaux sociaux peuvent installer leurs propres cookies.',
                        ]],
                        ['type' => 'p', 'text' => 'Vous pouvez bloquer ou supprimer les cookies depuis les paramètres de votre navigateur ; sachez que certaines fonctionnalités pourraient ne plus être disponibles.'],
                    ],
                ],
            ],
        ],
        [
            'id'    => 'terminos',
            'title' => 'Conditions générales',
            'sections' => [
                [
                    'id' => 'reservas', 'icon' => 'calendar',
                    'title' => 'Réservations et paiements',
                    'blocks' => [
                        ['type' => 'ul', 'items' => [
                            'La réservation n’est confirmée que lorsque vous recevez notre confirmation écrite (e-mail ou WhatsApp) et que l’acompte convenu a été reçu.',
                            'Les tarifs sont exprimés en pesos colombiens (COP), sauf indication d’une autre devise, et peuvent varier selon la saison, le nombre de voyageurs et la durée du séjour.',
                            'Le solde restant dû doit être réglé avant ou au moment de l’enregistrement (check-in), selon les indications de la confirmation.',
                            'Les tarifs publiés peuvent changer sans préavis, mais le prix d’une réservation confirmée est garanti.',
                            'Pour réserver, vous devez avoir plus de 18 ans et fournir des informations exactes. Nous pouvons annuler les réservations comportant des informations fausses ou incomplètes.',
                        ]],
                    ],
                ],
                [
                    'id' => 'cancelaciones', 'icon' => 'refund',
                    'title' => 'Annulations et remboursements',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Le remboursement dépend du délai dans lequel vous nous prévenez, calculé à partir de la date d’arrivée :'],
                        ['type' => 'table', 'head' => ['Préavis', 'Remboursement'], 'rows' => [
                            ['30 jours ou plus', 'Remboursable à 100 %', 'ok'],
                            ['De 15 à 29 jours', 'Remboursable à 50 %', 'mid'],
                            ['Moins de 15 jours ou absence', 'Non remboursable', 'no'],
                        ]],
                        ['type' => 'ul', 'items' => [
                            'L’annulation doit être demandée par écrit à {email} ou par WhatsApp.',
                            'Les remboursements sont effectués par le même moyen de paiement dans un délai pouvant aller jusqu’à 15 jours ouvrables ; les frais bancaires ou de virement sont à la charge du voyageur.',
                            'Les changements de dates sont soumis à disponibilité et peuvent entraîner des différences de tarif.',
                            'Un départ anticipé ne donne pas droit au remboursement des nuits non utilisées.',
                            'Les réservations effectuées sur des plateformes tierces sont régies par la politique d’annulation de cette plateforme.',
                        ]],
                    ],
                ],
                [
                    'id' => 'estancia', 'icon' => 'key',
                    'title' => 'Check-in, check-out et règles du séjour',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Les horaires d’arrivée et de départ sont indiqués dans la confirmation de votre réservation. Les arrivées anticipées ou les départs tardifs dépendent de la disponibilité et peuvent entraîner un coût supplémentaire.'],
                        ['type' => 'ul', 'items' => [
                            'Tous les voyageurs, y compris les mineurs, doivent présenter une pièce d’identité ou un passeport à leur arrivée.',
                            'Le règlement de copropriété de l’immeuble doit être respecté : horaires de la piscine, utilisation des parties communes et des parkings.',
                            'Il est interdit de fumer à l’intérieur de l’appartement et sur les balcons.',
                            'Les heures de repos doivent être respectées et les bruits susceptibles de gêner les voisins évités. Les fêtes et les événements ne sont pas autorisés.',
                            'Les visiteurs et les animaux de compagnie ne sont admis que s’ils ont été préalablement autorisés par écrit.',
                            'Au départ, les clés ou cartes d’accès doivent être restituées et l’appartement laissé dans un état d’ordre raisonnable.',
                        ]],
                    ],
                ],
                [
                    'id' => 'responsabilidades', 'icon' => 'user',
                    'title' => 'Responsabilités du voyageur',
                    'blocks' => [
                        ['type' => 'cards', 'items' => [
                            ['Soin du logement', 'Maintenir le mobilier, les appareils électroménagers et les installations en bon état pendant le séjour.'],
                            ['Capacité maximale', 'Ne pas dépasser le nombre de personnes enregistrées dans la réservation ni la capacité de l’appartement.'],
                            ['Dommages et manquants', 'Répondre des dommages, pertes ou manquants causés par les voyageurs ou leurs visiteurs.'],
                            ['Effets personnels', 'Veiller sur vos affaires et objets de valeur ; nous ne répondons pas des pertes qui ne nous sont pas imputables.'],
                            ['Sécurité', 'Surveiller les mineurs, en particulier à la piscine, sur les balcons et à la plage, et suivre les consignes de l’immeuble.'],
                            ['Usage licite', 'Utiliser l’appartement uniquement comme hébergement touristique et conformément à la loi colombienne.'],
                        ]],
                        ['type' => 'p', 'text' => 'Nous pouvons demander un dépôt de garantie remboursable, restitué après vérification de l’état de l’appartement. Un manquement grave à ces règles peut entraîner la fin du séjour sans remboursement.'],
                    ],
                ],
                [
                    'id' => 'menores', 'icon' => 'child',
                    'title' => 'Protection des enfants et des adolescents',
                    'blocks' => [
                        ['type' => 'note', 'text' => 'Santamartabeachfront rejette toute forme d’exploitation et d’abus sexuels d’enfants et d’adolescents. Conformément à la Loi 679 de 2001 et à la Loi 1336 de 2009, nous rappelons que l’exploitation et l’abus sexuels de mineurs en Colombie sont sanctionnés pénalement et administrativement.'],
                        ['type' => 'p', 'text' => 'Les mineurs doivent séjourner accompagnés de leurs parents ou d’un adulte autorisé, munis des documents attestant le lien de parenté ou l’autorisation. Nous signalerons aux autorités toute situation suspecte. Ligne nationale de signalement de l’ICBF : 141.'],
                    ],
                ],
                [
                    'id' => 'limitacion', 'icon' => 'alert',
                    'title' => 'Limitation de responsabilité et force majeure',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous faisons tout notre possible pour que votre séjour soit parfait, mais nous ne sommes pas responsables des interruptions des services publics (eau, électricité, internet), des travaux ou des décisions de l’administration de l’immeuble, ni des cas de force majeure ou fortuits tels que les phénomènes climatiques, les urgences sanitaires, les fermetures de routes ou les décisions des autorités.'],
                        ['type' => 'p', 'text' => 'Si, pour des causes indépendantes de notre volonté, nous ne pouvions pas mettre à disposition l’appartement réservé, nous vous proposerions une alternative de qualité similaire ou le remboursement intégral des sommes versées.'],
                        ['type' => 'p', 'text' => 'Les photographies et descriptions du site sont données à titre indicatif ; nous veillons à ce qu’elles soient fidèles à la réalité, mais de légères différences de décoration ou d’équipement peuvent exister.'],
                    ],
                ],
                [
                    'id' => 'propiedad', 'icon' => 'gavel',
                    'title' => 'Propriété intellectuelle',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'L’ensemble du contenu de ce site web, y compris les textes, logos, photographies, vidéos et la conception graphique, est la propriété de Santamartabeachfront ou est utilisé avec l’autorisation de ses titulaires. Toute reproduction, distribution ou modification, totale ou partielle, est interdite sans autorisation expresse et écrite.'],
                    ],
                ],
                [
                    'id' => 'cambios', 'icon' => 'scale',
                    'title' => 'Modifications, loi applicable et contact',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Nous pouvons mettre à jour ces conditions à tout moment ; la version en vigueur est celle publiée sur cette page avec sa date de mise à jour. Les réservations déjà confirmées sont régies par les conditions en vigueur au moment de leur confirmation.'],
                        ['type' => 'p', 'text' => 'Les présentes conditions sont régies par les lois de la République de Colombie, y compris le Statut du consommateur (Loi 1480 de 2011). Tout différend sera d’abord réglé à l’amiable et directement ; à défaut, il relèvera de la compétence des juges de Santa Marta.'],
                        ['type' => 'p', 'text' => 'Pour toute question, demande, plainte ou réclamation, écrivez-nous à {email}.'],
                    ],
                ],
            ],
        ],
    ],
];
