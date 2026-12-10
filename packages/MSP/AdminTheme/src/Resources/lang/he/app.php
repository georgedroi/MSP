<?php

return [
    'menu' => [
        'label' => 'תפריט ניהול',
        'admin' => 'ניהול',
        'badge' => ':count הזמנות דורשות טיפול',
        'view-store' => 'צפייה בחנות',
        'sign-out' => 'התנתקות',

        'items' => [
            'today' => 'היום',
            'orders' => 'הזמנות',
            'sales' => 'נתוני מכירות',
            'products' => 'מוצרים',
            'customers' => 'לקוחות',
            'promotions' => 'מבצעים',
            'finance' => 'כספים',
            'settings' => 'הגדרות',
        ],

        'links' => [
            'today' => 'היום',
            'all-orders' => 'כל ההזמנות',
            'verify-payments' => 'אימות תשלומים',
            'to-ship' => 'למשלוח (J&T)',
            'shipping' => 'משלוחים',
            'returns' => 'החזרות',
            'sales-figures' => 'נתוני מכירות',
            'all-products' => 'כל המוצרים',
            'add-product' => 'הוספת מוצר',
            'tags' => 'תגיות מוצר',
            'all-customers' => 'כל הלקוחות',
            'reviews' => 'ביקורות',
            'vouchers' => 'שוברים',
            'sale-prices' => 'מחירי מבצע',
            'income' => 'הכנסות',
            'refunds' => 'החזרים',
            'fees' => 'דמי משלוח',
            'store-settings' => 'הגדרות החנות',
            'team' => 'צוות',
            'roles' => 'תפקידים',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'בוקר טוב. זה מה שמחכה לך היום.',
            'afternoon' => 'צהריים טובים. זה מה שמחכה לך היום.',
            'evening' => 'ערב טוב. זה מה שמחכה לך היום.',
        ],

        'add-product' => '+ הוספת מוצר',
        'new-voucher' => '+ שובר חדש',
        'attention' => 'דורש את תשומת לבך',
        'all-clear' => 'הכול מטופל',

        'tasks' => [
            'verify' => [
                'label' => 'אימות תשלומים',
                'sub' => 'DuitNow · TnG · העברה בנקאית',
                'action' => 'בדיקת תשלומים',
            ],
            'ship' => [
                'label' => 'מוכן למשלוח',
                'sub' => 'שולם, ממתין למספר משלוח J&T',
                'action' => 'לשלוח עכשיו',
            ],
            'stock' => [
                'label' => 'מלאי נמוך',
                'sub' => 'ברמת ההתראה או מתחתיה',
                'action' => 'להשלים מלאי',
            ],
            'returns' => [
                'label' => 'בקשות החזרה',
                'sub' => 'ממתינות להחלטתך',
                'action' => 'לבדיקה',
            ],
            'reviews' => [
                'label' => 'ביקורות לאישור',
                'sub' => 'עדיין לא מוצגות בחנות',
                'action' => 'לאשר',
            ],
        ],

        'sales' => 'מכירות',
        'period' => 'תקופה',

        'ranges' => [
            'today' => 'היום',
            '7d' => '7 ימים',
            '30d' => '30 ימים',
        ],

        'range-words' => [
            'today' => 'היום',
            '7d' => 'ב-7 ימים',
            '30d' => 'ב-30 ימים',
        ],

        'figures' => [
            'sales' => 'מכירות :period',
            'orders' => 'הזמנות ששולמו',
            'average' => 'הזמנה ממוצעת',
            'customers' => 'לקוחות חדשים',
        ],

        'paid-only' => 'נספרות רק הזמנות ששולמו. הזמנות שלא שולמו נמצאות באימות תשלומים.',
        'latest' => 'הזמנות אחרונות',
        'all-orders' => 'כל ההזמנות',
        'no-orders' => 'אין עדיין הזמנות.',
    ],
];
