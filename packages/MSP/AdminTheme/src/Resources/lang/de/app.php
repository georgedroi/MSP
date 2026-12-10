<?php

return [
    'menu' => [
        'label' => 'Admin-Menü',
        'admin' => 'ADMIN',
        'badge' => ':count Bestellungen brauchen Aktion',
        'view-store' => 'Shop ansehen',
        'sign-out' => 'Abmelden',

        'items' => [
            'today' => 'Heute',
            'orders' => 'Bestellungen',
            'sales' => 'Umsatzzahlen',
            'products' => 'Produkte',
            'customers' => 'Kunden',
            'promotions' => 'Aktionen',
            'finance' => 'Finanzen',
            'settings' => 'Einstellungen',
        ],

        'links' => [
            'today' => 'Heute',
            'all-orders' => 'Alle Bestellungen',
            'verify-payments' => 'Zahlungen prüfen',
            'to-ship' => 'Zu versenden (J&T)',
            'shipping' => 'Versand',
            'returns' => 'Rücksendungen',
            'sales-figures' => 'Umsatzzahlen',
            'all-products' => 'Alle Produkte',
            'add-product' => 'Produkt hinzufügen',
            'tags' => 'Produkt-Tags',
            'all-customers' => 'Alle Kunden',
            'reviews' => 'Bewertungen',
            'vouchers' => 'Gutscheine',
            'sale-prices' => 'Angebotspreise',
            'income' => 'Einnahmen',
            'refunds' => 'Erstattungen',
            'fees' => 'Versandgebühren',
            'store-settings' => 'Shop-Einstellungen',
            'team' => 'Team',
            'roles' => 'Rollen',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Guten Morgen. Das braucht dich heute.',
            'afternoon' => 'Guten Tag. Das braucht dich heute.',
            'evening' => 'Guten Abend. Das braucht dich heute.',
        ],

        'add-product' => '+ Produkt hinzufügen',
        'new-voucher' => '+ Neuer Gutschein',
        'attention' => 'Braucht deine Aufmerksamkeit',
        'all-clear' => 'Alles erledigt',

        'tasks' => [
            'verify' => [
                'label' => 'Zahlungen prüfen',
                'sub' => 'DuitNow · TnG · Banküberweisung',
                'action' => 'Zahlungen prüfen',
            ],
            'ship' => [
                'label' => 'Versandbereit',
                'sub' => 'Bezahlt, wartet auf J&T-AWB',
                'action' => 'Jetzt versenden',
            ],
            'stock' => [
                'label' => 'Wenig Bestand',
                'sub' => 'Auf oder unter der Warnschwelle',
                'action' => 'Nachbestellen',
            ],
            'returns' => [
                'label' => 'Rücksendeanfragen',
                'sub' => 'Warten auf deine Entscheidung',
                'action' => 'Prüfen',
            ],
            'reviews' => [
                'label' => 'Bewertungen freigeben',
                'sub' => 'Noch nicht im Shop sichtbar',
                'action' => 'Freigeben',
            ],
        ],

        'sales' => 'Umsatz',
        'period' => 'Zeitraum',

        'ranges' => [
            'today' => 'Heute',
            '7d' => '7 Tage',
            '30d' => '30 Tage',
        ],

        'range-words' => [
            'today' => 'heute',
            '7d' => 'in 7 Tagen',
            '30d' => 'in 30 Tagen',
        ],

        'figures' => [
            'sales' => 'Umsatz :period',
            'orders' => 'Bezahlte Bestellungen',
            'average' => 'Durchschnittliche Bestellung',
            'customers' => 'Neue Kunden',
        ],

        'paid-only' => 'Zählt nur bezahlte Bestellungen. Unbezahlte stehen unter Zahlungen prüfen.',
        'latest' => 'Neueste Bestellungen',
        'all-orders' => 'Alle Bestellungen',
        'no-orders' => 'Noch keine Bestellungen.',
    ],
];
