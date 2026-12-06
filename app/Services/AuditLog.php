<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class AuditLog
{
    /** Insert-only record of a sensitive admin action. */
    public static function record(int $actorId, string $action, string $targetType, int|string $targetId, array $details = []): void
    {
        Database::pdo()->prepare(
            'INSERT INTO admin_audit_logs (actor_id, action, target_type, target_id, details, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        )->execute([
            $actorId,
            $action,
            $targetType,
            (string) $targetId,
            json_encode($details, JSON_THROW_ON_ERROR),
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
