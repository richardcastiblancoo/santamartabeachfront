<?php
declare(strict_types=1);

/*
 * Política de privacidad y términos – ESPAÑOL (idioma base).
 * Los demás idiomas (en, fr, it, pt) tienen exactamente la misma estructura.
 *
 * Bloques disponibles en 'blocks':
 *   ['type' => 'p',     'text'  => '...']
 *   ['type' => 'ul',    'items' => ['...', '...']]
 *   ['type' => 'cards', 'items' => [['Título', 'Descripción'], ...]]
 *   ['type' => 'table', 'head'  => ['Col 1', 'Col 2'], 'rows' => [['a', 'b', 'ok|mid|no'], ...]]
 *   ['type' => 'note',  'text'  => '...']
 * En cualquier texto, {email} se convierte en el enlace al correo de contacto.
 */

return [
    'meta_title' => 'Política de Privacidad y Términos | Santamartabeachfront',
    'meta_desc'  => 'Política de tratamiento de datos personales, términos y condiciones de reserva, cancelaciones y normas de estancia de los apartamentos frente al mar de Santamartabeachfront en Santa Marta.',

    'nav_home'     => 'Inicio',
    'lang_label'   => 'Idioma',
    'menu_open'    => 'Abrir menú',
    'skip'         => 'Saltar al contenido',

    'kicker'       => 'Información legal',
    'title'        => 'Política de Privacidad y Términos',
    'lead'         => 'Aquí explicamos con claridad cómo cuidamos tus datos personales y cuáles son las condiciones para reservar y disfrutar de nuestros apartamentos frente al mar en Santa Marta.',
    'updated'      => 'Última actualización: 4 de diciembre de 2026',
    'reading'      => 'Lectura de 8 minutos',

    'toc_title'    => 'Contenido',
    'help_title'   => '¿Tienes dudas?',
    'help_desc'    => 'Escríbenos y te respondemos lo antes posible.',
    'print'        => 'Imprimir / guardar PDF',
    'back_top'     => 'Volver arriba',
    'rights'       => 'Todos los derechos reservados.',

    'parts' => [
        [
            'id'    => 'privacidad',
            'title' => 'Política de privacidad',
            'sections' => [
                [
                    'id' => 'intro', 'icon' => 'info',
                    'title' => 'Introducción y aceptación',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Bienvenido a Santamartabeachfront. Este documento reúne nuestra Política de Tratamiento de Datos Personales y los Términos y Condiciones que rigen el uso de este sitio web y las reservas de nuestros apartamentos turísticos frente al mar en Santa Marta, Colombia.'],
                        ['type' => 'p', 'text' => 'Al navegar por el sitio, enviar una solicitud de reserva o alojarte en una de nuestras propiedades, declaras haber leído y aceptado estas condiciones. Si no estás de acuerdo con alguna de ellas, te pedimos no utilizar nuestros servicios.'],
                        ['type' => 'note', 'text' => 'Este acuerdo aplica a todas las reservas hechas en nuestro sitio web, por WhatsApp, por correo electrónico o a través de plataformas de terceros. Cuando reserves por una plataforma externa, también aplicarán sus propias condiciones.'],
                    ],
                ],
                [
                    'id' => 'responsable', 'icon' => 'badge',
                    'title' => 'Responsable del tratamiento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Santamartabeachfront es responsable del tratamiento de los datos personales que recibe a través de sus canales, conforme a la Ley Estatutaria 1581 de 2012, el Decreto 1377 de 2013 (compilado en el Decreto 1074 de 2015) y demás normas colombianas de protección de datos.'],
                        ['type' => 'cards', 'items' => [
                            ['Domicilio', 'Santa Marta, Magdalena, Colombia.'],
                            ['Correo de contacto', '{email}'],
                            ['Canal de atención', 'Correo electrónico y WhatsApp, de lunes a domingo.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'datos', 'icon' => 'database',
                    'title' => 'Datos que recopilamos',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Solo pedimos la información necesaria para gestionar tu reserva y tu estancia de forma segura:'],
                        ['type' => 'ul', 'items' => [
                            'Datos de identificación: nombre completo, tipo y número de documento o pasaporte, nacionalidad y fecha de nacimiento.',
                            'Datos de contacto: correo electrónico, número de teléfono o WhatsApp y ciudad o país de residencia.',
                            'Datos de la reserva: fechas de llegada y salida, número de huéspedes, apartamento elegido y solicitudes especiales.',
                            'Datos de pago: comprobantes de transferencia o pago. No almacenamos números completos de tarjetas; estos son procesados por la entidad financiera o pasarela correspondiente.',
                            'Datos de navegación: dirección IP, tipo de dispositivo y navegador, idioma preferido y páginas visitadas, obtenidos mediante cookies.',
                            'Opiniones y reseñas que decidas publicar voluntariamente en el sitio.',
                        ]],
                        ['type' => 'note', 'text' => 'No solicitamos datos sensibles (salud, origen étnico, creencias, datos biométricos, etc.). Los datos de menores de edad solo se tratan cuando sus padres o representantes legales los suministran para registrar su alojamiento, y siempre respetando el interés superior del menor.'],
                    ],
                ],
                [
                    'id' => 'finalidades', 'icon' => 'target',
                    'title' => 'Finalidades del tratamiento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Usamos tus datos exclusivamente para:'],
                        ['type' => 'ul', 'items' => [
                            'Gestionar, confirmar, modificar o cancelar reservas y procesar los pagos asociados.',
                            'Comunicarnos contigo sobre tu llegada, instrucciones de acceso, novedades de tu estancia y atención de solicitudes.',
                            'Registrar a los huéspedes ante el administrador del edificio y cumplir obligaciones legales, como el reporte de extranjeros ante Migración Colombia (SIRE) y el registro hotelero.',
                            'Atender peticiones, quejas, reclamos y sugerencias (PQRS).',
                            'Enviarte información comercial o promociones, solo si lo autorizas; puedes retirar esta autorización en cualquier momento.',
                            'Mejorar el sitio web, medir su rendimiento y prevenir fraudes o usos indebidos.',
                        ]],
                    ],
                ],
                [
                    'id' => 'derechos', 'icon' => 'shield',
                    'title' => 'Tus derechos (Habeas Data)',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Como titular de los datos tienes derecho a:'],
                        ['type' => 'cards', 'items' => [
                            ['Conocer y acceder', 'Saber qué datos tuyos tenemos y para qué los usamos, de forma gratuita.'],
                            ['Actualizar y rectificar', 'Corregir datos inexactos, incompletos o desactualizados.'],
                            ['Suprimir y revocar', 'Pedir que eliminemos tus datos o retirar tu autorización, cuando no exista un deber legal o contractual de conservarlos.'],
                            ['Presentar quejas', 'Acudir ante la Superintendencia de Industria y Comercio una vez agotado el trámite con nosotros.'],
                        ]],
                        ['type' => 'p', 'text' => 'Para ejercerlos, escribe a {email} indicando tu nombre, documento, la solicitud concreta y un medio de respuesta. Las consultas se atienden en máximo 10 días hábiles y los reclamos en máximo 15 días hábiles, prorrogables en los términos de la ley.'],
                    ],
                ],
                [
                    'id' => 'seguridad', 'icon' => 'lock',
                    'title' => 'Seguridad, conservación y transferencia',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Aplicamos medidas técnicas y administrativas razonables para proteger tu información contra pérdida, acceso no autorizado o alteración: conexión cifrada (HTTPS), contraseñas protegidas y acceso restringido al personal que lo necesita.'],
                        ['type' => 'p', 'text' => 'Conservamos los datos mientras dure la relación contigo y durante el tiempo que exijan las normas contables, tributarias y turísticas. Luego los eliminamos o anonimizamos.'],
                        ['type' => 'p', 'text' => 'No vendemos ni alquilamos tus datos. Solo los compartimos con terceros cuando es necesario para prestar el servicio (administración del edificio, entidades de pago, proveedores de correo, alojamiento web y mensajería como WhatsApp) o cuando lo exige una autoridad competente. Algunos de estos proveedores pueden almacenar información fuera de Colombia, siempre con niveles adecuados de protección.'],
                    ],
                ],
                [
                    'id' => 'cookies', 'icon' => 'cookie',
                    'title' => 'Cookies',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Usamos cookies y almacenamiento local del navegador para recordar tu idioma, mantener tu sesión iniciada y entender cómo se usa el sitio.'],
                        ['type' => 'ul', 'items' => [
                            'Necesarias: permiten iniciar sesión, reservar y guardar tus preferencias. Sin ellas el sitio no funciona correctamente.',
                            'De análisis: nos ayudan a medir visitas y mejorar el rendimiento, de forma agregada.',
                            'De terceros: mapas, videos o botones de redes sociales pueden instalar sus propias cookies.',
                        ]],
                        ['type' => 'p', 'text' => 'Puedes bloquear o borrar las cookies desde la configuración de tu navegador; ten en cuenta que algunas funciones podrían dejar de estar disponibles.'],
                    ],
                ],
            ],
        ],
        [
            'id'    => 'terminos',
            'title' => 'Términos y condiciones',
            'sections' => [
                [
                    'id' => 'reservas', 'icon' => 'calendar',
                    'title' => 'Reservas y pagos',
                    'blocks' => [
                        ['type' => 'ul', 'items' => [
                            'La reserva solo queda confirmada cuando recibes nuestra confirmación por escrito (correo o WhatsApp) y se ha recibido el anticipo acordado.',
                            'Las tarifas se expresan en pesos colombianos (COP), salvo que se indique otra moneda, y pueden variar según temporada, número de huéspedes y duración de la estancia.',
                            'El saldo pendiente debe pagarse antes o al momento del check-in, según lo indicado en la confirmación.',
                            'Las tarifas publicadas pueden cambiar sin previo aviso, pero el precio de una reserva confirmada se respeta.',
                            'Para reservar debes ser mayor de 18 años y suministrar información veraz. Podemos cancelar reservas con datos falsos o incompletos.',
                        ]],
                    ],
                ],
                [
                    'id' => 'cancelaciones', 'icon' => 'refund',
                    'title' => 'Cancelaciones y reembolsos',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'El reembolso depende de la antelación con la que nos avises, contada desde la fecha de llegada:'],
                        ['type' => 'table', 'head' => ['Antelación', 'Reembolso'], 'rows' => [
                            ['30 días o más', '100 % reembolsable', 'ok'],
                            ['De 15 a 29 días', '50 % reembolsable', 'mid'],
                            ['Menos de 15 días o no presentarse', 'No reembolsable', 'no'],
                        ]],
                        ['type' => 'ul', 'items' => [
                            'La cancelación debe solicitarse por escrito a {email} o por WhatsApp.',
                            'Los reembolsos se realizan por el mismo medio de pago en un plazo de hasta 15 días hábiles; los costos bancarios o de transferencia corren por cuenta del huésped.',
                            'Los cambios de fecha están sujetos a disponibilidad y pueden generar diferencias de tarifa.',
                            'Una salida anticipada no da derecho a reembolso de las noches no utilizadas.',
                            'Las reservas hechas en plataformas de terceros se rigen por la política de cancelación de esa plataforma.',
                        ]],
                    ],
                ],
                [
                    'id' => 'estancia', 'icon' => 'key',
                    'title' => 'Check-in, check-out y normas de la estancia',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Los horarios de llegada y salida se indican en la confirmación de tu reserva. Las llegadas tempranas o salidas tardías dependen de la disponibilidad y pueden tener un costo adicional.'],
                        ['type' => 'ul', 'items' => [
                            'Todos los huéspedes, incluidos los menores, deben presentar documento de identidad o pasaporte al llegar.',
                            'Se debe respetar el reglamento de propiedad horizontal del edificio: horarios de piscina, uso de zonas comunes y parqueaderos.',
                            'No se permite fumar dentro del apartamento ni en los balcones.',
                            'Se deben respetar las horas de descanso y evitar ruidos que molesten a los vecinos. No se permiten fiestas ni eventos.',
                            'Las visitas y las mascotas solo se permiten si fueron autorizadas previamente por escrito.',
                            'Al salir, se deben entregar las llaves o tarjetas de acceso y dejar el apartamento en condiciones razonables de orden.',
                        ]],
                    ],
                ],
                [
                    'id' => 'responsabilidades', 'icon' => 'user',
                    'title' => 'Responsabilidades del huésped',
                    'blocks' => [
                        ['type' => 'cards', 'items' => [
                            ['Cuidado del inmueble', 'Mantener el mobiliario, electrodomésticos e instalaciones en buen estado durante la estancia.'],
                            ['Capacidad máxima', 'No exceder el número de personas registradas en la reserva ni la capacidad del apartamento.'],
                            ['Daños y faltantes', 'Responder por los daños, pérdidas o faltantes causados por los huéspedes o sus visitantes.'],
                            ['Objetos personales', 'Cuidar tus pertenencias y objetos de valor; no respondemos por pérdidas no atribuibles a nosotros.'],
                            ['Seguridad', 'Supervisar a los menores, especialmente en piscina, balcones y playa, y seguir las indicaciones del edificio.'],
                            ['Uso legal', 'Usar el apartamento solo como alojamiento turístico y conforme a la ley colombiana.'],
                        ]],
                        ['type' => 'p', 'text' => 'Podemos solicitar un depósito de garantía reembolsable, que se devuelve tras verificar el estado del apartamento. El incumplimiento grave de estas normas puede dar lugar a la terminación de la estancia sin reembolso.'],
                    ],
                ],
                [
                    'id' => 'menores', 'icon' => 'child',
                    'title' => 'Protección de niños, niñas y adolescentes',
                    'blocks' => [
                        ['type' => 'note', 'text' => 'Santamartabeachfront rechaza toda forma de explotación y abuso sexual de niños, niñas y adolescentes. En cumplimiento de la Ley 679 de 2001 y la Ley 1336 de 2009, advertimos que la explotación y el abuso sexual de menores de edad en Colombia son sancionados penal y administrativamente.'],
                        ['type' => 'p', 'text' => 'Los menores de edad deben alojarse acompañados de sus padres o de un adulto autorizado, con los documentos que acrediten el parentesco o la autorización. Denunciaremos ante las autoridades cualquier situación sospechosa. Línea nacional de denuncia del ICBF: 141.'],
                    ],
                ],
                [
                    'id' => 'limitacion', 'icon' => 'alert',
                    'title' => 'Limitación de responsabilidad y fuerza mayor',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Hacemos todo lo posible para que tu estancia sea perfecta, pero no somos responsables por interrupciones de servicios públicos (agua, energía, internet), obras o decisiones de la administración del edificio, ni por hechos de fuerza mayor o caso fortuito como fenómenos climáticos, emergencias sanitarias, cierres de vías o decisiones de autoridades.'],
                        ['type' => 'p', 'text' => 'Si por causas ajenas a nosotros no pudiéramos entregar el apartamento reservado, te ofreceremos una alternativa de calidad similar o el reembolso total de lo pagado.'],
                        ['type' => 'p', 'text' => 'Las fotografías y descripciones del sitio son ilustrativas; procuramos que sean fieles a la realidad, pero pueden existir pequeñas diferencias de decoración o equipamiento.'],
                    ],
                ],
                [
                    'id' => 'propiedad', 'icon' => 'gavel',
                    'title' => 'Propiedad intelectual',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Todo el contenido de este sitio web, incluidos textos, logotipos, fotografías, videos y diseño, es propiedad de Santamartabeachfront o se usa con autorización de sus titulares. Queda prohibida su reproducción, distribución o modificación total o parcial sin autorización expresa y por escrito.'],
                    ],
                ],
                [
                    'id' => 'cambios', 'icon' => 'scale',
                    'title' => 'Cambios, ley aplicable y contacto',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Podemos actualizar estas condiciones en cualquier momento; la versión vigente es la publicada en esta página con su fecha de actualización. Las reservas ya confirmadas se rigen por las condiciones vigentes al momento de confirmarlas.'],
                        ['type' => 'p', 'text' => 'Estos términos se rigen por las leyes de la República de Colombia, incluido el Estatuto del Consumidor (Ley 1480 de 2011). Cualquier controversia se intentará resolver primero de forma directa y amistosa; de no lograrse, será competencia de los jueces de Santa Marta.'],
                        ['type' => 'p', 'text' => 'Para cualquier pregunta, petición, queja o reclamo, escríbenos a {email}.'],
                    ],
                ],
            ],
        ],
    ],
];
