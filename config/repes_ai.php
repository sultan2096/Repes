<?php

return [
    'enabled' => env('REPES_AI_ENABLED', true),
    'service_url' => env('REPES_AI_URL', 'http://repes-ai:8100'),
    'secret' => env('REPES_AI_SECRET', ''),
    'timeout' => (int) env('REPES_AI_TIMEOUT', 30),
    'rate_limit' => (int) env('REPES_AI_RATE_LIMIT', 10), // requêtes/minute/IP
];
