<?php $money = fn (int $m): string => \App\Helpers\Money::format($m); ?>
<form method="get" action="<?= e(url('/admin/orders')) ?>" class="glass p-4 flex gap-2">
    <select class="field md:w-48" name="status"><option value="">All statuses</option>
        <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
    </select>
    <button class="btn">Filter</button>
</form>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>Reference</th><th>Product</th><th>Qty</th><th>Customer</th><th>Total</th><th>Status</th><th>Sent to</th><th>Change status</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $o): $id = (int) $o['id']; ?>
            <tr>
                <td><?= e($o['reference']) ?><div class="text-xs text-slate-400"><?= e($o['created_at']) ?></div></td>
                <td><?= e($o['product']) ?></td>
                <td><?= (int) $o['quantity'] ?></td>
                <td><?= e($o['customer_name']) ?><div class="text-xs text-slate-400"><?= e($o['customer_phone']) ?></div><?php if ($o['customer_notes']): ?><div class="text-xs"><?= e($o['customer_notes']) ?></div><?php endif; ?></td>
                <td><?= e($money((int) $o['total_minor'])) ?></td>
                <td><?= e($o['status']) ?></td>
                <td><?= e($o['whatsapp_number']) ?></td>
                <td>
                    <?php if (in_array($o['status'], ['new', 'confirmed'], true)): ?>
                    <form method="post" action="<?= e(url('/admin/orders/status')) ?>" class="flex gap-1">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <select class="field" name="status">
                            <?php foreach (($o['status'] === 'new' ? ['confirmed', 'cancelled'] : ['fulfilled', 'cancelled']) as $next): ?><option value="<?= $next ?>"><?= $next ?></option><?php endforeach; ?>
                        </select>
                        <button class="btn">Update</button>
                    </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8" class="text-slate-400">No orders.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
