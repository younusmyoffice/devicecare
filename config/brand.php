<?php

return [
    'proof_retention_days' => (int) env('BUYBACK_PROOF_RETENTION_DAYS', 90),
    'name' => strcasecmp((string) env('BRAND_NAME'), 'DeviceCare') === 0 ? 'Mydeviceservice.com' : (env('BRAND_NAME') ?: 'Mydeviceservice.com'),
    'tagline' => 'Laptop, MacBook and desktop repairs.',
    'phone' => env('BRAND_PHONE', '+918000000000'),
    'whatsapp' => env('BRAND_WHATSAPP', '918000000000'),
    'email' => env('BRAND_EMAIL', 'contact@mydeviceservice.com'),
    'support_email' => env('BRAND_SUPPORT_EMAIL', 'contact@mydeviceservice.com'),
    'hours' => env('BRAND_HOURS') ?: 'Mon–Sat, 9:00–20:00',
    'gst_registered' => (bool) env('BUSINESS_GST_REGISTERED', true),
    'gstin' => env('BRAND_GSTIN', '29ABCDE1234F1Z5'),
    'address' => env('BRAND_ADDRESS') ?: 'Coles Road, Frazer Town, Bengaluru, Karnataka 560005',
    'state' => env('BRAND_STATE') ?: 'Karnataka',
    'state_code' => env('BRAND_STATE_CODE') ?: '29',
    'primary_color' => '#0F766E',
    'accent_color' => '#F59E0B',
    'return_window_days' => (int) env('RETURN_WINDOW_DAYS', 7),
    'cod_max_amount' => (int) env('COD_MAX_AMOUNT', 3000000),
    'gst_rate' => 18,
    'inspection_fee' => 29900,
    // OTP sends allowed per phone number per run; the E2E suite raises this.
    'otp_send_limit' => (int) env('OTP_SEND_LIMIT', 3),
    'free_shipping_above' => 0,
    'shipping_fee' => 0,
    'currency' => 'INR',
    'logo_text' => 'mydeviceservice',
];
