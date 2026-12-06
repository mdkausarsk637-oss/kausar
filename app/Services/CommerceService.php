<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Cart, reseller pricing, coupons and wallet checkout.
 * Money is handled as integer paise. Checkout locks the cart, redeems the coupon and debits the
 * wallet in one transaction, so a failure at any step rolls back all of them.
 */
final class CommerceService
{
    public const MAX_QTY = 10;

    public function __construct(
        private PDO $pdo,
        private WalletService $wallet,
        private AuditLog $audit,
        private CouponService $coupons
    ) {
    }

    public function isApprovedReseller(int $userId): bool
    {
        $s = $this->pdo->prepare("SELECT 1 FROM reseller_profiles WHERE user_id = ? AND status = 'approved'");
        $s->execute([$userId]);
        return (bool) $s->fetchColumn();
    }

    /**
     * Unit price in paise. Approved resellers get a per-product override first, then the product's
     * reseller price, then the discount or regular price.
     * @param array<string, mixed> $p
     */
    public static function unitPaise(array $p, bool $reseller, ?string $override = null): int
    {
        if ($reseller && $override !== null) {
            $price = $override;
        } elseif ($reseller && $p['reseller_price'] !== null) {
            $price = $p['reseller_price'];
        } else {
            $price = $p['discount_price'] ?? $p['regular_price'];
        }
        return (int) round((float) $price * 100);
    }

    public function addToCart(int $userId, int $productId, int $qty): void
    {
        $this->assertQuantity($qty);
        $this->assertPurchasable($productId);
        $cartId = $this->cartId($userId);
        $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ' . self::MAX_QTY . ')'
        )->execute([$cartId, $productId, $qty]);
    }

    public function setQuantity(int $userId, int $itemId, int $qty): void
    {
        if ($qty < 1) {
            $this->removeItem($userId, $itemId);
            return;
        }
        $this->assertQuantity($qty);
        $this->pdo->prepare(
            'UPDATE cart_items ci JOIN carts c ON c.id = ci.cart_id
                SET ci.quantity = ?
              WHERE ci.id = ? AND c.user_id = ?'
        )->execute([$qty, $itemId, $userId]);
    }

    public function removeItem(int $userId, int $itemId): void
    {
        $this->pdo->prepare(
            'DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id
              WHERE ci.id = ? AND c.user_id = ?'
        )->execute([$itemId, $userId]);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, total_paise: int, reseller: bool}
     */
    public function summary(int $userId, bool $lock = false): array
    {
        $reseller = $this->isApprovedReseller($userId);
        $sql = 'SELECT ci.id, ci.quantity, p.id AS product_id, p.name, p.sku, p.slug,
                       p.regular_price, p.discount_price, p.reseller_price, p.is_active, p.stock_status,
                       rp.price AS override_price
                  FROM cart_items ci
                  JOIN carts c ON c.id = ci.cart_id
                  JOIN products p ON p.id = ci.product_id
                  LEFT JOIN reseller_prices rp ON rp.product_id = p.id AND rp.user_id = ?
                 WHERE c.user_id = ?
                 ORDER BY ci.id' . ($lock ? ' FOR UPDATE' : '');
        $s = $this->pdo->prepare($sql);
        $s->execute([$userId, $userId]);

        $lines = [];
        $total = 0;
        foreach ($s->fetchAll() as $row) {
            $unit = self::unitPaise($row, $reseller, $row['override_price'] ?? null);
            $line = $unit * (int) $row['quantity'];
            $row['unit_paise'] = $unit;
            $row['line_paise'] = $line;
            $row['regular_paise'] = (int) round((float) $row['regular_price'] * 100);
            $row['available'] = (int) $row['is_active'] === 1 && $row['stock_status'] !== 'out_of_stock';
            $total += $line;
            $lines[] = $row;
        }
        return ['lines' => $lines, 'total_paise' => $total, 'reseller' => $reseller];
    }

    /**
     * Pays for the cart from the wallet, applying an optional coupon, and creates one order per line.
     * @return list<string> order numbers
     */
    public function placeOrder(int $userId, string $couponCode = ''): array
    {
        $this->pdo->beginTransaction();
        try {
            $cart = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ? FOR UPDATE');
            $cart->execute([$userId]);
            if ($cart->fetchColumn() === false) {
                throw new RuntimeException('Your cart is empty.');
            }

            $sum = $this->summary($userId, true);
            if ($sum['lines'] === []) {
                throw new RuntimeException('Your cart is empty.');
            }
            foreach ($sum['lines'] as $line) {
                if (!$line['available']) {
                    throw new RuntimeException($line['name'] . ' is no longer available. Remove it to continue.');
                }
            }

            $lineDiscounts = array_fill(0, count($sum['lines']), 0);
            $couponId = null;
            if (CouponService::normalize($couponCode) !== '') {
                $pricing = array_map(static fn(array $l): array => [
                    'product_id' => (int) $l['product_id'],
                    'line_paise' => (int) $l['line_paise'],
                ], $sum['lines']);
                $applied = $this->coupons->evaluate($couponCode, $userId, $pricing);
                $this->coupons->redeem($applied['coupon'], $userId);
                // Keys are cart-line indexes; ineligible lines keep their zero default.
                $lineDiscounts = $applied['line_discounts'] + $lineDiscounts;
                $couponId = (int) $applied['coupon']['id'];
            }

            $numbers = [];
            foreach ($sum['lines'] as $i => $line) {
                $qty = (int) $line['quantity'];
                $unit = (int) $line['unit_paise'];
                $discountTotal = (int) ($lineDiscounts[$i] ?? 0);
                $lineTotal = (int) $line['line_paise'] - $discountTotal;
                $priceDiscount = max(0, (int) $line['regular_paise'] - $unit) * $qty;
                $orderNumber = 'GS' . strtoupper(bin2hex(random_bytes(5)));

                $this->pdo->prepare(
                    "INSERT INTO orders (order_number, user_id, product_id, quantity, unit_price, discount, total, payment_status, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', 'paid')"
                )->execute([
                    $orderNumber, $userId, $line['product_id'], $qty,
                    $this->money($unit), $this->money($priceDiscount + $discountTotal), $this->money($lineTotal),
                ]);
                $orderId = (int) $this->pdo->lastInsertId();

                if ($lineTotal > 0) {
                    $this->wallet->adjust($userId, 'debit', $lineTotal / 100, 'Order ' . $orderNumber, 'ORDER-' . $orderNumber, $userId);
                }

                $note = $discountTotal > 0 ? 'Paid from wallet, coupon applied' : 'Paid from wallet';
                $this->pdo->prepare('INSERT INTO order_status_history (order_id, status, note, actor_id) VALUES (?, ?, ?, ?)')
                    ->execute([$orderId, 'paid', $note, $userId]);
                $this->audit->log($userId, 'order.placed', 'order', $orderId, $orderNumber);
                $numbers[] = $orderNumber;
            }

            $this->pdo->prepare('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?')
                ->execute([$userId]);
            if ($couponId !== null) {
                $this->audit->log($userId, 'coupon.redeemed', 'coupon', $couponId, implode(',', $numbers));
            }
            $this->pdo->commit();
            return $numbers;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function assertQuantity(int $qty): void
    {
        if ($qty < 1 || $qty > self::MAX_QTY) {
            throw new InvalidArgumentException('Quantity must be between 1 and ' . self::MAX_QTY . '.');
        }
    }

    private function assertPurchasable(int $productId): void
    {
        $s = $this->pdo->prepare('SELECT is_active, stock_status FROM products WHERE id = ?');
        $s->execute([$productId]);
        $p = $s->fetch();
        if (!$p || (int) $p['is_active'] !== 1 || $p['stock_status'] === 'out_of_stock') {
            throw new RuntimeException('This product is not available.');
        }
    }

    private function cartId(int $userId): int
    {
        $this->pdo->prepare('INSERT IGNORE INTO carts (user_id) VALUES (?)')->execute([$userId]);
        $s = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = ?');
        $s->execute([$userId]);
        return (int) $s->fetchColumn();
    }

    private function money(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
