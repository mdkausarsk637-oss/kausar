<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                $stmt = Database::pdo()->prepare(
                    'SELECT id, name, email, role, status, email_verified_at, upi_id
                     FROM users WHERE id = ? AND deleted_at IS NULL'
                );
                $stmt->execute([(int) $id]);
                $user = $stmt->fetch();
                if ($user && $user['status'] === 'active') {
                    self::$user = $user;
                } else {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function hasRole(array $roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        self::$loaded = false;
        self::$user = null;
    }

    /** Ends the session completely: clears data, deletes the cookie, and destroys the server-side session. */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies') && session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $p['path'],
                'domain' => $p['domain'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$loaded = false;
        self::$user = null;
    }
}
