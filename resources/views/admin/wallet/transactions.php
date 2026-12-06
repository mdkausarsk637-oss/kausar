<?php $money = fn (int $m): string => \App\Helpers\Money::format($m); ?>
<form method="get" action="<?= e(url('/admin/wallet/transactions')) ?>" class="glass p-4 flex gap-2">
    <input class="field md:w-56" name="user_id" type="number" placeholder="Filter by user ID" value="<?= $userId ?: '' ?>">
    <button class="btn">Filter</button>
</form>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>Reference</th><th>Type</th><th>User</th><th>When</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $t): ?>
            <tr>
                <td class="break-all"><?= e($t['reference']) ?></td>
                <td><?= e($t['type']) ?></td>
                <td><?= e($t['email']) ?></td>
                <td><?= e($t['created_at']) ?></td>
                <td>
                    <?php if (in_array($t['type'], $reversible, true) && !str_starts_with($t['reference'], 'reversal:')): ?>
                        <form method="post" action="<?= e(url('/admin/wallet/reverse')) ?>" onsubmit="return confirm('Post a reversing entry for this transaction?')">
                            <?= csrf_field() ?><input type="hidden" name="reference" value="<?= e($t['reference']) ?>">
                            <button class="btn-danger">Reverse</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="text-slate-400">No transactions.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
