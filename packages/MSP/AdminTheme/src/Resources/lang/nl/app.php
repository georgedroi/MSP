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

    'orders' => [
        'title' => 'Bestellingen',
        'subtitle' => 'Werk van links naar rechts: betaling controleren, verzenden, klaar.',
        'tabs-label' => 'Bestelstatus',

        'tabs' => [
            'to_verify' => 'Betaling controleren',
            'to_ship' => 'Te verzenden',
            'shipping' => 'Verzonden',
            'delivered' => 'Bezorgd',
            'returns' => 'Retouren',
            'awaiting_payment' => 'Onbetaald',
            'failed_delivery' => 'Bezorging mislukt',
            'all' => 'Alle',
        ],

        'search-label' => 'Bestellingen zoeken',
        'search-placeholder' => 'Bestelnr., naam, telefoon of AWB',
        'payment-label' => 'Betaalmethode',
        'payment-all' => 'Alle betaalmethoden',
        'period-label' => 'Datum',

        'periods' => [
            'all' => 'Alle tijd',
            'today' => 'Vandaag',
            '7d' => 'Laatste 7 dagen',
            '30d' => 'Laatste 30 dagen',
        ],

        'filter' => 'Filteren',
        'clear-filters' => 'Filters wissen',

        'columns' => [
            'order' => 'Bestelling',
            'customer' => 'Klant',
            'total' => 'Totaal',
            'payment' => 'Betaling',
            'status' => 'Status',
            'action' => 'Actie',
        ],

        'select-all' => 'Alle bestellingen op deze pagina selecteren',
        'select-order' => 'Bestelling :order selecteren',
        'items' => ':count artikelen',
        'selected' => ':count geselecteerd',
        'generate' => 'J&T-AWB aanmaken',
        'generate-confirm' => 'J&T-AWB\'s aanmaken voor de geselecteerde bestellingen? Elke AWB wordt op het koeriersaccount gerekend.',
        'print' => 'Eenvoudige labels afdrukken',
        'clear' => 'Wissen',

        'actions' => [
            'verify' => 'Controleren',
            'ship' => 'Verzenden',
            'review' => 'Bekijken',
            'view' => 'Bekijken',
        ],

        'showing' => ':from–:to van :total',
        'empty' => 'Geen bestellingen gevonden.',
        'previous' => 'Vorige pagina',
        'next' => 'Volgende pagina',

        'labels' => [
            'title' => 'Eenvoudige labels (:count)',
            'print' => 'Afdrukken',
            'to' => 'Verzenden naar',
            'from' => 'Van',
            'phone' => 'Telefoon',
            'order' => 'Bestelling',
            'contents' => 'Inhoud',
            'no-address' => 'Deze bestelling heeft geen verzendadres.',
        ],
    ],
];
