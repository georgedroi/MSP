<?php

return [
    [
        'key' => 'sales.workspace',
        'name' => 'admin::seller-workspace.title',
        'route' => [
            'admin.seller_workspace.overview',
            'admin.seller_workspace.home',
            'admin.seller_workspace.orders',
            'admin.seller_workspace.buyer_orders',
            'admin.seller_workspace.pulse',
            'admin.seller_workspace.shipping',
            'admin.seller_center.index',
        ],
        'sort' => 8,
    ], [
        'key' => 'sales.to_ship',
        'name' => 'admin::seller-workspace.pages.to_ship',
        'route' => [
            'admin.seller_workspace.to_ship',
            'admin.seller_workspace.to_ship.awb',
            'admin.seller_workspace.to_ship.generate',
            'admin.seller_workspace.to_ship.parcels.cancel',
            'admin.seller_workspace.to_ship.parcels.refresh',
            'admin.seller_workspace.to_ship.parcels.action',
            'admin.seller_workspace.to_ship.parcels.rebook',
            'admin.seller_workspace.to_ship.parcels.return',
            'admin.seller_workspace.to_ship.parcels.on_demand.quotes',
            'admin.seller_workspace.to_ship.parcels.on_demand',
            'admin.seller_workspace.to_ship.parcels.on_demand.cancel',
            'admin.seller_workspace.to_ship.parcels.report',
            'admin.seller_workspace.easyparcel.connect',
            'admin.seller_workspace.easyparcel.callback',
            'admin.seller_workspace.easyparcel.disconnect',
        ],
        'sort' => 8,
    ], [
        'key' => 'sales.tng_payments',
        'name' => 'admin::seller-workspace.pages.tng_payments',
        'route' => [
            'admin.seller_workspace.tng_payments',
            'admin.seller_workspace.tng_payments.confirm',
            'admin.seller_workspace.tng_payments.dismiss',
            'admin.seller_workspace.tng_payments.forwarder',
            'admin.seller_workspace.tng_payments.forwarder.revoke',
        ],
        'sort' => 8,
    ], [
        'key' => 'sales.rma.workspace',
        'name' => 'admin::seller-workspace.pages.returns',
        'route' => 'admin.seller_workspace.returns',
        'sort' => 8,
    ], [
        'key' => 'sales.invoices.workspace',
        'name' => 'admin::seller-workspace.pages.income',
        'route' => [
            'admin.seller_workspace.income',
            'admin.seller_workspace.fees',
        ],
        'sort' => 8,
    ], [
        'key' => 'sales.refunds.workspace',
        'name' => 'admin::seller-workspace.pages.refunds',
        'route' => 'admin.seller_workspace.refunds',
        'sort' => 8,
    ], [
        'key' => 'customers.customers.workspace',
        'name' => 'admin::seller-workspace.pages.customers',
        'route' => 'admin.seller_workspace.customers',
        'sort' => 8,
    ], [
        'key' => 'customers.reviews.workspace',
        'name' => 'admin::seller-workspace.pages.reviews',
        'route' => 'admin.seller_workspace.reviews',
        'sort' => 8,
    ], [
        'key' => 'catalog.products.workspace',
        'name' => 'admin::seller-workspace.pages.products',
        'route' => [
            'admin.seller_workspace.products',
            'admin.seller_workspace.product_views',
            'admin.seller_workspace.product_lifecycle',
            'admin.seller_center.products',
        ],
        'sort' => 8,
    ], [
        'key' => 'catalog.product_tags',
        'name' => 'admin::seller-workspace.pages.tags',
        'route' => [
            'admin.seller_workspace.tags',
            'admin.seller_workspace.tags.store',
            'admin.seller_workspace.tags.update',
            'admin.seller_workspace.tags.delete',
        ],
        'sort' => 9,
    ], [
        'key' => 'marketing.promotions.workspace',
        'name' => 'admin::seller-workspace.pages.promotions',
        'route' => 'admin.seller_workspace.promotions',
        'sort' => 8,
    ], [
        'key' => 'settings.workspace',
        'name' => 'admin::seller-workspace.pages.settings',
        'route' => 'admin.seller_workspace.settings',
        'sort' => 8,
    ],
];
