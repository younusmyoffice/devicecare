<?php

return [

    /*
    |--------------------------------------------------------------------------
    | REST API v1
    |--------------------------------------------------------------------------
    |
    | The mobile app was dropped in favour of the PWA, so the JSON API is off
    | by default. Set API_ENABLED=true to expose /api/v1 (used by integrations
    | and by the test suite, which enables the flag explicitly).
    |
    */

    'enabled' => (bool) env('API_ENABLED', false),

];
