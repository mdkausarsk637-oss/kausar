<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * The only code path that changes a wallet balance.
 * Every change locks the wallet row, inserts an immutable ledger row and
 * updates the balance in one transaction. The unique (wallet_id, reference)
 * key makes each adjustment idempotent.
 */
final class WalletService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function adjust(
        int $userId,
        string $type,
        float $amount,
        string $reason,
        string $reference,
        ?int $actorId
    ): void {
        if (!in_array($type, ['credit', 'debit'], true)) {
            throw new InvalidArgumentException('Adjustment type must be credit or debit.');
        }
        $amount = round($amount, 2);
        if ($amount <= 0 || $amount > 1000000) {
            throw new InvalidArgumentException('Amount must be greater than 0 and no more than 1,000,000.');
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            throw new InvalidArgumentException('A reason of 3 to 255 characters is required.');
        }
        $reference = trim($reference);
        if ($reference === '' || strlen($reference) > 120) {
            throw new InvalidArgumentException('A reference is required.');
        }

        $own = !$this->pdo->inTransaction();
        if ($own) {
            $this->pdo->beginTransaction();
        }
        try {
            $w = $this->pdo->prepare('SELECT id, balance FROM wallets WHERE user_id = ? FOR UPDATE');
            $w->execute([$userId]);
            $wallet = $w->fetch();
            if (!$wallet) {
                throw new RuntimeException('Wallet not found for this customer.');
            }

            $current = (float) $wallet['balance'];
            $next = $type === 'credit' ? $current + $amount : $current - $amount;
            if ($next < 0) {
                throw new RuntimeException('Debit exceeds the available wallet balance.');
            }

            $this->pdo->prepare(
                'INSERT INTO wallet_transactions
                    (wallet_id, type, amount, balance_after, reference, reason, actor_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$wallet['id'], $type, $amount, $next, $reference, $reason, $actorId]);

            $this->pdo->prepare('UPDATE wallets SET balance = ? WHERE id = ?')
                ->execute([number_format($next, 2, '.', ''), $wallet['id']]);

            if ($own) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($own && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
