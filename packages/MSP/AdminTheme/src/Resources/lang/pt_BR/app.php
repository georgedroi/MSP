<?php

return [
    'menu' => [
        'label' => 'Menu de administração',
        'admin' => 'ADMIN',
        'badge' => ':count pedidos precisam de ação',
        'view-store' => 'Ver loja',
        'sign-out' => 'Sair',

        'items' => [
            'today' => 'Hoje',
            'orders' => 'Pedidos',
            'sales' => 'Números de vendas',
            'products' => 'Produtos',
            'customers' => 'Clientes',
            'promotions' => 'Promoções',
            'finance' => 'Finanças',
            'settings' => 'Configurações',
        ],

        'links' => [
            'today' => 'Hoje',
            'all-orders' => 'Todos os pedidos',
            'verify-payments' => 'Verificar pagamentos',
            'to-ship' => 'A enviar (J&T)',
            'shipping' => 'Envios',
            'returns' => 'Devoluções',
            'sales-figures' => 'Números de vendas',
            'all-products' => 'Todos os produtos',
            'add-product' => 'Adicionar produto',
            'tags' => 'Etiquetas de produto',
            'all-customers' => 'Todos os clientes',
            'reviews' => 'Avaliações',
            'vouchers' => 'Cupons',
            'sale-prices' => 'Preços promocionais',
            'income' => 'Receitas',
            'refunds' => 'Reembolsos',
            'fees' => 'Taxas de envio',
            'store-settings' => 'Configurações da loja',
            'team' => 'Equipe',
            'roles' => 'Funções',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Bom dia. Veja o que precisa de você hoje.',
            'afternoon' => 'Boa tarde. Veja o que precisa de você hoje.',
            'evening' => 'Boa noite. Veja o que precisa de você hoje.',
        ],

        'add-product' => '+ Adicionar produto',
        'new-voucher' => '+ Novo cupom',
        'attention' => 'Precisa da sua atenção',
        'all-clear' => 'Tudo em dia',

        'tasks' => [
            'verify' => [
                'label' => 'Verificar pagamentos',
                'sub' => 'DuitNow · TnG · transferência bancária',
                'action' => 'Conferir pagamentos',
            ],
            'ship' => [
                'label' => 'Pronto para enviar',
                'sub' => 'Pago, aguardando AWB da J&T',
                'action' => 'Enviar agora',
            ],
            'stock' => [
                'label' => 'Estoque baixo',
                'sub' => 'No nível de alerta ou abaixo',
                'action' => 'Repor',
            ],
            'returns' => [
                'label' => 'Pedidos de devolução',
                'sub' => 'Aguardando sua decisão',
                'action' => 'Analisar',
            ],
            'reviews' => [
                'label' => 'Avaliações para aprovar',
                'sub' => 'Ainda não aparecem na loja',
                'action' => 'Aprovar',
            ],
        ],

        'sales' => 'Vendas',
        'period' => 'Período',

        'ranges' => [
            'today' => 'Hoje',
            '7d' => '7 dias',
            '30d' => '30 dias',
        ],

        'range-words' => [
            'today' => 'hoje',
            '7d' => 'em 7 dias',
            '30d' => 'em 30 dias',
        ],

        'figures' => [
            'sales' => 'Vendas :period',
            'orders' => 'Pedidos pagos',
            'average' => 'Pedido médio',
            'customers' => 'Novos clientes',
        ],

        'paid-only' => 'Conta apenas pedidos pagos. Os não pagos estão em Verificar pagamentos.',
        'latest' => 'Últimos pedidos',
        'all-orders' => 'Todos os pedidos',
        'no-orders' => 'Nenhum pedido ainda.',
    ],

    'orders' => [
        'title' => 'Pedidos',
        'subtitle' => 'Trabalhe da esquerda para a direita: verificar pagamento, enviar, pronto.',
        'tabs-label' => 'Status do pedido',

        'tabs' => [
            'to_verify' => 'Verificar pagamento',
            'to_ship' => 'A enviar',
            'shipping' => 'Enviados',
            'delivered' => 'Entregues',
            'returns' => 'Devoluções',
            'awaiting_payment' => 'Não pagos',
            'failed_delivery' => 'Falha na entrega',
            'all' => 'Todos',
        ],

        'search-label' => 'Buscar pedidos',
        'search-placeholder' => 'Nº do pedido, nome, telefone ou AWB',
        'payment-label' => 'Forma de pagamento',
        'payment-all' => 'Todas as formas de pagamento',
        'period-label' => 'Data',

        'periods' => [
            'all' => 'Todo o período',
            'today' => 'Hoje',
            '7d' => 'Últimos 7 dias',
            '30d' => 'Últimos 30 dias',
        ],

        'filter' => 'Filtrar',
        'clear-filters' => 'Limpar filtros',

        'columns' => [
            'order' => 'Pedido',
            'customer' => 'Cliente',
            'total' => 'Total',
            'payment' => 'Pagamento',
            'status' => 'Status',
            'action' => 'Ação',
        ],

        'select-all' => 'Selecionar todos os pedidos desta página',
        'select-order' => 'Selecionar pedido :order',
        'items' => ':count itens',
        'selected' => ':count selecionados',
        'generate' => 'Gerar AWB da J&T',
        'generate-confirm' => 'Gerar AWBs da J&T para os pedidos selecionados? Cada AWB é cobrado na conta da transportadora.',
        'print' => 'Imprimir etiquetas simples',
        'clear' => 'Limpar',

        'actions' => [
            'verify' => 'Verificar',
            'ship' => 'Enviar',
            'review' => 'Analisar',
            'view' => 'Ver',
        ],

        'showing' => 'Mostrando :from–:to de :total',
        'empty' => 'Nenhum pedido encontrado.',
        'previous' => 'Página anterior',
        'next' => 'Próxima página',

        'labels' => [
            'title' => 'Etiquetas simples (:count)',
            'print' => 'Imprimir',
            'to' => 'Enviar para',
            'from' => 'De',
            'phone' => 'Telefone',
            'order' => 'Pedido',
            'contents' => 'Conteúdo',
            'no-address' => 'Este pedido não tem endereço de entrega.',
        ],
    ],

    'order' => [
        'title' => 'Pedido #:order',
        'position' => 'Pedido :position de :total nesta lista',
        'previous' => 'Pedido anterior',
        'next' => 'Próximo pedido',
        'full-details' => 'Detalhes completos',
        'progress-label' => 'Andamento do pedido',
        'progress' => [
            'placed' => 'Feito',
            'verified' => 'Pagamento verificado',
            'packed' => 'Embalado',
            'shipped' => 'Enviado',
            'delivered' => 'Entregue',
        ],
        'verify' => [
            'title' => ':amount chegou?',
            'search' => 'Procure a referência no app :method ou do banco',
            'waiting' => 'Aguardando há :time',
            'slip' => 'Comprovante',
            'slip-status' => [
                'pending' => 'aguardando conferência',
                'approved' => 'aceito',
                'rejected' => 'devolvido',
            ],
            'received' => ':amount recebido',
            'problem' => 'Problema com este pagamento…',
            'problem-note' => 'O que está errado? Só a equipe vê esta nota.',
            'problem-send' => 'Marcar como problema',
            'save-slip' => 'Salvar comprovante',
            'slip-from-whatsapp' => 'Comprovante recebido no WhatsApp (JPG, PNG ou WEBP)',
            'remind' => 'Ainda não · enviar lembrete no WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Embalar',
            'help' => 'Marque cada item ao colocá-lo na caixa. Caixa neutra, sem preço dentro.',
            'count' => ':done de :total itens embalados.',
            'all' => 'Todos os itens embalados.',
            'continue' => 'Embalado · continuar',
        ],
        'ship' => [
            'title' => 'Enviar com :carrier',
            'weight' => 'Peso',
            'service' => 'Serviço',
            'sender' => 'Remetente na etiqueta',
            'weight-help' => 'O peso é somado a partir dos produtos.',
            'generate' => 'Gerar AWB e enviar',
            'manual' => 'Digitar o AWB do app da transportadora',
            'awb' => 'Número do AWB',
            'save-awb' => 'Salvar AWB e enviar',
        ],
        'shipped' => [
            'title' => 'Enviado',
            'awb' => 'AWB',
            'reprint' => 'Imprimir etiqueta simples',
            'send-tracking' => 'Enviar rastreio no WhatsApp',
            'update' => 'Atualização de entrega',
            'note' => 'Nota (obrigatória se a entrega falhar)',
            'save' => 'Salvar atualização',
        ],
        'delivered' => [
            'title' => 'Entregue',
        ],
        'other' => [
            'title' => 'Nada a fazer aqui',
            'help' => 'Este pedido não usa as etapas de pagamento manual. Abra Detalhes completos para o resto.',
        ],
        'items' => [
            'title' => 'Total do pedido',
            'subtotal' => 'Subtotal',
            'discount' => 'Cupom',
            'shipping' => 'Frete',
            'total' => 'Total',
        ],
        'customer' => [
            'title' => 'Cliente',
            'orders' => ':count pedido|:count pedidos',
        ],
        'ship-to' => [
            'title' => 'Enviar para',
            'copy' => 'Copiar',
            'copied' => 'Copiado',
        ],
        'note' => [
            'title' => 'Nota interna',
            'placeholder' => 'Só a equipe vê esta nota.',
            'save' => 'Salvar nota',
        ],
        'more' => [
            'title' => 'Mais ações',
            'resend' => 'Reenviar instruções de pagamento no WhatsApp',
            'full' => 'Reembolso, cancelamento, faturas e envios (detalhes completos)',
            'manager-help' => 'Para mudar um pedido, cancele e faça um novo.',
            'need-manager' => 'Reembolsos e cancelamentos precisam de um gerente.',
        ],
        'hints' => [
            'verify' => 'Etapa 1 de 3 · confira o pagamento',
            'pack' => 'Etapa 2 de 3 · embale os itens',
            'ship' => 'Etapa 3 de 3 · envie',
            'shipped' => 'Enviado · aguardando entrega',
            'delivered' => 'Este pedido está concluído',
            'other' => 'Ver detalhes completos',
        ],
        'next-order' => 'Próximo pedido →',
    ],
];
