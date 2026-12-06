<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Ledger: <?= $e($wallet['email']) ?></h1>
<p>Current balance: <strong><?= $e($money($wallet['balance'])) ?></strong></p>

<form method="post" action="/admin/wallets/<?= $e($wallet['id']) ?>/adjust" class="card-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label>Type
        <select name="type" required>
            <option value="credit">Credit (add funds)</option>
            <option value="debit">Debit (deduct funds)</option>
        </select>
    </label>
    <label>Amount (&#8377;) <input type="number" name="amount" step="0.01" min="0.01" max="1000000" required></label>
    <label>Reason <input name="reason" minlength="3" maxlength="255" required></label>
    <button class="btn btn-primary" type="submit">Record Adjustment</button>
</form>

<h2>Transactions (immutable)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance after</th><th>Reference</th><th>Reason</th><th>By</th></tr></thead>
        <tbody>
        <?php foreach ($ledger as $t): ?>
            <tr>
                <td><?= $e($t['created_at']) ?></td>
                <td><?= $e($t['type']) ?></td>
                <td><?= $e($money($t['amount'])) ?></td>
                <td><?= $e($money($t['balance_after'])) ?></td>
                <td><?= $e($t['reference']) ?></td>
                <td><?= $e($t['reason']) ?></td>
                <td><?= $e($t['actor'] ?? 'system') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p><a href="/admin/wallets">&larr; All wallets</a></p>
