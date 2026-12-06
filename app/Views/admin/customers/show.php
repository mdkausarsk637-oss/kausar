<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$cid = $e($c['id']);
?>
<div class="page-head">
    <h1><?= $e($c['full_name'] ?? $c['email']) ?></h1>
    <div class="page-actions">
        <a class="btn btn-outline" href="/admin/customers/<?= $cid ?>/edit">Edit</a>
        <a class="btn btn-outline" href="/admin/wallets/<?= $cid ?>">Wallet ledger</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span>Email</span><strong style="font-size:1rem"><?= $e($c['email']) ?></strong></div>
    <div class="stat-card"><span>Wallet balance</span><strong><?= $e($money($c['balance'])) ?></strong></div>
    <div class="stat-card"><span>Status</span><strong><?= $e(ucfirst($c['status'])) ?></strong></div>
    <div class="stat-card"><span>Last login</span><strong style="font-size:1rem"><?= $e($c['last_login_at'] ?? 'never') ?></strong></div>
</div>

<div class="page-actions">
    <form method="post" action="/admin/customers/<?= $cid ?>/status" class="inline-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button class="btn <?= $c['status'] === 'active' ? 'btn-danger' : 'btn-primary' ?>" type="submit"
                onclick="return confirm('Change this account status?')">
            <?= $c['status'] === 'active' ? 'Disable account' : 'Enable account' ?>
        </button>
    </form>
    <form method="post" action="/admin/customers/<?= $cid ?>/reset-password" class="inline-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button class="btn btn-outline" type="submit" onclick="return confirm('Generate a new temporary password?')">Reset password</button>
    </form>
</div>

<form method="post" action="/admin/customers/<?= $cid ?>/note" class="card-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label class="wide">Staff note (logged in the activity log)
        <textarea name="note" rows="2" maxlength="1000" required></textarea>
    </label>
    <button class="btn btn-primary" type="submit">Add note</button>
</form>

<h2>Recent orders</h2>
<?php if ($orders === []): ?>
    <p class="empty-state">No orders.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Product</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $e($o['order_number']) ?></td>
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

<h2>Wallet transactions</h2>
<?php if ($ledger === []): ?>
    <p class="empty-state">No wallet activity.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance after</th><th>Reference</th><th>Reason</th></tr></thead>
            <tbody>
            <?php foreach ($ledger as $t): ?>
                <tr>
                    <td><?= $e($t['created_at']) ?></td>
                    <td><?= $e($t['type']) ?></td>
                    <td><?= $e($money($t['amount'])) ?></td>
                    <td><?= $e($money($t['balance_after'])) ?></td>
                    <td><?= $e($t['reference']) ?></td>
                    <td><?= $e($t['reason']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2>Login history</h2>
<?php if ($logins === []): ?>
    <p class="empty-state">No login attempts recorded.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>When</th><th>IP address</th><th>Result</th></tr></thead>
            <tbody>
            <?php foreach ($logins as $l): ?>
                <tr>
                    <td><?= $e($l['created_at']) ?></td>
                    <td><?= $e($l['ip_address']) ?></td>
                    <td><span class="badge <?= $l['success'] ? 'completed' : 'rejected' ?>"><?= $l['success'] ? 'success' : 'failed' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
