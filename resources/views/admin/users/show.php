<?php
$uid = (int) $user['id'];
$money = fn (int $m): string => \App\Helpers\Money::format($m);
?>
<div class="grid md:grid-cols-3 gap-4">
    <div class="glass p-5 md:col-span-2 space-y-2">
        <h2 class="text-xl font-semibold"><?= e($user['name']) ?></h2>
        <p class="text-sm text-slate-300"><?= e($user['email']) ?> · <?= e($user['phone'] ?? 'no phone') ?></p>
        <p class="text-sm">Role: <strong><?= e($user['role']) ?></strong> · Status: <strong><?= e($user['status']) ?></strong> · Verified: <?= $user['email_verified_at'] ? 'yes' : 'no' ?></p>
        <p class="text-sm">UPI: <?= e($user['upi_id'] ?? '—') ?> · Joined <?= e($user['created_at']) ?></p>
        <p class="text-sm">Available <strong><?= e($money((int) $balances['available_minor'])) ?></strong> · Pending <strong><?= e($money((int) $balances['pending_minor'])) ?></strong></p>
    </div>
    <div class="glass p-5 space-y-3">
        <h3 class="font-semibold">Actions</h3>
        <?php if ($user['status'] === 'active'): ?>
            <form method="post" action="<?= e(url('/admin/users/suspend')) ?>" class="space-y-2">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>">
                <input class="field" name="reason" placeholder="Reason (min 5 chars)" required minlength="5">
                <button class="btn-danger w-full">Suspend and revoke sessions</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('/admin/users/reactivate')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>"><button class="btn w-full">Reactivate</button></form>
        <?php endif; ?>
        <?php if (!$user['email_verified_at']): ?>
            <form method="post" action="<?= e(url('/admin/users/verify')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>"><button class="btn w-full">Mark verified</button></form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/users/reset-security')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>"><button class="btn w-full">Reset security</button></form>
        <?php if (\App\Core\Auth::hasRole(['super_admin'])): ?>
            <form method="post" action="<?= e(url('/admin/users/role')) ?>" class="space-y-2">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>">
                <select class="field" name="role"><?php foreach (['user','moderator','support','admin','super_admin'] as $r): ?><option value="<?= $r ?>" <?= $user['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
                <button class="btn w-full">Change role</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php
$sections = [
    'Login history' => [['ip', 'IP'], ['success', 'OK'], ['created_at', 'When']], 'logins' => null,
];
?>
<div class="grid md:grid-cols-2 gap-4">
    <div class="glass p-4"><h3 class="font-semibold mb-2">Login history</h3>
        <table><thead><tr><th>IP</th><th>Success</th><th>When</th></tr></thead><tbody>
        <?php foreach ($logins as $l): ?><tr><td><?= e($l['ip']) ?></td><td><?= $l['success'] ? 'yes' : 'no' ?></td><td><?= e($l['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <div class="glass p-4"><h3 class="font-semibold mb-2">Sessions</h3>
        <table><thead><tr><th>IP</th><th>Agent</th><th>Last seen</th><th>Revoked</th></tr></thead><tbody>
        <?php foreach ($sessions as $s): ?><tr><td><?= e($s['ip']) ?></td><td class="break-all"><?= e($s['user_agent']) ?></td><td><?= e($s['last_seen_at']) ?></td><td><?= e($s['revoked_at'] ?? '—') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <div class="glass p-4"><h3 class="font-semibold mb-2">Task history</h3>
        <table><thead><tr><th>Task</th><th>Status</th><th>When</th></tr></thead><tbody>
        <?php foreach ($submissions as $s): ?><tr><td><?= e($s['title']) ?></td><td><?= e($s['status']) ?></td><td><?= e($s['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <div class="glass p-4"><h3 class="font-semibold mb-2">Withdrawals</h3>
        <table><thead><tr><th>Reference</th><th>Amount</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($withdrawals as $w): ?><tr><td><?= e($w['reference']) ?></td><td><?= e($money((int) $w['amount_minor'])) ?></td><td><?= e($w['status']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <div class="glass p-4 md:col-span-2"><h3 class="font-semibold mb-2">Referrals</h3>
        <table><thead><tr><th>Referred user</th><th>Status</th><th>Joined</th></tr></thead><tbody>
        <?php foreach ($referrals as $r): ?><tr><td><?= e($r['email']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
</div>
