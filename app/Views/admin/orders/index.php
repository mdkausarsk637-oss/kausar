<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Orders</h1>
<form method="get" action="/admin/orders" class="filter-bar">
    <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Order number or email">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= $e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
</form>

<?php if ($rows === []): ?>
    <p class="empty-state">No orders match these filters.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Customer</th><th>Product</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $o): ?>
                <tr>
                    <td>#<?= $e($o['order_number']) ?></td>
                    <td><?= $e($o['email']) ?></td>
                    <td><?= $e($o['product_name']) ?></td>
                    <td><?= $e($money($o['total'])) ?></td>
                    <td><?= $e($o['payment_status']) ?></td>
                    <td><span class="badge"><?= $e($o['status']) ?></span></td>
                    <td><?= $e($o['created_at']) ?></td>
                    <td><a href="/admin/orders/<?= $e($o['id']) ?>">Manage</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p>Page <?= $e($page) ?> of <?= $e($pages) ?>
        <?php if ($page > 1): ?>&middot; <a href="?page=<?= $e($page - 1) ?>&q=<?= $e(urlencode($search)) ?>&status=<?= $e($status) ?>">Previous</a><?php endif; ?>
        <?php if ($page < $pages): ?>&middot; <a href="?page=<?= $e($page + 1) ?>&q=<?= $e(urlencode($search)) ?>&status=<?= $e($status) ?>">Next</a><?php endif; ?>
    </p>
<?php endif; ?>
