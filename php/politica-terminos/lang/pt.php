<?php
declare(strict_types=1);

/*
 * Política de privacidade e termos – PORTUGUÊS (Brasil).
 * Mesma estrutura do idioma base (es).
 *
 * Blocos disponíveis em 'blocks':
 *   ['type' => 'p',     'text'  => '...']
 *   ['type' => 'ul',    'items' => ['...', '...']]
 *   ['type' => 'cards', 'items' => [['Título', 'Descrição'], ...]]
 *   ['type' => 'table', 'head'  => ['Col 1', 'Col 2'], 'rows' => [['a', 'b', 'ok|mid|no'], ...]]
 *   ['type' => 'note',  'text'  => '...']
 * Em qualquer texto, {email} se converte no link para o e-mail de contato.
 */

return [
    'meta_title' => 'Política de Privacidade e Termos | Santamartabeachfront',
    'meta_desc'  => 'Política de tratamento de dados pessoais, termos e condições de reserva, cancelamentos e regras de estadia dos apartamentos de frente para o mar da Santamartabeachfront em Santa Marta.',

    'nav_home'     => 'Início',
    'lang_label'   => 'Idioma',
    'menu_open'    => 'Abrir menu',
    'skip'         => 'Pular para o conteúdo',

    'kicker'       => 'Informações legais',
    'title'        => 'Política de Privacidade e Termos',
    'lead'         => 'Aqui explicamos com clareza como cuidamos dos seus dados pessoais e quais são as condições para reservar e aproveitar nossos apartamentos de frente para o mar em Santa Marta.',
    'updated'      => 'Última atualização: 4 de dezembro de 2026',
    'reading'      => 'Leitura de 8 minutos',

    'toc_title'    => 'Conteúdo',
    'help_title'   => 'Tem dúvidas?',
    'help_desc'    => 'Escreva para nós e responderemos o mais rápido possível.',
    'print'        => 'Imprimir / salvar PDF',
    'back_top'     => 'Voltar ao topo',
    'rights'       => 'Todos os direitos reservados.',

    'parts' => [
        [
            'id'    => 'privacidad',
            'title' => 'Política de privacidade',
            'sections' => [
                [
                    'id' => 'intro', 'icon' => 'info',
                    'title' => 'Introdução e aceitação',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Bem-vindo à Santamartabeachfront. Este documento reúne nossa Política de Tratamento de Dados Pessoais e os Termos e Condições que regem o uso deste site e as reservas de nossos apartamentos de temporada de frente para o mar em Santa Marta, Colômbia.'],
                        ['type' => 'p', 'text' => 'Ao navegar pelo site, enviar uma solicitação de reserva ou hospedar-se em uma de nossas propriedades, você declara ter lido e aceitado estas condições. Se não concordar com alguma delas, pedimos que não utilize nossos serviços.'],
                        ['type' => 'note', 'text' => 'Este acordo se aplica a todas as reservas feitas em nosso site, por WhatsApp, por e-mail ou por meio de plataformas de terceiros. Ao reservar por uma plataforma externa, também se aplicarão as condições dela.'],
                    ],
                ],
                [
                    'id' => 'responsable', 'icon' => 'badge',
                    'title' => 'Responsável pelo tratamento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'A Santamartabeachfront é responsável pelo tratamento dos dados pessoais que recebe por meio de seus canais, em conformidade com a Lei Estatutária 1581 de 2012, o Decreto 1377 de 2013 (compilado no Decreto 1074 de 2015) e demais normas colombianas de proteção de dados.'],
                        ['type' => 'cards', 'items' => [
                            ['Domicílio', 'Santa Marta, Magdalena, Colômbia.'],
                            ['E-mail de contato', '{email}'],
                            ['Canal de atendimento', 'E-mail e WhatsApp, de segunda a domingo.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'datos', 'icon' => 'database',
                    'title' => 'Dados que coletamos',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Solicitamos apenas as informações necessárias para gerenciar sua reserva e sua estadia com segurança:'],
                        ['type' => 'ul', 'items' => [
                            'Dados de identificação: nome completo, tipo e número de documento ou passaporte, nacionalidade e data de nascimento.',
                            'Dados de contato: e-mail, número de telefone ou WhatsApp e cidade ou país de residência.',
                            'Dados da reserva: datas de chegada e saída, número de hóspedes, apartamento escolhido e solicitações especiais.',
                            'Dados de pagamento: comprovantes de transferência ou pagamento. Não armazenamos números completos de cartões; eles são processados pela instituição financeira ou gateway de pagamento correspondente.',
                            'Dados de navegação: endereço IP, tipo de dispositivo e navegador, idioma preferido e páginas visitadas, obtidos por meio de cookies.',
                            'Opiniões e avaliações que você decidir publicar voluntariamente no site.',
                        ]],
                        ['type' => 'note', 'text' => 'Não solicitamos dados sensíveis (saúde, origem étnica, crenças, dados biométricos etc.). Os dados de menores de idade só são tratados quando seus pais ou representantes legais os fornecem para registrar a hospedagem, sempre respeitando o interesse superior do menor.'],
                    ],
                ],
                [
                    'id' => 'finalidades', 'icon' => 'target',
                    'title' => 'Finalidades do tratamento',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Usamos seus dados exclusivamente para:'],
                        ['type' => 'ul', 'items' => [
                            'Gerenciar, confirmar, modificar ou cancelar reservas e processar os pagamentos associados.',
                            'Comunicar-nos com você sobre sua chegada, instruções de acesso, novidades da sua estadia e atendimento de solicitações.',
                            'Registrar os hóspedes junto à administração do edifício e cumprir obrigações legais, como o reporte de estrangeiros à Migración Colombia (SIRE) e o registro hoteleiro.',
                            'Atender petições, reclamações e sugestões (PQRS).',
                            'Enviar informações comerciais ou promoções, somente se você autorizar; você pode retirar essa autorização a qualquer momento.',
                            'Melhorar o site, medir seu desempenho e prevenir fraudes ou usos indevidos.',
                        ]],
                    ],
                ],
                [
                    'id' => 'derechos', 'icon' => 'shield',
                    'title' => 'Seus direitos (Habeas Data)',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Como titular dos dados, você tem direito a:'],
                        ['type' => 'cards', 'items' => [
                            ['Conhecer e acessar', 'Saber quais dados seus temos e para que os usamos, gratuitamente.'],
                            ['Atualizar e retificar', 'Corrigir dados inexatos, incompletos ou desatualizados.'],
                            ['Suprimir e revogar', 'Pedir que eliminemos seus dados ou retirar sua autorização, quando não houver dever legal ou contratual de conservá-los.'],
                            ['Apresentar reclamações', 'Recorrer à Superintendencia de Industria y Comercio depois de esgotado o trâmite conosco.'],
                        ]],
                        ['type' => 'p', 'text' => 'Para exercê-los, escreva para {email} informando seu nome, documento, a solicitação concreta e um meio de resposta. As consultas são atendidas em no máximo 10 dias úteis e as reclamações em no máximo 15 dias úteis, prorrogáveis nos termos da lei.'],
                    ],
                ],
                [
                    'id' => 'seguridad', 'icon' => 'lock',
                    'title' => 'Segurança, conservação e transferência',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Aplicamos medidas técnicas e administrativas razoáveis para proteger suas informações contra perda, acesso não autorizado ou alteração: conexão criptografada (HTTPS), senhas protegidas e acesso restrito à equipe que precisa dele.'],
                        ['type' => 'p', 'text' => 'Conservamos os dados enquanto durar a relação com você e pelo tempo exigido pelas normas contábeis, tributárias e turísticas. Depois, os eliminamos ou anonimizamos.'],
                        ['type' => 'p', 'text' => 'Não vendemos nem alugamos seus dados. Só os compartilhamos com terceiros quando necessário para prestar o serviço (administração do edifício, instituições de pagamento, provedores de e-mail, hospedagem web e mensagens como WhatsApp) ou quando exigido por uma autoridade competente. Alguns desses provedores podem armazenar informações fora da Colômbia, sempre com níveis adequados de proteção.'],
                    ],
                ],
                [
                    'id' => 'cookies', 'icon' => 'cookie',
                    'title' => 'Cookies',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Usamos cookies e armazenamento local do navegador para lembrar seu idioma, manter sua sessão iniciada e entender como o site é usado.'],
                        ['type' => 'ul', 'items' => [
                            'Necessários: permitem fazer login, reservar e salvar suas preferências. Sem eles, o site não funciona corretamente.',
                            'De análise: ajudam-nos a medir visitas e melhorar o desempenho, de forma agregada.',
                            'De terceiros: mapas, vídeos ou botões de redes sociais podem instalar seus próprios cookies.',
                        ]],
                        ['type' => 'p', 'text' => 'Você pode bloquear ou apagar os cookies nas configurações do seu navegador; lembre-se de que algumas funções podem deixar de estar disponíveis.'],
                    ],
                ],
            ],
        ],
        [
            'id'    => 'terminos',
            'title' => 'Termos e condições',
            'sections' => [
                [
                    'id' => 'reservas', 'icon' => 'calendar',
                    'title' => 'Reservas e pagamentos',
                    'blocks' => [
                        ['type' => 'ul', 'items' => [
                            'A reserva só é confirmada quando você recebe nossa confirmação por escrito (e-mail ou WhatsApp) e o sinal combinado tiver sido recebido.',
                            'As tarifas são expressas em pesos colombianos (COP), salvo indicação de outra moeda, e podem variar conforme a temporada, o número de hóspedes e a duração da estadia.',
                            'O saldo pendente deve ser pago antes ou no momento do check-in, conforme indicado na confirmação.',
                            'As tarifas publicadas podem mudar sem aviso prévio, mas o preço de uma reserva confirmada é respeitado.',
                            'Para reservar, você deve ter mais de 18 anos e fornecer informações verdadeiras. Podemos cancelar reservas com dados falsos ou incompletos.',
                        ]],
                    ],
                ],
                [
                    'id' => 'cancelaciones', 'icon' => 'refund',
                    'title' => 'Cancelamentos e reembolsos',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'O reembolso depende da antecedência com que você nos avisar, contada a partir da data de chegada:'],
                        ['type' => 'table', 'head' => ['Antecedência', 'Reembolso'], 'rows' => [
                            ['30 dias ou mais', '100 % reembolsável', 'ok'],
                            ['De 15 a 29 dias', '50 % reembolsável', 'mid'],
                            ['Menos de 15 dias ou não comparecimento', 'Não reembolsável', 'no'],
                        ]],
                        ['type' => 'ul', 'items' => [
                            'O cancelamento deve ser solicitado por escrito para {email} ou por WhatsApp.',
                            'Os reembolsos são feitos pelo mesmo meio de pagamento em até 15 dias úteis; os custos bancários ou de transferência ficam por conta do hóspede.',
                            'As alterações de data estão sujeitas à disponibilidade e podem gerar diferenças de tarifa.',
                            'A saída antecipada não dá direito a reembolso das noites não utilizadas.',
                            'As reservas feitas em plataformas de terceiros são regidas pela política de cancelamento dessa plataforma.',
                        ]],
                    ],
                ],
                [
                    'id' => 'estancia', 'icon' => 'key',
                    'title' => 'Check-in, check-out e regras da estadia',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Os horários de chegada e saída são indicados na confirmação da sua reserva. Chegadas antecipadas ou saídas tardias dependem da disponibilidade e podem ter custo adicional.'],
                        ['type' => 'ul', 'items' => [
                            'Todos os hóspedes, inclusive os menores, devem apresentar documento de identidade ou passaporte na chegada.',
                            'Deve-se respeitar o regulamento do condomínio do edifício: horários da piscina, uso das áreas comuns e estacionamentos.',
                            'Não é permitido fumar dentro do apartamento nem nas varandas.',
                            'Devem-se respeitar os horários de descanso e evitar ruídos que incomodem os vizinhos. Não são permitidas festas nem eventos.',
                            'Visitas e animais de estimação só são permitidos se previamente autorizados por escrito.',
                            'Na saída, devem-se entregar as chaves ou cartões de acesso e deixar o apartamento em condições razoáveis de organização.',
                        ]],
                    ],
                ],
                [
                    'id' => 'responsabilidades', 'icon' => 'user',
                    'title' => 'Responsabilidades do hóspede',
                    'blocks' => [
                        ['type' => 'cards', 'items' => [
                            ['Cuidado com o imóvel', 'Manter o mobiliário, os eletrodomésticos e as instalações em bom estado durante a estadia.'],
                            ['Capacidade máxima', 'Não exceder o número de pessoas registradas na reserva nem a capacidade do apartamento.'],
                            ['Danos e itens faltantes', 'Responder pelos danos, perdas ou itens faltantes causados pelos hóspedes ou seus visitantes.'],
                            ['Objetos pessoais', 'Cuidar de seus pertences e objetos de valor; não nos responsabilizamos por perdas que não nos sejam atribuíveis.'],
                            ['Segurança', 'Supervisionar os menores, especialmente na piscina, nas varandas e na praia, e seguir as orientações do edifício.'],
                            ['Uso legal', 'Usar o apartamento somente como hospedagem turística e em conformidade com a lei colombiana.'],
                        ]],
                        ['type' => 'p', 'text' => 'Podemos solicitar um depósito caução reembolsável, devolvido após a verificação do estado do apartamento. O descumprimento grave destas regras pode levar ao encerramento da estadia sem reembolso.'],
                    ],
                ],
                [
                    'id' => 'menores', 'icon' => 'child',
                    'title' => 'Proteção de crianças e adolescentes',
                    'blocks' => [
                        ['type' => 'note', 'text' => 'A Santamartabeachfront repudia toda forma de exploração e abuso sexual de crianças e adolescentes. Em cumprimento da Lei 679 de 2001 e da Lei 1336 de 2009, advertimos que a exploração e o abuso sexual de menores de idade na Colômbia são sancionados penal e administrativamente.'],
                        ['type' => 'p', 'text' => 'Os menores de idade devem se hospedar acompanhados de seus pais ou de um adulto autorizado, com os documentos que comprovem o parentesco ou a autorização. Denunciaremos às autoridades qualquer situação suspeita. Linha nacional de denúncia do ICBF: 141.'],
                    ],
                ],
                [
                    'id' => 'limitacion', 'icon' => 'alert',
                    'title' => 'Limitação de responsabilidade e força maior',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Fazemos todo o possível para que sua estadia seja perfeita, mas não nos responsabilizamos por interrupções de serviços públicos (água, energia, internet), obras ou decisões da administração do edifício, nem por eventos de força maior ou caso fortuito, como fenômenos climáticos, emergências sanitárias, bloqueios de vias ou decisões de autoridades.'],
                        ['type' => 'p', 'text' => 'Se, por causas alheias à nossa vontade, não pudermos entregar o apartamento reservado, ofereceremos uma alternativa de qualidade similar ou o reembolso total do valor pago.'],
                        ['type' => 'p', 'text' => 'As fotografias e descrições do site são ilustrativas; procuramos que sejam fiéis à realidade, mas podem existir pequenas diferenças de decoração ou equipamentos.'],
                    ],
                ],
                [
                    'id' => 'propiedad', 'icon' => 'gavel',
                    'title' => 'Propriedade intelectual',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Todo o conteúdo deste site, incluindo textos, logotipos, fotografias, vídeos e design, é propriedade da Santamartabeachfront ou é usado com autorização de seus titulares. É proibida sua reprodução, distribuição ou modificação, total ou parcial, sem autorização expressa e por escrito.'],
                    ],
                ],
                [
                    'id' => 'cambios', 'icon' => 'scale',
                    'title' => 'Alterações, lei aplicável e contato',
                    'blocks' => [
                        ['type' => 'p', 'text' => 'Podemos atualizar estas condições a qualquer momento; a versão vigente é a publicada nesta página com sua data de atualização. As reservas já confirmadas são regidas pelas condições vigentes no momento da confirmação.'],
                        ['type' => 'p', 'text' => 'Estes termos são regidos pelas leis da República da Colômbia, incluindo o Estatuto do Consumidor (Lei 1480 de 2011). Qualquer controvérsia será primeiro tratada de forma direta e amigável; não sendo possível, será de competência dos juízes de Santa Marta.'],
                        ['type' => 'p', 'text' => 'Para qualquer pergunta, petição, reclamação ou solicitação, escreva para {email}.'],
                    ],
                ],
            ],
        ],
    ],
];
