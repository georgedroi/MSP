<?php

return [
    'menu' => [
        'label' => 'অ্যাডমিন মেনু',
        'admin' => 'অ্যাডমিন',
        'badge' => ':count অর্ডারে পদক্ষেপ দরকার',
        'view-store' => 'স্টোর দেখুন',
        'sign-out' => 'সাইন আউট',

        'items' => [
            'today' => 'আজ',
            'orders' => 'অর্ডার',
            'sales' => 'বিক্রয়ের হিসাব',
            'products' => 'পণ্য',
            'customers' => 'গ্রাহক',
            'promotions' => 'প্রচার',
            'finance' => 'অর্থ',
            'settings' => 'সেটিংস',
        ],

        'links' => [
            'today' => 'আজ',
            'all-orders' => 'সব অর্ডার',
            'verify-payments' => 'পেমেন্ট যাচাই',
            'to-ship' => 'পাঠাতে হবে (J&T)',
            'shipping' => 'শিপিং',
            'returns' => 'রিটার্ন',
            'sales-figures' => 'বিক্রয়ের হিসাব',
            'all-products' => 'সব পণ্য',
            'add-product' => 'পণ্য যোগ করুন',
            'tags' => 'পণ্যের ট্যাগ',
            'all-customers' => 'সব গ্রাহক',
            'reviews' => 'রিভিউ',
            'vouchers' => 'ভাউচার',
            'sale-prices' => 'ছাড়ের দাম',
            'income' => 'আয়',
            'refunds' => 'রিফান্ড',
            'fees' => 'শিপিং ফি',
            'store-settings' => 'স্টোর সেটিংস',
            'team' => 'টিম',
            'roles' => 'ভূমিকা',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'সুপ্রভাত। আজ যা আপনার দরকার।',
            'afternoon' => 'শুভ অপরাহ্ন। আজ যা আপনার দরকার।',
            'evening' => 'শুভ সন্ধ্যা। আজ যা আপনার দরকার।',
        ],

        'add-product' => '+ পণ্য যোগ করুন',
        'new-voucher' => '+ নতুন ভাউচার',
        'attention' => 'আপনার মনোযোগ দরকার',
        'all-clear' => 'সব ঠিক আছে',

        'tasks' => [
            'verify' => [
                'label' => 'পেমেন্ট যাচাই',
                'sub' => 'DuitNow · TnG · ব্যাংক ট্রান্সফার',
                'action' => 'পেমেন্ট দেখুন',
            ],
            'ship' => [
                'label' => 'পাঠানোর জন্য প্রস্তুত',
                'sub' => 'পরিশোধিত, J&T AWB-এর অপেক্ষায়',
                'action' => 'এখন পাঠান',
            ],
            'stock' => [
                'label' => 'কম স্টক',
                'sub' => 'সতর্কতা সীমায় বা নিচে',
                'action' => 'স্টক বাড়ান',
            ],
            'returns' => [
                'label' => 'রিটার্ন অনুরোধ',
                'sub' => 'আপনার সিদ্ধান্তের অপেক্ষায়',
                'action' => 'দেখুন',
            ],
            'reviews' => [
                'label' => 'অনুমোদনের জন্য রিভিউ',
                'sub' => 'এখনও স্টোরে দেখানো হয়নি',
                'action' => 'অনুমোদন',
            ],
        ],

        'sales' => 'বিক্রয়',
        'period' => 'সময়কাল',

        'ranges' => [
            'today' => 'আজ',
            '7d' => '৭ দিন',
            '30d' => '৩০ দিন',
        ],

        'range-words' => [
            'today' => 'আজ',
            '7d' => '৭ দিনে',
            '30d' => '৩০ দিনে',
        ],

        'figures' => [
            'sales' => 'বিক্রয় :period',
            'orders' => 'পরিশোধিত অর্ডার',
            'average' => 'গড় অর্ডার',
            'customers' => 'নতুন গ্রাহক',
        ],

        'paid-only' => 'শুধু পরিশোধিত অর্ডার গোনা হয়। অপরিশোধিত অর্ডার পেমেন্ট যাচাইয়ে আছে।',
        'latest' => 'সর্বশেষ অর্ডার',
        'all-orders' => 'সব অর্ডার',
        'no-orders' => 'এখনও কোনো অর্ডার নেই।',
    ],

    'orders' => [
        'title' => 'অর্ডার',
        'subtitle' => 'বাম থেকে ডানে কাজ করুন: পেমেন্ট যাচাই, পাঠানো, শেষ।',
        'tabs-label' => 'অর্ডারের অবস্থা',

        'tabs' => [
            'to_verify' => 'পেমেন্ট যাচাই',
            'to_ship' => 'পাঠাতে হবে',
            'shipping' => 'পাঠানো হয়েছে',
            'delivered' => 'পৌঁছেছে',
            'returns' => 'রিটার্ন',
            'awaiting_payment' => 'অপরিশোধিত',
            'failed_delivery' => 'ডেলিভারি ব্যর্থ',
            'all' => 'সব',
        ],

        'search-label' => 'অর্ডার খুঁজুন',
        'search-placeholder' => 'অর্ডার নং, নাম, ফোন বা AWB',
        'payment-label' => 'পেমেন্ট পদ্ধতি',
        'payment-all' => 'সব পেমেন্ট পদ্ধতি',
        'period-label' => 'তারিখ',

        'periods' => [
            'all' => 'সব সময়',
            'today' => 'আজ',
            '7d' => 'গত ৭ দিন',
            '30d' => 'গত ৩০ দিন',
        ],

        'filter' => 'ফিল্টার',
        'clear-filters' => 'ফিল্টার মুছুন',

        'columns' => [
            'order' => 'অর্ডার',
            'customer' => 'গ্রাহক',
            'total' => 'মোট',
            'payment' => 'পেমেন্ট',
            'status' => 'অবস্থা',
            'action' => 'কাজ',
        ],

        'select-all' => 'এই পাতার সব অর্ডার বাছুন',
        'select-order' => 'অর্ডার :order বাছুন',
        'items' => ':countটি আইটেম',
        'selected' => ':countটি বাছাই করা',
        'generate' => 'J&T AWB তৈরি করুন',
        'generate-confirm' => 'বাছাই করা অর্ডারের জন্য J&T AWB তৈরি করবেন? প্রতিটি AWB কুরিয়ার অ্যাকাউন্ট থেকে কাটা হবে।',
        'print' => 'সাধারণ লেবেল প্রিন্ট',
        'clear' => 'মুছুন',

        'actions' => [
            'verify' => 'যাচাই',
            'ship' => 'পাঠান',
            'review' => 'দেখুন',
            'view' => 'দেখুন',
        ],

        'showing' => ':total-এর মধ্যে :from–:to',
        'empty' => 'কোনো অর্ডার মেলেনি।',
        'previous' => 'আগের পাতা',
        'next' => 'পরের পাতা',

        'labels' => [
            'title' => 'সাধারণ লেবেল (:count)',
            'print' => 'প্রিন্ট',
            'to' => 'প্রাপক',
            'from' => 'প্রেরক',
            'phone' => 'ফোন',
            'order' => 'অর্ডার',
            'contents' => 'বিষয়বস্তু',
            'no-address' => 'এই অর্ডারে শিপিং ঠিকানা নেই।',
        ],
    ],
];
