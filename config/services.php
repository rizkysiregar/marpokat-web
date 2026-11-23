<?php

return [
    // The Marpokat server's Console API: the only place this app keeps or reads data.
    'console' => [
        'url' => env('CONSOLE_API_URL', 'http://localhost:8081/console/v1'),
        'key' => env('CONSOLE_SERVICE_KEY', ''),
        'timeout' => 10,
    ],

    // Cloudflare Turnstile: a check that a person is filling in a form, without a puzzle. Off until both keys are set.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],

    // The public chat API, for the examples shown to developers.
    'marpokat' => [
        'api_url' => env('MARPOKAT_API_URL', 'https://api-marpokat.rizkysiregar.my.id'),
    ],
];
