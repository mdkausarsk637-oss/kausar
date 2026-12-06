<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<section class="dashboard">
    <h1>Welcome, <?= $e($user['full_name'] ?: $user['email']) ?></h1>

    <div class="stat-grid">
        <div class="stat-card"><span>Wallet Balance</span><strong><?= $e($money($walletBalance)) ?></strong></div>
        <div class="stat-card"><span>Total Orders</span><strong><?= $e($stats['total_orders']) ?></strong></div>
        <div class="stat-card"><span>Completed</span><strong><?= $e($stats['completed']) ?></strong></div>
        <div class="stat-card"><span>Pending</span><strong><?= $e($stats['pending']) ?></strong></div>
        <div class="stat-card"><span>Processing</span><strong><?= $e($stats['processing']) ?></strong></div>
        <div class="stat-card"><span>Cancelled</span><strong><?= $e($stats['cancelled']) ?></strong></div>
        <div class="stat-card"><span>Total Spending</span><strong><?= $e($money($stats['total_spending'])) ?></strong></div>
    </div>

    <h2>Recent Orders</h2>
    <?php if ($recentOrders === []): ?>
        <p class="empty-state">You have no orders yet. <a href="/products">Browse services</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Order</th><th>Product</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td>#<?= $e($o['order_number']) ?></td>
                        <td><?= $e($o['product_name']) ?></td>
                        <td><?= $e($money($o['total'])) ?></td>
                        <td><span class="badge"><?= $e($o['status']) ?></span></td>
                        <td><?= $e($o['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
