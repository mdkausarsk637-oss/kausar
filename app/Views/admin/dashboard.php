<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Admin Dashboard</h1>
<div class="stat-grid">
    <div class="stat-card"><span>Total Revenue (paid)</span><strong><?= $e($money($stats['revenue'])) ?></strong></div>
    <div class="stat-card"><span>Total Orders</span><strong><?= $e($stats['total_orders']) ?></strong></div>
    <div class="stat-card"><span>Total Customers</span><strong><?= $e($customers) ?></strong></div>
    <div class="stat-card"><span>Pending Orders</span><strong><?= $e($stats['pending_orders'] ?? 0) ?></strong></div>
</div>

<h2>Recent Orders</h2>
<?php if ($recent === []): ?>
    <p class="empty-state">No orders yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Customer</th><th>Product</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td>#<?= $e($o['order_number']) ?></td>
                    <td><?= $e($o['email']) ?></td>
                    <td><?= $e($o['product_name']) ?></td>
                    <td><?= $e($money($o['total'])) ?></td>
                    <td><span class="badge"><?= $e($o['status']) ?></span></td>
                    <td><?= $e($o['created_at']) ?></td>
                    <td><a href="/admin/orders/<?= $e($o['id']) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
