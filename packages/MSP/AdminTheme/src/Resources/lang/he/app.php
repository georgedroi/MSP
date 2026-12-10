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

    'orders' => [
        'title' => 'הזמנות',
        'subtitle' => 'עובדים משמאל לימין: אימות תשלום, משלוח, סיום.',
        'tabs-label' => 'סטטוס הזמנה',

        'tabs' => [
            'to_verify' => 'אימות תשלום',
            'to_ship' => 'למשלוח',
            'shipping' => 'נשלחו',
            'delivered' => 'נמסרו',
            'returns' => 'החזרות',
            'awaiting_payment' => 'לא שולמו',
            'failed_delivery' => 'מסירה נכשלה',
            'all' => 'הכול',
        ],

        'search-label' => 'חיפוש הזמנות',
        'search-placeholder' => 'מס\' הזמנה, שם, טלפון או מספר משלוח',
        'payment-label' => 'אמצעי תשלום',
        'payment-all' => 'כל אמצעי התשלום',
        'period-label' => 'תאריך',

        'periods' => [
            'all' => 'כל הזמן',
            'today' => 'היום',
            '7d' => '7 ימים אחרונים',
            '30d' => '30 ימים אחרונים',
        ],

        'filter' => 'סינון',
        'clear-filters' => 'ניקוי סינון',

        'columns' => [
            'order' => 'הזמנה',
            'customer' => 'לקוח',
            'total' => 'סה"כ',
            'payment' => 'תשלום',
            'status' => 'סטטוס',
            'action' => 'פעולה',
        ],

        'select-all' => 'בחירת כל ההזמנות בעמוד',
        'select-order' => 'בחירת הזמנה :order',
        'items' => ':count פריטים',
        'selected' => ':count נבחרו',
        'generate' => 'יצירת מספר משלוח J&T',
        'generate-confirm' => 'ליצור מספרי משלוח J&T להזמנות שנבחרו? כל משלוח מחויב בחשבון השליחויות.',
        'print' => 'הדפסת תוויות פשוטות',
        'clear' => 'ניקוי',

        'actions' => [
            'verify' => 'אימות',
            'ship' => 'משלוח',
            'review' => 'בדיקה',
            'view' => 'צפייה',
        ],

        'showing' => ':from–:to מתוך :total',
        'empty' => 'אין הזמנות תואמות.',
        'previous' => 'עמוד קודם',
        'next' => 'עמוד הבא',

        'labels' => [
            'title' => 'תוויות פשוטות (:count)',
            'print' => 'הדפסה',
            'to' => 'משלוח אל',
            'from' => 'מאת',
            'phone' => 'טלפון',
            'order' => 'הזמנה',
            'contents' => 'תכולה',
            'no-address' => 'אין כתובת משלוח להזמנה זו.',
        ],
    ],
];
