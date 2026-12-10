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

    'order' => [
        'title' => 'Bestelling #:order',
        'position' => 'Bestelling :position van :total in deze lijst',
        'previous' => 'Vorige bestelling',
        'next' => 'Volgende bestelling',
        'full-details' => 'Alle details',
        'progress-label' => 'Voortgang bestelling',
        'progress' => [
            'placed' => 'Geplaatst',
            'verified' => 'Betaling gecontroleerd',
            'packed' => 'Ingepakt',
            'shipped' => 'Verzonden',
            'delivered' => 'Bezorgd',
        ],
        'verify' => [
            'title' => 'Is :amount binnen?',
            'search' => 'Zoek in je :method- of bankapp naar de referentie',
            'waiting' => 'Wacht :time',
            'slip' => 'Betaalbewijs',
            'slip-status' => [
                'pending' => 'wacht op controle',
                'approved' => 'geaccepteerd',
                'rejected' => 'teruggestuurd',
            ],
            'received' => ':amount ontvangen',
            'problem' => 'Probleem met deze betaling…',
            'problem-note' => 'Wat klopt er niet? Alleen het team ziet deze notitie.',
            'problem-send' => 'Als probleem markeren',
            'save-slip' => 'Bewijs opslaan',
            'slip-from-whatsapp' => 'Betaalbewijs via WhatsApp ontvangen (JPG, PNG of WEBP)',
            'remind' => 'Nog niet · stuur WhatsApp-herinnering',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Inpakken',
            'help' => 'Vink elk artikel aan zodra het in de doos zit. Neutrale doos, geen prijsbon erin.',
            'count' => ':done van :total artikelen ingepakt.',
            'all' => 'Alle artikelen ingepakt.',
            'continue' => 'Ingepakt · verder',
        ],
        'ship' => [
            'title' => 'Verzenden met :carrier',
            'weight' => 'Gewicht',
            'service' => 'Service',
            'sender' => 'Afzendernaam op het label',
            'weight-help' => 'Het gewicht wordt opgeteld uit de producten.',
            'generate' => 'AWB aanmaken & verzenden',
            'manual' => 'Typ in plaats daarvan de AWB uit de koeriersapp',
            'awb' => 'AWB-nummer',
            'save-awb' => 'AWB opslaan & verzenden',
        ],
        'shipped' => [
            'title' => 'Verzonden',
            'awb' => 'AWB',
            'reprint' => 'Eenvoudig label afdrukken',
            'send-tracking' => 'Track & trace via WhatsApp sturen',
            'update' => 'Bezorgupdate',
            'note' => 'Notitie (nodig bij mislukte bezorging)',
            'save' => 'Update opslaan',
        ],
        'delivered' => [
            'title' => 'Bezorgd',
        ],
        'other' => [
            'title' => 'Niets te doen',
            'help' => 'Deze bestelling gebruikt de handmatige betaalstappen niet. Open Alle details voor de rest.',
        ],
        'items' => [
            'title' => 'Totaal bestelling',
            'subtotal' => 'Subtotaal',
            'discount' => 'Kortingscode',
            'shipping' => 'Verzending',
            'total' => 'Totaal',
        ],
        'customer' => [
            'title' => 'Klant',
            'orders' => ':count bestelling|:count bestellingen',
        ],
        'ship-to' => [
            'title' => 'Verzenden naar',
            'copy' => 'Kopiëren',
            'copied' => 'Gekopieerd',
        ],
        'note' => [
            'title' => 'Interne notitie',
            'placeholder' => 'Alleen het team ziet deze notitie.',
            'save' => 'Notitie opslaan',
        ],
        'more' => [
            'title' => 'Meer acties',
            'resend' => 'Betaalinstructies opnieuw via WhatsApp sturen',
            'full' => 'Terugbetaling, annuleren, facturen en zendingen (alle details)',
            'manager-help' => 'Om een bestelling te wijzigen: annuleer en plaats een nieuwe.',
            'need-manager' => 'Terugbetalingen en annuleren vereisen een manager.',
        ],
        'hints' => [
            'verify' => 'Stap 1 van 3 · betaling controleren',
            'pack' => 'Stap 2 van 3 · artikelen inpakken',
            'ship' => 'Stap 3 van 3 · verzenden',
            'shipped' => 'Verzonden · wacht op bezorging',
            'delivered' => 'Deze bestelling is klaar',
            'other' => 'Alle details bekijken',
        ],
        'next-order' => 'Volgende bestelling →',
    ],
];
