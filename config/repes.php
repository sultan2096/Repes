<?php

return [
    'offer' => env('APP_OFFER', 'complete'),

    'offers' => [
        'essential' => [
            'portal.public', 'documents.library', 'reports.basic', 'tracking.simple',
        ],
        'intermediate' => [
            'portal.public', 'documents.library', 'reports.basic', 'tracking.simple',
            'tracking.complete', 'dashboards', 'validations', 'alerts',
            'parliamentary.space', 'meetings', 'ai.summaries',
        ],
        'complete' => [
            'portal.public', 'documents.library', 'reports.basic', 'tracking.simple',
            'tracking.complete', 'dashboards', 'validations', 'alerts',
            'parliamentary.space', 'meetings', 'ai.summaries',
            'ai.assistant', 'ai.report_writing', 'ai.translation', 'bilingual',
            'budget', 'import_export.advanced', 'security.enhanced',
        ],
    ],

    'surveillance_enabled' => env('FEATURE_SURVEILLANCE', false),

    'ai' => [
        'provider' => env('AI_PROVIDER'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'base_url' => env('AI_BASE_URL'),
    ],

    'idle_timeout_minutes' => 30,
    'lockout' => ['max_attempts' => 5, 'minutes' => 15],
    'invitation_ttl_hours' => 72,
    'password_min_length' => 12,
];
