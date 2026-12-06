<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DomainException;

final class WhatsAppRouter
{
    /** Most specific active route wins: product, then category, then region, then priority. */
    public static function numberFor(?int $productId, ?int $categoryId, ?string $region): string
    {
        $stmt = Database::pdo()->prepare(
            'SELECT number, hours_start, hours_end FROM whatsapp_routes
             WHERE is_active = 1
               AND (product_id IS NULL OR product_id = ?)
               AND (category_id IS NULL OR category_id = ?)
               AND (region IS NULL OR region = ?)
             ORDER BY (product_id IS NULL), (category_id IS NULL), (region IS NULL), priority, id
             LIMIT 1'
        );
        $stmt->execute([$productId, $categoryId, $region]);
        $route = $stmt->fetch();

        if ($route && self::withinHours($route['hours_start'], $route['hours_end'])) {
            return preg_replace('/\D/', '', $route['number']);
        }

        $fallback = (string) config('app.whatsapp.fallback');
        if ($fallback === '') {
            throw new DomainException('No WhatsApp number is configured for orders yet.');
        }
        return $fallback;
    }

    public static function buildMessage(string $reference, string $product, int $qty, string $total, string $name, string $phone, string $notes): string
    {
        $lines = [
            'New order ' . $reference,
            'Product: ' . $product,
            'Quantity: ' . $qty,
            'Total: ' . $total,
            'Customer: ' . $name,
            'Phone: ' . $phone,
        ];
        if ($notes !== '') {
            $lines[] = 'Notes: ' . $notes;
        }
        return implode("\n", $lines);
    }

    private static function withinHours(?string $start, ?string $end): bool
    {
        if ($start === null || $end === null) {
            return true;
        }
        $now = date('H:i:s');
        return $start <= $end ? ($now >= $start && $now <= $end) : ($now >= $start || $now <= $end);
    }
}
