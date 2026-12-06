<?php

declare(strict_types=1);

// Usage: php bin/create-admin.php admin@example.com "Full Name" "Role Name"
// Creates or updates a staff account. Run from the server shell, not the browser.
if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

[, $email, $name, $roleName] = array_pad($argv, 4, null);
if ($email === null || $name === null || $roleName === null) {
    exit("Usage: php bin/create-admin.php <email> <full name> <role>\n");
}

$config = require __DIR__ . '/../config/app.php';
$pdo = Database::connection($config);

$password = bin2hex(random_bytes(9));
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'INSERT INTO users (email, password_hash, status, email_verified_at)
         VALUES (?, ?, "active", NOW())
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), status = "active"'
    )->execute([strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);

    $userId = (int) $pdo->query(
        'SELECT id FROM users WHERE email = ' . $pdo->quote(strtolower($email))
    )->fetchColumn();

    $pdo->prepare(
        'INSERT IGNORE INTO user_profiles (user_id, full_name, country) VALUES (?, ?, "Staff")'
    )->execute([$userId, $name]);

    $pdo->prepare(
        'INSERT IGNORE INTO user_roles (user_id, role_id)
         SELECT ?, id FROM roles WHERE name = ?'
    )->execute([$userId, $roleName]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    exit('Failed: ' . $e->getMessage() . "\n");
}

echo "Admin ready: {$email} ({$roleName})\n";
echo "Temporary password: {$password}\n";
echo "Sign in and change this password immediately.\n";
