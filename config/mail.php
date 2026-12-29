<?php

// Merged over the framework's default mail config.
return [
    'default' => env('MAIL_MAILER', 'cloudflare'),

    'mailers' => [
        // Cloudflare Email Service (tomahock/laravel-cloudflare-mail); reads
        // CLOUDFLARE_ACCOUNT_ID and CLOUDFLARE_API_TOKEN.
        'cloudflare' => [
            'transport' => 'cloudflare',
        ],
    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS'),
        'name' => env('MAIL_FROM_NAME', 'Fogos.pt'),
    ],
];
