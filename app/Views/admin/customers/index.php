<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$q = $e($q);
?>
<div class="page-head">
    <h1>Customers <small>(<?= $e($total) ?>)</small></h1>
    <a class="btn btn-primary" href="/admin/customers/create">+ Add Customer</a>
</div>

<form method="get" action="/admin/customers" class="filter-bar">
    <input type="search" name="q" value="<?= $q ?>" placeholder="Email, name or phone">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= $e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filter</button>
</form>

<?php if ($rows === []): ?>
    <p class="empty-state">No customers match these filters.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Country</th><th>Wallet</th><th>Status</th><th>Last login</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $e($r['full_name'] ?? '') ?></td>
                    <td><?= $e($r['email']) ?></td>
                    <td><?= $e($r['phone'] ?? '') ?></td>
                    <td><?= $e($r['country'] ?? '') ?></td>
                    <td><?= $e($money($r['balance'])) ?></td>
                    <td><span class="badge <?= $e($r['status'] === 'active' ? 'completed' : ($r['status'] === 'disabled' ? 'rejected' : 'pending')) ?>"><?= $e($r['status']) ?></span></td>
                    <td><?= $e($r['last_login_at'] ?? 'never') ?></td>
                    <td><a href="/admin/customers/<?= $e($r['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p>Page <?= $e($page) ?> of <?= $e($pages) ?>
        <?php if ($page > 1): ?>&middot; <a href="?page=<?= $e($page - 1) ?>&q=<?= $q ?>&status=<?= $e($status) ?>">Previous</a><?php endif; ?>
        <?php if ($page < $pages): ?>&middot; <a href="?page=<?= $e($page + 1) ?>&q=<?= $q ?>&status=<?= $e($status) ?>">Next</a><?php endif; ?>
    </p>
<?php endif; ?>
