<?php

return [
    'menu' => [
        'label' => 'Yönetim menüsü',
        'admin' => 'YÖNETİM',
        'badge' => ':count sipariş işlem bekliyor',
        'view-store' => 'Mağazayı görüntüle',
        'sign-out' => 'Çıkış yap',

        'items' => [
            'today' => 'Bugün',
            'orders' => 'Siparişler',
            'sales' => 'Satış rakamları',
            'products' => 'Ürünler',
            'customers' => 'Müşteriler',
            'promotions' => 'Promosyonlar',
            'finance' => 'Finans',
            'settings' => 'Ayarlar',
        ],

        'links' => [
            'today' => 'Bugün',
            'all-orders' => 'Tüm siparişler',
            'verify-payments' => 'Ödemeleri doğrula',
            'to-ship' => 'Gönderilecek (J&T)',
            'shipping' => 'Kargo',
            'returns' => 'İadeler',
            'sales-figures' => 'Satış rakamları',
            'all-products' => 'Tüm ürünler',
            'add-product' => 'Ürün ekle',
            'tags' => 'Ürün etiketleri',
            'all-customers' => 'Tüm müşteriler',
            'reviews' => 'Yorumlar',
            'vouchers' => 'Kuponlar',
            'sale-prices' => 'İndirimli fiyatlar',
            'income' => 'Gelir',
            'refunds' => 'Geri ödemeler',
            'fees' => 'Kargo ücretleri',
            'store-settings' => 'Mağaza ayarları',
            'team' => 'Ekip',
            'roles' => 'Roller',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Günaydın. Bugün seni bekleyenler.',
            'afternoon' => 'İyi günler. Bugün seni bekleyenler.',
            'evening' => 'İyi akşamlar. Bugün seni bekleyenler.',
        ],

        'add-product' => '+ Ürün ekle',
        'new-voucher' => '+ Yeni kupon',
        'attention' => 'İlgini bekliyor',
        'all-clear' => 'Her şey tamam',

        'tasks' => [
            'verify' => [
                'label' => 'Ödemeleri doğrula',
                'sub' => 'DuitNow · TnG · banka havalesi',
                'action' => 'Ödemeleri kontrol et',
            ],
            'ship' => [
                'label' => 'Gönderime hazır',
                'sub' => 'Ödendi, J&T AWB bekleniyor',
                'action' => 'Şimdi gönder',
            ],
            'stock' => [
                'label' => 'Az stok',
                'sub' => 'Uyarı seviyesinde veya altında',
                'action' => 'Stok ekle',
            ],
            'returns' => [
                'label' => 'İade talepleri',
                'sub' => 'Kararını bekliyor',
                'action' => 'İncele',
            ],
            'reviews' => [
                'label' => 'Onaylanacak yorumlar',
                'sub' => 'Henüz mağazada görünmüyor',
                'action' => 'Onayla',
            ],
        ],

        'sales' => 'Satışlar',
        'period' => 'Dönem',

        'ranges' => [
            'today' => 'Bugün',
            '7d' => '7 gün',
            '30d' => '30 gün',
        ],

        'range-words' => [
            'today' => 'bugün',
            '7d' => '7 günde',
            '30d' => '30 günde',
        ],

        'figures' => [
            'sales' => 'Satışlar :period',
            'orders' => 'Ödenmiş siparişler',
            'average' => 'Ortalama sipariş',
            'customers' => 'Yeni müşteriler',
        ],

        'paid-only' => 'Yalnızca ödenmiş siparişler sayılır. Ödenmemişler Ödemeleri doğrula altında.',
        'latest' => 'Son siparişler',
        'all-orders' => 'Tüm siparişler',
        'no-orders' => 'Henüz sipariş yok.',
    ],
];
