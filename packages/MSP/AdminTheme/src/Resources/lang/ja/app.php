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

    'order' => [
        'title' => '注文 #:order',
        'position' => 'このリストの :total 件中 :position 件目',
        'previous' => '前の注文',
        'next' => '次の注文',
        'full-details' => '詳細をすべて表示',
        'progress-label' => '注文の進み具合',
        'progress' => [
            'placed' => '注文済み',
            'verified' => '支払い確認済み',
            'packed' => '梱包済み',
            'shipped' => '発送済み',
            'delivered' => '配達済み',
        ],
        'verify' => [
            'title' => ':amount は届きましたか？',
            'search' => ':method または銀行アプリで参照番号を検索',
            'waiting' => '待機 :time',
            'slip' => '支払い証明',
            'slip-status' => [
                'pending' => '確認待ち',
                'approved' => '承認済み',
                'rejected' => '差し戻し済み',
            ],
            'received' => ':amount を受け取りました',
            'problem' => 'この支払いに問題あり…',
            'problem-note' => '何が問題ですか？このメモはスタッフだけが見られます。',
            'problem-send' => '問題ありにする',
            'save-slip' => '証明を保存',
            'slip-from-whatsapp' => 'WhatsApp で受け取った支払い証明（JPG、PNG、WEBP）',
            'remind' => 'まだ · WhatsApp でリマインド',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => '梱包',
            'help' => '箱に入れるたびにチェック。無地の箱で、価格表は入れません。',
            'count' => ':total 点中 :done 点を梱包済み。',
            'all' => 'すべて梱包しました。',
            'continue' => '梱包済み · 次へ',
        ],
        'ship' => [
            'title' => ':carrier で発送',
            'weight' => '重量',
            'service' => 'サービス',
            'sender' => 'ラベルの差出人名',
            'weight-help' => '重量は商品から合計しています。',
            'generate' => '送り状を作成して発送',
            'manual' => '配送業者アプリの送り状番号を入力する',
            'awb' => '送り状番号',
            'save-awb' => '送り状番号を保存して発送',
        ],
        'shipped' => [
            'title' => '発送済み',
            'awb' => '送り状番号',
            'reprint' => 'シンプルなラベルを印刷',
            'send-tracking' => 'WhatsApp で追跡番号を送る',
            'update' => '配達状況の更新',
            'note' => 'メモ（配達失敗時は必須）',
            'save' => '更新を保存',
        ],
        'delivered' => [
            'title' => '配達済み',
        ],
        'other' => [
            'title' => 'ここでの作業はありません',
            'help' => 'この注文は手動支払いの手順を使いません。その他は「詳細をすべて表示」から。',
        ],
        'items' => [
            'title' => '注文合計',
            'subtotal' => '小計',
            'discount' => 'クーポン',
            'shipping' => '送料',
            'total' => '合計',
        ],
        'customer' => [
            'title' => '顧客',
            'orders' => '注文 :count 件',
        ],
        'ship-to' => [
            'title' => 'お届け先',
            'copy' => 'コピー',
            'copied' => 'コピーしました',
        ],
        'note' => [
            'title' => 'スタッフメモ',
            'placeholder' => 'このメモはスタッフだけが見られます。',
            'save' => 'メモを保存',
        ],
        'more' => [
            'title' => 'その他の操作',
            'resend' => 'WhatsApp で支払い案内を再送',
            'full' => '返金・キャンセル・請求書・出荷（詳細）',
            'manager-help' => '注文を変えるには、キャンセルして新しく注文を作成します。',
            'need-manager' => '返金とキャンセルにはマネージャー権限が必要です。',
        ],
        'hints' => [
            'verify' => '3 ステップ中 1 · 支払いを確認',
            'pack' => '3 ステップ中 2 · 商品を梱包',
            'ship' => '3 ステップ中 3 · 発送',
            'shipped' => '発送済み · 配達待ち',
            'delivered' => 'この注文は完了です',
            'other' => '詳細を見る',
        ],
        'next-order' => '次の注文 →',
    ],
];
