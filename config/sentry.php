<?php

use App\Support\ScrubSentryEvent;

return [
    'dsn' => env('SENTRY_LARAVEL_DSN') ?: null,
    'send_default_pii' => env('SENTRY_SEND_DEFAULT_PII', false),
    'max_request_body_size' => 'none',
    'before_send' => [ScrubSentryEvent::class, 'beforeSend'],
];
