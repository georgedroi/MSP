<?php

return [
    'menu' => [
        'label' => 'Menú d\'administració',
        'admin' => 'ADMIN',
        'badge' => ':count comandes necessiten acció',
        'view-store' => 'Veure la botiga',
        'sign-out' => 'Tanca la sessió',

        'items' => [
            'today' => 'Avui',
            'orders' => 'Comandes',
            'sales' => 'Xifres de vendes',
            'products' => 'Productes',
            'customers' => 'Clients',
            'promotions' => 'Promocions',
            'finance' => 'Finances',
            'settings' => 'Configuració',
        ],

        'links' => [
            'today' => 'Avui',
            'all-orders' => 'Totes les comandes',
            'verify-payments' => 'Verificar pagaments',
            'to-ship' => 'Per enviar (J&T)',
            'shipping' => 'Enviaments',
            'returns' => 'Devolucions',
            'sales-figures' => 'Xifres de vendes',
            'all-products' => 'Tots els productes',
            'add-product' => 'Afegeix producte',
            'tags' => 'Etiquetes de producte',
            'all-customers' => 'Tots els clients',
            'reviews' => 'Ressenyes',
            'vouchers' => 'Vals',
            'sale-prices' => 'Preus rebaixats',
            'income' => 'Ingressos',
            'refunds' => 'Reemborsaments',
            'fees' => 'Despeses d\'enviament',
            'store-settings' => 'Configuració de la botiga',
            'team' => 'Equip',
            'roles' => 'Rols',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Bon dia. Això és el que et necessita avui.',
            'afternoon' => 'Bona tarda. Això és el que et necessita avui.',
            'evening' => 'Bon vespre. Això és el que et necessita avui.',
        ],

        'add-product' => '+ Afegeix producte',
        'new-voucher' => '+ Nou val',
        'attention' => 'Necessita la teva atenció',
        'all-clear' => 'Tot al dia',

        'tasks' => [
            'verify' => [
                'label' => 'Verificar pagaments',
                'sub' => 'DuitNow · TnG · transferència bancària',
                'action' => 'Revisa els pagaments',
            ],
            'ship' => [
                'label' => 'A punt per enviar',
                'sub' => 'Pagat, esperant l\'AWB de J&T',
                'action' => 'Envia ara',
            ],
            'stock' => [
                'label' => 'Estoc baix',
                'sub' => 'Al llindar d\'avís o per sota',
                'action' => 'Reposa',
            ],
            'returns' => [
                'label' => 'Sol·licituds de devolució',
                'sub' => 'Esperant la teva decisió',
                'action' => 'Revisa',
            ],
            'reviews' => [
                'label' => 'Ressenyes per aprovar',
                'sub' => 'Encara no es mostren a la botiga',
                'action' => 'Aprova',
            ],
        ],

        'sales' => 'Vendes',
        'period' => 'Període',

        'ranges' => [
            'today' => 'Avui',
            '7d' => '7 dies',
            '30d' => '30 dies',
        ],

        'range-words' => [
            'today' => 'avui',
            '7d' => 'en 7 dies',
            '30d' => 'en 30 dies',
        ],

        'figures' => [
            'sales' => 'Vendes :period',
            'orders' => 'Comandes pagades',
            'average' => 'Comanda mitjana',
            'customers' => 'Clients nous',
        ],

        'paid-only' => 'Només compta comandes pagades. Les no pagades són a Verificar pagaments.',
        'latest' => 'Últimes comandes',
        'all-orders' => 'Totes les comandes',
        'no-orders' => 'Encara no hi ha comandes.',
    ],
];
