<?php

$origins = explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''));

return [
    'paths' => ['api/v1/health'],
    'allowed_methods' => ['GET'],
    'allowed_origins' => array_values(array_filter(array_map('trim', $origins))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
