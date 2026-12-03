<?php

return [
    'auth_key' => env('MSG91_AUTH_KEY', ''),

    'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'),

    'whatsapp_base_url' => env('MSG91_WHATSAPP_BASE_URL', 'https://api.msg91.com/api/v5'),

    'verify_ssl' => env('MSG91_VERIFY_SSL', true),

    'timeout' => (int) env('MSG91_TIMEOUT', 10),

    'connect_timeout' => (int) env('MSG91_CONNECT_TIMEOUT', 5),

    'ui' => [
        'enabled'     => env('MSG91_UI_ENABLED', true),
        'test_prefix' => env('MSG91_TEST_PREFIX', 'msg91-notifier/test'),
        'prefix'      => env('MSG91_UI_PREFIX', 'admin/msg91'),
    ],

    'events' => [
        'user_registered' => 'User Registration',
        'forgot_password' => 'Forgot Password',
        'order_confirmed' => 'Order Confirmation',
    ],
];