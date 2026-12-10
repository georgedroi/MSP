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

    'orders' => [
        'title' => 'Orders',
        'subtitle' => 'Work left to right: verify payment, ship, done.',
        'tabs-label' => 'Order status',

        'tabs' => [
            'to_verify' => 'Verify payment',
            'to_ship' => 'To ship',
            'shipping' => 'Shipped',
            'delivered' => 'Delivered',
            'returns' => 'Returns',
            'awaiting_payment' => 'Unpaid',
            'failed_delivery' => 'Failed delivery',
            'all' => 'All',
        ],

        'search-label' => 'Search orders',
        'search-placeholder' => 'Order no., name, phone or AWB',
        'payment-label' => 'Payment method',
        'payment-all' => 'All payment methods',
        'period-label' => 'Date',

        'periods' => [
            'all' => 'All time',
            'today' => 'Today',
            '7d' => 'Last 7 days',
            '30d' => 'Last 30 days',
        ],

        'filter' => 'Filter',
        'clear-filters' => 'Clear filters',

        'columns' => [
            'order' => 'Order',
            'customer' => 'Customer',
            'total' => 'Total',
            'payment' => 'Payment',
            'status' => 'Status',
            'action' => 'Action',
        ],

        'select-all' => 'Select all orders on this page',
        'select-order' => 'Select order :order',
        'items' => ':count item|:count items',
        'selected' => ':count selected',
        'generate' => 'Generate J&T AWB',
        'generate-confirm' => 'Generate J&T AWBs for the selected orders? Each AWB is charged to the courier account.',
        'print' => 'Print plain labels',
        'clear' => 'Clear',

        'actions' => [
            'verify' => 'Verify',
            'ship' => 'Ship',
            'review' => 'Review',
            'view' => 'View',
        ],

        'showing' => 'Showing :from–:to of :total',
        'empty' => 'No orders match.',
        'previous' => 'Previous page',
        'next' => 'Next page',

        'labels' => [
            'title' => 'Plain labels (:count)',
            'print' => 'Print',
            'to' => 'Ship to',
            'from' => 'From',
            'phone' => 'Phone',
            'order' => 'Order',
            'contents' => 'Contents',
            'no-address' => 'No shipping address on this order.',
        ],
    ],

    'order' => [
        'title' => 'Order #:order',
        'position' => 'Order :position of :total in this list',
        'previous' => 'Previous order',
        'next' => 'Next order',
        'full-details' => 'Full details',
        'progress-label' => 'Order progress',
        'progress' => [
            'placed' => 'Placed',
            'verified' => 'Payment verified',
            'packed' => 'Packed',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
        ],
        'verify' => [
            'title' => 'Did :amount arrive?',
            'search' => 'Search your :method or bank app for reference',
            'waiting' => 'Waiting :time',
            'slip' => 'Payment slip',
            'slip-status' => [
                'pending' => 'waiting for a check',
                'approved' => 'accepted',
                'rejected' => 'sent back',
            ],
            'received' => ':amount received',
            'problem' => 'Problem with this payment…',
            'problem-note' => 'What is wrong? Only staff see this note.',
            'problem-send' => 'Mark as a problem',
            'save-slip' => 'Save slip',
            'slip-from-whatsapp' => 'Payment slip received on WhatsApp (JPG, PNG or WEBP)',
            'remind' => 'Not yet · send WhatsApp reminder',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Pack it',
            'help' => 'Tick each item as it goes in the box. Plain box, no price slip inside.',
            'count' => ':done of :total items packed.',
            'all' => 'All items packed.',
            'continue' => 'Packed · continue',
        ],
        'ship' => [
            'title' => 'Ship with :carrier',
            'weight' => 'Weight',
            'service' => 'Service',
            'sender' => 'Sender name on the label',
            'weight-help' => 'The weight is added up from the products.',
            'generate' => 'Generate AWB & ship',
            'manual' => 'Type the AWB from the courier app instead',
            'awb' => 'AWB number',
            'save-awb' => 'Save AWB & ship',
        ],
        'shipped' => [
            'title' => 'Shipped',
            'awb' => 'AWB',
            'reprint' => 'Print plain label',
            'send-tracking' => 'Send tracking on WhatsApp',
            'update' => 'Delivery update',
            'note' => 'Note (needed for a failed delivery)',
            'save' => 'Save update',
        ],
        'delivered' => [
            'title' => 'Delivered',
        ],
        'other' => [
            'title' => 'Nothing to do here',
            'help' => 'This order does not use the manual payment steps. Open Full details for everything else.',
        ],
        'items' => [
            'title' => 'Order total',
            'subtotal' => 'Subtotal',
            'discount' => 'Voucher',
            'shipping' => 'Shipping',
            'total' => 'Total',
        ],
        'customer' => [
            'title' => 'Customer',
            'orders' => ':count order|:count orders',
        ],
        'ship-to' => [
            'title' => 'Ship to',
            'copy' => 'Copy',
            'copied' => 'Copied',
        ],
        'note' => [
            'title' => 'Staff note',
            'placeholder' => 'Only staff see this note.',
            'save' => 'Save note',
        ],
        'more' => [
            'title' => 'More actions',
            'resend' => 'Resend payment instructions on WhatsApp',
            'full' => 'Refund, cancel, invoices and shipments (full details)',
            'manager-help' => 'To change an order, cancel it and place a new one.',
            'need-manager' => 'Refunds and cancelling need a manager.',
        ],
        'hints' => [
            'verify' => 'Step 1 of 3 · check the payment',
            'pack' => 'Step 2 of 3 · pack the items',
            'ship' => 'Step 3 of 3 · ship it',
            'shipped' => 'Shipped · waiting for delivery',
            'delivered' => 'All done for this order',
            'other' => 'See full details',
        ],
        'next-order' => 'Next order →',
    ],
];
