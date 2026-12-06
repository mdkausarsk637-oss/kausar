<?php
// Filter bar and results for admin users list
?>
<form method="get" action="<?= e(url('/admin/users')) ?>" class="glass p-4 flex flex-wrap gap-2">
    <input class="field md:w-64" name="q" placeholder="Search name or email" value="<?= e($q) ?>">
    <select class="field md:w-40" name="status">
        <option value="">Any status</option>
        <?php foreach (['active', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <select class="field md:w-44" name="role">
        <option value="">Any role</option>
        <?php foreach (['user', 'moderator', 'support', 'admin', 'super_admin'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
    </select>
    <button class="btn">Filter</button>
</form>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Verified</th><th>Joined</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $u): ?>
            <tr>
                <td><?= (int) $u['id'] ?></td>
                <td><a class="text-violet-300" href="<?= e(url('/admin/users/show?id=' . (int) $u['id'])) ?>"><?= e($u['name']) ?></a></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td><?= e($u['status']) ?></td>
                <td><?= $u['email_verified_at'] ? 'yes' : 'no' ?></td>
                <td><?= e($u['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-slate-400">No users match these filters.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
