<?php
declare(strict_types=1);

/*
 * Privacy Policy and Terms – ENGLISH.
 * All languages (es, en, fr, it, pt) share exactly the same structure.
 *
 * Available blocks in 'blocks':
 *   ['type' => 'p',     'text'  => '...']
 *   ['type' => 'ul',    'items' => ['...', '...']]
 *   ['type' => 'cards', 'items' => [['Title', 'Description'], ...]]
 *   ['type' => 'table', 'head'  => ['Col 1', 'Col 2'], 'rows' => [['a', 'b', 'ok|mid|no'], ...]]
 *   ['type' => 'note',  'text'  => '...']
 * In any text, {email} is turned into a link to the contact email.
 */

return [
    'meta_title' => 'Privacy Policy and Terms | Santamartabeachfront',
    'meta_desc'  => 'Personal data processing policy, booking terms and conditions, cancellations, and stay rules for the Santamartabeachfront beachfront apartments in Santa Marta.',

    'nav_home'     => 'Home',
    'lang_label'   => 'Language',
    'menu_open'    => 'Open menu',
    'skip'         => 'Skip to content',

    'kicker'       => 'Legal information',
    'title'        => 'Privacy Policy and Terms',
    'lead'         => 'Here we explain clearly how we protect your personal data and the conditions for booking and enjoying our beachfront apartments in Santa Marta.',
    'updated'      => 'Last updated: December 4, 2026',
    'reading'      => '8-minute read',

    'toc_title'    => 'Contents',
    'help_title'   => 'Have questions?',
    'help_desc'    => 'Write to us and we will reply as soon as possible.',
    'print'        => 'Print / save as PDF',
    'back_top'     => 'Back to top',
    'rights'       => 'All rights reserved.',

    'parts' => [
        [
            'id'    => 'privacidad',
            'title' => 'Privacy policy',
            'sections' => [
                [
                    'id' => 'intro', 'icon' => 'info',
                    'title' => 'Introduction and acceptance',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Welcome to Santamartabeachfront. This document brings together our Personal Data Processing Policy and the Terms and Conditions governing the use of this website and bookings of our beachfront vacation apartments in Santa Marta, Colombia.'],
                        ['type' => 'p', 'text' => 'By browsing the site, submitting a booking request, or staying at one of our properties, you confirm that you have read and accepted these conditions. If you do not agree with any of them, please do not use our services.'],
                        ['type' => 'note', 'text' => 'This agreement applies to all bookings made through our website, by WhatsApp, by email, or through third-party platforms. When you book through an external platform, that platform\'s own conditions will also apply.'],
                    ],
                ],
                [
                    'id' => 'responsable', 'icon' => 'badge',
                    'title' => 'Data controller',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Santamartabeachfront is the controller of the personal data it receives through its channels, in accordance with Statutory Law 1581 of 2012, Decree 1377 of 2013 (compiled in Decree 1074 of 2015), and other Colombian data protection regulations.'],
                        ['type' => 'cards', 'items' => [
                            ['Address', 'Santa Marta, Magdalena, Colombia.'],
                            ['Contact email', '{email}'],
                            ['Support channel', 'Email and WhatsApp, Monday through Sunday.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'datos', 'icon' => 'database',
                    'title' => 'Data we collect',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We only ask for the information needed to manage your booking and your stay safely:'],
                        ['type' => 'ul', 'items' => [
                            'Identification data: full name, type and number of ID document or passport, nationality, and date of birth.',
                            'Contact data: email address, phone or WhatsApp number, and city or country of residence.',
                            'Booking data: arrival and departure dates, number of guests, chosen apartment, and special requests.',
                            'Payment data: transfer or payment receipts. We do not store full card numbers; these are processed by the corresponding financial institution or payment gateway.',
                            'Browsing data: IP address, device and browser type, preferred language, and pages visited, collected through cookies.',
                            'Opinions and reviews that you choose to publish voluntarily on the site.',
                        ]],
                        ['type' => 'note', 'text' => 'We do not request sensitive data (health, ethnic origin, beliefs, biometric data, etc.). Data of minors is processed only when their parents or legal representatives provide it to register their stay, and always respecting the best interests of the child.'],
                    ],
                ],
                [
                    'id' => 'finalidades', 'icon' => 'target',
                    'title' => 'Purposes of processing',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We use your data exclusively to:'],
                        ['type' => 'ul', 'items' => [
                            'Manage, confirm, modify, or cancel bookings and process the associated payments.',
                            'Communicate with you about your arrival, access instructions, updates during your stay, and handling of your requests.',
                            'Register guests with the building administrator and comply with legal obligations, such as reporting foreign guests to Migración Colombia (SIRE) (Colombian immigration authority) and the hotel registry.',
                            'Handle petitions, complaints, claims, and suggestions (PQRS).',
                            'Send you commercial information or promotions, only if you authorize it; you may withdraw this authorization at any time.',
                            'Improve the website, measure its performance, and prevent fraud or misuse.',
                        ]],
                    ],
                ],
                [
                    'id' => 'derechos', 'icon' => 'shield',
                    'title' => 'Your rights (Habeas Data)',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'As the data subject, you have the right to:'],
                        ['type' => 'cards', 'items' => [
                            ['Know and access', 'Find out what data of yours we hold and what we use it for, free of charge.'],
                            ['Update and correct', 'Correct inaccurate, incomplete, or outdated data.'],
                            ['Delete and revoke', 'Request that we delete your data or withdraw your authorization, when there is no legal or contractual duty to keep it.'],
                            ['File complaints', 'Go to the Superintendencia de Industria y Comercio (SIC) once you have exhausted the process with us.'],
                        ]],
                        ['type' => 'p', 'text' => 'To exercise them, write to {email} stating your name, ID document, the specific request, and a way to reply. Inquiries are answered within 10 business days at most and claims within 15 business days at most, extendable under the terms of the law.'],
                    ],
                ],
                [
                    'id' => 'seguridad', 'icon' => 'lock',
                    'title' => 'Security, retention, and transfer',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We apply reasonable technical and administrative measures to protect your information against loss, unauthorized access, or alteration: encrypted connection (HTTPS), protected passwords, and access restricted to staff who need it.'],
                        ['type' => 'p', 'text' => 'We keep data for as long as our relationship with you lasts and for the period required by accounting, tax, and tourism regulations. After that, we delete or anonymize it.'],
                        ['type' => 'p', 'text' => 'We do not sell or rent your data. We only share it with third parties when necessary to provide the service (building administration, payment institutions, email providers, web hosting, and messaging such as WhatsApp) or when required by a competent authority. Some of these providers may store information outside Colombia, always with adequate levels of protection.'],
                    ],
                ],
                [
                    'id' => 'cookies', 'icon' => 'cookie',
                    'title' => 'Cookies',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We use cookies and the browser\'s local storage to remember your language, keep you signed in, and understand how the site is used.'],
                        ['type' => 'ul', 'items' => [
                            'Necessary: allow you to sign in, book, and save your preferences. Without them the site does not work properly.',
                            'Analytics: help us measure visits and improve performance, in aggregate form.',
                            'Third-party: maps, videos, or social media buttons may install their own cookies.',
                        ]],
                        ['type' => 'p', 'text' => 'You can block or delete cookies from your browser settings; keep in mind that some features may stop being available.'],
                    ],
                ],
            ],
        ],
        [
            'id'    => 'terminos',
            'title' => 'Terms and conditions',
            'sections' => [
                [
                    'id' => 'reservas', 'icon' => 'calendar',
                    'title' => 'Bookings and payments',
                    'blocks' => [
                        ['type' => 'ul', 'items' => [
                            'A booking is confirmed only when you receive our written confirmation (email or WhatsApp) and the agreed deposit has been received.',
                            'Rates are expressed in Colombian pesos (COP), unless another currency is indicated, and may vary depending on season, number of guests, and length of stay.',
                            'The remaining balance must be paid before or at check-in, as indicated in the confirmation.',
                            'Published rates may change without prior notice, but the price of a confirmed booking is honored.',
                            'To book you must be over 18 years old and provide truthful information. We may cancel bookings with false or incomplete information.',
                        ]],
                    ],
                ],
                [
                    'id' => 'cancelaciones', 'icon' => 'refund',
                    'title' => 'Cancellations and refunds',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'The refund depends on how far in advance you notify us, counted from the arrival date:'],
                        ['type' => 'table', 'head' => ['Notice given', 'Refund'], 'rows' => [
                            ['30 days or more', '100% refundable', 'ok'],
                            ['15 to 29 days', '50% refundable', 'mid'],
                            ['Less than 15 days or no-show', 'Non-refundable', 'no'],
                        ]],
                        ['type' => 'ul', 'items' => [
                            'Cancellation must be requested in writing at {email} or by WhatsApp.',
                            'Refunds are made through the same payment method within up to 15 business days; bank or transfer fees are borne by the guest.',
                            'Date changes are subject to availability and may result in rate differences.',
                            'An early departure does not entitle you to a refund for unused nights.',
                            'Bookings made on third-party platforms are governed by that platform\'s cancellation policy.',
                        ]],
                    ],
                ],
                [
                    'id' => 'estancia', 'icon' => 'key',
                    'title' => 'Check-in, check-out, and stay rules',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Arrival and departure times are indicated in your booking confirmation. Early arrivals or late departures depend on availability and may carry an additional charge.'],
                        ['type' => 'ul', 'items' => [
                            'All guests, including minors, must present an ID document or passport upon arrival.',
                            'The building\'s condominium regulations must be respected: pool hours, use of common areas, and parking.',
                            'Smoking is not allowed inside the apartment or on the balconies.',
                            'Quiet hours must be respected and noise that disturbs neighbors must be avoided. Parties and events are not allowed.',
                            'Visitors and pets are only allowed if previously authorized in writing.',
                            'Upon departure, keys or access cards must be returned and the apartment left in reasonably tidy condition.',
                        ]],
                    ],
                ],
                [
                    'id' => 'responsabilidades', 'icon' => 'user',
                    'title' => 'Guest responsibilities',
                    'blocks' => [
                        ['type' => 'cards', 'items' => [
                            ['Care of the property', 'Keep the furniture, appliances, and facilities in good condition during your stay.'],
                            ['Maximum capacity', 'Do not exceed the number of people registered in the booking or the capacity of the apartment.'],
                            ['Damages and missing items', 'Be responsible for damages, losses, or missing items caused by guests or their visitors.'],
                            ['Personal belongings', 'Look after your belongings and valuables; we are not responsible for losses not attributable to us.'],
                            ['Safety', 'Supervise minors, especially at the pool, on balconies, and at the beach, and follow the building\'s instructions.'],
                            ['Lawful use', 'Use the apartment only as vacation lodging and in accordance with Colombian law.'],
                        ]],
                        ['type' => 'p', 'text' => 'We may request a refundable security deposit, which is returned after verifying the condition of the apartment. A serious breach of these rules may result in termination of the stay without a refund.'],
                    ],
                ],
                [
                    'id' => 'menores', 'icon' => 'child',
                    'title' => 'Protection of children and adolescents',
                    'blocks' => [
                        ['type' => 'note', 'text' => 'Santamartabeachfront rejects all forms of sexual exploitation and abuse of children and adolescents. In compliance with Law 679 of 2001 and Law 1336 of 2009, we warn that the sexual exploitation and abuse of minors in Colombia are punishable under criminal and administrative law.'],
                        ['type' => 'p', 'text' => 'Minors must stay accompanied by their parents or an authorized adult, with documents proving the family relationship or the authorization. We will report any suspicious situation to the authorities. ICBF national reporting line: 141.'],
                    ],
                ],
                [
                    'id' => 'limitacion', 'icon' => 'alert',
                    'title' => 'Limitation of liability and force majeure',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We do everything possible to make your stay perfect, but we are not responsible for interruptions of public utilities (water, electricity, internet), works or decisions by the building administration, or for force majeure or unforeseeable events such as weather phenomena, public health emergencies, road closures, or decisions of authorities.'],
                        ['type' => 'p', 'text' => 'If, for reasons beyond our control, we are unable to deliver the booked apartment, we will offer you an alternative of similar quality or a full refund of what you paid.'],
                        ['type' => 'p', 'text' => 'The photographs and descriptions on the site are illustrative; we strive to make them faithful to reality, but there may be minor differences in decor or equipment.'],
                    ],
                ],
                [
                    'id' => 'propiedad', 'icon' => 'gavel',
                    'title' => 'Intellectual property',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'All content on this website, including texts, logos, photographs, videos, and design, is the property of Santamartabeachfront or is used with permission from its owners. Reproduction, distribution, or modification, in whole or in part, is prohibited without express written authorization.'],
                    ],
                ],
                [
                    'id' => 'cambios', 'icon' => 'scale',
                    'title' => 'Changes, governing law, and contact',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'We may update these conditions at any time; the current version is the one published on this page with its update date. Bookings already confirmed are governed by the conditions in force at the time they were confirmed.'],
                        ['type' => 'p', 'text' => 'These terms are governed by the laws of the Republic of Colombia, including the Consumer Protection Statute (Law 1480 of 2011). Any dispute will first be attempted to be resolved directly and amicably; if that is not achieved, it will fall under the jurisdiction of the judges of Santa Marta.'],
                        ['type' => 'p', 'text' => 'For any question, request, complaint, or claim, write to us at {email}.'],
                    ],
                ],
            ],
        ],
    ],
];
