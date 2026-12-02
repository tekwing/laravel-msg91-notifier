<?php

return [
    'auth_key' => env('MSG91_AUTH_KEY', ''),
    'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'),

    'events' => [
        'user_registered' => 'User Registration',
        'forgot_password' => 'Forgot Password',
        'order_confirmed' => 'Order Confirmation',
    ],
];