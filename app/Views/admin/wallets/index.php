<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Wallets</h1>
<?php if ($rows === []): ?>
    <p class="empty-state">No wallets yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Customer</th><th>Email</th><th>Balance</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $w): ?>
                <tr>
                    <td><?= $e($w['full_name'] ?? '') ?></td>
                    <td><?= $e($w['email']) ?></td>
                    <td><?= $e($money($w['balance'])) ?></td>
                    <td><a href="/admin/wallets/<?= $e($w['user_id']) ?>">Ledger &amp; adjust</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
