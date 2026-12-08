<?php

return [
    // Jatuh tempo default untuk penjualan tempo (hari).
    'default_due_days' => (int) env('DEFAULT_DUE_DAYS', 7),

    // Identitas usaha yang tampil di invoice. Rekening diisi bila pelanggan biasa bayar transfer.
    'business' => [
        'name' => env('BUSINESS_NAME', 'Telur Sari'),
        'tagline' => env('BUSINESS_TAGLINE', 'Distributor telur ayam'),
        'address' => env('BUSINESS_ADDRESS', ''),
        'phone' => env('BUSINESS_PHONE', ''),
        'bank' => env('BUSINESS_BANK', ''),                 // mis. "BRI 1234-5678-9012 a.n. Telur Sari"
        'invoice_note' => env('BUSINESS_INVOICE_NOTE', 'Terima kasih atas pembeliannya.'),
    ],

    // Lebar kertas printer thermal bawaan untuk struk (58 atau 80 mm).
    'receipt_paper' => (int) env('RECEIPT_PAPER', 58),

    // Jenis pelanggan yang bisa dipilih di master pelanggan.
    'customer_types' => ['Umum', 'Hotel / Restoran', 'Toko / Warung', 'Pengecer', 'Konsinyasi'],

    // Kategori pengeluaran bawaan. Kategori baru bisa diketik langsung di form.
    'expense_categories' => ['Bensin / transport', 'Gaji / upah', 'Listrik / air', 'Sewa', 'Perawatan kendaraan', 'Kemasan / plastik', 'Pulsa / internet', 'Lain-lain'],

    // Pusat dan zoom awal peta pemilih lokasi (default: Bali) bila titik belum diisi.
    'map_center' => [(float) env('MAP_CENTER_LAT', -8.35), (float) env('MAP_CENTER_LNG', 115.1)],
    'map_zoom' => (int) env('MAP_ZOOM', 9),
];
