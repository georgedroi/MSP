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

    'orders' => [
        'title' => 'Siparişler',
        'subtitle' => 'Soldan sağa çalış: ödemeyi doğrula, gönder, bitti.',
        'tabs-label' => 'Sipariş durumu',

        'tabs' => [
            'to_verify' => 'Ödemeyi doğrula',
            'to_ship' => 'Gönderilecek',
            'shipping' => 'Gönderildi',
            'delivered' => 'Teslim edildi',
            'returns' => 'İadeler',
            'awaiting_payment' => 'Ödenmedi',
            'failed_delivery' => 'Teslimat başarısız',
            'all' => 'Tümü',
        ],

        'search-label' => 'Sipariş ara',
        'search-placeholder' => 'Sipariş no., ad, telefon veya AWB',
        'payment-label' => 'Ödeme yöntemi',
        'payment-all' => 'Tüm ödeme yöntemleri',
        'period-label' => 'Tarih',

        'periods' => [
            'all' => 'Tüm zamanlar',
            'today' => 'Bugün',
            '7d' => 'Son 7 gün',
            '30d' => 'Son 30 gün',
        ],

        'filter' => 'Filtrele',
        'clear-filters' => 'Filtreleri temizle',

        'columns' => [
            'order' => 'Sipariş',
            'customer' => 'Müşteri',
            'total' => 'Toplam',
            'payment' => 'Ödeme',
            'status' => 'Durum',
            'action' => 'İşlem',
        ],

        'select-all' => 'Bu sayfadaki tüm siparişleri seç',
        'select-order' => ':order siparişini seç',
        'items' => ':count ürün',
        'selected' => ':count seçildi',
        'generate' => 'J&T AWB oluştur',
        'generate-confirm' => 'Seçilen siparişler için J&T AWB oluşturulsun mu? Her AWB kargo hesabından ücretlendirilir.',
        'print' => 'Sade etiket yazdır',
        'clear' => 'Temizle',

        'actions' => [
            'verify' => 'Doğrula',
            'ship' => 'Gönder',
            'review' => 'İncele',
            'view' => 'Görüntüle',
        ],

        'showing' => ':total içinden :from–:to',
        'empty' => 'Eşleşen sipariş yok.',
        'previous' => 'Önceki sayfa',
        'next' => 'Sonraki sayfa',

        'labels' => [
            'title' => 'Sade etiketler (:count)',
            'print' => 'Yazdır',
            'to' => 'Alıcı',
            'from' => 'Gönderen',
            'phone' => 'Telefon',
            'order' => 'Sipariş',
            'contents' => 'İçerik',
            'no-address' => 'Bu siparişin teslimat adresi yok.',
        ],
    ],

    'order' => [
        'title' => 'Sipariş #:order',
        'position' => 'Bu listede :total siparişten :position.',
        'previous' => 'Önceki sipariş',
        'next' => 'Sonraki sipariş',
        'full-details' => 'Tüm ayrıntılar',
        'progress-label' => 'Sipariş durumu',
        'progress' => [
            'placed' => 'Verildi',
            'verified' => 'Ödeme doğrulandı',
            'packed' => 'Paketlendi',
            'shipped' => 'Gönderildi',
            'delivered' => 'Teslim edildi',
        ],
        'verify' => [
            'title' => ':amount geldi mi?',
            'search' => ':method veya banka uygulamanızda referansı arayın',
            'waiting' => ':time bekliyor',
            'slip' => 'Ödeme dekontu',
            'slip-status' => [
                'pending' => 'kontrol bekliyor',
                'approved' => 'kabul edildi',
                'rejected' => 'geri gönderildi',
            ],
            'received' => ':amount alındı',
            'problem' => 'Bu ödemede sorun var…',
            'problem-note' => 'Sorun ne? Bu notu yalnızca ekip görür.',
            'problem-send' => 'Sorunlu olarak işaretle',
            'save-slip' => 'Dekontu kaydet',
            'slip-from-whatsapp' => 'WhatsApp\'tan gelen dekont (JPG, PNG veya WEBP)',
            'remind' => 'Henüz değil · WhatsApp hatırlatması gönder',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Paketle',
            'help' => 'Her ürünü kutuya koyarken işaretleyin. Sade kutu, içinde fiyat fişi yok.',
            'count' => ':total üründen :done paketlendi.',
            'all' => 'Tüm ürünler paketlendi.',
            'continue' => 'Paketlendi · devam',
        ],
        'ship' => [
            'title' => ':carrier ile gönder',
            'weight' => 'Ağırlık',
            'service' => 'Hizmet',
            'sender' => 'Etiketteki gönderen adı',
            'weight-help' => 'Ağırlık ürünlerden toplanır.',
            'generate' => 'AWB oluştur ve gönder',
            'manual' => 'Bunun yerine kargo uygulamasındaki AWB\'yi yazın',
            'awb' => 'AWB numarası',
            'save-awb' => 'AWB\'yi kaydet ve gönder',
        ],
        'shipped' => [
            'title' => 'Gönderildi',
            'awb' => 'AWB',
            'reprint' => 'Sade etiket yazdır',
            'send-tracking' => 'Takip bilgisini WhatsApp\'tan gönder',
            'update' => 'Teslimat güncellemesi',
            'note' => 'Not (başarısız teslimatta gerekli)',
            'save' => 'Güncellemeyi kaydet',
        ],
        'delivered' => [
            'title' => 'Teslim edildi',
        ],
        'other' => [
            'title' => 'Burada yapılacak bir şey yok',
            'help' => 'Bu sipariş manuel ödeme adımlarını kullanmıyor. Geri kalan her şey için Tüm ayrıntılar\'ı açın.',
        ],
        'items' => [
            'title' => 'Sipariş toplamı',
            'subtotal' => 'Ara toplam',
            'discount' => 'Kupon',
            'shipping' => 'Kargo',
            'total' => 'Toplam',
        ],
        'customer' => [
            'title' => 'Müşteri',
            'orders' => ':count sipariş',
        ],
        'ship-to' => [
            'title' => 'Teslimat adresi',
            'copy' => 'Kopyala',
            'copied' => 'Kopyalandı',
        ],
        'note' => [
            'title' => 'Ekip notu',
            'placeholder' => 'Bu notu yalnızca ekip görür.',
            'save' => 'Notu kaydet',
        ],
        'more' => [
            'title' => 'Diğer işlemler',
            'resend' => 'Ödeme talimatlarını WhatsApp\'tan yeniden gönder',
            'full' => 'İade, iptal, faturalar ve gönderiler (tüm ayrıntılar)',
            'manager-help' => 'Siparişi değiştirmek için iptal edip yenisini oluşturun.',
            'need-manager' => 'İade ve iptal için yönetici gerekir.',
        ],
        'hints' => [
            'verify' => 'Adım 1/3 · ödemeyi kontrol et',
            'pack' => 'Adım 2/3 · ürünleri paketle',
            'ship' => 'Adım 3/3 · gönder',
            'shipped' => 'Gönderildi · teslimat bekleniyor',
            'delivered' => 'Bu sipariş tamamlandı',
            'other' => 'Tüm ayrıntıları gör',
        ],
        'next-order' => 'Sonraki sipariş →',
    ],
];
