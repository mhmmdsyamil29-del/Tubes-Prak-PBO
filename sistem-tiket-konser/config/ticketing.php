<?php

return [
    'timezone' => env('TICKETING_TIMEZONE', 'Asia/Jakarta'),

    // Batas waktu pembayaran sebelum kuota dikembalikan.
    'payment_window_minutes' => (int) env('TICKETING_PAYMENT_WINDOW', 60),

    // Rekening tujuan transfer (GANTI di file .env).
    'bank' => [
        'name' => env('TICKETING_BANK_NAME', 'Bank Contoh'),
        'account' => env('TICKETING_BANK_ACCOUNT', '0000000000'),
        'holder' => env('TICKETING_BANK_HOLDER', 'PT Contoh Promotor'),
    ],
];
