<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Intelligence service (Brand Brain and AI Gateway)
|--------------------------------------------------------------------------
|
| The private Node service under services/intelligence. Laravel signs a
| short-lived assertion for every call, carrying the signed-in user, their
| current workspace and only the ability that call needs. The service never
| receives a workspace from the browser.
|
*/

return [

    'enabled' => (bool) env('INTELLIGENCE_ENABLED', false),

    'url' => rtrim((string) env('INTELLIGENCE_URL', 'http://127.0.0.1:4100'), '/'),

    'assertion' => [
        'secret' => env('INTELLIGENCE_ASSERTION_SECRET'),
        'issuer' => env('INTELLIGENCE_ASSERTION_ISSUER', 'personal-brand-os-laravel'),
        'audience' => env('INTELLIGENCE_ASSERTION_AUDIENCE', 'personal-brand-os-intelligence'),
        'ttl' => (int) env('INTELLIGENCE_ASSERTION_TTL', 60),
    ],

    'timeout' => (int) env('INTELLIGENCE_TIMEOUT', 30),

    'connect_timeout' => (int) env('INTELLIGENCE_CONNECT_TIMEOUT', 2),

];
