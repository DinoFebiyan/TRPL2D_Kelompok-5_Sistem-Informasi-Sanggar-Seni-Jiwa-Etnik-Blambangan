<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kredensial Awal Seeder
    |--------------------------------------------------------------------------
    | BUG-70: jangan memanggil env() langsung dari seeder karena nilainya
    | menjadi null setelah `php artisan config:cache`. Semua nilai dibaca
    | lewat file config ini agar tetap tersedia saat konfigurasi di-cache.
    |
    */

    'superadmin_name' => env('SUPERADMIN_NAME'),
    'superadmin_email' => env('SUPERADMIN_EMAIL'),
    'superadmin_password' => env('SUPERADMIN_PASSWORD'),

    'admin_name' => env('ADMIN_NAME'),
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),

    'otp_name' => env('OTP_NAME'),
    'otp_email' => env('OTP_EMAIL'),
    'otp_password' => env('OTP_PASSWORD'),

];
