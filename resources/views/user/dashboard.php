<?php $money = fn (int $m): string => \App\Helpers\Money::format($m); ?>
<section class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="glass p-5"><p class="text-sm text-slate-400">Available</p><p class="text-2xl font-bold"><?= e($money($available)) ?></p></div>
    <div class="glass p-5"><p class="text-sm text-slate-400">Pending</p><p class="text-2xl font-bold"><?= e($money($pending)) ?></p></div>
    <div class="glass p-5"><p class="text-sm text-slate-400">Lifetime earnings</p><p class="text-2xl font-bold"><?= e($money($lifetime)) ?></p></div>
    <div class="glass p-5"><p class="text-sm text-slate-400">Withdrawn</p><p class="text-2xl font-bold"><?= e($money($withdrawn)) ?></p></div>
    <div class="glass p-5"><p class="text-sm text-slate-400">Completed tasks</p><p class="text-2xl font-bold"><?= (int) ($taskStats['completed'] ?? 0) ?></p></div>
    <div class="glass p-5"><p class="text-sm text-slate-400">Pending tasks</p><p class="text-2xl font-bold"><?= (int) ($taskStats['pending'] ?? 0) ?></p></div>
</section>
<section class="glass p-6">
    <h2 class="text-xl font-semibold mb-4">Recent transactions</h2>
    <?php if (!$transactions): ?>
        <p class="text-slate-400">No transactions yet.</p>
    <?php else: ?>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-slate-400"><th>Reference</th><th>Type</th><th>Available change</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $tx): ?>
                <tr class="border-t border-violet-900/30">
                    <td class="py-2"><?= e($tx['reference']) ?></td>
                    <td><?= e($tx['type']) ?></td>
                    <td><?= e($money((int) $tx['net_minor'])) ?></td>
                    <td><?= e($tx['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
