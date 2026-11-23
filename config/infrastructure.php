<?php

/*
|--------------------------------------------------------------------------
| Optional infrastructure switches
|--------------------------------------------------------------------------
|
| Every switch is env-driven and has a safe local default. Production can move
| cache/queue to Redis, media to S3/R2, search to Meilisearch and errors to
| Sentry without code changes.
|
*/
return [
    'cache' => env('CACHE_STORE', 'database'),
    'queue' => env('QUEUE_CONNECTION', 'database'),

    'storage' => [
        'disk' => env('MEDIA_DISK', 'public'),
        's3_key' => env('AWS_ACCESS_KEY_ID'),
        's3_secret' => env('AWS_SECRET_ACCESS_KEY'),
        's3_region' => env('AWS_DEFAULT_REGION', 'ap-south-1'),
        's3_bucket' => env('AWS_BUCKET'),
        's3_endpoint' => env('AWS_ENDPOINT'), // Cloudflare R2 endpoint
        's3_use_path_style' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    ],

    'search' => [
        'driver' => env('SCOUT_DRIVER', 'collection'),
        'meilisearch_host' => env('MEILISEARCH_HOST'),
        'meilisearch_key' => env('MEILISEARCH_KEY'),
        'fallback' => 'database',
    ],

    'monitoring' => [
        'driver' => env('ERROR_REPORTING_DRIVER', 'log'), // log | sentry
        'dsn' => env('SENTRY_LARAVEL_DSN'),
        'sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0.1),
    ],
];
