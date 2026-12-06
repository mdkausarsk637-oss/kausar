<div class="glass p-4 overflow-x-auto">
    <p class="text-sm text-slate-400 mb-2">Fraud alerts are created by detection rules. Review each one here; nothing is confiscated automatically.</p>
    <table>
        <thead><tr><th>When</th><th>User</th><th>Rule</th><th>Severity</th><th>Status</th><th>Details</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $f): $id = (int) $f['id']; ?>
            <tr>
                <td><?= e($f['created_at']) ?></td>
                <td><?= e($f['email'] ?? '—') ?></td>
                <td><?= e($f['rule_key']) ?></td>
                <td><?= e($f['severity']) ?></td>
                <td><?= e($f['status']) ?></td>
                <td class="break-all text-xs"><?= e($f['details']) ?></td>
                <td class="space-x-1 whitespace-nowrap">
                    <?php if ($f['status'] === 'open'): ?>
                        <form method="post" action="<?= e(url('/admin/fraud/status')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="status" value="reviewed"><button class="text-cyan-300">Mark reviewed</button></form>
                        <form method="post" action="<?= e(url('/admin/fraud/status')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="status" value="dismissed"><button class="text-slate-400">Dismiss</button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-slate-400">No fraud alerts.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
