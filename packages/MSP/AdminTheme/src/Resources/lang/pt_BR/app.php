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
];
