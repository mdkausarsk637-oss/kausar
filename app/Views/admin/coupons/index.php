<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Coupons</h1>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>

<form method="post" action="/admin/coupons" class="card-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label>Code <input name="code" maxlength="40" required placeholder="SAVE10"></label>
    <label>Type
        <select name="type"><option value="percent">Percent off</option><option value="fixed">Fixed amount (₹)</option></select>
    </label>
    <label>Value <input type="number" name="discount_value" step="0.01" min="0.01" required></label>
    <label>Minimum order (₹) <input type="number" name="min_order" step="0.01" min="0" value="0"></label>
    <label>Only for product
        <select name="product_id">
            <option value="">All products</option>
            <?php foreach ($products as $p): ?><option value="<?= $e($p['id']) ?>"><?= $e($p['name']) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Max total uses <input type="number" name="max_uses" min="1" placeholder="unlimited"></label>
    <label>Starts <input type="datetime-local" name="starts_at"></label>
    <label>Ends <input type="datetime-local" name="ends_at"></label>
    <button class="btn btn-primary" type="submit">Create coupon</button>
</form>

<?php if ($rows === []): ?>
    <p class="empty-state">No coupons yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Scope</th><th>Used</th><th>Ends</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $c): ?>
                <tr>
                    <td><?= $e($c['code']) ?></td>
                    <td><?= $c['type'] === 'percent' ? $e($c['discount_value']) . '%' : $e($money($c['discount_value'])) ?></td>
                    <td><?= $e($money($c['min_order'])) ?></td>
                    <td><?= $e($c['product_name'] ?? 'All products') ?></td>
                    <td><?= $e($c['used_count']) ?><?= $c['max_uses'] !== null ? ' / ' . $e($c['max_uses']) : '' ?></td>
                    <td><?= $e($c['ends_at'] ?? 'never') ?></td>
                    <td><span class="badge <?= $c['is_active'] ? 'completed' : 'rejected' ?>"><?= $c['is_active'] ? 'active' : 'disabled' ?></span></td>
                    <td>
                        <form method="post" action="/admin/coupons/<?= $e($c['id']) ?>/toggle" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <button class="btn btn-outline" type="submit"><?= $c['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
