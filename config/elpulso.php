<?php

return [

    'splash_ms' => 4800,

    'timezone' => 'Europe/Madrid',

    'vapid' => [
        'subject' => env('PULSE_VAPID_SUBJECT', 'https://reputalis.org'),
        'public_key' => env('PULSE_VAPID_PUBLIC_KEY', ''),
        'private_key' => env('PULSE_VAPID_PRIVATE_KEY', ''),
    ],

];
