<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/** Server-side permission checks. Only active users can hold permissions. */
final class Rbac
{
    public function __construct(private PDO $pdo)
    {
    }

    public function can(int $userId, string $permission): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $stmt = $this->pdo->prepare(
            'SELECT 1
               FROM users u
               JOIN user_roles ur        ON ur.user_id = u.id
               JOIN role_permissions rp  ON rp.role_id = ur.role_id
               JOIN permissions p        ON p.id = rp.permission_id
              WHERE u.id = ? AND u.status = "active" AND p.name = ?
              LIMIT 1'
        );
        $stmt->execute([$userId, $permission]);
        return (bool) $stmt->fetchColumn();
    }
}
