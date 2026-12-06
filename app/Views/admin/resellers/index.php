<?php
/** @var callable $e */
$actions = [
    'approve'    => ['Approve', 'btn-primary', ['pending', 'rejected']],
    'reject'     => ['Reject', 'btn-danger', ['pending']],
    'suspend'    => ['Suspend', 'btn-danger', ['approved']],
    'reactivate' => ['Reactivate', 'btn-primary', ['suspended']],
];
?>
<h1>Resellers</h1>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>

<?php if ($rows === []): ?>
    <p class="empty-state">No reseller applications yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Business</th><th>Email</th><th>Applied</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $e($r['business_name']) ?></td>
                    <td><?= $e($r['email']) ?></td>
                    <td><?= $e($r['applied_at']) ?></td>
                    <td><span class="badge <?= $e($r['status']) ?>"><?= $e($r['status']) ?></span></td>
                    <td>
                        <?php foreach ($actions as $key => [$label, $cls, $from]): ?>
                            <?php if (in_array($r['status'], $from, true)): ?>
                                <form method="post" action="/admin/resellers/<?= $e($r['user_id']) ?>/action" class="inline-form">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="action" value="<?= $e($key) ?>">
                                    <button class="btn <?= $cls ?>" type="submit"><?= $e($label) ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <a class="btn btn-outline" href="/admin/resellers/<?= $e($r['user_id']) ?>/prices">Prices</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
