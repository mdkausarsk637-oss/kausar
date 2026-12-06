<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use PDO;

final class DashboardController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(int $userId): void
    {
        $profile = $this->pdo->prepare(
            'SELECT u.email, p.full_name FROM users u
               LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE u.id = ?'
        );
        $profile->execute([$userId]);
        $user = $profile->fetch() ?: ['email' => '', 'full_name' => ''];

        $balance = $this->pdo->prepare('SELECT balance FROM wallets WHERE user_id = ?');
        $balance->execute([$userId]);
        $walletBalance = (float) ($balance->fetchColumn() ?: 0);

        // Order counts and spend come straight from the orders table.
        $statsStmt = $this->pdo->prepare(
            'SELECT
                COUNT(*)                                                       AS total_orders,
                SUM(status = "completed")                                      AS completed,
                SUM(status IN ("pending","paid"))                              AS pending,
                SUM(status IN ("processing"))                                  AS processing,
                SUM(status IN ("cancelled","rejected"))                        AS cancelled,
                COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total END), 0) AS total_spending
               FROM orders WHERE user_id = ?'
        );
        $statsStmt->execute([$userId]);
        $row = $statsStmt->fetch() ?: [];
        $stats = [
            'total_orders'   => (int) ($row['total_orders'] ?? 0),
            'completed'      => (int) ($row['completed'] ?? 0),
            'pending'        => (int) ($row['pending'] ?? 0),
            'processing'     => (int) ($row['processing'] ?? 0),
            'cancelled'      => (int) ($row['cancelled'] ?? 0),
            'total_spending' => (float) ($row['total_spending'] ?? 0),
        ];

        $recent = $this->pdo->prepare(
            'SELECT o.order_number, o.total, o.status, o.created_at, p.name AS product_name
               FROM orders o JOIN products p ON p.id = o.product_id
              WHERE o.user_id = ?
              ORDER BY o.created_at DESC
              LIMIT 5'
        );
        $recent->execute([$userId]);

        View::render('customer/dashboard', [
            'csrf'           => Session::csrfToken(),
            'user'           => $user,
            'walletBalance'  => $walletBalance,
            'stats'          => $stats,
            'recentOrders'   => $recent->fetchAll(),
        ]);
    }
}
