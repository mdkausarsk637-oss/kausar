<?php

declare(strict_types=1);

// Values come from the git-ignored .env file (or real environment variables).
\App\Core\Env::load(dirname(__DIR__) . '/.env');

return [
    'key'      => getenv('APP_KEY') ?: '',
    'name'     => getenv('APP_NAME') ?: 'GSM Service Hub',
    'url'      => getenv('APP_URL') ?: 'http://localhost',
    'env'      => getenv('APP_ENV') ?: 'production',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'Asia/Kolkata',
    'currency' => 'INR',
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_DATABASE') ?: 'gsm_service_hub',
        'user'    => getenv('DB_USERNAME') ?: 'root',
        'pass'    => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],
];
