<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$p = $p;
?>
<section class="product-detail">
    <p><a href="/">&larr; Back</a></p>
    <?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>
    <span class="badge"><?= $e(str_replace('_', ' ', $p['service_type'])) ?></span>
    <h1><?= $e($p['name']) ?></h1>
    <p class="price-big"><?= $e($money($unit / 100)) ?>
        <?php if ($reseller): ?><small class="muted">reseller price</small><?php endif; ?>
    </p>
    <?php if ($p['processing_time']): ?><p>Processing time: <?= $e($p['processing_time']) ?></p><?php endif; ?>
    <p><?= nl2br($e($p['description'] ?? '')) ?></p>

    <?php if ($uid === null): ?>
        <p><a class="btn btn-primary" href="/login">Sign in to buy</a></p>
    <?php elseif ($p['stock_status'] === 'out_of_stock'): ?>
        <p class="alert alert-error">Currently out of stock.</p>
    <?php else: ?>
        <form method="post" action="/cart" class="card-form">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="product_id" value="<?= $e($p['id']) ?>">
            <label>Quantity
                <select name="quantity"><?php for ($i = 1; $i <= 10; $i++): ?><option><?= $i ?></option><?php endfor; ?></select>
            </label>
            <button class="btn btn-primary" type="submit">Add to Cart</button>
        </form>
    <?php endif; ?>
</section>
