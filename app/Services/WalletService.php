<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * Double-entry wallet. Every balance change is a balanced journal:
 * the legs must sum to zero, the reference is unique (idempotency),
 * and the wallet row is locked while balances are checked and updated.
 * wallet_transactions and ledger_entries are insert-only; nothing updates or deletes them.
 */
final class WalletService
{
    public static function ensureWallet(PDO $pdo, int $userId): int
    {
        $pdo->prepare('INSERT IGNORE INTO wallets (user_id, created_at, updated_at) VALUES (?, NOW(), NOW())')
            ->execute([$userId]);
        $stmt = $pdo->prepare('SELECT id FROM wallets WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Creates the wallet if needed and locks its row for the current transaction. */
    public static function lockWallet(PDO $pdo, int $userId): int
    {
        $walletId = self::ensureWallet($pdo, $userId);
        $stmt = $pdo->prepare('SELECT id FROM wallets WHERE id = ? FOR UPDATE');
        $stmt->execute([$walletId]);
        return $walletId;
    }

    /**
     * @param array<int, array{0:string,1:int}> $legs [account, signedDeltaMinor]
     *        Wallet accounts: "user:{userId}:available" or "user:{userId}:pending".
     *        Platform accounts: "platform:{name}".
     * @return bool false if this reference was already posted (idempotent no-op)
     */
    public static function post(int $userId, string $type, string $reference, array $legs, array $meta = []): bool
    {
        if (array_sum(array_column($legs, 1)) !== 0) {
            throw new InvalidArgumentException('Unbalanced journal entry.');
        }

        $pdo = Database::pdo();
        $own = !$pdo->inTransaction();
        if ($own) {
            $pdo->beginTransaction();
        }

        try {
            $walletId = self::lockWallet($pdo, $userId);

            $balances = $pdo->prepare('SELECT available_minor, pending_minor FROM wallets WHERE id = ?');
            $balances->execute([$walletId]);
            $row = $balances->fetch();
            $new = ['available' => (int) $row['available_minor'], 'pending' => (int) $row['pending_minor']];

            $prefix = 'user:' . $userId . ':';
            foreach ($legs as [$account, $delta]) {
                if (str_starts_with($account, $prefix)) {
                    $column = substr($account, strlen($prefix));
                    if (!array_key_exists($column, $new)) {
                        throw new InvalidArgumentException("Unknown wallet account: $account");
                    }
                    $new[$column] += (int) $delta;
                }
            }
            if ($new['available'] < 0 || $new['pending'] < 0) {
                throw new DomainException('Insufficient wallet balance.');
            }

            $exists = $pdo->prepare('SELECT 1 FROM wallet_transactions WHERE reference = ?');
            $exists->execute([$reference]);
            if ($exists->fetchColumn()) {
                if ($own) {
                    $pdo->rollBack();
                }
                return false;
            }

            $pdo->prepare(
                'INSERT INTO wallet_transactions (reference, wallet_id, user_id, type, meta, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            )->execute([$reference, $walletId, $userId, $type, json_encode($meta, JSON_THROW_ON_ERROR)]);

            $entry = $pdo->prepare(
                'INSERT INTO ledger_entries (reference, account, debit_minor, credit_minor, created_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            foreach ($legs as [$account, $delta]) {
                $delta = (int) $delta;
                if ($delta === 0) {
                    continue;
                }
                $entry->execute([$reference, $account, $delta < 0 ? -$delta : 0, $delta > 0 ? $delta : 0]);
            }

            $pdo->prepare('UPDATE wallets SET available_minor = ?, pending_minor = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$new['available'], $new['pending'], $walletId]);

            if ($own) {
                $pdo->commit();
            }
            return true;
        } catch (PDOException $e) {
            if ($own && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                // Duplicate reference lost a race with another request: treat as already posted.
                return false;
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($own && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function balances(int $userId): array
    {
        $pdo = Database::pdo();
        self::ensureWallet($pdo, $userId);
        $stmt = $pdo->prepare('SELECT available_minor, pending_minor FROM wallets WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
}
