<?php
declare(strict_types=1);

// Usage (CLI only). Creates the first Super Admin. The password is read from the environment
// so it never appears in shell history or in the repository:
//   ADMIN_EMAIL=you@example.com ADMIN_PASSWORD='long-random-password' ADMIN_NAME='Owner' php database/seed_admin.php

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$email = strtolower((string) getenv('ADMIN_EMAIL'));
$password = (string) getenv('ADMIN_PASSWORD');
$name = (string) (getenv('ADMIN_NAME') ?: 'Administrator');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
    exit("Set ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters.\n");
}

$pdo = Database::pdo();
$stmt = $pdo->prepare(
    "INSERT INTO users (name, email, password_hash, role, status, email_verified_at, created_at, updated_at)
     VALUES (?, ?, ?, 'super_admin', 'active', NOW(), NOW(), NOW())"
);
try {
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    exit("Could not create admin (the email may already exist).\n");
}
$id = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO wallets (user_id, created_at, updated_at) VALUES (?, NOW(), NOW())')->execute([$id]);
echo "Super admin created: $email\n";
