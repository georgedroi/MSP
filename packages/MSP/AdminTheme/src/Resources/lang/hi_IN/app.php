<?php

return [
    'menu' => [
        'label' => 'एडमिन मेनू',
        'admin' => 'एडमिन',
        'badge' => ':count ऑर्डर पर कार्रवाई बाकी',
        'view-store' => 'स्टोर देखें',
        'sign-out' => 'साइन आउट',

        'items' => [
            'today' => 'आज',
            'orders' => 'ऑर्डर',
            'sales' => 'बिक्री के आंकड़े',
            'products' => 'उत्पाद',
            'customers' => 'ग्राहक',
            'promotions' => 'प्रमोशन',
            'finance' => 'वित्त',
            'settings' => 'सेटिंग्स',
        ],

        'links' => [
            'today' => 'आज',
            'all-orders' => 'सभी ऑर्डर',
            'verify-payments' => 'भुगतान जांचें',
            'to-ship' => 'भेजना है (J&T)',
            'shipping' => 'शिपिंग',
            'returns' => 'रिटर्न',
            'sales-figures' => 'बिक्री के आंकड़े',
            'all-products' => 'सभी उत्पाद',
            'add-product' => 'उत्पाद जोड़ें',
            'tags' => 'उत्पाद टैग',
            'all-customers' => 'सभी ग्राहक',
            'reviews' => 'समीक्षाएं',
            'vouchers' => 'वाउचर',
            'sale-prices' => 'सेल कीमतें',
            'income' => 'आय',
            'refunds' => 'रिफंड',
            'fees' => 'शिपिंग शुल्क',
            'store-settings' => 'स्टोर सेटिंग्स',
            'team' => 'टीम',
            'roles' => 'भूमिकाएं',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'सुप्रभात। आज आपके लिए ये काम हैं।',
            'afternoon' => 'नमस्कार। आज आपके लिए ये काम हैं।',
            'evening' => 'शुभ संध्या। आज आपके लिए ये काम हैं।',
        ],

        'add-product' => '+ उत्पाद जोड़ें',
        'new-voucher' => '+ नया वाउचर',
        'attention' => 'आपका ध्यान चाहिए',
        'all-clear' => 'सब ठीक है',

        'tasks' => [
            'verify' => [
                'label' => 'भुगतान जांचें',
                'sub' => 'DuitNow · TnG · बैंक ट्रांसफर',
                'action' => 'भुगतान देखें',
            ],
            'ship' => [
                'label' => 'भेजने के लिए तैयार',
                'sub' => 'भुगतान हो गया, J&T AWB का इंतज़ार',
                'action' => 'अभी भेजें',
            ],
            'stock' => [
                'label' => 'कम स्टॉक',
                'sub' => 'चेतावनी स्तर पर या उससे कम',
                'action' => 'स्टॉक भरें',
            ],
            'returns' => [
                'label' => 'रिटर्न अनुरोध',
                'sub' => 'आपके फ़ैसले का इंतज़ार',
                'action' => 'देखें',
            ],
            'reviews' => [
                'label' => 'स्वीकृति के लिए समीक्षाएं',
                'sub' => 'अभी स्टोर में नहीं दिख रहीं',
                'action' => 'स्वीकारें',
            ],
        ],

        'sales' => 'बिक्री',
        'period' => 'अवधि',

        'ranges' => [
            'today' => 'आज',
            '7d' => '7 दिन',
            '30d' => '30 दिन',
        ],

        'range-words' => [
            'today' => 'आज',
            '7d' => '7 दिनों में',
            '30d' => '30 दिनों में',
        ],

        'figures' => [
            'sales' => 'बिक्री :period',
            'orders' => 'भुगतान वाले ऑर्डर',
            'average' => 'औसत ऑर्डर',
            'customers' => 'नए ग्राहक',
        ],

        'paid-only' => 'केवल भुगतान वाले ऑर्डर गिने जाते हैं। बिना भुगतान वाले भुगतान जांचें में हैं।',
        'latest' => 'नवीनतम ऑर्डर',
        'all-orders' => 'सभी ऑर्डर',
        'no-orders' => 'अभी कोई ऑर्डर नहीं।',
    ],

    'orders' => [
        'title' => 'ऑर्डर',
        'subtitle' => 'बाएं से दाएं काम करें: भुगतान जांचें, भेजें, पूरा।',
        'tabs-label' => 'ऑर्डर स्थिति',

        'tabs' => [
            'to_verify' => 'भुगतान जांचें',
            'to_ship' => 'भेजना है',
            'shipping' => 'भेजे गए',
            'delivered' => 'पहुंच गए',
            'returns' => 'रिटर्न',
            'awaiting_payment' => 'बिना भुगतान',
            'failed_delivery' => 'डिलीवरी विफल',
            'all' => 'सभी',
        ],

        'search-label' => 'ऑर्डर खोजें',
        'search-placeholder' => 'ऑर्डर नं., नाम, फ़ोन या AWB',
        'payment-label' => 'भुगतान का तरीका',
        'payment-all' => 'सभी भुगतान तरीके',
        'period-label' => 'तारीख',

        'periods' => [
            'all' => 'सारा समय',
            'today' => 'आज',
            '7d' => 'पिछले 7 दिन',
            '30d' => 'पिछले 30 दिन',
        ],

        'filter' => 'फ़िल्टर',
        'clear-filters' => 'फ़िल्टर हटाएं',

        'columns' => [
            'order' => 'ऑर्डर',
            'customer' => 'ग्राहक',
            'total' => 'कुल',
            'payment' => 'भुगतान',
            'status' => 'स्थिति',
            'action' => 'कार्रवाई',
        ],

        'select-all' => 'इस पेज के सभी ऑर्डर चुनें',
        'select-order' => 'ऑर्डर :order चुनें',
        'items' => ':count आइटम',
        'selected' => ':count चुने गए',
        'generate' => 'J&T AWB बनाएं',
        'generate-confirm' => 'चुने गए ऑर्डर के लिए J&T AWB बनाएं? हर AWB कूरियर खाते से कटेगा।',
        'print' => 'सादे लेबल प्रिंट करें',
        'clear' => 'हटाएं',

        'actions' => [
            'verify' => 'जांचें',
            'ship' => 'भेजें',
            'review' => 'देखें',
            'view' => 'देखें',
        ],

        'showing' => ':total में से :from–:to',
        'empty' => 'कोई ऑर्डर मेल नहीं खाता।',
        'previous' => 'पिछला पेज',
        'next' => 'अगला पेज',

        'labels' => [
            'title' => 'सादे लेबल (:count)',
            'print' => 'प्रिंट',
            'to' => 'भेजें',
            'from' => 'से',
            'phone' => 'फ़ोन',
            'order' => 'ऑर्डर',
            'contents' => 'सामग्री',
            'no-address' => 'इस ऑर्डर में शिपिंग पता नहीं है।',
        ],
    ],
];
