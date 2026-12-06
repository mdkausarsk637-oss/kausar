<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use RuntimeException;

/**
 * RazorpayX payout adapter.
 *
 * Safety defaults:
 *  - PAYOUT_MODE defaults to "disabled". Nothing is sent until you set it to "test" or "live".
 *  - "test" uses rzp_test_ keys (RazorpayX test mode, no real money moves).
 *  - "live" refuses to run with test keys, and "test" refuses live keys.
 *  - Every call sends X-Payout-Idempotency = withdrawal reference, so a retry cannot create a second transfer.
 *
 * Flow per payout: create contact (once per user) -> create VPA fund account (once per UPI) -> create payout.
 * Verify endpoint names and fields against the RazorpayX API docs before going live.
 */
final class PayoutProvider
{
    private const BASE = 'https://api.razorpay.com/v1';

    /**
     * Throws if payouts cannot be sent. Call before changing any withdrawal status,
     * so a misconfiguration never leaves a request stuck in "processing".
     */
    public static function assertReady(): void
    {
        $mode = (string) config('app.payouts.mode');
        if ($mode === 'disabled') {
            throw new DomainException('Automated payouts are disabled. Set PAYOUT_MODE=test in .env to use sandbox.');
        }
        $key = (string) config('app.payouts.key');
        $secret = (string) config('app.payouts.secret');
        $account = (string) config('app.payouts.account_number');
        if ($key === '' || $secret === '' || $account === '') {
            throw new DomainException('RazorpayX credentials are incomplete. Set PAYOUT_PROVIDER_KEY, PAYOUT_PROVIDER_SECRET and RAZORPAYX_ACCOUNT_NUMBER.');
        }
        self::assertKeysMatchMode($key, $mode);
    }

    public static function createPayout(string $reference, int $netMinor, string $upiId, ?int $userId = null): string
    {
        self::assertReady();
        $mode = (string) config('app.payouts.mode');
        $key = (string) config('app.payouts.key');
        $secret = (string) config('app.payouts.secret');
        $account = (string) config('app.payouts.account_number');

        $contact = self::post('/contacts', [
            'name' => 'Reward user ' . ($userId ?? 'unknown'),
            'type' => 'employee',
            'reference_id' => 'user-' . ($userId ?? 'unknown'),
        ], $key, $secret, 'contact-' . $reference);

        $fund = self::post('/fund_accounts', [
            'contact_id' => $contact['id'],
            'account_type' => 'vpa',
            'vpa' => ['address' => $upiId],
        ], $key, $secret, 'fund-' . $reference);

        $payout = self::post('/payouts', [
            'account_number' => $account,
            'fund_account_id' => $fund['id'],
            'amount' => $netMinor,
            'currency' => 'INR',
            'mode' => 'UPI',
            'purpose' => 'payout',
            'queue_if_low_balance' => true,
            'reference_id' => $reference,
            'narration' => 'SRP reward payout',
        ], $key, $secret, $reference);

        if (empty($payout['id'])) {
            throw new RuntimeException('Provider returned no payout id.');
        }
        return (string) $payout['id'];
    }

    private static function assertKeysMatchMode(string $key, string $mode): void
    {
        $isTestKey = str_starts_with($key, 'rzp_test_');
        if ($mode === 'test' && !$isTestKey) {
            throw new DomainException('PAYOUT_MODE=test requires a rzp_test_ key. Refusing to use live keys in test mode.');
        }
        if ($mode === 'live' && $isTestKey) {
            throw new DomainException('PAYOUT_MODE=live requires a live key, not a test key.');
        }
        if (!in_array($mode, ['test', 'live'], true)) {
            throw new DomainException('PAYOUT_MODE must be disabled, test or live.');
        }
    }

    /** @return array<string,mixed> */
    private static function post(string $path, array $body, string $key, string $secret, string $idempotencyKey): array
    {
        $ch = curl_init(self::BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $key . ':' . $secret,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Payout-Idempotency: ' . substr(hash('sha256', $idempotencyKey), 0, 40),
            ],
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Payout provider unreachable: ' . $err);
        }
        $data = json_decode((string) $raw, true);
        if ($status >= 400 || !is_array($data)) {
            app_log('error', 'Provider error', ['path' => $path, 'status' => $status]);
            throw new RuntimeException('Payout provider rejected the request (HTTP ' . $status . ').');
        }
        return $data;
    }
}
