<?php

return [
    'default_per_page' => (int) env('NOTIFICATIONS_PER_PAGE', 15),
    'max_per_page' => (int) env('NOTIFICATIONS_MAX_PER_PAGE', 50),
    'queue' => env('NOTIFICATIONS_QUEUE', 'default'),
    'push_enabled' => (bool) env('PUSH_ENABLED', true),
    'job' => [
        'tries' => (int) env('NOTIFICATIONS_JOB_TRIES', 3),
        'backoff' => (int) env('NOTIFICATIONS_JOB_BACKOFF', 60),
        'timeout' => (int) env('NOTIFICATIONS_JOB_TIMEOUT', 120),
    ],
];
