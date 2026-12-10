<?php

return [
    'menu' => [
        'label' => 'Admin menu',
        'admin' => 'ADMIN',
        'badge' => ':count orders need action',
        'view-store' => 'View store',
        'sign-out' => 'Sign out',

        'items' => [
            'today' => 'Today',
            'orders' => 'Orders',
            'sales' => 'Sales figures',
            'products' => 'Products',
            'customers' => 'Customers',
            'promotions' => 'Promotions',
            'finance' => 'Finance',
            'settings' => 'Settings',
        ],

        'links' => [
            'today' => 'Today',
            'all-orders' => 'All orders',
            'verify-payments' => 'Verify payments',
            'to-ship' => 'To ship (J&T)',
            'shipping' => 'Shipping',
            'returns' => 'Returns',
            'sales-figures' => 'Sales figures',
            'all-products' => 'All products',
            'add-product' => 'Add product',
            'tags' => 'Product tags',
            'all-customers' => 'All customers',
            'reviews' => 'Reviews',
            'vouchers' => 'Vouchers',
            'sale-prices' => 'Sale prices',
            'income' => 'Income',
            'refunds' => 'Refunds',
            'fees' => 'Shipping fees',
            'store-settings' => 'Store settings',
            'team' => 'Team',
            'roles' => 'Roles',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Good morning. Here\'s what needs you today.',
            'afternoon' => 'Good afternoon. Here\'s what needs you today.',
            'evening' => 'Good evening. Here\'s what needs you today.',
        ],

        'add-product' => '+ Add product',
        'new-voucher' => '+ New voucher',
        'attention' => 'Needs your attention',
        'all-clear' => 'All clear',

        'tasks' => [
            'verify' => [
                'label' => 'Verify payments',
                'sub' => 'DuitNow · TnG · bank transfer',
                'action' => 'Check payments',
            ],
            'ship' => [
                'label' => 'Ready to ship',
                'sub' => 'Paid, waiting for J&T AWB',
                'action' => 'Ship now',
            ],
            'stock' => [
                'label' => 'Low stock',
                'sub' => 'At or below the alert level',
                'action' => 'Restock',
            ],
            'returns' => [
                'label' => 'Return requests',
                'sub' => 'Waiting for your decision',
                'action' => 'Review',
            ],
            'reviews' => [
                'label' => 'Reviews to approve',
                'sub' => 'Not shown in store yet',
                'action' => 'Approve',
            ],
        ],

        'sales' => 'Sales',
        'period' => 'Period',

        'ranges' => [
            'today' => 'Today',
            '7d' => '7 days',
            '30d' => '30 days',
        ],

        'range-words' => [
            'today' => 'today',
            '7d' => 'in 7 days',
            '30d' => 'in 30 days',
        ],

        'figures' => [
            'sales' => 'Sales :period',
            'orders' => 'Paid orders',
            'average' => 'Average order',
            'customers' => 'New customers',
        ],

        'paid-only' => 'Counts paid orders only. Unpaid orders are under Verify payments.',
        'latest' => 'Latest orders',
        'all-orders' => 'All orders',
        'no-orders' => 'No orders yet.',
    ],
];
