<?php

return [
    // The Marpokat server's Console API: the only place this app keeps or reads data.
    'console' => [
        'url' => env('CONSOLE_API_URL', 'http://localhost:8081/console/v1'),
        'key' => env('CONSOLE_SERVICE_KEY', ''),
        'timeout' => 10,
    ],

    // The public chat API, for the examples shown to developers.
    'marpokat' => [
        'api_url' => env('MARPOKAT_API_URL', 'https://api-marpokat.rizkysiregar.my.id'),
    ],
];
