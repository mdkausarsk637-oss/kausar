<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Your Cart</h1>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>

<?php if ($sum['lines'] === []): ?>
    <p class="empty-state">Your cart is empty. <a href="/">Browse services</a>.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Product</th><th>Unit</th><th>Qty</th><th>Line total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sum['lines'] as $l): ?>
                <tr>
                    <td><?= $e($l['name']) ?><?php if (!$l['available']): ?> <span class="badge rejected">unavailable</span><?php endif; ?></td>
                    <td><?= $e($money($l['unit_paise'] / 100)) ?></td>
                    <td>
                        <form method="post" action="/cart/<?= $e($l['id']) ?>/update" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <select name="quantity" onchange="this.form.submit()">
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option <?= (int) $l['quantity'] === $i ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </form>
                    </td>
                    <td><?= $e($money($l['line_paise'] / 100)) ?></td>
                    <td>
                        <form method="post" action="/cart/<?= $e($l['id']) ?>/remove" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <button class="btn btn-danger" type="submit">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="price-big">Total: <?= $e($money($sum['total_paise'] / 100)) ?></p>
    <p><a class="btn btn-primary" href="/checkout">Proceed to checkout</a></p>
<?php endif; ?>
