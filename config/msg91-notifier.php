<?php

return [
    'auth_key' => env('MSG91_AUTH_KEY', ''),
    'base_url' => env('MSG91_BASE_URL', 'https://control.msg91.com/api/v5'),
    
    'defaults' => [
        'sms_sender_id' => env('MSG91_SMS_SENDER_ID', ''),
        'whatsapp_integrated_number' => env('MSG91_WHATSAPP_NUMBER', ''),
        'email_from' => env('MSG91_EMAIL_FROM', 'noreply@yourdomain.com'),
        'email_from_name' => env('MSG91_EMAIL_FROM_NAME', 'App Name'),
    ],

    // Optional: Define available system events so the Admin UI can list them in a dropdown
    'events' => [
        'user_registered' => 'User Registration',
        'forgot_password' => 'Forgot Password',
        'order_confirmed' => 'Order Confirmation',
    ],
];