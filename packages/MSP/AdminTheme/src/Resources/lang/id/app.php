<?php

return [
    'menu' => [
        'label' => 'Menu admin',
        'admin' => 'ADMIN',
        'badge' => ':count pesanan perlu tindakan',
        'view-store' => 'Lihat toko',
        'sign-out' => 'Keluar',

        'items' => [
            'today' => 'Hari ini',
            'orders' => 'Pesanan',
            'sales' => 'Angka penjualan',
            'products' => 'Produk',
            'customers' => 'Pelanggan',
            'promotions' => 'Promosi',
            'finance' => 'Keuangan',
            'settings' => 'Pengaturan',
        ],

        'links' => [
            'today' => 'Hari ini',
            'all-orders' => 'Semua pesanan',
            'verify-payments' => 'Verifikasi pembayaran',
            'to-ship' => 'Siap kirim (J&T)',
            'shipping' => 'Pengiriman',
            'returns' => 'Retur',
            'sales-figures' => 'Angka penjualan',
            'all-products' => 'Semua produk',
            'add-product' => 'Tambah produk',
            'tags' => 'Tag produk',
            'all-customers' => 'Semua pelanggan',
            'reviews' => 'Ulasan',
            'vouchers' => 'Voucher',
            'sale-prices' => 'Harga diskon',
            'income' => 'Pendapatan',
            'refunds' => 'Pengembalian dana',
            'fees' => 'Ongkos kirim',
            'store-settings' => 'Pengaturan toko',
            'team' => 'Tim',
            'roles' => 'Peran',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Selamat pagi. Ini yang perlu kamu tangani hari ini.',
            'afternoon' => 'Selamat siang. Ini yang perlu kamu tangani hari ini.',
            'evening' => 'Selamat malam. Ini yang perlu kamu tangani hari ini.',
        ],

        'add-product' => '+ Tambah produk',
        'new-voucher' => '+ Voucher baru',
        'attention' => 'Perlu perhatianmu',
        'all-clear' => 'Semua beres',

        'tasks' => [
            'verify' => [
                'label' => 'Verifikasi pembayaran',
                'sub' => 'DuitNow · TnG · transfer bank',
                'action' => 'Cek pembayaran',
            ],
            'ship' => [
                'label' => 'Siap dikirim',
                'sub' => 'Sudah dibayar, menunggu AWB J&T',
                'action' => 'Kirim sekarang',
            ],
            'stock' => [
                'label' => 'Stok menipis',
                'sub' => 'Di batas peringatan atau di bawahnya',
                'action' => 'Isi stok',
            ],
            'returns' => [
                'label' => 'Permintaan retur',
                'sub' => 'Menunggu keputusanmu',
                'action' => 'Tinjau',
            ],
            'reviews' => [
                'label' => 'Ulasan untuk disetujui',
                'sub' => 'Belum tampil di toko',
                'action' => 'Setujui',
            ],
        ],

        'sales' => 'Penjualan',
        'period' => 'Periode',

        'ranges' => [
            'today' => 'Hari ini',
            '7d' => '7 hari',
            '30d' => '30 hari',
        ],

        'range-words' => [
            'today' => 'hari ini',
            '7d' => 'dalam 7 hari',
            '30d' => 'dalam 30 hari',
        ],

        'figures' => [
            'sales' => 'Penjualan :period',
            'orders' => 'Pesanan dibayar',
            'average' => 'Rata-rata pesanan',
            'customers' => 'Pelanggan baru',
        ],

        'paid-only' => 'Hanya menghitung pesanan yang dibayar. Yang belum dibayar ada di Verifikasi pembayaran.',
        'latest' => 'Pesanan terbaru',
        'all-orders' => 'Semua pesanan',
        'no-orders' => 'Belum ada pesanan.',
    ],

    'orders' => [
        'title' => 'Pesanan',
        'subtitle' => 'Kerjakan dari kiri ke kanan: verifikasi pembayaran, kirim, selesai.',
        'tabs-label' => 'Status pesanan',

        'tabs' => [
            'to_verify' => 'Verifikasi pembayaran',
            'to_ship' => 'Siap kirim',
            'shipping' => 'Dikirim',
            'delivered' => 'Terkirim',
            'returns' => 'Retur',
            'awaiting_payment' => 'Belum dibayar',
            'failed_delivery' => 'Gagal kirim',
            'all' => 'Semua',
        ],

        'search-label' => 'Cari pesanan',
        'search-placeholder' => 'No. pesanan, nama, telepon, atau AWB',
        'payment-label' => 'Metode pembayaran',
        'payment-all' => 'Semua metode pembayaran',
        'period-label' => 'Tanggal',

        'periods' => [
            'all' => 'Semua waktu',
            'today' => 'Hari ini',
            '7d' => '7 hari terakhir',
            '30d' => '30 hari terakhir',
        ],

        'filter' => 'Saring',
        'clear-filters' => 'Hapus saringan',

        'columns' => [
            'order' => 'Pesanan',
            'customer' => 'Pelanggan',
            'total' => 'Total',
            'payment' => 'Pembayaran',
            'status' => 'Status',
            'action' => 'Aksi',
        ],

        'select-all' => 'Pilih semua pesanan di halaman ini',
        'select-order' => 'Pilih pesanan :order',
        'items' => ':count barang',
        'selected' => ':count dipilih',
        'generate' => 'Buat AWB J&T',
        'generate-confirm' => 'Buat AWB J&T untuk pesanan yang dipilih? Setiap AWB ditagihkan ke akun kurir.',
        'print' => 'Cetak label polos',
        'clear' => 'Hapus',

        'actions' => [
            'verify' => 'Verifikasi',
            'ship' => 'Kirim',
            'review' => 'Tinjau',
            'view' => 'Lihat',
        ],

        'showing' => 'Menampilkan :from–:to dari :total',
        'empty' => 'Tidak ada pesanan yang cocok.',
        'previous' => 'Halaman sebelumnya',
        'next' => 'Halaman berikutnya',

        'labels' => [
            'title' => 'Label polos (:count)',
            'print' => 'Cetak',
            'to' => 'Kirim ke',
            'from' => 'Dari',
            'phone' => 'Telepon',
            'order' => 'Pesanan',
            'contents' => 'Isi',
            'no-address' => 'Pesanan ini tidak punya alamat kirim.',
        ],
    ],
];
