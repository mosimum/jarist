<?php

return [
    'domain' => env('APP_URL', 'http://127.0.0.1:8000'),

    'frontend_url' => env('FRONTEND_URL', 'http://127.0.0.1:5173'),

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'faraz' => [
            'api_key' => env('FARAZ_SMS_API_KEY'),
            'line_number' => env('FARAZ_SMS_LINE_NUMBER'),
            'otp_pattern' => env('FARAZ_SMS_OTP_PATTERN'),
            'base_url' => env('FARAZ_SMS_BASE_URL', 'https://api.iranpayamak.com'),
        ],
        'otp_ttl' => 120,
        'otp_max_attempts' => 5,
        'otp_max_send_per_window' => 3,
        'otp_window' => 600,
    ],

    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        'sandbox' => (bool) env('ZARINPAL_SANDBOX', true),
        'callback_url' => env('ZARINPAL_CALLBACK_URL', env('APP_URL').'/api/v1/payments/zarinpal/callback'),
        'request_url' => 'https://payment.zarinpal.com/pg/v4/payment/request.json',
        'verify_url' => 'https://payment.zarinpal.com/pg/v4/payment/verify.json',
        'start_url' => 'https://payment.zarinpal.com/pg/StartPay/',
        'sandbox_request_url' => 'https://sandbox.zarinpal.com/pg/v4/payment/request.json',
        'sandbox_verify_url' => 'https://sandbox.zarinpal.com/pg/v4/payment/verify.json',
        'sandbox_start_url' => 'https://sandbox.zarinpal.com/pg/StartPay/',
    ],

    'ai' => [
        'provider' => env('AI_DEFAULT_PROVIDER', 'deepseek'),
        'model' => env('AI_DEFAULT_MODEL', 'deepseek-flash'),
        'keys' => [
            'deepseek' => env('JARIST_DEEPSEEK_KEY'),
            'openrouter' => env('JARIST_OPENROUTER_KEY'),
            'gemini' => env('JARIST_GEMINI_KEY'),
            'nvidia' => env('JARIST_NVIDIA_KEY'),
        ],
        'usd_to_toman' => (int) env('AI_USD_TO_TOMAN', 100_000),
        'monthly_cost_toman' => (int) env('AI_MONTHLY_COST_CAP', 50_000_000),
        'max_monthly_cost_toman' => (int) env('AI_MONTHLY_COST_CAP', 50_000_000),
    ],

    'pagespeed' => [
        'key' => env('GOOGLE_PAGESPEED_KEY'),
        'lighthouse_script' => env('LIGHTHOUSE_SCRIPT', base_path('../tools/lighthouse/run.mjs')),
        'node' => env('NODE_BINARY', PHP_OS_FAMILY === 'Windows' ? 'C:\\Program Files\\nodejs\\node.exe' : '/usr/bin/node'),
        'chrome_path' => env('CHROME_PATH', PHP_OS_FAMILY === 'Windows' ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe' : '/usr/bin/chromium-browser'),
    ],

    'pdf' => [
        'ghostscript_path' => env('GHOSTSCRIPT_PATH', PHP_OS_FAMILY === 'Windows' ? 'C:/Program Files/gs/gs10.08.0/bin/gswin64c.exe' : '/usr/bin/gs'),
    ],

    'mockups' => [
        'python' => env('MOCKUP_PYTHON', PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3'),
        'script' => env('MOCKUP_SCRIPT', base_path('tools/mockup_compose.py')),
    ],

    'security' => [        'max_upload_kb' => 8192,
        'crawler_timeout' => 15,
        'crawler_max_bytes' => 2_000_000,
        'crawler_max_redirects' => 5,
        'allow_private_hosts' => (bool) env('CRAWLER_ALLOW_PRIVATE', false),
        'allowed_ports' => [80, 443, 8080, 8443],
    ],

    'pagination' => [
        'per_page' => 20,
        'max_per_page' => 100,
    ],
];
