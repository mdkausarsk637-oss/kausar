<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$q = $e($q);
?>
<div class="page-head">
    <h1>Products <small>(<?= $e($total) ?>)</small></h1>
    <div class="page-actions">
        <a class="btn btn-outline" href="/admin/products/export">Export CSV</a>
        <a class="btn btn-primary" href="/admin/products/create">+ Add Product</a>
    </div>
</div>

<form method="get" action="/admin/products" class="filter-bar">
    <input type="search" name="q" value="<?= $q ?>" placeholder="Search name or SKU">
    <select name="type">
        <option value="">All service types</option>
        <?php foreach ($serviceTypes as $t): ?>
            <option value="<?= $e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= $e(ucwords(str_replace('_', ' ', $t))) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
</form>

<?php if ($rows === []): ?>
    <p class="empty-state">No products match these filters. <a href="/admin/products/create">Add the first one</a>.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>SKU</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Active</th><th>Featured</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $p): ?>
                <tr>
                    <td><?= $e($p['sku']) ?></td>
                    <td><?= $e($p['name']) ?><br><small class="muted"><?= $e(str_replace('_', ' ', $p['service_type'])) ?></small></td>
                    <td><?= $e($p['category']) ?></td>
                    <td>
                        <?php if ($p['discount_price'] !== null): ?>
                            <?= $e($money($p['discount_price'])) ?> <s class="muted"><?= $e($money($p['regular_price'])) ?></s>
                        <?php else: ?>
                            <?= $e($money($p['regular_price'])) ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $e($p['stock_status']) ?>"><?= $e(str_replace('_', ' ', $p['stock_status'])) ?></span></td>
                    <td>
                        <form method="post" action="/admin/products/<?= $e($p['id']) ?>/toggle" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="field" value="is_active">
                            <button class="toggle <?= $p['is_active'] ? 'on' : 'off' ?>" type="submit" aria-label="Toggle active"><?= $p['is_active'] ? 'On' : 'Off' ?></button>
                        </form>
                    </td>
                    <td>
                        <form method="post" action="/admin/products/<?= $e($p['id']) ?>/toggle" class="inline-form">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="field" value="is_featured">
                            <button class="toggle <?= $p['is_featured'] ? 'on' : 'off' ?>" type="submit" aria-label="Toggle featured"><?= $p['is_featured'] ? '★' : '☆' ?></button>
                        </form>
                    </td>
                    <td><a href="/admin/products/<?= $e($p['id']) ?>/edit">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p>Page <?= $e($page) ?> of <?= $e($pages) ?>
        <?php if ($page > 1): ?>&middot; <a href="?page=<?= $e($page - 1) ?>&q=<?= $q ?>&type=<?= $e($type) ?>">Previous</a><?php endif; ?>
        <?php if ($page < $pages): ?>&middot; <a href="?page=<?= $e($page + 1) ?>&q=<?= $q ?>&type=<?= $e($type) ?>">Next</a><?php endif; ?>
    </p>
<?php endif; ?>
