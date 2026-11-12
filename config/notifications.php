<?php

return [
    'default_per_page' => (int) env('NOTIFICATIONS_PER_PAGE', 15),
    'max_per_page' => (int) env('NOTIFICATIONS_MAX_PER_PAGE', 50),
    'queue' => env('NOTIFICATIONS_QUEUE', 'default'),
    'push_enabled' => (bool) env('PUSH_ENABLED', true),
    'event_reminder_days_before' => (int) env('EVENT_REMINDER_DAYS_BEFORE', 1),
    'event_reminder_send_time' => env('EVENT_REMINDER_SEND_TIME', '09:00'),
    'bulk_chunk_size' => (int) env('NOTIFICATION_BULK_CHUNK_SIZE', 100),
    'types' => [
        'EVENT_REMINDER' => ['push', 'in_app'],
        'PAYMENT_SUBMITTED' => ['in_app'],
        'PAYMENT_VERIFIED' => ['push', 'email', 'in_app'],
        'PAYMENT_REJECTED' => ['push', 'email', 'in_app'],
        'TRANSACTION_EXPIRED' => ['push', 'in_app'],
        'REFUND_REQUESTED' => ['in_app'],
        'REFUND_APPROVED' => ['push', 'email', 'in_app'],
        'REFUND_REJECTED' => ['push', 'email', 'in_app'],
        'REFUND_TRANSFERRED' => ['push', 'email', 'in_app'],
        'CHANGE_REQUEST_APPROVED' => ['push', 'in_app'],
        'CHANGE_REQUEST_REJECTED' => ['push', 'in_app'],
        'EVENT_CANCELLED' => ['push', 'email', 'in_app'],
    ],
    'job' => [
        'tries' => (int) env('NOTIFICATIONS_JOB_TRIES', 3),
        'backoff' => (int) env('NOTIFICATIONS_JOB_BACKOFF', 60),
        'timeout' => (int) env('NOTIFICATIONS_JOB_TIMEOUT', 120),
    ],
];
