<div class="flex justify-end"><a class="btn" href="<?= e(url('/admin/tasks/create')) ?>">New task</a></div>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>ID</th><th>Title</th><th>Category</th><th>Reward</th><th>Budget used</th><th>Participants</th><th>Awaiting review</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php
        $money = fn (int $m): string => \App\Helpers\Money::format($m);
        foreach ($rows as $t): $id = (int) $t['id']; ?>
            <tr>
                <td><?= $id ?></td>
                <td><?= e($t['title']) ?></td>
                <td><?= e($t['category'] ?? '—') ?></td>
                <td><?= e($money((int) $t['reward_minor'])) ?></td>
                <td><?= $t['budget_minor'] === null ? 'no cap' : e($money((int) $t['spent_minor']) . ' / ' . $money((int) $t['budget_minor'])) ?></td>
                <td><?= (int) $t['current_participants'] ?> / <?= (int) $t['max_participants'] ?></td>
                <td><?= (int) $t['awaiting'] ?></td>
                <td><?= e($t['status']) ?></td>
                <td class="space-x-1 whitespace-nowrap">
                    <a class="text-violet-300" href="<?= e(url('/admin/tasks/edit?id=' . $id)) ?>">Edit</a>
                    <?php foreach (['publish' => 'Publish', 'pause' => 'Pause', 'archive' => 'Archive'] as $action => $label): ?>
                        <form method="post" action="<?= e(url('/admin/tasks/status')) ?>" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="<?= $action ?>">
                            <button class="text-cyan-300"><?= $label ?></button>
                        </form>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" class="text-slate-400">No tasks yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
