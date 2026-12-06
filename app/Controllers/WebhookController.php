<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\WithdrawalService;

final class WebhookController
{
    public function payout(): void
    {
        $raw = file_get_contents('php://input') ?: '';
        $signature = (string) ($_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '');
        $status = WithdrawalService::handlePayoutWebhook($raw, $signature);
        http_response_code($status);
        echo $status === 200 ? 'ok' : 'rejected';
    }
}
