<?php

return [
    // Isi telur per kerat. Disimpan juga di tiap batch dan nota, jadi riwayat tidak berubah.
    'eggs_per_tray' => (int) env('EGGS_PER_TRAY', 30),

    // Jatuh tempo default untuk penjualan tempo (hari).
    'default_due_days' => (int) env('DEFAULT_DUE_DAYS', 7),
];
