<?php

return [
    'menu' => [
        'label' => 'Beheermenu',
        'admin' => 'ADMIN',
        'badge' => ':count bestellingen vragen actie',
        'view-store' => 'Winkel bekijken',
        'sign-out' => 'Afmelden',

        'items' => [
            'today' => 'Vandaag',
            'orders' => 'Bestellingen',
            'sales' => 'Verkoopcijfers',
            'products' => 'Producten',
            'customers' => 'Klanten',
            'promotions' => 'Acties',
            'finance' => 'Financiën',
            'settings' => 'Instellingen',
        ],

        'links' => [
            'today' => 'Vandaag',
            'all-orders' => 'Alle bestellingen',
            'verify-payments' => 'Betalingen controleren',
            'to-ship' => 'Te verzenden (J&T)',
            'shipping' => 'Verzending',
            'returns' => 'Retouren',
            'sales-figures' => 'Verkoopcijfers',
            'all-products' => 'Alle producten',
            'add-product' => 'Product toevoegen',
            'tags' => 'Producttags',
            'all-customers' => 'Alle klanten',
            'reviews' => 'Beoordelingen',
            'vouchers' => 'Kortingsbonnen',
            'sale-prices' => 'Actieprijzen',
            'income' => 'Inkomsten',
            'refunds' => 'Terugbetalingen',
            'fees' => 'Verzendkosten',
            'store-settings' => 'Winkelinstellingen',
            'team' => 'Team',
            'roles' => 'Rollen',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Goedemorgen. Dit heeft je vandaag nodig.',
            'afternoon' => 'Goedemiddag. Dit heeft je vandaag nodig.',
            'evening' => 'Goedenavond. Dit heeft je vandaag nodig.',
        ],

        'add-product' => '+ Product toevoegen',
        'new-voucher' => '+ Nieuwe kortingsbon',
        'attention' => 'Vraagt je aandacht',
        'all-clear' => 'Alles bijgewerkt',

        'tasks' => [
            'verify' => [
                'label' => 'Betalingen controleren',
                'sub' => 'DuitNow · TnG · bankoverschrijving',
                'action' => 'Betalingen bekijken',
            ],
            'ship' => [
                'label' => 'Klaar voor verzending',
                'sub' => 'Betaald, wacht op J&T-AWB',
                'action' => 'Nu verzenden',
            ],
            'stock' => [
                'label' => 'Weinig voorraad',
                'sub' => 'Op of onder de meldgrens',
                'action' => 'Aanvullen',
            ],
            'returns' => [
                'label' => 'Retouraanvragen',
                'sub' => 'Wachten op jouw besluit',
                'action' => 'Bekijken',
            ],
            'reviews' => [
                'label' => 'Beoordelingen goed te keuren',
                'sub' => 'Nog niet zichtbaar in de winkel',
                'action' => 'Goedkeuren',
            ],
        ],

        'sales' => 'Verkoop',
        'period' => 'Periode',

        'ranges' => [
            'today' => 'Vandaag',
            '7d' => '7 dagen',
            '30d' => '30 dagen',
        ],

        'range-words' => [
            'today' => 'vandaag',
            '7d' => 'in 7 dagen',
            '30d' => 'in 30 dagen',
        ],

        'figures' => [
            'sales' => 'Verkoop :period',
            'orders' => 'Betaalde bestellingen',
            'average' => 'Gemiddelde bestelling',
            'customers' => 'Nieuwe klanten',
        ],

        'paid-only' => 'Telt alleen betaalde bestellingen. Onbetaalde staan bij Betalingen controleren.',
        'latest' => 'Nieuwste bestellingen',
        'all-orders' => 'Alle bestellingen',
        'no-orders' => 'Nog geen bestellingen.',
    ],
];
