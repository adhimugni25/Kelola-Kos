<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun super admin awal
    |--------------------------------------------------------------------------
    |
    | Dipakai seeder. Nilai sandi hanya boleh berasal dari environment.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kunci tanda QR bukti pembayaran
    |--------------------------------------------------------------------------
    |
    | Dipakai HMAC pada payment_receipts.signature.
    |
    */

    'receipt_hmac_key' => env('RECEIPT_HMAC_KEY', env('APP_KEY')),

];
