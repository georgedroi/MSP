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

    'orders' => [
        'title' => 'Bestellungen',
        'subtitle' => 'Von links nach rechts: Zahlung prüfen, versenden, fertig.',
        'tabs-label' => 'Bestellstatus',

        'tabs' => [
            'to_verify' => 'Zahlung prüfen',
            'to_ship' => 'Zu versenden',
            'shipping' => 'Versendet',
            'delivered' => 'Zugestellt',
            'returns' => 'Rücksendungen',
            'awaiting_payment' => 'Unbezahlt',
            'failed_delivery' => 'Zustellung fehlgeschlagen',
            'all' => 'Alle',
        ],

        'search-label' => 'Bestellungen suchen',
        'search-placeholder' => 'Bestellnr., Name, Telefon oder AWB',
        'payment-label' => 'Zahlungsart',
        'payment-all' => 'Alle Zahlungsarten',
        'period-label' => 'Datum',

        'periods' => [
            'all' => 'Gesamter Zeitraum',
            'today' => 'Heute',
            '7d' => 'Letzte 7 Tage',
            '30d' => 'Letzte 30 Tage',
        ],

        'filter' => 'Filtern',
        'clear-filters' => 'Filter löschen',

        'columns' => [
            'order' => 'Bestellung',
            'customer' => 'Kunde',
            'total' => 'Summe',
            'payment' => 'Zahlung',
            'status' => 'Status',
            'action' => 'Aktion',
        ],

        'select-all' => 'Alle Bestellungen auf dieser Seite auswählen',
        'select-order' => 'Bestellung :order auswählen',
        'items' => ':count Artikel',
        'selected' => ':count ausgewählt',
        'generate' => 'J&T-AWB erstellen',
        'generate-confirm' => 'J&T-AWBs für die ausgewählten Bestellungen erstellen? Jeder AWB wird dem Kurierkonto belastet.',
        'print' => 'Einfache Etiketten drucken',
        'clear' => 'Aufheben',

        'actions' => [
            'verify' => 'Prüfen',
            'ship' => 'Versenden',
            'review' => 'Prüfen',
            'view' => 'Ansehen',
        ],

        'showing' => ':from–:to von :total',
        'empty' => 'Keine passenden Bestellungen.',
        'previous' => 'Vorherige Seite',
        'next' => 'Nächste Seite',

        'labels' => [
            'title' => 'Einfache Etiketten (:count)',
            'print' => 'Drucken',
            'to' => 'Empfänger',
            'from' => 'Absender',
            'phone' => 'Telefon',
            'order' => 'Bestellung',
            'contents' => 'Inhalt',
            'no-address' => 'Diese Bestellung hat keine Lieferadresse.',
        ],
    ],

    'order' => [
        'title' => 'Bestellung #:order',
        'position' => 'Bestellung :position von :total in dieser Liste',
        'previous' => 'Vorherige Bestellung',
        'next' => 'Nächste Bestellung',
        'full-details' => 'Alle Details',
        'progress-label' => 'Bestellfortschritt',
        'progress' => [
            'placed' => 'Bestellt',
            'verified' => 'Zahlung geprüft',
            'packed' => 'Verpackt',
            'shipped' => 'Versendet',
            'delivered' => 'Zugestellt',
        ],
        'verify' => [
            'title' => 'Sind :amount eingegangen?',
            'search' => 'Suche in deiner :method- oder Bank-App nach der Referenz',
            'waiting' => 'Wartet seit :time',
            'slip' => 'Zahlungsbeleg',
            'slip-status' => [
                'pending' => 'wartet auf Prüfung',
                'approved' => 'angenommen',
                'rejected' => 'zurückgewiesen',
            ],
            'received' => ':amount erhalten',
            'problem' => 'Problem mit dieser Zahlung…',
            'problem-note' => 'Was stimmt nicht? Nur das Team sieht diese Notiz.',
            'problem-send' => 'Als Problem markieren',
            'save-slip' => 'Beleg speichern',
            'slip-from-whatsapp' => 'Per WhatsApp erhaltener Zahlungsbeleg (JPG, PNG oder WEBP)',
            'remind' => 'Noch nicht · WhatsApp-Erinnerung senden',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Verpacken',
            'help' => 'Hake jeden Artikel ab, sobald er im Karton ist. Neutraler Karton, kein Preisbeleg.',
            'count' => ':done von :total Artikeln verpackt.',
            'all' => 'Alle Artikel verpackt.',
            'continue' => 'Verpackt · weiter',
        ],
        'ship' => [
            'title' => 'Mit :carrier versenden',
            'weight' => 'Gewicht',
            'service' => 'Service',
            'sender' => 'Absendername auf dem Etikett',
            'weight-help' => 'Das Gewicht wird aus den Produkten addiert.',
            'generate' => 'AWB erstellen & versenden',
            'manual' => 'AWB stattdessen aus der Kurier-App eingeben',
            'awb' => 'AWB-Nummer',
            'save-awb' => 'AWB speichern & versenden',
        ],
        'shipped' => [
            'title' => 'Versendet',
            'awb' => 'AWB',
            'reprint' => 'Einfaches Etikett drucken',
            'send-tracking' => 'Sendungsverfolgung per WhatsApp senden',
            'update' => 'Zustellstatus',
            'note' => 'Notiz (bei fehlgeschlagener Zustellung nötig)',
            'save' => 'Status speichern',
        ],
        'delivered' => [
            'title' => 'Zugestellt',
        ],
        'other' => [
            'title' => 'Hier ist nichts zu tun',
            'help' => 'Diese Bestellung nutzt die manuellen Zahlungsschritte nicht. Für alles andere „Alle Details“ öffnen.',
        ],
        'items' => [
            'title' => 'Bestellsumme',
            'subtotal' => 'Zwischensumme',
            'discount' => 'Gutschein',
            'shipping' => 'Versand',
            'total' => 'Gesamt',
        ],
        'customer' => [
            'title' => 'Kunde',
            'orders' => ':count Bestellung|:count Bestellungen',
        ],
        'ship-to' => [
            'title' => 'Lieferadresse',
            'copy' => 'Kopieren',
            'copied' => 'Kopiert',
        ],
        'note' => [
            'title' => 'Interne Notiz',
            'placeholder' => 'Nur das Team sieht diese Notiz.',
            'save' => 'Notiz speichern',
        ],
        'more' => [
            'title' => 'Weitere Aktionen',
            'resend' => 'Zahlungsanleitung per WhatsApp erneut senden',
            'full' => 'Erstattung, Stornierung, Rechnungen und Sendungen (alle Details)',
            'manager-help' => 'Um eine Bestellung zu ändern, storniere sie und lege eine neue an.',
            'need-manager' => 'Erstattungen und Stornierungen brauchen einen Manager.',
        ],
        'hints' => [
            'verify' => 'Schritt 1 von 3 · Zahlung prüfen',
            'pack' => 'Schritt 2 von 3 · Artikel verpacken',
            'ship' => 'Schritt 3 von 3 · versenden',
            'shipped' => 'Versendet · wartet auf Zustellung',
            'delivered' => 'Diese Bestellung ist erledigt',
            'other' => 'Alle Details ansehen',
        ],
        'next-order' => 'Nächste Bestellung →',
    ],
];
