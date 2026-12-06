<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Reseller prices: <?= $e($reseller['business_name']) ?></h1>
<p>Account: <?= $e($reseller['email']) ?> &middot; Status: <span class="badge <?= $e($reseller['status']) ?>"><?= $e($reseller['status']) ?></span></p>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>
<p class="muted">Leave a field empty to use the standard reseller price. A price here overrides it for this reseller only. Prices may not exceed the regular price.</p>

<form method="post" action="/admin/resellers/<?= $e($target) ?>/prices">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Product</th><th>SKU</th><th>Regular</th><th>Standard reseller</th><th>Override (₹)</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $e($p['name']) ?></td>
                    <td><?= $e($p['sku']) ?></td>
                    <td><?= $e($money($p['regular_price'])) ?></td>
                    <td><?= $p['reseller_price'] !== null ? $e($money($p['reseller_price'])) : '<span class="muted">—</span>' ?></td>
                    <td>
                        <input type="number" name="price[<?= $e($p['id']) ?>]" step="0.01" min="0"
                               max="<?= $e($p['regular_price']) ?>"
                               value="<?= $e($p['override_price'] ?? '') ?>" placeholder="standard">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><button class="btn btn-primary" type="submit">Save prices</button>
       <a class="btn btn-outline" href="/admin/resellers">Back to resellers</a></p>
</form>
