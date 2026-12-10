<?php

return [
    'menu' => [
        'label' => 'Menu administracyjne',
        'admin' => 'ADMIN',
        'badge' => 'Zamówienia wymagające działania: :count',
        'view-store' => 'Zobacz sklep',
        'sign-out' => 'Wyloguj',

        'items' => [
            'today' => 'Dziś',
            'orders' => 'Zamówienia',
            'sales' => 'Dane sprzedaży',
            'products' => 'Produkty',
            'customers' => 'Klienci',
            'promotions' => 'Promocje',
            'finance' => 'Finanse',
            'settings' => 'Ustawienia',
        ],

        'links' => [
            'today' => 'Dziś',
            'all-orders' => 'Wszystkie zamówienia',
            'verify-payments' => 'Weryfikuj płatności',
            'to-ship' => 'Do wysyłki (J&T)',
            'shipping' => 'Wysyłka',
            'returns' => 'Zwroty',
            'sales-figures' => 'Dane sprzedaży',
            'all-products' => 'Wszystkie produkty',
            'add-product' => 'Dodaj produkt',
            'tags' => 'Tagi produktów',
            'all-customers' => 'Wszyscy klienci',
            'reviews' => 'Opinie',
            'vouchers' => 'Kupony',
            'sale-prices' => 'Ceny promocyjne',
            'income' => 'Przychody',
            'refunds' => 'Zwroty pieniędzy',
            'fees' => 'Opłaty za wysyłkę',
            'store-settings' => 'Ustawienia sklepu',
            'team' => 'Zespół',
            'roles' => 'Role',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Dzień dobry. Oto co czeka na Ciebie dziś.',
            'afternoon' => 'Dzień dobry. Oto co czeka na Ciebie dziś.',
            'evening' => 'Dobry wieczór. Oto co czeka na Ciebie dziś.',
        ],

        'add-product' => '+ Dodaj produkt',
        'new-voucher' => '+ Nowy kupon',
        'attention' => 'Wymaga Twojej uwagi',
        'all-clear' => 'Wszystko załatwione',

        'tasks' => [
            'verify' => [
                'label' => 'Weryfikuj płatności',
                'sub' => 'DuitNow · TnG · przelew bankowy',
                'action' => 'Sprawdź płatności',
            ],
            'ship' => [
                'label' => 'Gotowe do wysyłki',
                'sub' => 'Opłacone, czeka na AWB J&T',
                'action' => 'Wyślij teraz',
            ],
            'stock' => [
                'label' => 'Niski stan',
                'sub' => 'Na progu alertu lub poniżej',
                'action' => 'Uzupełnij',
            ],
            'returns' => [
                'label' => 'Prośby o zwrot',
                'sub' => 'Czekają na Twoją decyzję',
                'action' => 'Przejrzyj',
            ],
            'reviews' => [
                'label' => 'Opinie do zatwierdzenia',
                'sub' => 'Jeszcze niewidoczne w sklepie',
                'action' => 'Zatwierdź',
            ],
        ],

        'sales' => 'Sprzedaż',
        'period' => 'Okres',

        'ranges' => [
            'today' => 'Dziś',
            '7d' => '7 dni',
            '30d' => '30 dni',
        ],

        'range-words' => [
            'today' => 'dziś',
            '7d' => 'w 7 dni',
            '30d' => 'w 30 dni',
        ],

        'figures' => [
            'sales' => 'Sprzedaż :period',
            'orders' => 'Opłacone zamówienia',
            'average' => 'Średnie zamówienie',
            'customers' => 'Nowi klienci',
        ],

        'paid-only' => 'Liczone są tylko opłacone zamówienia. Nieopłacone są w Weryfikuj płatności.',
        'latest' => 'Najnowsze zamówienia',
        'all-orders' => 'Wszystkie zamówienia',
        'no-orders' => 'Brak zamówień.',
    ],
];
