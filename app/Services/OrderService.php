<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/** Order status state machine. Each change is locked, validated, recorded and audited. */
final class OrderService
{
    public const STATUSES = ['pending', 'paid', 'processing', 'completed', 'rejected', 'cancelled', 'refunded'];

    private const TRANSITIONS = [
        'pending'    => ['paid', 'processing', 'rejected', 'cancelled'],
        'paid'       => ['processing', 'cancelled', 'refunded'],
        'processing' => ['completed', 'rejected', 'refunded'],
        'completed'  => ['refunded'],
        'rejected'   => [],
        'cancelled'  => [],
        'refunded'   => [],
    ];

    public function __construct(
        private PDO $pdo,
        private WalletService $wallet,
        private AuditLog $audit
    ) {
    }

    /** @return list<string> */
    public static function nextStatuses(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function changeStatus(int $orderId, string $to, string $note, int $actorId): void
    {
        if (!in_array($to, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown order status.');
        }

        $own = !$this->pdo->inTransaction();
        if ($own) {
            $this->pdo->beginTransaction();
        }
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, order_number, user_id, total, payment_status, status
                   FROM orders WHERE id = ? FOR UPDATE'
            );
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                throw new RuntimeException('Order not found.');
            }
            if (!in_array($to, self::nextStatuses($order['status']), true)) {
                throw new RuntimeException("Cannot move this order from {$order['status']} to {$to}.");
            }

            $paymentStatus = $order['payment_status'];
            if ($to === 'paid') {
                $paymentStatus = 'paid';
            }
            if ($to === 'refunded') {
                if ($order['payment_status'] !== 'paid') {
                    throw new RuntimeException('Only paid orders can be refunded.');
                }
                $this->wallet->adjust(
                    (int) $order['user_id'],
                    'credit',
                    (float) $order['total'],
                    'Refund for order #' . $order['order_number'],
                    'REFUND-' . $order['id'],
                    $actorId
                );
                $paymentStatus = 'refunded';
            }

            $this->pdo->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?')
                ->execute([$to, $paymentStatus, $orderId]);

            $this->pdo->prepare(
                'INSERT INTO order_status_history (order_id, status, note, actor_id) VALUES (?, ?, ?, ?)'
            )->execute([$orderId, $to, $note !== '' ? mb_substr($note, 0, 255) : null, $actorId]);

            $this->audit->log($actorId, 'order.status_changed', 'order', $orderId, "{$order['status']} -> {$to}");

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
