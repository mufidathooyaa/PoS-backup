<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Operasional POS
    |--------------------------------------------------------------------------
    |
    | Semua konfigurasi domain bisnis yang bisa dikustomisasi via .env
    | tanpa perlu mengubah kode aplikasi.
    |
    */

    // POSFR-09: Batas hari maksimum untuk melakukan refund sejak tanggal transaksi.
    // Kasir tidak bisa refund transaksi yang lebih lama dari nilai ini.
    // Admin/Supervisor dikecualikan dan bisa refund kapan saja.
    // Ubah via env: REFUND_WINDOW_DAYS=30
    'refund_window_days' => (int) env('REFUND_WINDOW_DAYS', 30),

];
