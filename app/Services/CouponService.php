<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Coupon validation, discount allocation and redemption.
 * Redemption is an atomic conditional UPDATE plus a primary-key insert, so a coupon cannot be
 * over-used or redeemed twice by one customer even under concurrent checkouts.
 */
final class CouponService
{
    public function __construct(private PDO $pdo, private AuditLog $audit)
    {
    }

    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    /**
     * @param list<array{product_id:int, line_paise:int}> $lines
     * @return array{coupon: array<string, mixed>, discount_paise: int, line_discounts: array<int, int>}
     */
    public function evaluate(string $rawCode, int $userId, array $lines): array
    {
        $code = self::normalize($rawCode);
        if ($code === '') {
            throw new InvalidArgumentException('Enter a coupon code.');
        }
        $s = $this->pdo->prepare('SELECT * FROM coupons WHERE code = ?');
        $s->execute([$code]);
        $c = $s->fetch();
        if (!$c || (int) $c['is_active'] !== 1) {
            throw new InvalidArgumentException('That coupon code is not valid.');
        }
        $now = time();
        if ($c['starts_at'] !== null && strtotime((string) $c['starts_at']) > $now) {
            throw new InvalidArgumentException('This coupon is not active yet.');
        }
        if ($c['ends_at'] !== null && strtotime((string) $c['ends_at']) < $now) {
            throw new InvalidArgumentException('This coupon has expired.');
        }
        if ($c['max_uses'] !== null && (int) $c['used_count'] >= (int) $c['max_uses']) {
            throw new InvalidArgumentException('This coupon has been fully used.');
        }
        $r = $this->pdo->prepare('SELECT 1 FROM coupon_redemptions WHERE coupon_id = ? AND user_id = ?');
        $r->execute([(int) $c['id'], $userId]);
        if ($r->fetchColumn()) {
            throw new InvalidArgumentException('You have already used this coupon.');
        }

        $eligible = [];
        foreach ($lines as $i => $line) {
            if ($c['product_id'] === null || (int) $c['product_id'] === (int) $line['product_id']) {
                $eligible[$i] = (int) $line['line_paise'];
            }
        }
        $eligibleTotal = array_sum($eligible);
        if ($eligibleTotal === 0) {
            throw new InvalidArgumentException('This coupon does not apply to the items in your cart.');
        }
        $minPaise = (int) round((float) $c['min_order'] * 100);
        if ($eligibleTotal < $minPaise) {
            throw new InvalidArgumentException('The minimum order for this coupon is ₹' . number_format($minPaise / 100, 2) . '.');
        }

        $valuePaise = (int) round((float) $c['discount_value'] * 100);
        $discount = $c['type'] === 'percent'
            ? intdiv($eligibleTotal * $valuePaise, 10000)
            : $valuePaise;
        $discount = min($discount, $eligibleTotal);

        // Spread the discount over eligible lines. The last eligible line takes the rounding remainder.
        $keys = array_keys($eligible);
        $last = end($keys);
        $alloc = [];
        $assigned = 0;
        foreach ($eligible as $i => $amount) {
            if ($i === $last) {
                $share = $discount - $assigned;
            } else {
                $share = intdiv($discount * $amount, $eligibleTotal);
                $assigned += $share;
            }
            $alloc[$i] = $share;
        }

        return ['coupon' => $c, 'discount_paise' => $discount, 'line_discounts' => $alloc];
    }

    /** Call inside the checkout transaction. */
    public function redeem(array $coupon, int $userId): void
    {
        $id = (int) $coupon['id'];
        $u = $this->pdo->prepare(
            'UPDATE coupons SET used_count = used_count + 1
              WHERE id = ? AND is_active = 1 AND (max_uses IS NULL OR used_count < max_uses)'
        );
        $u->execute([$id]);
        if ($u->rowCount() !== 1) {
            throw new RuntimeException('This coupon is no longer available.');
        }
        try {
            $this->pdo->prepare('INSERT INTO coupon_redemptions (coupon_id, user_id) VALUES (?, ?)')
                ->execute([$id, $userId]);
        } catch (PDOException) {
            throw new RuntimeException('You have already used this coupon.');
        }
    }

    /** @param array<string, mixed> $in @return int new coupon id */
    public function create(array $in, int $actorId): int
    {
        $code = self::normalize((string) ($in['code'] ?? ''));
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
            throw new InvalidArgumentException('Code must be 3 to 40 letters, numbers, hyphens or underscores.');
        }
        $type = (string) ($in['type'] ?? '');
        if (!in_array($type, ['percent', 'fixed'], true)) {
            throw new InvalidArgumentException('Choose percent or fixed.');
        }
        $value = (float) ($in['discount_value'] ?? 0);
        if ($value <= 0 || ($type === 'percent' && $value > 100) || $value > 100000) {
            throw new InvalidArgumentException('Discount value is out of range.');
        }
        $min = (float) ($in['min_order'] ?? 0);
        if ($min < 0 || $min > 1000000) {
            throw new InvalidArgumentException('Minimum order is out of range.');
        }
        $productId = ($in['product_id'] ?? '') === '' ? null : (int) $in['product_id'];
        $maxUses = ($in['max_uses'] ?? '') === '' ? null : (int) $in['max_uses'];
        if ($maxUses !== null && $maxUses < 1) {
            throw new InvalidArgumentException('Max uses must be at least 1.');
        }
        $starts = ($in['starts_at'] ?? '') === '' ? null : date('Y-m-d H:i:s', strtotime((string) $in['starts_at']));
        $ends = ($in['ends_at'] ?? '') === '' ? null : date('Y-m-d H:i:s', strtotime((string) $in['ends_at']));
        if ($starts !== null && $ends !== null && $ends <= $starts) {
            throw new InvalidArgumentException('End date must be after the start date.');
        }

        try {
            $this->pdo->prepare(
                'INSERT INTO coupons (code, type, discount_value, min_order, product_id, max_uses, starts_at, ends_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$code, $type, number_format($value, 2, '.', ''), number_format($min, 2, '.', ''),
                $productId, $maxUses, $starts, $ends]);
        } catch (PDOException) {
            throw new InvalidArgumentException('That coupon code already exists.');
        }
        $id = (int) $this->pdo->lastInsertId();
        $this->audit->log($actorId, 'coupon.created', 'coupon', $id, $code);
        return $id;
    }

    public function setActive(int $id, bool $active, int $actorId): void
    {
        $this->pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?')->execute([$active ? 1 : 0, $id]);
        $this->audit->log($actorId, $active ? 'coupon.enabled' : 'coupon.disabled', 'coupon', $id, '');
    }
}
