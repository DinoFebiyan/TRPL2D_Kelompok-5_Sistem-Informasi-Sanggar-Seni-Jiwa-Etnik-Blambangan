<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar IP/CIDR reverse proxy yang tepercaya, dipisahkan koma
    | (contoh: "127.0.0.1,172.16.0.0/12"). Biarkan kosong bila aplikasi tidak
    | berada di belakang reverse proxy. Jangan gunakan '*' di produksi karena
    | header X-Forwarded-For dapat dipalsukan untuk melewati rate limiter IP.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
