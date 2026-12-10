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

    'orders' => [
        'title' => 'Zamówienia',
        'subtitle' => 'Pracuj od lewej do prawej: weryfikacja płatności, wysyłka, gotowe.',
        'tabs-label' => 'Status zamówienia',

        'tabs' => [
            'to_verify' => 'Weryfikuj płatność',
            'to_ship' => 'Do wysyłki',
            'shipping' => 'Wysłane',
            'delivered' => 'Dostarczone',
            'returns' => 'Zwroty',
            'awaiting_payment' => 'Nieopłacone',
            'failed_delivery' => 'Nieudana dostawa',
            'all' => 'Wszystkie',
        ],

        'search-label' => 'Szukaj zamówień',
        'search-placeholder' => 'Nr zamówienia, nazwisko, telefon lub AWB',
        'payment-label' => 'Metoda płatności',
        'payment-all' => 'Wszystkie metody płatności',
        'period-label' => 'Data',

        'periods' => [
            'all' => 'Cały okres',
            'today' => 'Dziś',
            '7d' => 'Ostatnie 7 dni',
            '30d' => 'Ostatnie 30 dni',
        ],

        'filter' => 'Filtruj',
        'clear-filters' => 'Wyczyść filtry',

        'columns' => [
            'order' => 'Zamówienie',
            'customer' => 'Klient',
            'total' => 'Suma',
            'payment' => 'Płatność',
            'status' => 'Status',
            'action' => 'Akcja',
        ],

        'select-all' => 'Zaznacz wszystkie zamówienia na tej stronie',
        'select-order' => 'Zaznacz zamówienie :order',
        'items' => 'Pozycje: :count',
        'selected' => 'Zaznaczono: :count',
        'generate' => 'Utwórz AWB J&T',
        'generate-confirm' => 'Utworzyć AWB J&T dla zaznaczonych zamówień? Każdy AWB jest pobierany z konta kuriera.',
        'print' => 'Drukuj proste etykiety',
        'clear' => 'Wyczyść',

        'actions' => [
            'verify' => 'Weryfikuj',
            'ship' => 'Wyślij',
            'review' => 'Sprawdź',
            'view' => 'Zobacz',
        ],

        'showing' => ':from–:to z :total',
        'empty' => 'Brak pasujących zamówień.',
        'previous' => 'Poprzednia strona',
        'next' => 'Następna strona',

        'labels' => [
            'title' => 'Proste etykiety (:count)',
            'print' => 'Drukuj',
            'to' => 'Odbiorca',
            'from' => 'Nadawca',
            'phone' => 'Telefon',
            'order' => 'Zamówienie',
            'contents' => 'Zawartość',
            'no-address' => 'To zamówienie nie ma adresu dostawy.',
        ],
    ],

    'order' => [
        'title' => 'Zamówienie #:order',
        'position' => 'Zamówienie :position z :total na tej liście',
        'previous' => 'Poprzednie zamówienie',
        'next' => 'Następne zamówienie',
        'full-details' => 'Pełne szczegóły',
        'progress-label' => 'Postęp zamówienia',
        'progress' => [
            'placed' => 'Złożone',
            'verified' => 'Płatność sprawdzona',
            'packed' => 'Spakowane',
            'shipped' => 'Wysłane',
            'delivered' => 'Dostarczone',
        ],
        'verify' => [
            'title' => 'Czy :amount dotarło?',
            'search' => 'Wyszukaj referencję w aplikacji :method lub banku',
            'waiting' => 'Czeka :time',
            'slip' => 'Potwierdzenie płatności',
            'slip-status' => [
                'pending' => 'czeka na sprawdzenie',
                'approved' => 'przyjęte',
                'rejected' => 'odesłane',
            ],
            'received' => 'Otrzymano :amount',
            'problem' => 'Problem z tą płatnością…',
            'problem-note' => 'Co jest nie tak? Tę notatkę widzi tylko zespół.',
            'problem-send' => 'Oznacz jako problem',
            'save-slip' => 'Zapisz potwierdzenie',
            'slip-from-whatsapp' => 'Potwierdzenie z WhatsApp (JPG, PNG lub WEBP)',
            'remind' => 'Jeszcze nie · wyślij przypomnienie WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Spakuj',
            'help' => 'Zaznacz każdy produkt, gdy trafi do pudełka. Zwykłe pudełko, bez ceny w środku.',
            'count' => 'Spakowano :done z :total.',
            'all' => 'Wszystko spakowane.',
            'continue' => 'Spakowane · dalej',
        ],
        'ship' => [
            'title' => 'Wyślij przez :carrier',
            'weight' => 'Waga',
            'service' => 'Usługa',
            'sender' => 'Nadawca na etykiecie',
            'weight-help' => 'Waga jest sumowana z produktów.',
            'generate' => 'Utwórz AWB i wyślij',
            'manual' => 'Wpisz AWB z aplikacji kuriera',
            'awb' => 'Numer AWB',
            'save-awb' => 'Zapisz AWB i wyślij',
        ],
        'shipped' => [
            'title' => 'Wysłane',
            'awb' => 'AWB',
            'reprint' => 'Drukuj prostą etykietę',
            'send-tracking' => 'Wyślij śledzenie przez WhatsApp',
            'update' => 'Status dostawy',
            'note' => 'Notatka (wymagana przy nieudanej dostawie)',
            'save' => 'Zapisz status',
        ],
        'delivered' => [
            'title' => 'Dostarczone',
        ],
        'other' => [
            'title' => 'Nic do zrobienia',
            'help' => 'To zamówienie nie korzysta z ręcznych kroków płatności. Resztę znajdziesz w Pełnych szczegółach.',
        ],
        'items' => [
            'title' => 'Suma zamówienia',
            'subtotal' => 'Suma częściowa',
            'discount' => 'Kupon',
            'shipping' => 'Dostawa',
            'total' => 'Razem',
        ],
        'customer' => [
            'title' => 'Klient',
            'orders' => 'Zamówienia: :count',
        ],
        'ship-to' => [
            'title' => 'Adres dostawy',
            'copy' => 'Kopiuj',
            'copied' => 'Skopiowano',
        ],
        'note' => [
            'title' => 'Notatka wewnętrzna',
            'placeholder' => 'Tę notatkę widzi tylko zespół.',
            'save' => 'Zapisz notatkę',
        ],
        'more' => [
            'title' => 'Więcej działań',
            'resend' => 'Wyślij ponownie instrukcje płatności przez WhatsApp',
            'full' => 'Zwrot, anulowanie, faktury i przesyłki (pełne szczegóły)',
            'manager-help' => 'Aby zmienić zamówienie, anuluj je i złóż nowe.',
            'need-manager' => 'Zwroty i anulowanie wymagają kierownika.',
        ],
        'hints' => [
            'verify' => 'Krok 1 z 3 · sprawdź płatność',
            'pack' => 'Krok 2 z 3 · spakuj produkty',
            'ship' => 'Krok 3 z 3 · wyślij',
            'shipped' => 'Wysłane · czeka na dostawę',
            'delivered' => 'To zamówienie jest gotowe',
            'other' => 'Zobacz pełne szczegóły',
        ],
        'next-order' => 'Następne zamówienie →',
    ],
];
