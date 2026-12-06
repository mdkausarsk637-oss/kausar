<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\CouponService;
use App\Services\Rbac;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class AdminCouponController
{
    use AdminGuard;

    public function __construct(
        private PDO $pdo,
        private Rbac $rbac,
        private CouponService $coupons,
        private AuditLog $audit
    ) {
    }

    public function index(): void
    {
        $this->guard('manage_payments');
        $rows = $this->pdo->query(
            'SELECT c.*, p.name AS product_name
               FROM coupons c LEFT JOIN products p ON p.id = c.product_id
              ORDER BY c.created_at DESC LIMIT 200'
        )->fetchAll();
        $products = $this->pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
        View::render('admin/coupons/index', [
            'rows'     => $rows,
            'products' => $products,
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        $actor = $this->guard('manage_payments');
        $this->requireCsrf();
        try {
            $this->coupons->create([
                'code'           => $_POST['code'] ?? '',
                'type'           => $_POST['type'] ?? '',
                'discount_value' => $_POST['discount_value'] ?? 0,
                'min_order'      => $_POST['min_order'] ?? 0,
                'product_id'     => $_POST['product_id'] ?? '',
                'max_uses'       => $_POST['max_uses'] ?? '',
                'starts_at'      => $_POST['starts_at'] ?? '',
                'ends_at'        => $_POST['ends_at'] ?? '',
            ], $actor);
            Session::flash('success', 'Coupon created.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/admin/coupons');
    }

    public function toggle(string $id): void
    {
        $actor = $this->guard('manage_payments');
        $this->requireCsrf();
        $couponId = (int) $id;
        $s = $this->pdo->prepare('SELECT is_active FROM coupons WHERE id = ?');
        $s->execute([$couponId]);
        $current = $s->fetchColumn();
        if ($current === false) {
            http_response_code(404);
            exit('Coupon not found.');
        }
        $this->coupons->setActive($couponId, (int) $current === 0, $actor);
        Session::flash('success', 'Coupon updated.');
        View::redirect('/admin/coupons');
    }
}

