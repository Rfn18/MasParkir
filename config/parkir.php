<?php

return [
    'plate_service' => [
        'url' => env('PLATE_SERVICE_URL', 'http://127.0.0.1:8001'),
        'key' => env('PLATE_SERVICE_KEY'),
        'timeout' => 5,
    ],

    // skala 0–1, sama dengan output Python (cocok dengan decimal(5,2))
    'confidence' => ['tinggi' => 0.90, 'sedang' => 0.70],

    // 1–2 huruf wilayah, 1–4 angka, 0–3 huruf seri
    'plat_regex' => '/^[A-Z]{1,2}\d{1,4}[A-Z]{0,3}$/',

    'scan_ttl_menit' => 10,
];