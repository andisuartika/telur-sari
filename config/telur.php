<?php

return [
    // Jatuh tempo default untuk penjualan tempo (hari).
    'default_due_days' => (int) env('DEFAULT_DUE_DAYS', 7),

    // Jenis pelanggan yang bisa dipilih di master pelanggan.
    'customer_types' => ['Umum', 'Hotel / Restoran', 'Toko / Warung', 'Pengecer', 'Konsinyasi'],

    // Pusat dan zoom awal peta pemilih lokasi (default: Bali) bila titik belum diisi.
    'map_center' => [(float) env('MAP_CENTER_LAT', -8.35), (float) env('MAP_CENTER_LNG', 115.1)],
    'map_zoom' => (int) env('MAP_ZOOM', 9),
];
