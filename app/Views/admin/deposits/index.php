<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$tabs = ['pending', 'approved', 'rejected'];
?>
<h1>Deposits</h1>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>
<div class="page-actions">
    <?php foreach ($tabs as $t): ?>
        <a class="btn <?= $status === $t ? 'btn-primary' : 'btn-outline' ?>" href="/admin/deposits?status=<?= $e($t) ?>"><?= $e(ucfirst($t)) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($rows === []): ?>
    <p class="empty-state">No <?= $e($status) ?> deposits.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Customer</th><th>Reference</th><th>UTR</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $d): ?>
                <tr>
                    <td><?= $e($d['created_at']) ?></td>
                    <td><?= $e($d['email']) ?></td>
                    <td><?= $e($d['reference']) ?></td>
                    <td><?= $e($d['utr'] ?? '') ?></td>
                    <td><?= $e($money($d['amount'])) ?></td>
                    <td><span class="badge <?= $e($d['status']) ?>"><?= $e($d['status']) ?></span></td>
                    <td>
                        <?php if ($d['status'] === 'pending'): ?>
                            <form method="post" action="/admin/deposits/<?= $e($d['id']) ?>/approve" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <button class="btn btn-primary" type="submit" onclick="return confirm('Credit this deposit to the wallet?')">Approve</button>
                            </form>
                            <form method="post" action="/admin/deposits/<?= $e($d['id']) ?>/reject" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                <input name="reason" placeholder="Reason" required maxlength="255">
                                <button class="btn btn-danger" type="submit">Reject</button>
                            </form>
                        <?php else: ?>
                            <span class="muted"><?= $e($d['rejection_reason'] ?? 'decided') ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
