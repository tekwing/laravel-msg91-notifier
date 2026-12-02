<?php

return [
    'auth_key' => env('MSG91_AUTH_KEY', ''),
    'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'),

    'defaults' => [
        'sms_sender_id' => env('MSG91_SMS_SENDER_ID', ''),
        'whatsapp_integrated_number' => env('MSG91_WHATSAPP_NUMBER', ''),
        'whatsapp_language_code' => env('MSG91_WHATSAPP_LANG', 'en'),
        'email_from' => env('MSG91_EMAIL_FROM', 'noreply@yourdomain.com'),
        'email_from_name' => env('MSG91_EMAIL_FROM_NAME', 'App Name'),
        'email_domain' => env('MSG91_EMAIL_DOMAIN', ''),
    ],

    'events' => [
        'user_registered' => 'User Registration',
        'forgot_password' => 'Forgot Password',
        'order_confirmed' => 'Order Confirmation',
    ],
];