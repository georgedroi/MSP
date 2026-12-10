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
];
