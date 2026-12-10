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

    'order' => [
        'title' => 'Ordine #:order',
        'position' => 'Ordine :position di :total in questo elenco',
        'previous' => 'Ordine precedente',
        'next' => 'Ordine successivo',
        'full-details' => 'Tutti i dettagli',
        'progress-label' => 'Avanzamento ordine',
        'progress' => [
            'placed' => 'Effettuato',
            'verified' => 'Pagamento verificato',
            'packed' => 'Imballato',
            'shipped' => 'Spedito',
            'delivered' => 'Consegnato',
        ],
        'verify' => [
            'title' => ':amount è arrivato?',
            'search' => 'Cerca il riferimento nell\'app :method o della banca',
            'waiting' => 'In attesa da :time',
            'slip' => 'Ricevuta di pagamento',
            'slip-status' => [
                'pending' => 'da controllare',
                'approved' => 'accettata',
                'rejected' => 'rimandata',
            ],
            'received' => ':amount ricevuto',
            'problem' => 'Problema con questo pagamento…',
            'problem-note' => 'Cosa non va? Solo lo staff vede questa nota.',
            'problem-send' => 'Segna come problema',
            'save-slip' => 'Salva ricevuta',
            'slip-from-whatsapp' => 'Ricevuta arrivata su WhatsApp (JPG, PNG o WEBP)',
            'remind' => 'Non ancora · invia promemoria WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Imballa',
            'help' => 'Spunta ogni articolo quando entra nella scatola. Scatola neutra, nessun prezzo dentro.',
            'count' => ':done di :total articoli imballati.',
            'all' => 'Tutti gli articoli imballati.',
            'continue' => 'Imballato · continua',
        ],
        'ship' => [
            'title' => 'Spedisci con :carrier',
            'weight' => 'Peso',
            'service' => 'Servizio',
            'sender' => 'Mittente sull\'etichetta',
            'weight-help' => 'Il peso è sommato dai prodotti.',
            'generate' => 'Genera AWB e spedisci',
            'manual' => 'Scrivi invece l\'AWB dall\'app del corriere',
            'awb' => 'Numero AWB',
            'save-awb' => 'Salva AWB e spedisci',
        ],
        'shipped' => [
            'title' => 'Spedito',
            'awb' => 'AWB',
            'reprint' => 'Stampa etichetta semplice',
            'send-tracking' => 'Invia tracking su WhatsApp',
            'update' => 'Aggiornamento consegna',
            'note' => 'Nota (necessaria se la consegna fallisce)',
            'save' => 'Salva aggiornamento',
        ],
        'delivered' => [
            'title' => 'Consegnato',
        ],
        'other' => [
            'title' => 'Niente da fare qui',
            'help' => 'Questo ordine non usa i passaggi di pagamento manuale. Apri Tutti i dettagli per il resto.',
        ],
        'items' => [
            'title' => 'Totale ordine',
            'subtotal' => 'Subtotale',
            'discount' => 'Buono',
            'shipping' => 'Spedizione',
            'total' => 'Totale',
        ],
        'customer' => [
            'title' => 'Cliente',
            'orders' => ':count ordine|:count ordini',
        ],
        'ship-to' => [
            'title' => 'Spedire a',
            'copy' => 'Copia',
            'copied' => 'Copiato',
        ],
        'note' => [
            'title' => 'Nota interna',
            'placeholder' => 'Solo lo staff vede questa nota.',
            'save' => 'Salva nota',
        ],
        'more' => [
            'title' => 'Altre azioni',
            'resend' => 'Reinvia le istruzioni di pagamento su WhatsApp',
            'full' => 'Rimborso, annullamento, fatture e spedizioni (tutti i dettagli)',
            'manager-help' => 'Per cambiare un ordine, annullalo e creane uno nuovo.',
            'need-manager' => 'Rimborsi e annullamenti richiedono un manager.',
        ],
        'hints' => [
            'verify' => 'Passo 1 di 3 · controlla il pagamento',
            'pack' => 'Passo 2 di 3 · imballa gli articoli',
            'ship' => 'Passo 3 di 3 · spedisci',
            'shipped' => 'Spedito · in attesa di consegna',
            'delivered' => 'Questo ordine è completato',
            'other' => 'Vedi tutti i dettagli',
        ],
        'next-order' => 'Ordine successivo →',
    ],
];
