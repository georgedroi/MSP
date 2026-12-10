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

    'order' => [
        'title' => '订单 #:order',
        'position' => '本列表第 :position 张，共 :total 张',
        'previous' => '上一张订单',
        'next' => '下一张订单',
        'full-details' => '完整详情',
        'progress-label' => '订单进度',
        'progress' => [
            'placed' => '已下单',
            'verified' => '已核对付款',
            'packed' => '已打包',
            'shipped' => '已发货',
            'delivered' => '已送达',
        ],
        'verify' => [
            'title' => ':amount 到账了吗？',
            'search' => '在你的 :method 或银行 App 里搜索参考号',
            'waiting' => '已等待 :time',
            'slip' => '付款凭证',
            'slip-status' => [
                'pending' => '等待核对',
                'approved' => '已接受',
                'rejected' => '已退回',
            ],
            'received' => '已收到 :amount',
            'problem' => '这笔付款有问题…',
            'problem-note' => '哪里不对？只有员工能看到这条备注。',
            'problem-send' => '标记为有问题',
            'save-slip' => '保存凭证',
            'slip-from-whatsapp' => 'WhatsApp 收到的付款凭证（JPG、PNG 或 WEBP）',
            'remind' => '还没到 · 发 WhatsApp 提醒',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => '打包',
            'help' => '每放一件进箱子就勾一件。用素色箱子，箱内不放价格单。',
            'count' => '已打包 :done / :total 件。',
            'all' => '全部商品已打包。',
            'continue' => '已打包 · 继续',
        ],
        'ship' => [
            'title' => '用 :carrier 发货',
            'weight' => '重量',
            'service' => '服务',
            'sender' => '面单上的寄件人名称',
            'weight-help' => '重量由商品重量自动相加。',
            'generate' => '生成运单并发货',
            'manual' => '改为手动输入快递 App 里的运单号',
            'awb' => '运单号',
            'save-awb' => '保存运单号并发货',
        ],
        'shipped' => [
            'title' => '已发货',
            'awb' => '运单号',
            'reprint' => '打印普通面单',
            'send-tracking' => '在 WhatsApp 发送追踪号',
            'update' => '派送进度',
            'note' => '备注（派送失败时必填）',
            'save' => '保存进度',
        ],
        'delivered' => [
            'title' => '已送达',
        ],
        'other' => [
            'title' => '这里没有待办',
            'help' => '这张订单不走手动付款流程。其他操作请打开完整详情。',
        ],
        'items' => [
            'title' => '订单金额',
            'subtotal' => '小计',
            'discount' => '优惠券',
            'shipping' => '运费',
            'total' => '总计',
        ],
        'customer' => [
            'title' => '顾客',
            'orders' => ':count 张订单',
        ],
        'ship-to' => [
            'title' => '收件地址',
            'copy' => '复制',
            'copied' => '已复制',
        ],
        'note' => [
            'title' => '员工备注',
            'placeholder' => '只有员工能看到这条备注。',
            'save' => '保存备注',
        ],
        'more' => [
            'title' => '更多操作',
            'resend' => '在 WhatsApp 重发付款说明',
            'full' => '退款、取消、发票和发货记录（完整详情）',
            'manager-help' => '要修改订单，请取消后重新下单。',
            'need-manager' => '退款和取消订单需要经理权限。',
        ],
        'hints' => [
            'verify' => '第 1 步，共 3 步 · 核对付款',
            'pack' => '第 2 步，共 3 步 · 打包商品',
            'ship' => '第 3 步，共 3 步 · 发货',
            'shipped' => '已发货 · 等待送达',
            'delivered' => '这张订单已全部完成',
            'other' => '查看完整详情',
        ],
        'next-order' => '下一张订单 →',
    ],
];
