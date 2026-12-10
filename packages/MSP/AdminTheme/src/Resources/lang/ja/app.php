<?php

return [
    'menu' => [
        'label' => '管理メニュー',
        'admin' => '管理',
        'badge' => ':count 件の注文が対応待ち',
        'view-store' => 'ストアを見る',
        'sign-out' => 'ログアウト',

        'items' => [
            'today' => '今日',
            'orders' => '注文',
            'sales' => '売上データ',
            'products' => '商品',
            'customers' => '顧客',
            'promotions' => 'プロモーション',
            'finance' => '財務',
            'settings' => '設定',
        ],

        'links' => [
            'today' => '今日',
            'all-orders' => 'すべての注文',
            'verify-payments' => '支払いを確認',
            'to-ship' => '発送待ち (J&T)',
            'shipping' => '配送',
            'returns' => '返品',
            'sales-figures' => '売上データ',
            'all-products' => 'すべての商品',
            'add-product' => '商品を追加',
            'tags' => '商品タグ',
            'all-customers' => 'すべての顧客',
            'reviews' => 'レビュー',
            'vouchers' => 'クーポン',
            'sale-prices' => 'セール価格',
            'income' => '収入',
            'refunds' => '返金',
            'fees' => '送料',
            'store-settings' => 'ストア設定',
            'team' => 'チーム',
            'roles' => '役割',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'おはようございます。今日の対応事項です。',
            'afternoon' => 'こんにちは。今日の対応事項です。',
            'evening' => 'こんばんは。今日の対応事項です。',
        ],

        'add-product' => '+ 商品を追加',
        'new-voucher' => '+ 新しいクーポン',
        'attention' => '対応が必要',
        'all-clear' => 'すべて完了',

        'tasks' => [
            'verify' => [
                'label' => '支払いを確認',
                'sub' => 'DuitNow · TnG · 銀行振込',
                'action' => '支払いを確認する',
            ],
            'ship' => [
                'label' => '発送準備完了',
                'sub' => '支払い済み、J&T 送り状番号待ち',
                'action' => '今すぐ発送',
            ],
            'stock' => [
                'label' => '在庫わずか',
                'sub' => '通知レベル以下',
                'action' => '補充する',
            ],
            'returns' => [
                'label' => '返品リクエスト',
                'sub' => 'あなたの判断待ち',
                'action' => '確認する',
            ],
            'reviews' => [
                'label' => '承認待ちのレビュー',
                'sub' => 'まだストアに表示されていません',
                'action' => '承認する',
            ],
        ],

        'sales' => '売上',
        'period' => '期間',

        'ranges' => [
            'today' => '今日',
            '7d' => '7 日間',
            '30d' => '30 日間',
        ],

        'range-words' => [
            'today' => '今日',
            '7d' => '7 日間',
            '30d' => '30 日間',
        ],

        'figures' => [
            'sales' => '売上（:period）',
            'orders' => '支払い済み注文',
            'average' => '平均注文額',
            'customers' => '新規顧客',
        ],

        'paid-only' => '支払い済みの注文のみ集計します。未払いの注文は「支払いを確認」にあります。',
        'latest' => '最新の注文',
        'all-orders' => 'すべての注文',
        'no-orders' => 'まだ注文はありません。',
    ],

    'orders' => [
        'title' => '注文',
        'subtitle' => '左から右へ：支払い確認、発送、完了。',
        'tabs-label' => '注文ステータス',

        'tabs' => [
            'to_verify' => '支払い確認',
            'to_ship' => '発送待ち',
            'shipping' => '発送済み',
            'delivered' => '配達済み',
            'returns' => '返品',
            'awaiting_payment' => '未払い',
            'failed_delivery' => '配達失敗',
            'all' => 'すべて',
        ],

        'search-label' => '注文を検索',
        'search-placeholder' => '注文番号、名前、電話番号、送り状番号',
        'payment-label' => '支払い方法',
        'payment-all' => 'すべての支払い方法',
        'period-label' => '日付',

        'periods' => [
            'all' => '全期間',
            'today' => '今日',
            '7d' => '過去 7 日間',
            '30d' => '過去 30 日間',
        ],

        'filter' => '絞り込む',
        'clear-filters' => '絞り込みを解除',

        'columns' => [
            'order' => '注文',
            'customer' => '顧客',
            'total' => '合計',
            'payment' => '支払い',
            'status' => 'ステータス',
            'action' => '操作',
        ],

        'select-all' => 'このページの注文をすべて選択',
        'select-order' => '注文 :order を選択',
        'items' => ':count 点',
        'selected' => ':count 件選択中',
        'generate' => 'J&T 送り状を作成',
        'generate-confirm' => '選択した注文の J&T 送り状を作成しますか？送り状ごとに配送業者のアカウントに請求されます。',
        'print' => 'シンプルなラベルを印刷',
        'clear' => '解除',

        'actions' => [
            'verify' => '確認',
            'ship' => '発送',
            'review' => '対応',
            'view' => '表示',
        ],

        'showing' => ':total 件中 :from–:to 件',
        'empty' => '該当する注文はありません。',
        'previous' => '前のページ',
        'next' => '次のページ',

        'labels' => [
            'title' => 'シンプルなラベル（:count）',
            'print' => '印刷',
            'to' => 'お届け先',
            'from' => '差出人',
            'phone' => '電話',
            'order' => '注文',
            'contents' => '内容',
            'no-address' => 'この注文には配送先住所がありません。',
        ],
    ],
];
