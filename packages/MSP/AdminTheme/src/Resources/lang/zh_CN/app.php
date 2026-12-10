<?php

return [
    'menu' => [
        'label' => '管理菜单',
        'admin' => '管理后台',
        'badge' => ':count 个订单待处理',
        'view-store' => '查看商店',
        'sign-out' => '退出登录',

        'items' => [
            'today' => '今天',
            'orders' => '订单',
            'sales' => '销售数据',
            'products' => '商品',
            'customers' => '顾客',
            'promotions' => '促销',
            'finance' => '财务',
            'settings' => '设置',
        ],

        'links' => [
            'today' => '今天',
            'all-orders' => '全部订单',
            'verify-payments' => '核对付款',
            'to-ship' => '待发货 (J&T)',
            'shipping' => '物流',
            'returns' => '退货',
            'sales-figures' => '销售数据',
            'all-products' => '全部商品',
            'add-product' => '添加商品',
            'tags' => '商品标签',
            'all-customers' => '全部顾客',
            'reviews' => '评价',
            'vouchers' => '优惠券',
            'sale-prices' => '特价',
            'income' => '收入',
            'refunds' => '退款',
            'fees' => '运费',
            'store-settings' => '商店设置',
            'team' => '团队',
            'roles' => '角色',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => '早上好，这是今天需要你处理的事。',
            'afternoon' => '下午好，这是今天需要你处理的事。',
            'evening' => '晚上好，这是今天需要你处理的事。',
        ],

        'add-product' => '+ 添加商品',
        'new-voucher' => '+ 新建优惠券',
        'attention' => '需要你处理',
        'all-clear' => '都处理完了',

        'tasks' => [
            'verify' => [
                'label' => '核对付款',
                'sub' => 'DuitNow · TnG · 银行转账',
                'action' => '去核对',
            ],
            'ship' => [
                'label' => '待发货',
                'sub' => '已付款，等待 J&T 运单号',
                'action' => '去发货',
            ],
            'stock' => [
                'label' => '库存不足',
                'sub' => '等于或低于提醒数量',
                'action' => '去补货',
            ],
            'returns' => [
                'label' => '退货申请',
                'sub' => '等待你决定',
                'action' => '去处理',
            ],
            'reviews' => [
                'label' => '待审核评价',
                'sub' => '还没在商店显示',
                'action' => '去审核',
            ],
        ],

        'sales' => '销售',
        'period' => '时间段',

        'ranges' => [
            'today' => '今天',
            '7d' => '7 天',
            '30d' => '30 天',
        ],

        'range-words' => [
            'today' => '今天',
            '7d' => '7 天内',
            '30d' => '30 天内',
        ],

        'figures' => [
            'sales' => '销售额（:period）',
            'orders' => '已付款订单',
            'average' => '平均订单金额',
            'customers' => '新顾客',
        ],

        'paid-only' => '只统计已付款的订单。未付款订单在“核对付款”里。',
        'latest' => '最新订单',
        'all-orders' => '全部订单',
        'no-orders' => '还没有订单。',
    ],

    'orders' => [
        'title' => '订单',
        'subtitle' => '从左到右处理：核对付款、发货、完成。',
        'tabs-label' => '订单状态',

        'tabs' => [
            'to_verify' => '核对付款',
            'to_ship' => '待发货',
            'shipping' => '已发货',
            'delivered' => '已送达',
            'returns' => '退货',
            'awaiting_payment' => '未付款',
            'failed_delivery' => '派送失败',
            'all' => '全部',
        ],

        'search-label' => '搜索订单',
        'search-placeholder' => '订单号、姓名、电话或运单号',
        'payment-label' => '付款方式',
        'payment-all' => '全部付款方式',
        'period-label' => '日期',

        'periods' => [
            'all' => '全部时间',
            'today' => '今天',
            '7d' => '最近 7 天',
            '30d' => '最近 30 天',
        ],

        'filter' => '筛选',
        'clear-filters' => '清除筛选',

        'columns' => [
            'order' => '订单',
            'customer' => '顾客',
            'total' => '金额',
            'payment' => '付款',
            'status' => '状态',
            'action' => '操作',
        ],

        'select-all' => '选择本页全部订单',
        'select-order' => '选择订单 :order',
        'items' => ':count 件',
        'selected' => ':count 张已选',
        'generate' => '生成 J&T 运单',
        'generate-confirm' => '为所选订单生成 J&T 运单？每张运单都会从快递账户扣费。',
        'print' => '打印普通面单',
        'clear' => '取消选择',

        'actions' => [
            'verify' => '核对',
            'ship' => '发货',
            'review' => '处理',
            'view' => '查看',
        ],

        'showing' => '第 :from–:to 张，共 :total 张',
        'empty' => '没有符合条件的订单。',
        'previous' => '上一页',
        'next' => '下一页',

        'labels' => [
            'title' => '普通面单（:count）',
            'print' => '打印',
            'to' => '收件人',
            'from' => '寄件人',
            'phone' => '电话',
            'order' => '订单',
            'contents' => '内容',
            'no-address' => '这张订单没有收货地址。',
        ],
    ],
];
