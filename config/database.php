<?php
declare(strict_types=1);

return [
    'host' => (string) env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),
    'name' => (string) env('DB_NAME', 'social_reward_pro'),
    'user' => (string) env('DB_USER', 'root'),
    'pass' => (string) env('DB_PASS', ''),
];
