<?php $money = fn (int $m): string => \App\Helpers\Money::format($m); ?>
<div class="glass p-4 overflow-x-auto">
    <p class="text-sm text-slate-400 mb-2">Balances come from the ledger. A "mismatch" row means a stored balance does not equal the sum of its ledger entries. Investigate before anything else.</p>
    <table>
        <thead><tr><th>User</th><th>Available</th><th>Pending</th><th>Ledger check</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><a class="text-violet-300" href="<?= e(url('/admin/wallet/transactions?user_id=' . (int) $r['user_id'])) ?>"><?= e($r['email']) ?></a></td>
                <td><?= e($money((int) $r['available_minor'])) ?></td>
                <td><?= e($money((int) $r['pending_minor'])) ?></td>
                <td><?= $r['mismatch'] ? '<span class="text-red-300">MISMATCH</span>' : '<span class="text-emerald-300">ok</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-slate-400">No wallets yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<div class="glass p-4">
    <h2 class="font-semibold mb-3">Manual adjustment (posted to the ledger)</h2>
    <form method="post" action="<?= e(url('/admin/wallet/adjust')) ?>" class="grid md:grid-cols-5 gap-2">
        <?= csrf_field() ?>
        <input class="field" name="user_id" type="number" placeholder="User ID" required>
        <select class="field" name="direction"><option value="credit">Credit</option><option value="debit">Debit</option></select>
        <input class="field" name="amount" placeholder="Amount ₹" required inputmode="decimal">
        <input class="field" name="reason" placeholder="Reason (min 10 chars)" required minlength="10">
        <button class="btn">Post adjustment</button>
    </form>
</div>
