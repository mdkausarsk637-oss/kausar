<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class AuthService
{
    private const MAX_FAILURES = 5;
    private const LOCK_WINDOW_MINUTES = 15;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array{full_name:string,email:string,phone:string,country:string,password:string} $data
     * @return int new user id
     */
    public function register(array $data): int
    {
        $email = strtolower(trim($data['email']));
        if ($this->emailExists($email)) {
            throw new RuntimeException('An account with this email already exists.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (email, password_hash, status) VALUES (?, ?, ?)'
            );
            $stmt->execute([
                $email,
                password_hash($data['password'], PASSWORD_DEFAULT),
                'active',
            ]);
            $userId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                'INSERT INTO user_profiles (user_id, full_name, phone, country) VALUES (?, ?, ?, ?)'
            )->execute([$userId, $data['full_name'], $data['phone'], $data['country']]);

            $this->pdo->prepare('INSERT INTO wallets (user_id) VALUES (?)')->execute([$userId]);

            $this->pdo->commit();
            return $userId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Returns the user id on success, null on bad credentials.
     * Throws when the email/IP is temporarily locked out.
     */
    public function attempt(string $email, string $password, string $ip): ?int
    {
        $email = strtolower(trim($email));
        if ($this->isLockedOut($email, $ip)) {
            throw new RuntimeException('Too many failed attempts. Try again in ' . self::LOCK_WINDOW_MINUTES . ' minutes.');
        }

        $stmt = $this->pdo->prepare('SELECT id, password_hash, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $valid = $user && password_verify($password, $user['password_hash']);
        $this->recordAttempt($email, $ip, $valid && $user['status'] === 'active');

        if (!$valid) {
            return null;
        }
        if ($user['status'] !== 'active') {
            throw new RuntimeException('This account is not active. Contact support.');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

        return (int) $user['id'];
    }

    private function isLockedOut(string $email, string $ip): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
              WHERE success = 0
                AND created_at > (NOW() - INTERVAL ' . self::LOCK_WINDOW_MINUTES . ' MINUTE)
                AND (email = ? OR ip_address = ?)'
        );
        $stmt->execute([$email, $ip]);
        return (int) $stmt->fetchColumn() >= self::MAX_FAILURES;
    }

    private function recordAttempt(string $email, string $ip, bool $success): void
    {
        $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)'
        )->execute([$email, $ip, $success ? 1 : 0]);
    }

    private function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }
}
