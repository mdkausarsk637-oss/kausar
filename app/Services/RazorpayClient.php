<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Minimal Razorpay REST client over cURL. Keys come from the environment only. */
final class RazorpayClient
{
    private const BASE_URL = 'https://api.razorpay.com/v1/';

    public function __construct(private string $keyId, private string $keySecret)
    {
    }

    public function keyId(): string
    {
        return $this->keyId;
    }

    public function isConfigured(): bool
    {
        return $this->keyId !== '' && $this->keySecret !== '';
    }

    /**
     * @param array<string, string> $notes
     * @return array<string, mixed>
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Online payments are not configured.');
        }
        return $this->post('orders', [
            'amount'   => $amountPaise,
            'currency' => 'INR',
            'receipt'  => $receipt,
            'notes'    => $notes,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function post(string $path, array $body): array
    {
        $ch = curl_init(self::BASE_URL . $path);
        if ($ch === false) {
            throw new RuntimeException('Payment gateway is unreachable.');
        }
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($body, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_USERPWD        => $this->keyId . ':' . $this->keySecret,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);

        if ($raw === false) {
            error_log('razorpay transport error: ' . $error);
            throw new RuntimeException('Payment gateway is unreachable. Try again.');
        }
        $data = json_decode((string) $raw, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            error_log('razorpay http status ' . $status);
            throw new RuntimeException('The payment gateway rejected the request. Try again.');
        }
        return $data;
    }
}
