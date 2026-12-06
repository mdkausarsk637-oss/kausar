<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/** Deposit requests (manual and gateway) and approvals. Every credit goes through WalletService exactly once. */
final class DepositService
{
    private const MIN_DEPOSIT = 50;
    private const MAX_DEPOSIT = 500000;

    public function __construct(
        private PDO $pdo,
        private WalletService $wallet,
        private AuditLog $audit,
        private RazorpayClient $gateway
    ) {
    }

    public function requestManual(int $userId, string $amountRaw, string $utr): void
    {
        $amount = $this->parseAmount($amountRaw);
        $utr = strtoupper(trim($utr));
        if (!preg_match('/^[A-Z0-9]{6,30}$/', $utr)) {
            throw new InvalidArgumentException('Enter the UTR or transaction reference (6 to 30 letters or digits).');
        }

        $reference = 'DEP' . strtoupper(bin2hex(random_bytes(6)));
        $this->pdo->prepare(
            "INSERT INTO deposits (user_id, amount, method, status, reference, utr)
             VALUES (?, ?, 'manual', 'pending', ?, ?)"
        )->execute([$userId, number_format($amount, 2, '.', ''), $reference, $utr]);
        $this->audit->log($userId, 'deposit.requested', 'deposit', (int) $this->pdo->lastInsertId(), $reference);
    }

    /**
     * Creates the Razorpay order first, then records the deposit that it will credit.
     * @return array{reference: string, order_id: string, amount_paise: int}
     */
    public function createGatewayDeposit(int $userId, string $amountRaw): array
    {
        $paise = (int) round($this->parseAmount($amountRaw) * 100);
        $reference = 'DEP' . strtoupper(bin2hex(random_bytes(6)));

        $order = $this->gateway->createOrder($paise, $reference, ['deposit_ref' => $reference]);
        $orderId = (string) ($order['id'] ?? '');
        if ($orderId === '') {
            throw new RuntimeException('The payment gateway did not return an order. Try again.');
        }

        $this->pdo->prepare(
            "INSERT INTO deposits (user_id, amount, method, status, reference, gateway_order_id)
             VALUES (?, ?, 'gateway', 'pending', ?, ?)"
        )->execute([$userId, number_format($paise / 100, 2, '.', ''), $reference, $orderId]);
        $this->audit->log($userId, 'deposit.gateway_order', 'deposit', (int) $this->pdo->lastInsertId(), $reference);

        return ['reference' => $reference, 'order_id' => $orderId, 'amount_paise' => $paise];
    }

    /**
     * Credits a captured Razorpay payment. Returns false if the order is unknown, already decided,
     * or the captured amount differs from the deposit. Those cases are left for admin review.
     */
    public function creditGatewayOrder(string $orderId, int $amountPaise, string $eventId): bool
    {
        if ($orderId === '') {
            return false;
        }
        return $this->tx(function () use ($orderId, $amountPaise, $eventId): bool {
            $s = $this->pdo->prepare('SELECT * FROM deposits WHERE gateway_order_id = ? FOR UPDATE');
            $s->execute([$orderId]);
            $d = $s->fetch();
            if (!$d || $d['method'] !== 'gateway' || $d['status'] !== 'pending') {
                return false;
            }
            if ((int) round((float) $d['amount'] * 100) !== $amountPaise) {
                return false;
            }
            $this->wallet->adjust(
                (int) $d['user_id'],
                'credit',
                (float) $d['amount'],
                'Gateway deposit ' . $d['reference'],
                'GW-' . $eventId,
                null
            );
            $this->pdo->prepare("UPDATE deposits SET status = 'approved', decided_at = NOW() WHERE id = ?")
                ->execute([(int) $d['id']]);
            $this->audit->log(null, 'deposit.gateway_credited', 'deposit', (int) $d['id'], (string) $d['reference']);
            return true;
        });
    }

    public function approve(int $depositId, int $actorId): void
    {
        $this->tx(function () use ($depositId, $actorId): void {
            $d = $this->lockPending($depositId);
            if ($d['method'] !== 'manual') {
                throw new RuntimeException('Gateway deposits are credited automatically by the payment webhook.');
            }
            $this->wallet->adjust(
                (int) $d['user_id'],
                'credit',
                (float) $d['amount'],
                'Deposit ' . $d['reference'],
                'DEP-' . $d['reference'],
                $actorId
            );
            $this->pdo->prepare(
                "UPDATE deposits SET status = 'approved', decided_at = NOW(), decided_by = ? WHERE id = ?"
            )->execute([$actorId, $depositId]);
            $this->audit->log($actorId, 'deposit.approved', 'deposit', $depositId, (string) $d['reference']);
        });
    }

    public function reject(int $depositId, int $actorId, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            throw new InvalidArgumentException('Give a rejection reason of 3 to 255 characters.');
        }
        $this->tx(function () use ($depositId, $actorId, $reason): void {
            $d = $this->lockPending($depositId);
            $this->pdo->prepare(
                "UPDATE deposits SET status = 'rejected', rejection_reason = ?, decided_at = NOW(), decided_by = ? WHERE id = ?"
            )->execute([$reason, $actorId, $depositId]);
            $this->audit->log($actorId, 'deposit.rejected', 'deposit', $depositId, $reason);
        });
    }

    private function parseAmount(string $raw): float
    {
        $raw = trim($raw);
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $raw)) {
            throw new InvalidArgumentException('Enter a valid amount.');
        }
        $amount = (float) $raw;
        if ($amount < self::MIN_DEPOSIT || $amount > self::MAX_DEPOSIT) {
            throw new InvalidArgumentException('Amount must be between ₹' . self::MIN_DEPOSIT . ' and ₹' . number_format(self::MAX_DEPOSIT) . '.');
        }
        return $amount;
    }

    /** @return array<string, mixed> */
    private function lockPending(int $depositId): array
    {
        $s = $this->pdo->prepare('SELECT * FROM deposits WHERE id = ? FOR UPDATE');
        $s->execute([$depositId]);
        $d = $s->fetch();
        if (!$d) {
            throw new RuntimeException('Deposit not found.');
        }
        if ($d['status'] !== 'pending') {
            throw new RuntimeException('This deposit has already been decided.');
        }
        return $d;
    }

    /** Runs $fn in a transaction, joining an outer one when present. */
    private function tx(callable $fn): mixed
    {
        $own = !$this->pdo->inTransaction();
        if ($own) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = $fn();
            if ($own) {
                $this->pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($own && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
