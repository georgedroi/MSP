<?php

return [
    'menu' => [
        'label' => 'Menú de administración',
        'admin' => 'ADMIN',
        'badge' => ':count pedidos requieren acción',
        'view-store' => 'Ver tienda',
        'sign-out' => 'Cerrar sesión',

        'items' => [
            'today' => 'Hoy',
            'orders' => 'Pedidos',
            'sales' => 'Cifras de ventas',
            'products' => 'Productos',
            'customers' => 'Clientes',
            'promotions' => 'Promociones',
            'finance' => 'Finanzas',
            'settings' => 'Ajustes',
        ],

        'links' => [
            'today' => 'Hoy',
            'all-orders' => 'Todos los pedidos',
            'verify-payments' => 'Verificar pagos',
            'to-ship' => 'Por enviar (J&T)',
            'shipping' => 'Envíos',
            'returns' => 'Devoluciones',
            'sales-figures' => 'Cifras de ventas',
            'all-products' => 'Todos los productos',
            'add-product' => 'Añadir producto',
            'tags' => 'Etiquetas de producto',
            'all-customers' => 'Todos los clientes',
            'reviews' => 'Reseñas',
            'vouchers' => 'Cupones',
            'sale-prices' => 'Precios rebajados',
            'income' => 'Ingresos',
            'refunds' => 'Reembolsos',
            'fees' => 'Gastos de envío',
            'store-settings' => 'Ajustes de la tienda',
            'team' => 'Equipo',
            'roles' => 'Roles',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Buenos días. Esto es lo que te necesita hoy.',
            'afternoon' => 'Buenas tardes. Esto es lo que te necesita hoy.',
            'evening' => 'Buenas noches. Esto es lo que te necesita hoy.',
        ],

        'add-product' => '+ Añadir producto',
        'new-voucher' => '+ Nuevo cupón',
        'attention' => 'Necesita tu atención',
        'all-clear' => 'Todo al día',

        'tasks' => [
            'verify' => [
                'label' => 'Verificar pagos',
                'sub' => 'DuitNow · TnG · transferencia bancaria',
                'action' => 'Revisar pagos',
            ],
            'ship' => [
                'label' => 'Listo para enviar',
                'sub' => 'Pagado, esperando el AWB de J&T',
                'action' => 'Enviar ahora',
            ],
            'stock' => [
                'label' => 'Poco stock',
                'sub' => 'En el nivel de aviso o por debajo',
                'action' => 'Reponer',
            ],
            'returns' => [
                'label' => 'Solicitudes de devolución',
                'sub' => 'Esperando tu decisión',
                'action' => 'Revisar',
            ],
            'reviews' => [
                'label' => 'Reseñas por aprobar',
                'sub' => 'Aún no se muestran en la tienda',
                'action' => 'Aprobar',
            ],
        ],

        'sales' => 'Ventas',
        'period' => 'Periodo',

        'ranges' => [
            'today' => 'Hoy',
            '7d' => '7 días',
            '30d' => '30 días',
        ],

        'range-words' => [
            'today' => 'hoy',
            '7d' => 'en 7 días',
            '30d' => 'en 30 días',
        ],

        'figures' => [
            'sales' => 'Ventas :period',
            'orders' => 'Pedidos pagados',
            'average' => 'Pedido medio',
            'customers' => 'Clientes nuevos',
        ],

        'paid-only' => 'Solo cuenta pedidos pagados. Los no pagados están en Verificar pagos.',
        'latest' => 'Últimos pedidos',
        'all-orders' => 'Todos los pedidos',
        'no-orders' => 'Aún no hay pedidos.',
    ],

    'orders' => [
        'title' => 'Pedidos',
        'subtitle' => 'Trabaja de izquierda a derecha: verifica el pago, envía, listo.',
        'tabs-label' => 'Estado del pedido',

        'tabs' => [
            'to_verify' => 'Verificar pago',
            'to_ship' => 'Por enviar',
            'shipping' => 'Enviados',
            'delivered' => 'Entregados',
            'returns' => 'Devoluciones',
            'awaiting_payment' => 'Sin pagar',
            'failed_delivery' => 'Entrega fallida',
            'all' => 'Todos',
        ],

        'search-label' => 'Buscar pedidos',
        'search-placeholder' => 'N.º de pedido, nombre, teléfono o AWB',
        'payment-label' => 'Método de pago',
        'payment-all' => 'Todos los métodos de pago',
        'period-label' => 'Fecha',

        'periods' => [
            'all' => 'Todo el tiempo',
            'today' => 'Hoy',
            '7d' => 'Últimos 7 días',
            '30d' => 'Últimos 30 días',
        ],

        'filter' => 'Filtrar',
        'clear-filters' => 'Borrar filtros',

        'columns' => [
            'order' => 'Pedido',
            'customer' => 'Cliente',
            'total' => 'Total',
            'payment' => 'Pago',
            'status' => 'Estado',
            'action' => 'Acción',
        ],

        'select-all' => 'Seleccionar todos los pedidos de esta página',
        'select-order' => 'Seleccionar pedido :order',
        'items' => ':count artículos',
        'selected' => ':count seleccionados',
        'generate' => 'Generar AWB de J&T',
        'generate-confirm' => '¿Generar AWB de J&T para los pedidos seleccionados? Cada AWB se cobra a la cuenta del transportista.',
        'print' => 'Imprimir etiquetas simples',
        'clear' => 'Quitar',

        'actions' => [
            'verify' => 'Verificar',
            'ship' => 'Enviar',
            'review' => 'Revisar',
            'view' => 'Ver',
        ],

        'showing' => 'Mostrando :from–:to de :total',
        'empty' => 'Ningún pedido coincide.',
        'previous' => 'Página anterior',
        'next' => 'Página siguiente',

        'labels' => [
            'title' => 'Etiquetas simples (:count)',
            'print' => 'Imprimir',
            'to' => 'Enviar a',
            'from' => 'De',
            'phone' => 'Teléfono',
            'order' => 'Pedido',
            'contents' => 'Contenido',
            'no-address' => 'Este pedido no tiene dirección de envío.',
        ],
    ],
];
