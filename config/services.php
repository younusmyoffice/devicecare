<?php

return [
    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'inbound' => [
        'mailgun_key' => env('MAILGUN_INBOUND_SIGNING_KEY'),
        'twilio_account' => env('TWILIO_INBOUND_ACCOUNT_SID'),
        'twilio_token' => env('TWILIO_INBOUND_AUTH_TOKEN'),
        'twilio_url' => env('TWILIO_INBOUND_WEBHOOK_URL'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'razorpay' => [
        'driver' => env('PAYMENT_DRIVER', 'fake'),
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'otp' => [
        'driver' => env('OTP_DRIVER', 'log'),
        'test_code' => env('OTP_TEST_CODE', '123456'),
        // Staging only, and only when basic auth is on; ignored in production.
        'staging_fixed_code' => (bool) env('OTP_STAGING_FIXED_CODE', false),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'auth_key' => env('MSG91_AUTH_KEY'),
        'sender_id' => env('MSG91_SENDER_ID', 'DEVCR'),
        'otp_template_id' => env('MSG91_OTP_TEMPLATE_ID'),
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
        'token' => env('WHATSAPP_API_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    ],

    'shiprocket' => [
        'driver' => env('SHIPPING_DRIVER', 'log'),
        'token' => env('SHIPROCKET_TOKEN'),
    ],

    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT') ?: env('APP_URL'),
    ],

    'google' => [
        'maps_key' => env('GOOGLE_MAPS_KEY'),
    ],
];
