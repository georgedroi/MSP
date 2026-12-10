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

    'order' => [
        'title' => 'Pesanan #:order',
        'position' => 'Pesanan :position dari :total di daftar ini',
        'previous' => 'Pesanan sebelumnya',
        'next' => 'Pesanan berikutnya',
        'full-details' => 'Detail lengkap',
        'progress-label' => 'Progres pesanan',
        'progress' => [
            'placed' => 'Dibuat',
            'verified' => 'Pembayaran terverifikasi',
            'packed' => 'Dikemas',
            'shipped' => 'Dikirim',
            'delivered' => 'Terkirim',
        ],
        'verify' => [
            'title' => 'Apakah :amount sudah masuk?',
            'search' => 'Cari referensi di aplikasi :method atau bank Anda',
            'waiting' => 'Menunggu :time',
            'slip' => 'Bukti bayar',
            'slip-status' => [
                'pending' => 'menunggu dicek',
                'approved' => 'diterima',
                'rejected' => 'dikembalikan',
            ],
            'received' => ':amount diterima',
            'problem' => 'Masalah dengan pembayaran ini…',
            'problem-note' => 'Apa masalahnya? Hanya staf yang melihat catatan ini.',
            'problem-send' => 'Tandai bermasalah',
            'save-slip' => 'Simpan bukti',
            'slip-from-whatsapp' => 'Bukti bayar dari WhatsApp (JPG, PNG, atau WEBP)',
            'remind' => 'Belum · kirim pengingat WhatsApp',
        ],
        'sku' => 'SKU :sku',
        'pack' => [
            'title' => 'Kemas',
            'help' => 'Centang tiap barang saat masuk kotak. Kotak polos, tanpa slip harga di dalam.',
            'count' => ':done dari :total barang dikemas.',
            'all' => 'Semua barang dikemas.',
            'continue' => 'Sudah dikemas · lanjut',
        ],
        'ship' => [
            'title' => 'Kirim dengan :carrier',
            'weight' => 'Berat',
            'service' => 'Layanan',
            'sender' => 'Nama pengirim di label',
            'weight-help' => 'Berat dijumlahkan dari produk.',
            'generate' => 'Buat AWB & kirim',
            'manual' => 'Ketik AWB dari aplikasi kurir saja',
            'awb' => 'Nomor AWB',
            'save-awb' => 'Simpan AWB & kirim',
        ],
        'shipped' => [
            'title' => 'Dikirim',
            'awb' => 'AWB',
            'reprint' => 'Cetak label polos',
            'send-tracking' => 'Kirim pelacakan lewat WhatsApp',
            'update' => 'Update pengiriman',
            'note' => 'Catatan (wajib jika gagal kirim)',
            'save' => 'Simpan update',
        ],
        'delivered' => [
            'title' => 'Terkirim',
        ],
        'other' => [
            'title' => 'Tidak ada yang perlu dikerjakan',
            'help' => 'Pesanan ini tidak memakai langkah pembayaran manual. Buka Detail lengkap untuk yang lain.',
        ],
        'items' => [
            'title' => 'Total pesanan',
            'subtotal' => 'Subtotal',
            'discount' => 'Voucher',
            'shipping' => 'Ongkir',
            'total' => 'Total',
        ],
        'customer' => [
            'title' => 'Pelanggan',
            'orders' => ':count pesanan',
        ],
        'ship-to' => [
            'title' => 'Kirim ke',
            'copy' => 'Salin',
            'copied' => 'Tersalin',
        ],
        'note' => [
            'title' => 'Catatan staf',
            'placeholder' => 'Hanya staf yang melihat catatan ini.',
            'save' => 'Simpan catatan',
        ],
        'more' => [
            'title' => 'Aksi lain',
            'resend' => 'Kirim ulang instruksi bayar lewat WhatsApp',
            'full' => 'Refund, batal, faktur, dan pengiriman (detail lengkap)',
            'manager-help' => 'Untuk mengubah pesanan, batalkan lalu buat pesanan baru.',
            'need-manager' => 'Refund dan pembatalan perlu manajer.',
        ],
        'hints' => [
            'verify' => 'Langkah 1 dari 3 · cek pembayaran',
            'pack' => 'Langkah 2 dari 3 · kemas barang',
            'ship' => 'Langkah 3 dari 3 · kirim',
            'shipped' => 'Dikirim · menunggu diterima',
            'delivered' => 'Pesanan ini selesai',
            'other' => 'Lihat detail lengkap',
        ],
        'next-order' => 'Pesanan berikutnya →',
    ],
];
