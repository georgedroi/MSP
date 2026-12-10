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

    'orders' => [
        'title' => 'Comenzi',
        'subtitle' => 'Lucrează de la stânga la dreapta: verifică plata, expediază, gata.',
        'tabs-label' => 'Starea comenzii',

        'tabs' => [
            'to_verify' => 'Verifică plata',
            'to_ship' => 'De expediat',
            'shipping' => 'Expediate',
            'delivered' => 'Livrate',
            'returns' => 'Retururi',
            'awaiting_payment' => 'Neplătite',
            'failed_delivery' => 'Livrare eșuată',
            'all' => 'Toate',
        ],

        'search-label' => 'Caută comenzi',
        'search-placeholder' => 'Nr. comandă, nume, telefon sau AWB',
        'payment-label' => 'Metodă de plată',
        'payment-all' => 'Toate metodele de plată',
        'period-label' => 'Dată',

        'periods' => [
            'all' => 'Tot timpul',
            'today' => 'Azi',
            '7d' => 'Ultimele 7 zile',
            '30d' => 'Ultimele 30 de zile',
        ],

        'filter' => 'Filtrează',
        'clear-filters' => 'Șterge filtrele',

        'columns' => [
            'order' => 'Comandă',
            'customer' => 'Client',
            'total' => 'Total',
            'payment' => 'Plată',
            'status' => 'Stare',
            'action' => 'Acțiune',
        ],

        'select-all' => 'Selectează toate comenzile de pe pagină',
        'select-order' => 'Selectează comanda :order',
        'items' => ':count produse',
        'selected' => ':count selectate',
        'generate' => 'Generează AWB J&T',
        'generate-confirm' => 'Generezi AWB J&T pentru comenzile selectate? Fiecare AWB se taxează din contul curierului.',
        'print' => 'Tipărește etichete simple',
        'clear' => 'Șterge',

        'actions' => [
            'verify' => 'Verifică',
            'ship' => 'Expediază',
            'review' => 'Analizează',
            'view' => 'Vezi',
        ],

        'showing' => ':from–:to din :total',
        'empty' => 'Nicio comandă potrivită.',
        'previous' => 'Pagina anterioară',
        'next' => 'Pagina următoare',

        'labels' => [
            'title' => 'Etichete simple (:count)',
            'print' => 'Tipărește',
            'to' => 'Livrare către',
            'from' => 'De la',
            'phone' => 'Telefon',
            'order' => 'Comandă',
            'contents' => 'Conținut',
            'no-address' => 'Această comandă nu are adresă de livrare.',
        ],
    ],

    'order' => [
        'title' => 'Comanda #:order',
        'position' => 'Comanda :position din :total în această listă',
        'previous' => 'Comanda anterioară',
        'next' => 'Comanda următoare',
        'full-details' => 'Toate detaliile',
        'progress-label' => 'Progresul comenzii',
        'progress' => [
            'placed' => 'Plasată',
            'verified' => 'Plată verificată',
            'packed' => 'Ambalată',
            'shipped' => 'Expediată',
            'delivered' => 'Livrată',
        ],
        'verify' => [
            'title' => 'Au sosit :amount?',
            'search' => 'Caută referința în aplicația :method sau a băncii',
            'waiting' => 'Așteaptă de :time',
            'slip' => 'Dovadă de plată',
            'slip-status' => [
                'pending' => 'de verificat',
                'approved' => 'acceptată',
                'rejected' => 'trimisă înapoi',
            ],
            'received' => ':amount primit',
            'problem' => 'Problemă cu această plată…',
            'problem-note' => 'Ce nu e în regulă? Doar echipa vede această notă.',
            'problem-send' => 'Marchează ca problemă',
            'save-slip' => 'Salvează dovada',
            'slip-from-whatsapp' => 'Dovadă primită pe WhatsApp (JPG, PNG sau WEBP)',
            'remind' => 'Încă nu · trimite memento pe WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Ambalează',
            'help' => 'Bifează fiecare produs când intră în cutie. Cutie simplă, fără preț înăuntru.',
            'count' => ':done din :total produse ambalate.',
            'all' => 'Toate produsele ambalate.',
            'continue' => 'Ambalată · continuă',
        ],
        'ship' => [
            'title' => 'Expediază cu :carrier',
            'weight' => 'Greutate',
            'service' => 'Serviciu',
            'sender' => 'Expeditorul de pe etichetă',
            'weight-help' => 'Greutatea se adună din produse.',
            'generate' => 'Generează AWB și expediază',
            'manual' => 'Scrie AWB-ul din aplicația curierului',
            'awb' => 'Număr AWB',
            'save-awb' => 'Salvează AWB și expediază',
        ],
        'shipped' => [
            'title' => 'Expediată',
            'awb' => 'AWB',
            'reprint' => 'Tipărește eticheta simplă',
            'send-tracking' => 'Trimite urmărirea pe WhatsApp',
            'update' => 'Actualizare livrare',
            'note' => 'Notă (necesară la livrare eșuată)',
            'save' => 'Salvează',
        ],
        'delivered' => [
            'title' => 'Livrată',
        ],
        'other' => [
            'title' => 'Nimic de făcut aici',
            'help' => 'Această comandă nu folosește pașii de plată manuală. Deschide Toate detaliile pentru restul.',
        ],
        'items' => [
            'title' => 'Totalul comenzii',
            'subtotal' => 'Subtotal',
            'discount' => 'Voucher',
            'shipping' => 'Livrare',
            'total' => 'Total',
        ],
        'customer' => [
            'title' => 'Client',
            'orders' => ':count comandă|:count comenzi',
        ],
        'ship-to' => [
            'title' => 'Livrare către',
            'copy' => 'Copiază',
            'copied' => 'Copiat',
        ],
        'note' => [
            'title' => 'Notă internă',
            'placeholder' => 'Doar echipa vede această notă.',
            'save' => 'Salvează nota',
        ],
        'more' => [
            'title' => 'Mai multe acțiuni',
            'resend' => 'Retrimite instrucțiunile de plată pe WhatsApp',
            'full' => 'Rambursare, anulare, facturi și expedieri (toate detaliile)',
            'manager-help' => 'Pentru a schimba o comandă, anuleaz-o și plasează una nouă.',
            'need-manager' => 'Rambursările și anulările necesită un manager.',
        ],
        'hints' => [
            'verify' => 'Pasul 1 din 3 · verifică plata',
            'pack' => 'Pasul 2 din 3 · ambalează produsele',
            'ship' => 'Pasul 3 din 3 · expediază',
            'shipped' => 'Expediată · așteaptă livrarea',
            'delivered' => 'Comanda este gata',
            'other' => 'Vezi toate detaliile',
        ],
        'next-order' => 'Comanda următoare →',
    ],
];
