<?php

return [
    'alerts' => [
        'enabled' => env('LOGGERDB_ALERTS_ENABLED', true),
        'emails'  => array_filter(array_map('trim', explode(',', env('LOGGERDB_ALERTS_EMAILS', '')))),
        'dedup_seconds' => (int) env('LOGGERDB_ALERTS_DEDUP', 60),
        'levels' => ['warning', 'error'],
        'alert_on_outcome_false' => true,
    ],
    'sanitize' => [
        'block_keys' => ['authorization', 'password', 'api_key', 'token'],
        'truncate_at' => 5000,
    ],
];
