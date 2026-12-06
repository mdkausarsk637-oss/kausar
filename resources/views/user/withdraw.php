<section class="space-y-6">
    <form method="post" action="<?= e(url('/withdraw')) ?>" class="glass p-6 max-w-md space-y-4">
        <?= csrf_field() ?>
        <h1 class="text-2xl font-bold">Withdraw to UPI</h1>
        <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="upi" placeholder="name@bank" value="<?= e($upi) ?>" required>
        <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="amount" placeholder="Amount in ₹ (e.g. 150.50)" required inputmode="decimal">
        <button class="btn w-full" type="submit">Request withdrawal</button>
        <p class="text-xs text-slate-400">Funds are reserved until the payout provider confirms the transfer.</p>
    </form>
    <div class="glass p-6">
        <h2 class="text-xl font-semibold mb-4">Withdrawal history</h2>
        <?php if (!$history): ?>
            <p class="text-slate-400">No withdrawals yet.</p>
        <?php else: ?>
            <table class="w-full text-sm">
                <thead><tr class="text-left text-slate-400"><th>Reference</th><th>Amount</th><th>UPI</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($history as $w): ?>
                    <tr class="border-t border-violet-900/30">
                        <td class="py-2"><?= e($w['reference']) ?></td>
                        <td><?= e(\App\Helpers\Money::format((int) $w['amount_minor'])) ?></td>
                        <td><?= e($w['upi_id']) ?></td>
                        <td><?= e($w['status']) ?><?= $w['reason'] ? ' — ' . e($w['reason']) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
