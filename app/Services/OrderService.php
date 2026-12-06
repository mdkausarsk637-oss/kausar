<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Money;
use DomainException;

final class OrderService
{
    /** Creates the order, decrements stock atomically, and returns the WhatsApp redirect URL. */
    public static function create(?int $userId, int $productId, int $qty, string $name, string $phone, string $notes): array
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, price_minor, stock, category_id FROM products
                 WHERE id = ? AND is_active = 1 AND deleted_at IS NULL FOR UPDATE'
            );
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new DomainException('This product is not available.');
            }
            if ((int) $product['stock'] < $qty) {
                throw new DomainException('Not enough stock for that quantity.');
            }

            $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$qty, $productId]);

            $total = (int) $product['price_minor'] * $qty;
            $reference = 'SRP-' . strtoupper(bin2hex(random_bytes(4)));
            $number = WhatsAppRouter::numberFor(
                $productId,
                $product['category_id'] !== null ? (int) $product['category_id'] : null,
                null
            );

            $pdo->prepare(
                'INSERT INTO orders (reference, user_id, product_id, quantity, customer_name, customer_phone,
                                     customer_notes, total_minor, status, whatsapp_number, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            )->execute([$reference, $userId, $productId, $qty, $name, $phone, $notes !== '' ? $notes : null, $total, 'new', $number]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $message = WhatsAppRouter::buildMessage(
            $reference, $product['name'], $qty, Money::format($total), $name, $phone, $notes
        );
        return [
            'reference' => $reference,
            'url' => 'https://wa.me/' . $number . '?text=' . rawurlencode($message),
        ];
    }
}
