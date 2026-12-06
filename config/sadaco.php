<?php

return [
    'cooperative' => [
        'name' => env('SADACO_COOP_NAME', 'San Agustin DAVSUR Agriculture Cooperative (SADACO)'),
        'address' => env('SADACO_COOP_ADDRESS', 'San Agustin, Digos City, Davao del Sur'),
    ],

    'ml_service' => [
        'url' => rtrim((string) env('ML_SERVICE_URL', 'http://127.0.0.1:8001'), '/'),
        'api_key' => env('ML_SERVICE_API_KEY', ''),
        'timeout_seconds' => (int) env('ML_SERVICE_TIMEOUT', 15),
        'retrain_timeout_seconds' => (int) env('ML_SERVICE_RETRAIN_TIMEOUT', 120),
    ],

    'uploads' => [
        'disk' => env('SADACO_PRIVATE_DISK', 'local'),
        'max_kb' => (int) env('SADACO_MAX_UPLOAD_KB', 5120),
        'allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],
];
