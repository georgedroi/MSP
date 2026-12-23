<?php

return [
    [
        'key' => 'sales.orders.workflow',
        'name' => 'admin::order-status.management',
        'route' => [
            'admin.sales.orders.receipt.whatsapp',
            'admin.sales.orders.workflow.update',
            'admin.sales.orders.void',
            'admin.sales.orders.awb.upload',
            'admin.sales.orders.awb.print',
            'admin.sales.orders.awb.image',
            'admin.msp_studio.orders.labels',
            'admin.msp_studio.orders.packing_list',
            'admin.msp_studio.payments',
            'admin.sales.receipts.approve',
            'admin.sales.receipts.reject',
            'admin.sales.receipts.view',
        ],
        'sort' => 6,
    ],
];
