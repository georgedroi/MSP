<?php

return [
    'menu' => [
        'label' => 'Meniu administrare',
        'admin' => 'ADMIN',
        'badge' => ':count comenzi necesită acțiune',
        'view-store' => 'Vezi magazinul',
        'sign-out' => 'Deconectare',

        'items' => [
            'today' => 'Azi',
            'orders' => 'Comenzi',
            'sales' => 'Cifre de vânzări',
            'products' => 'Produse',
            'customers' => 'Clienți',
            'promotions' => 'Promoții',
            'finance' => 'Finanțe',
            'settings' => 'Setări',
        ],

        'links' => [
            'today' => 'Azi',
            'all-orders' => 'Toate comenzile',
            'verify-payments' => 'Verifică plățile',
            'to-ship' => 'De expediat (J&T)',
            'shipping' => 'Expediere',
            'returns' => 'Retururi',
            'sales-figures' => 'Cifre de vânzări',
            'all-products' => 'Toate produsele',
            'add-product' => 'Adaugă produs',
            'tags' => 'Etichete produs',
            'all-customers' => 'Toți clienții',
            'reviews' => 'Recenzii',
            'vouchers' => 'Vouchere',
            'sale-prices' => 'Prețuri reduse',
            'income' => 'Venituri',
            'refunds' => 'Rambursări',
            'fees' => 'Taxe de livrare',
            'store-settings' => 'Setări magazin',
            'team' => 'Echipă',
            'roles' => 'Roluri',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Bună dimineața. Iată ce te așteaptă azi.',
            'afternoon' => 'Bună ziua. Iată ce te așteaptă azi.',
            'evening' => 'Bună seara. Iată ce te așteaptă azi.',
        ],

        'add-product' => '+ Adaugă produs',
        'new-voucher' => '+ Voucher nou',
        'attention' => 'Necesită atenția ta',
        'all-clear' => 'Totul e la zi',

        'tasks' => [
            'verify' => [
                'label' => 'Verifică plățile',
                'sub' => 'DuitNow · TnG · transfer bancar',
                'action' => 'Verifică plățile',
            ],
            'ship' => [
                'label' => 'Gata de expediere',
                'sub' => 'Plătit, așteaptă AWB J&T',
                'action' => 'Expediază acum',
            ],
            'stock' => [
                'label' => 'Stoc redus',
                'sub' => 'La pragul de alertă sau sub',
                'action' => 'Reaprovizionează',
            ],
            'returns' => [
                'label' => 'Cereri de retur',
                'sub' => 'Așteaptă decizia ta',
                'action' => 'Analizează',
            ],
            'reviews' => [
                'label' => 'Recenzii de aprobat',
                'sub' => 'Încă nu apar în magazin',
                'action' => 'Aprobă',
            ],
        ],

        'sales' => 'Vânzări',
        'period' => 'Perioadă',

        'ranges' => [
            'today' => 'Azi',
            '7d' => '7 zile',
            '30d' => '30 de zile',
        ],

        'range-words' => [
            'today' => 'azi',
            '7d' => 'în 7 zile',
            '30d' => 'în 30 de zile',
        ],

        'figures' => [
            'sales' => 'Vânzări :period',
            'orders' => 'Comenzi plătite',
            'average' => 'Comandă medie',
            'customers' => 'Clienți noi',
        ],

        'paid-only' => 'Se numără doar comenzile plătite. Cele neplătite sunt la Verifică plățile.',
        'latest' => 'Ultimele comenzi',
        'all-orders' => 'Toate comenzile',
        'no-orders' => 'Încă nu sunt comenzi.',
    ],
];
