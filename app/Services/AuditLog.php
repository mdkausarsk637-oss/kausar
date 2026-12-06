<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/** Append-only record of every administrative change. */
final class AuditLog
{
    public function __construct(private PDO $pdo)
    {
    }

    public function log(?int $actorId, string $action, string $entity, ?int $entityId, string $details): void
    {
        $this->pdo->prepare(
            'INSERT INTO audit_logs (actor_id, action, entity, entity_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $actorId,
            $action,
            $entity,
            $entityId,
            mb_substr($details, 0, 500),
            (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'),
        ]);
    }
}
