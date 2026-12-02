<?php

return [
    /** Request per menit per user/IP untuk seluruh API. */
    'api' => env('RATE_LIMIT_API', 120),

    /** Request per menit per IP untuk halaman web (non-API). */
    'web' => env('RATE_LIMIT_WEB', 300),

    /** Percobaan login per menit per email+IP. */
    'login' => env('RATE_LIMIT_LOGIN', 5),

    /** Percobaan login per menit per IP. */
    'login_ip' => env('RATE_LIMIT_LOGIN_IP', 20),

    /** Signup / forgot / reset password per menit per IP. */
    'sensitive' => env('RATE_LIMIT_SENSITIVE', 5),

    /** Signup / forgot / reset password per jam per IP. */
    'sensitive_hourly' => env('RATE_LIMIT_SENSITIVE_HOURLY', 30),

    /** Upload file per menit per user/IP. */
    'uploads' => env('RATE_LIMIT_UPLOADS', 20),
];
