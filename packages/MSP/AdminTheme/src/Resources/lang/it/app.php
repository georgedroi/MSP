<?php

return [
    'menu' => [
        'label' => 'Menu amministrazione',
        'admin' => 'ADMIN',
        'badge' => ':count ordini da gestire',
        'view-store' => 'Vedi negozio',
        'sign-out' => 'Esci',

        'items' => [
            'today' => 'Oggi',
            'orders' => 'Ordini',
            'sales' => 'Dati di vendita',
            'products' => 'Prodotti',
            'customers' => 'Clienti',
            'promotions' => 'Promozioni',
            'finance' => 'Finanze',
            'settings' => 'Impostazioni',
        ],

        'links' => [
            'today' => 'Oggi',
            'all-orders' => 'Tutti gli ordini',
            'verify-payments' => 'Verifica pagamenti',
            'to-ship' => 'Da spedire (J&T)',
            'shipping' => 'Spedizioni',
            'returns' => 'Resi',
            'sales-figures' => 'Dati di vendita',
            'all-products' => 'Tutti i prodotti',
            'add-product' => 'Aggiungi prodotto',
            'tags' => 'Etichette prodotto',
            'all-customers' => 'Tutti i clienti',
            'reviews' => 'Recensioni',
            'vouchers' => 'Buoni sconto',
            'sale-prices' => 'Prezzi scontati',
            'income' => 'Entrate',
            'refunds' => 'Rimborsi',
            'fees' => 'Spese di spedizione',
            'store-settings' => 'Impostazioni negozio',
            'team' => 'Team',
            'roles' => 'Ruoli',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Buongiorno. Ecco cosa ti aspetta oggi.',
            'afternoon' => 'Buon pomeriggio. Ecco cosa ti aspetta oggi.',
            'evening' => 'Buonasera. Ecco cosa ti aspetta oggi.',
        ],

        'add-product' => '+ Aggiungi prodotto',
        'new-voucher' => '+ Nuovo buono',
        'attention' => 'Richiede la tua attenzione',
        'all-clear' => 'Tutto in ordine',

        'tasks' => [
            'verify' => [
                'label' => 'Verifica pagamenti',
                'sub' => 'DuitNow · TnG · bonifico bancario',
                'action' => 'Controlla pagamenti',
            ],
            'ship' => [
                'label' => 'Pronti da spedire',
                'sub' => 'Pagati, in attesa dell\'AWB J&T',
                'action' => 'Spedisci ora',
            ],
            'stock' => [
                'label' => 'Scorte basse',
                'sub' => 'Alla soglia di avviso o sotto',
                'action' => 'Riordina',
            ],
            'returns' => [
                'label' => 'Richieste di reso',
                'sub' => 'In attesa della tua decisione',
                'action' => 'Esamina',
            ],
            'reviews' => [
                'label' => 'Recensioni da approvare',
                'sub' => 'Non ancora visibili nel negozio',
                'action' => 'Approva',
            ],
        ],

        'sales' => 'Vendite',
        'period' => 'Periodo',

        'ranges' => [
            'today' => 'Oggi',
            '7d' => '7 giorni',
            '30d' => '30 giorni',
        ],

        'range-words' => [
            'today' => 'oggi',
            '7d' => 'in 7 giorni',
            '30d' => 'in 30 giorni',
        ],

        'figures' => [
            'sales' => 'Vendite :period',
            'orders' => 'Ordini pagati',
            'average' => 'Ordine medio',
            'customers' => 'Nuovi clienti',
        ],

        'paid-only' => 'Conta solo gli ordini pagati. Quelli non pagati sono in Verifica pagamenti.',
        'latest' => 'Ultimi ordini',
        'all-orders' => 'Tutti gli ordini',
        'no-orders' => 'Ancora nessun ordine.',
    ],

    'orders' => [
        'title' => 'Ordini',
        'subtitle' => 'Lavora da sinistra a destra: verifica il pagamento, spedisci, fatto.',
        'tabs-label' => 'Stato ordine',

        'tabs' => [
            'to_verify' => 'Verifica pagamento',
            'to_ship' => 'Da spedire',
            'shipping' => 'Spediti',
            'delivered' => 'Consegnati',
            'returns' => 'Resi',
            'awaiting_payment' => 'Non pagati',
            'failed_delivery' => 'Consegna fallita',
            'all' => 'Tutti',
        ],

        'search-label' => 'Cerca ordini',
        'search-placeholder' => 'N. ordine, nome, telefono o AWB',
        'payment-label' => 'Metodo di pagamento',
        'payment-all' => 'Tutti i metodi di pagamento',
        'period-label' => 'Data',

        'periods' => [
            'all' => 'Sempre',
            'today' => 'Oggi',
            '7d' => 'Ultimi 7 giorni',
            '30d' => 'Ultimi 30 giorni',
        ],

        'filter' => 'Filtra',
        'clear-filters' => 'Cancella filtri',

        'columns' => [
            'order' => 'Ordine',
            'customer' => 'Cliente',
            'total' => 'Totale',
            'payment' => 'Pagamento',
            'status' => 'Stato',
            'action' => 'Azione',
        ],

        'select-all' => 'Seleziona tutti gli ordini della pagina',
        'select-order' => 'Seleziona l\'ordine :order',
        'items' => ':count articoli',
        'selected' => ':count selezionati',
        'generate' => 'Genera AWB J&T',
        'generate-confirm' => 'Generare gli AWB J&T per gli ordini selezionati? Ogni AWB viene addebitato sull\'account del corriere.',
        'print' => 'Stampa etichette semplici',
        'clear' => 'Annulla',

        'actions' => [
            'verify' => 'Verifica',
            'ship' => 'Spedisci',
            'review' => 'Esamina',
            'view' => 'Vedi',
        ],

        'showing' => ':from–:to di :total',
        'empty' => 'Nessun ordine corrisponde.',
        'previous' => 'Pagina precedente',
        'next' => 'Pagina successiva',

        'labels' => [
            'title' => 'Etichette semplici (:count)',
            'print' => 'Stampa',
            'to' => 'Spedire a',
            'from' => 'Da',
            'phone' => 'Telefono',
            'order' => 'Ordine',
            'contents' => 'Contenuto',
            'no-address' => 'Questo ordine non ha un indirizzo di spedizione.',
        ],
    ],
];
