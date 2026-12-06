<?php
declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'SOCIAL REWARD PRO'),
    'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'withdrawals' => [
        'min_minor' => (int) env('MIN_WITHDRAWAL_MINOR', 5000),
        'max_minor' => (int) env('MAX_WITHDRAWAL_MINOR', 500000),
        'daily_limit_minor' => (int) env('DAILY_WITHDRAWAL_LIMIT_MINOR', 1000000),
        'fee_minor' => (int) env('WITHDRAWAL_FEE_MINOR', 0),
        'high_value_minor' => (int) env('HIGH_VALUE_WITHDRAWAL_MINOR', 200000),
    ],
    'payouts' => [
        // disabled | test | live. Defaults to disabled so nothing moves money until you opt in.
        'mode' => (string) env('PAYOUT_MODE', 'disabled'),
        'webhook_secret' => (string) env('PAYOUT_WEBHOOK_SECRET', ''),
        'key' => (string) env('PAYOUT_PROVIDER_KEY', ''),
        'secret' => (string) env('PAYOUT_PROVIDER_SECRET', ''),
        'account_number' => (string) env('RAZORPAYX_ACCOUNT_NUMBER', ''),
    ],
    'whatsapp' => [
        'fallback' => preg_replace('/\D/', '', (string) env('WHATSAPP_FALLBACK_NUMBER', '')),
    ],
    'mail' => [
        'from' => (string) env('MAIL_FROM', 'no-reply@example.com'),
    ],
    'login' => [
        'max_attempts' => 5,
        'window_minutes' => 15,
    ],
    'tasks' => [
        'hourly_submission_limit' => 20,
    ],
];
