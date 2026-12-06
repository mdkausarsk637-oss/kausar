<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\AuditLog;
use DomainException;

final class OrderController extends Controller
{
    private const STATUSES = ['new', 'confirmed', 'fulfilled', 'cancelled'];

    public function index(): void
    {
        $status = $this->input('status', 20);
        $sql = 'SELECT o.id, o.reference, o.quantity, o.customer_name, o.customer_phone, o.customer_notes,
                       o.total_minor, o.status, o.whatsapp_number, o.created_at, p.name AS product
                FROM orders o JOIN products p ON p.id = o.product_id';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' WHERE o.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY o.id DESC LIMIT 200';

        $this->renderAdmin('admin/orders/index', [
            'title' => 'Orders',
            'rows' => $this->rows($sql, $params),
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    /** new -> confirmed -> fulfilled; new|confirmed -> cancelled (returns stock). Terminal states are final. */
    public function setStatus(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $to = $this->input('status', 20);
            if (!in_array($to, self::STATUSES, true)) {
                throw new DomainException('Unknown status.');
            }

            $pdo = Database::pdo();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT status, product_id, quantity FROM orders WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $order = $stmt->fetch();
                if (!$order) {
                    throw new DomainException('Order not found.');
                }
                $from = $order['status'];
                $allowed = [
                    'new' => ['confirmed', 'cancelled'],
                    'confirmed' => ['fulfilled', 'cancelled'],
                ];
                if (!in_array($to, $allowed[$from] ?? [], true)) {
                    throw new DomainException("Cannot move an order from $from to $to.");
                }
                if ($to === 'cancelled') {
                    $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')
                        ->execute([(int) $order['quantity'], (int) $order['product_id']]);
                }
                $pdo->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$to, $id]);
                AuditLog::record(Auth::id(), 'order.' . $to, 'order', $id, ['from' => $from]);
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }, 'Order status updated.', '/admin/orders');
    }
}
