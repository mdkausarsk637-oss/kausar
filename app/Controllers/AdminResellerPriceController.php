<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\Rbac;
use InvalidArgumentException;
use PDO;

final class AdminResellerPriceController
{
    use AdminGuard;

    public function __construct(private PDO $pdo, private Rbac $rbac, private AuditLog $audit)
    {
    }

    public function show(string $userId): void
    {
        $this->guard('manage_resellers');
        $target = (int) $userId;
        $r = $this->pdo->prepare(
            'SELECT r.business_name, r.status, u.email FROM reseller_profiles r
               JOIN users u ON u.id = r.user_id WHERE r.user_id = ?'
        );
        $r->execute([$target]);
        $reseller = $r->fetch();
        if (!$reseller) {
            http_response_code(404);
            exit('Reseller not found.');
        }
        $products = $this->pdo->prepare(
            'SELECT p.id, p.name, p.sku, p.regular_price, p.discount_price, p.reseller_price, rp.price AS override_price
               FROM products p
               LEFT JOIN reseller_prices rp ON rp.product_id = p.id AND rp.user_id = ?
              ORDER BY p.display_order, p.name'
        );
        $products->execute([$target]);
        View::render('admin/resellers/prices', [
            'target'   => $target,
            'reseller' => $reseller,
            'products' => $products->fetchAll(),
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    /** Saves per-product prices. An empty field removes the override. Prices must not exceed the regular price. */
    public function save(string $userId): void
    {
        $actor = $this->guard('manage_resellers');
        $this->requireCsrf();
        $target = (int) $userId;
        $inputs = is_array($_POST['price'] ?? null) ? $_POST['price'] : [];

        $this->pdo->beginTransaction();
        try {
            $regular = $this->pdo->query('SELECT id, regular_price FROM products')->fetchAll(PDO::FETCH_KEY_PAIR);
            $changed = 0;
            foreach ($inputs as $productId => $raw) {
                $pid = (int) $productId;
                if (!isset($regular[$pid])) {
                    continue;
                }
                $raw = trim((string) $raw);
                if ($raw === '') {
                    $this->pdo->prepare('DELETE FROM reseller_prices WHERE user_id = ? AND product_id = ?')
                        ->execute([$target, $pid]);
                    $changed++;
                    continue;
                }
                if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw)) {
                    throw new InvalidArgumentException('Prices must be numbers with up to 2 decimal places.');
                }
                if ((float) $raw > (float) $regular[$pid]) {
                    throw new InvalidArgumentException('A reseller price cannot be higher than the regular price.');
                }
                $this->pdo->prepare(
                    'INSERT INTO reseller_prices (user_id, product_id, price) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE price = VALUES(price)'
                )->execute([$target, $pid, number_format((float) $raw, 2, '.', '')]);
                $changed++;
            }
            $this->pdo->commit();
        } catch (InvalidArgumentException $e) {
            $this->pdo->rollBack();
            Session::flash('error', $e->getMessage());
            View::redirect('/admin/resellers/' . $target . '/prices');
        }
        $this->audit->log($actor, 'reseller.prices_updated', 'user', $target, "rows=$changed");
        Session::flash('success', 'Reseller prices saved.');
        View::redirect('/admin/resellers/' . $target . '/prices');
    }
}
