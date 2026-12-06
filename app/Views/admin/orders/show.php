<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Order #<?= $e($order['order_number']) ?></h1>
<p>
    Customer: <?= $e($order['email']) ?> &middot; Product: <?= $e($order['product_name']) ?> &middot;
    Total: <?= $e($money($order['total'])) ?> &middot; Payment: <?= $e($order['payment_status']) ?>
</p>
<p>Current status: <span class="badge"><?= $e($order['status']) ?></span></p>

<?php if ($next === []): ?>
    <p class="empty-state">No further status changes are allowed from this state.</p>
<?php else: ?>
    <form method="post" action="/admin/orders/<?= $e($order['id']) ?>/status" class="card-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>New status
            <select name="status" required>
                <?php foreach ($next as $s): ?><option value="<?= $e($s) ?>"><?= $e(ucfirst($s)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Internal note <input name="note" maxlength="255"></label>
        <button class="btn btn-primary" type="submit">Update Status</button>
    </form>
<?php endif; ?>

<h2>Processing History</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>When</th><th>Status</th><th>Note</th><th>By</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= $e($h['created_at']) ?></td>
                <td><?= $e($h['status']) ?></td>
                <td><?= $e($h['note'] ?? '') ?></td>
                <td><?= $e($h['actor'] ?? 'system') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p><a href="/admin/orders">&larr; Back to orders</a></p>
