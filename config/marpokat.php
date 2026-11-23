<?php

return [
    // Open for anyone with a Turnstile check, or closed (the register page says so). A switch to turn when there is abuse.
    'registration_open' => (bool) env('REGISTRATION_OPEN', true),

    // What the legal pages show about who runs the service.
    'legal' => [
        'contact_email' => env('LEGAL_CONTACT_EMAIL'),
        'updated' => '23 November 2026',
    ],
];
