<?php

return [

    /*
    |--------------------------------------------------------------------------
    | MDM API Yayasan Pendidikan Putra Harapan
    |--------------------------------------------------------------------------
    |
    | Konfigurasi koneksi ke RESTful API Master Data Management (MDM)
    | Yayasan Pendidikan Putra Harapan Purwokerto (Laravel Sanctum Bearer).
    |
    */

    'driver' => env('MDM_DRIVER', 'auto'),

    'base_url' => env('MDM_API_BASE_URL', 'https://mdm.putraharapan.my.id/api'),

    'token' => env('MDM_API_TOKEN'),

    'timeout' => (int) env('MDM_API_TIMEOUT', 15),

    'retry' => [
        'times' => (int) env('MDM_API_RETRY_TIMES', 2),
        'sleep_ms' => (int) env('MDM_API_RETRY_SLEEP', 200),
    ],

];
