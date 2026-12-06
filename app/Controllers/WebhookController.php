<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DepositService;
use PDO;
use Throwable;

/**
 * Razorpay webhook receiver. Accepts only requests with a valid HMAC-SHA256 signature over the raw body.
 * Each delivery is stored once. If processing fails, the stored row is removed so Razorpay's retry is processed.
 */
final class WebhookController
{
    public function __construct(private PDO $pdo, private DepositService $deposits)
    {
    }

    public function razorpay(): void
    {
        header('Content-Type: application/json');
        $secret = (string) getenv('RAZORPAY_WEBHOOK_SECRET');
        if ($secret === '') {
            http_response_code(503);
            echo json_encode(['status' => 'webhook secret not configured']);
            return;
        }

        $body = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
        if (!hash_equals(hash_hmac('sha256', $body, $secret), $signature)) {
            http_response_code(400);
            echo json_encode(['status' => 'invalid signature']);
            return;
        }

        $event = json_decode($body, true);
        if (!is_array($event)) {
            http_response_code(400);
            echo json_encode(['status' => 'invalid payload']);
            return;
        }

        $eventId = (string) ($_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? hash('sha256', $body));
        $eventId = mb_substr($eventId, 0, 120);
        $type = mb_substr((string) ($event['event'] ?? ''), 0, 80);

        $insert = $this->pdo->prepare(
            "INSERT IGNORE INTO payment_webhooks (provider, event_id, event_type, payload) VALUES ('razorpay', ?, ?, ?)"
        );
        $insert->execute([$eventId, $type, $body]);
        if ($insert->rowCount() === 0) {
            echo json_encode(['status' => 'duplicate']);
            return;
        }

        $result = 'ignored';
        try {
            if ($type === 'payment.captured') {
                $entity = $event['payload']['payment']['entity'] ?? [];
                $orderId = is_string($entity['order_id'] ?? null) ? $entity['order_id'] : '';
                $amount = (int) ($entity['amount'] ?? 0);
                $credited = $this->deposits->creditGatewayOrder($orderId, $amount, $eventId);
                $result = $credited ? 'credited' : 'rejected';
                if ($credited) {
                    $this->pdo->prepare("UPDATE payment_webhooks SET processed = 1 WHERE provider = 'razorpay' AND event_id = ?")
                        ->execute([$eventId]);
                }
            }
        } catch (Throwable $e) {
            // Remove the delivery record so the gateway's retry is processed instead of reported as a duplicate.
            error_log('razorpay webhook failed: ' . $e->getMessage());
            $this->pdo->prepare("DELETE FROM payment_webhooks WHERE provider = 'razorpay' AND event_id = ?")
                ->execute([$eventId]);
            http_response_code(500);
            echo json_encode(['status' => 'retry']);
            return;
        }
        echo json_encode(['status' => $result]);
    }
}
