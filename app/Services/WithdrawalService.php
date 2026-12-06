<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Money;
use DomainException;
use PDOException;

/**
 * UPI withdrawal lifecycle:
 * pending/under_review -> approved -> processing -> completed | failed
 *                      -> rejected (funds released)
 * Funds are reserved when requested and only leave the ledger when the provider
 * confirms completion through a signed webhook.
 */
final class WithdrawalService
{
    public static function request(int $userId, int $amountMinor, string $upi): string
    {
        $upi = trim($upi);
        if (!preg_match('/^[a-zA-Z0-9._\-]{2,256}@[a-zA-Z]{2,64}$/', $upi)) {
            throw new DomainException('Enter a valid UPI ID, for example name@bank.');
        }

        $cfg = config('app.withdrawals');
        if ($amountMinor < $cfg['min_minor'] || $amountMinor > $cfg['max_minor']) {
            throw new DomainException(sprintf(
                'Withdrawals must be between %s and %s.',
                Money::format($cfg['min_minor']),
                Money::format($cfg['max_minor'])
            ));
        }
        $fee = (int) $cfg['fee_minor'];
        if ($amountMinor <= $fee) {
            throw new DomainException('Amount must be greater than the withdrawal fee.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // Locks the wallet so concurrent requests serialise on the balance and limit checks.
            WalletService::lockWallet($pdo, $userId);

            $open = $pdo->prepare(
                "SELECT COUNT(*) FROM withdrawal_requests
                 WHERE user_id = ? AND status IN ('pending','under_review','approved','processing')"
            );
            $open->execute([$userId]);
            if ((int) $open->fetchColumn() > 0) {
                throw new DomainException('You already have an open withdrawal request.');
            }

            $daily = $pdo->prepare(
                "SELECT COALESCE(SUM(amount_minor), 0) FROM withdrawal_requests
                 WHERE user_id = ? AND created_at >= CURDATE() AND status NOT IN ('rejected','failed','reversed')"
            );
            $daily->execute([$userId]);
            if ((int) $daily->fetchColumn() + $amountMinor > (int) $cfg['daily_limit_minor']) {
                throw new DomainException('This request exceeds your daily withdrawal limit.');
            }

            $status = $amountMinor >= (int) $cfg['high_value_minor'] ? 'under_review' : 'pending';
            $reference = 'WD-' . strtoupper(bin2hex(random_bytes(6)));

            $pdo->prepare(
                'INSERT INTO withdrawal_requests (reference, user_id, amount_minor, fee_minor, upi_id, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
            )->execute([$reference, $userId, $amountMinor, $fee, $upi, $status]);

            WalletService::post(
                $userId,
                'withdrawal',
                'withdrawal_reserve:' . $reference,
                [
                    ['user:' . $userId . ':available', -$amountMinor],
                    ['user:' . $userId . ':pending', $amountMinor],
                ],
                ['withdrawal' => $reference]
            );

            $pdo->prepare('UPDATE users SET upi_id = ? WHERE id = ?')->execute([$upi, $userId]);
            $pdo->commit();
            return $reference;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function approve(int $adminId, string $adminRole, int $id): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $w = self::lockRow($pdo, $id);
            if (!in_array($w['status'], ['pending', 'under_review'], true)) {
                throw new DomainException('Only pending or under-review requests can be approved.');
            }
            if ((int) $w['amount_minor'] >= (int) config('app.withdrawals.high_value_minor') && $adminRole !== 'super_admin') {
                throw new DomainException('High-value withdrawals require Super Admin approval.');
            }
            $pdo->prepare("UPDATE withdrawal_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?")
                ->execute([$adminId, $id]);
            AuditLog::record($adminId, 'withdrawal.approved', 'withdrawal_request', $id, ['reference' => $w['reference']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reject(int $adminId, int $id, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Give a reason of at least 5 characters.');
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $w = self::lockRow($pdo, $id);
            if (!in_array($w['status'], ['pending', 'under_review', 'approved'], true)) {
                throw new DomainException('This request can no longer be rejected.');
            }
            self::release($w, 'withdrawal_release:' . $w['reference']);
            $pdo->prepare("UPDATE withdrawal_requests SET status = 'rejected', reason = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?")
                ->execute([$reason, $adminId, $id]);
            AuditLog::record($adminId, 'withdrawal.rejected', 'withdrawal_request', $id, ['reference' => $w['reference']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Sends an approved request to the payout provider exactly once.
     *
     * Step 1 (locked transaction): the row moves approved -> processing. Only one caller can
     *         win this, because the row is locked and the status is re-checked.
     * Step 2 (no lock held): the provider is called with the withdrawal reference as its
     *         idempotency key, so a retry cannot create a second transfer.
     * Step 3: the provider reference is saved.
     * If step 2 fails, the request stays "processing" and is NOT resent automatically: the
     *         provider may have accepted the transfer. Reconcile it against the provider
     *         before doing anything else.
     */
    public static function initiate(int $adminId, int $id): void
    {
        // Fail before any status change if payouts are not configured.
        PayoutProvider::assertReady();

        $pdo = Database::pdo();

        $pdo->beginTransaction();
        try {
            $w = self::lockRow($pdo, $id);
            if ($w['status'] !== 'approved') {
                throw new DomainException('Only approved requests can be sent to the provider.');
            }
            $pdo->prepare("UPDATE withdrawal_requests SET status = 'processing', updated_at = NOW() WHERE id = ?")
                ->execute([$id]);
            AuditLog::record($adminId, 'withdrawal.initiated', 'withdrawal_request', $id, ['reference' => $w['reference']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $net = (int) $w['amount_minor'] - (int) $w['fee_minor'];
        try {
            $providerRef = PayoutProvider::createPayout($w['reference'], $net, $w['upi_id'], (int) $w['user_id']);
        } catch (\Throwable $e) {
            app_log('error', 'Payout call failed; request left in processing for reconciliation', ['reference' => $w['reference']]);
            throw new DomainException('The payout could not be confirmed. Reconcile this request with the provider before retrying.');
        }

        $pdo->prepare('UPDATE withdrawal_requests SET provider_reference = ? WHERE id = ?')
            ->execute([$providerRef, $id]);
    }

    public static function verifySignature(string $rawBody, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower(trim($signature)));
    }

    /** Returns the HTTP status to send back to the provider. */
    public static function handlePayoutWebhook(string $rawBody, string $signature): int
    {
        $secret = (string) config('app.payouts.webhook_secret');
        if (!self::verifySignature($rawBody, $signature, $secret)) {
            app_log('warning', 'Payout webhook rejected: bad signature');
            return 401;
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event) || empty($event['event_id']) || empty($event['reference'])
            || !in_array($event['status'] ?? '', ['completed', 'failed'], true)) {
            return 400;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $log = $pdo->prepare(
                "INSERT INTO payment_webhooks (provider, event_id, reference, signature_valid, payload, created_at)
                 VALUES ('payout', ?, ?, 1, ?, NOW())"
            );
            $log->execute([$event['event_id'], $event['reference'], $rawBody]);

            $w = self::lockByReference($pdo, (string) $event['reference']);
            if ($w && $w['status'] === 'processing') {
                $amount = (int) $w['amount_minor'];
                $fee = (int) $w['fee_minor'];
                $net = $amount - $fee;
                $uid = (int) $w['user_id'];

                if ($event['status'] === 'completed') {
                    WalletService::post($uid, 'withdrawal', 'withdrawal_complete:' . $w['reference'], [
                        ['user:' . $uid . ':pending', -$amount],
                        ['platform:payouts', $net],
                        ['platform:withdrawal_fees', $fee],
                    ], ['provider_event' => $event['event_id']]);
                    $newStatus = 'completed';
                } else {
                    self::release($w, 'withdrawal_failed:' . $w['reference']);
                    $newStatus = 'failed';
                }

                $pdo->prepare('UPDATE withdrawal_requests SET status = ?, provider_reference = COALESCE(?, provider_reference), updated_at = NOW() WHERE id = ?')
                    ->execute([$newStatus, $event['provider_reference'] ?? null, $w['id']]);
            }

            $pdo->prepare('UPDATE payment_webhooks SET processed_at = NOW() WHERE event_id = ?')
                ->execute([$event['event_id']]);
            $pdo->commit();
            return 200;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                return 200; // duplicate delivery of an event already recorded
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function lockRow(\PDO $pdo, int $id): array
    {
        $stmt = $pdo->prepare('SELECT * FROM withdrawal_requests WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new DomainException('Withdrawal request not found.');
        }
        return $row;
    }

    private static function lockByReference(\PDO $pdo, string $reference): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM withdrawal_requests WHERE reference = ? FOR UPDATE');
        $stmt->execute([$reference]);
        return $stmt->fetch() ?: null;
    }

    private static function release(array $w, string $reference): void
    {
        $uid = (int) $w['user_id'];
        $amount = (int) $w['amount_minor'];
        WalletService::post($uid, 'refund', $reference, [
            ['user:' . $uid . ':pending', -$amount],
            ['user:' . $uid . ':available', $amount],
        ], ['withdrawal' => $w['reference']]);
    }
}
