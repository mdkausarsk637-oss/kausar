<form method="get" action="<?= e(url('/admin/audit')) ?>" class="glass p-4 flex gap-2">
    <input class="field md:w-72" name="action" placeholder="Filter by action prefix, e.g. withdrawal." value="<?= e($action) ?>">
    <button class="btn">Filter</button>
</form>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['created_at']) ?></td>
                <td><?= e($r['actor']) ?></td>
                <td><?= e($r['action']) ?></td>
                <td><?= e($r['target_type']) ?> #<?= e($r['target_id']) ?></td>
                <td class="break-all text-xs"><?= e($r['details']) ?></td>
                <td><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="text-slate-400">No audit entries.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
