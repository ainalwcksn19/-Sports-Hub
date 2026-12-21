<?php

return [

    // Key untuk komunikasi backend dengan API Midtrans
    'server_key' => env('MIDTRANS_SERVER_KEY'),

    // Key untuk menampilkan pembayaran Midtrans Snap
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    // Key untuk memverifikasi notifikasi pembayaran
    'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),

    // Menentukan lingkungan Sandbox atau Production
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

    // Menyesuaikan konfigurasi sanitasi data pembayaran
    'is_sanitized' => env('MIDTRANS_IS_SANITIZED', true),

    // Konfigurasi keamanan transaksi kartu
    'is_3ds' => env('MIDTRANS_IS_3DS', true),

];
