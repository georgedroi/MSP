<?php

return [
    'menu' => [
        'label' => 'Menú d\'administració',
        'admin' => 'ADMIN',
        'badge' => ':count comandes necessiten acció',
        'view-store' => 'Veure la botiga',
        'sign-out' => 'Tanca la sessió',

        'items' => [
            'today' => 'Avui',
            'orders' => 'Comandes',
            'sales' => 'Xifres de vendes',
            'products' => 'Productes',
            'customers' => 'Clients',
            'promotions' => 'Promocions',
            'finance' => 'Finances',
            'settings' => 'Configuració',
        ],

        'links' => [
            'today' => 'Avui',
            'all-orders' => 'Totes les comandes',
            'verify-payments' => 'Verificar pagaments',
            'to-ship' => 'Per enviar (J&T)',
            'shipping' => 'Enviaments',
            'returns' => 'Devolucions',
            'sales-figures' => 'Xifres de vendes',
            'all-products' => 'Tots els productes',
            'add-product' => 'Afegeix producte',
            'tags' => 'Etiquetes de producte',
            'all-customers' => 'Tots els clients',
            'reviews' => 'Ressenyes',
            'vouchers' => 'Vals',
            'sale-prices' => 'Preus rebaixats',
            'income' => 'Ingressos',
            'refunds' => 'Reemborsaments',
            'fees' => 'Despeses d\'enviament',
            'store-settings' => 'Configuració de la botiga',
            'team' => 'Equip',
            'roles' => 'Rols',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Bon dia. Això és el que et necessita avui.',
            'afternoon' => 'Bona tarda. Això és el que et necessita avui.',
            'evening' => 'Bon vespre. Això és el que et necessita avui.',
        ],

        'add-product' => '+ Afegeix producte',
        'new-voucher' => '+ Nou val',
        'attention' => 'Necessita la teva atenció',
        'all-clear' => 'Tot al dia',

        'tasks' => [
            'verify' => [
                'label' => 'Verificar pagaments',
                'sub' => 'DuitNow · TnG · transferència bancària',
                'action' => 'Revisa els pagaments',
            ],
            'ship' => [
                'label' => 'A punt per enviar',
                'sub' => 'Pagat, esperant l\'AWB de J&T',
                'action' => 'Envia ara',
            ],
            'stock' => [
                'label' => 'Estoc baix',
                'sub' => 'Al llindar d\'avís o per sota',
                'action' => 'Reposa',
            ],
            'returns' => [
                'label' => 'Sol·licituds de devolució',
                'sub' => 'Esperant la teva decisió',
                'action' => 'Revisa',
            ],
            'reviews' => [
                'label' => 'Ressenyes per aprovar',
                'sub' => 'Encara no es mostren a la botiga',
                'action' => 'Aprova',
            ],
        ],

        'sales' => 'Vendes',
        'period' => 'Període',

        'ranges' => [
            'today' => 'Avui',
            '7d' => '7 dies',
            '30d' => '30 dies',
        ],

        'range-words' => [
            'today' => 'avui',
            '7d' => 'en 7 dies',
            '30d' => 'en 30 dies',
        ],

        'figures' => [
            'sales' => 'Vendes :period',
            'orders' => 'Comandes pagades',
            'average' => 'Comanda mitjana',
            'customers' => 'Clients nous',
        ],

        'paid-only' => 'Només compta comandes pagades. Les no pagades són a Verificar pagaments.',
        'latest' => 'Últimes comandes',
        'all-orders' => 'Totes les comandes',
        'no-orders' => 'Encara no hi ha comandes.',
    ],

    'orders' => [
        'title' => 'Comandes',
        'subtitle' => 'Treballa d\'esquerra a dreta: verifica el pagament, envia, fet.',
        'tabs-label' => 'Estat de la comanda',

        'tabs' => [
            'to_verify' => 'Verificar pagament',
            'to_ship' => 'Per enviar',
            'shipping' => 'Enviades',
            'delivered' => 'Lliurades',
            'returns' => 'Devolucions',
            'awaiting_payment' => 'No pagades',
            'failed_delivery' => 'Lliurament fallit',
            'all' => 'Totes',
        ],

        'search-label' => 'Cerca comandes',
        'search-placeholder' => 'Núm. de comanda, nom, telèfon o AWB',
        'payment-label' => 'Mètode de pagament',
        'payment-all' => 'Tots els mètodes de pagament',
        'period-label' => 'Data',

        'periods' => [
            'all' => 'Tot el temps',
            'today' => 'Avui',
            '7d' => 'Últims 7 dies',
            '30d' => 'Últims 30 dies',
        ],

        'filter' => 'Filtra',
        'clear-filters' => 'Esborra els filtres',

        'columns' => [
            'order' => 'Comanda',
            'customer' => 'Client',
            'total' => 'Total',
            'payment' => 'Pagament',
            'status' => 'Estat',
            'action' => 'Acció',
        ],

        'select-all' => 'Selecciona totes les comandes d\'aquesta pàgina',
        'select-order' => 'Selecciona la comanda :order',
        'items' => ':count articles',
        'selected' => ':count seleccionades',
        'generate' => 'Genera l\'AWB de J&T',
        'generate-confirm' => 'Generar AWB de J&T per a les comandes seleccionades? Cada AWB es cobra al compte del transportista.',
        'print' => 'Imprimeix etiquetes simples',
        'clear' => 'Esborra',

        'actions' => [
            'verify' => 'Verifica',
            'ship' => 'Envia',
            'review' => 'Revisa',
            'view' => 'Mostra',
        ],

        'showing' => 'Mostrant :from–:to de :total',
        'empty' => 'Cap comanda coincideix.',
        'previous' => 'Pàgina anterior',
        'next' => 'Pàgina següent',

        'labels' => [
            'title' => 'Etiquetes simples (:count)',
            'print' => 'Imprimeix',
            'to' => 'Enviar a',
            'from' => 'De',
            'phone' => 'Telèfon',
            'order' => 'Comanda',
            'contents' => 'Contingut',
            'no-address' => 'Aquesta comanda no té adreça d\'enviament.',
        ],
    ],

    'order' => [
        'title' => 'Comanda #:order',
        'position' => 'Comanda :position de :total en aquesta llista',
        'previous' => 'Comanda anterior',
        'next' => 'Comanda següent',
        'full-details' => 'Detalls complets',
        'progress-label' => 'Progrés de la comanda',
        'progress' => [
            'placed' => 'Feta',
            'verified' => 'Pagament verificat',
            'packed' => 'Empaquetada',
            'shipped' => 'Enviada',
            'delivered' => 'Lliurada',
        ],
        'verify' => [
            'title' => 'Ha arribat :amount?',
            'search' => 'Cerca a l\'app de :method o del banc la referència',
            'waiting' => 'Esperant :time',
            'slip' => 'Comprovant de pagament',
            'slip-status' => [
                'pending' => 'pendent de revisar',
                'approved' => 'acceptat',
                'rejected' => 'retornat',
            ],
            'received' => ':amount rebut',
            'problem' => 'Problema amb aquest pagament…',
            'problem-note' => 'Què passa? Només el personal veu aquesta nota.',
            'problem-send' => 'Marca com a problema',
            'save-slip' => 'Desa el comprovant',
            'slip-from-whatsapp' => 'Comprovant rebut per WhatsApp (JPG, PNG o WEBP)',
            'remind' => 'Encara no · envia un recordatori per WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Empaqueta-la',
            'help' => 'Marca cada article quan entri a la caixa. Caixa neutra, sense preus a dins.',
            'count' => ':done de :total articles empaquetats.',
            'all' => 'Tots els articles empaquetats.',
            'continue' => 'Empaquetada · continua',
        ],
        'ship' => [
            'title' => 'Envia amb :carrier',
            'weight' => 'Pes',
            'service' => 'Servei',
            'sender' => 'Remitent a l\'etiqueta',
            'weight-help' => 'El pes se suma a partir dels productes.',
            'generate' => 'Genera l\'AWB i envia',
            'manual' => 'Escriu l\'AWB de l\'app del transportista',
            'awb' => 'Número d\'AWB',
            'save-awb' => 'Desa l\'AWB i envia',
        ],
        'shipped' => [
            'title' => 'Enviada',
            'awb' => 'AWB',
            'reprint' => 'Imprimeix l\'etiqueta simple',
            'send-tracking' => 'Envia el seguiment per WhatsApp',
            'update' => 'Actualització del lliurament',
            'note' => 'Nota (cal si el lliurament falla)',
            'save' => 'Desa l\'actualització',
        ],
        'delivered' => [
            'title' => 'Lliurada',
        ],
        'other' => [
            'title' => 'Res a fer aquí',
            'help' => 'Aquesta comanda no fa servir els passos de pagament manual. Obre els Detalls complets per a la resta.',
        ],
        'items' => [
            'title' => 'Total de la comanda',
            'subtotal' => 'Subtotal',
            'discount' => 'Val',
            'shipping' => 'Enviament',
            'total' => 'Total',
        ],
        'customer' => [
            'title' => 'Client',
            'orders' => ':count comanda|:count comandes',
        ],
        'ship-to' => [
            'title' => 'Enviar a',
            'copy' => 'Copia',
            'copied' => 'Copiat',
        ],
        'note' => [
            'title' => 'Nota interna',
            'placeholder' => 'Només el personal veu aquesta nota.',
            'save' => 'Desa la nota',
        ],
        'more' => [
            'title' => 'Més accions',
            'resend' => 'Reenvia les instruccions de pagament per WhatsApp',
            'full' => 'Reemborsament, cancel·lació, factures i enviaments (detalls complets)',
            'manager-help' => 'Per canviar una comanda, cancel·la-la i fes-ne una de nova.',
            'need-manager' => 'Els reemborsaments i les cancel·lacions necessiten un gerent.',
        ],
        'hints' => [
            'verify' => 'Pas 1 de 3 · comprova el pagament',
            'pack' => 'Pas 2 de 3 · empaqueta els articles',
            'ship' => 'Pas 3 de 3 · envia-la',
            'shipped' => 'Enviada · esperant el lliurament',
            'delivered' => 'Aquesta comanda està llesta',
            'other' => 'Vegeu els detalls complets',
        ],
        'next-order' => 'Comanda següent →',
    ],
];
