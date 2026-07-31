<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'ApplyFlow'),
    'environment' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', ''),
    'timezone' => env('APP_TIMEZONE', 'Europe/Istanbul'),
    'session' => [
        'name' => env('SESSION_NAME', 'applyflow_session'),
        'path' => env('SESSION_PATH', base_path('storage/sessions')),
    ],
    'resumes' => [
        'path' => base_path('storage/resumes'),
        'max_size' => (int) env('RESUME_MAX_SIZE', 5 * 1024 * 1024),
    ],
];
