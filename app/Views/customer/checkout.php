<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$total = $sum['total_paise'] / 100;
$enough = $balance + 0.0001 >= $total;
?>
<h1>Checkout</h1>
<?php if (!empty($flash)): ?><p class="alert alert-error"><?= $e($flash) ?></p><?php endif; ?>

<div class="table-wrap">
    <table>
        <thead><tr><th>Product</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($sum['lines'] as $l): ?>
            <tr>
                <td><?= $e($l['name']) ?></td>
                <td><?= $e($l['quantity']) ?></td>
                <td><?= $e($money($l['line_paise'] / 100)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="stat-grid">
    <div class="stat-card"><span>Order total</span><strong><?= $e($money($total)) ?></strong></div>
    <div class="stat-card"><span>Wallet balance</span><strong><?= $e($money($balance)) ?></strong></div>
</div>

<?php if ($enough): ?>
    <p>The amount is paid from your wallet. Each item becomes its own order.</p>
    <form method="post" action="/checkout" onsubmit="this.querySelector('button').disabled = true">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Coupon code <input name="coupon" maxlength="40" value="<?= $e($coupon ?? '') ?>"></label>
        <button class="btn btn-primary" type="submit">Pay &amp; place order</button>
    </form>
    <p class="muted">The coupon is checked when you pay. It is used up only when the order succeeds.</p>
<?php else: ?>
    <p class="alert alert-error">Your wallet balance is too low. <a href="/wallet/deposit">Add funds</a> and come back.</p>
<?php endif; ?>
