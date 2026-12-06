<div class="glass p-4 overflow-x-auto">
    <p class="text-sm text-slate-400 mb-2">Routing order: most specific active route first (product, then category, then region, then priority). Routes outside business hours are skipped and the fallback number from .env is used.</p>
    <table>
        <thead><tr><th>Number</th><th>Product</th><th>Category</th><th>Region</th><th>Priority</th><th>Hours</th><th>Active</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($routes as $r): $id = (int) $r['id']; ?>
            <tr>
                <td><?= e($r['number']) ?></td>
                <td><?= e($r['product'] ?? 'any') ?></td>
                <td><?= e($r['category'] ?? 'any') ?></td>
                <td><?= e($r['region'] ?? 'any') ?></td>
                <td><?= (int) $r['priority'] ?></td>
                <td><?= $r['hours_start'] ? e($r['hours_start'] . ' – ' . $r['hours_end']) : 'always' ?></td>
                <td><?= $r['is_active'] ? 'yes' : 'no' ?></td>
                <td class="space-x-2 whitespace-nowrap">
                    <form method="post" action="<?= e(url('/admin/whatsapp/toggle')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="text-cyan-300">Toggle</button></form>
                    <form method="post" action="<?= e(url('/admin/whatsapp/delete')) ?>" class="inline" onsubmit="return confirm('Delete this route?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="text-red-300">Delete</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$routes): ?><tr><td colspan="8" class="text-slate-400">No routes. Orders use the fallback number from .env.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<form method="post" action="<?= e(url('/admin/whatsapp')) ?>" class="glass p-6 grid md:grid-cols-3 gap-3">
    <?= csrf_field() ?>
    <input class="field" name="number" placeholder="Number with country code, e.g. 919876543210" required>
    <select class="field" name="product_id"><option value="">Any product</option><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
    <select class="field" name="category_id"><option value="">Any category</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
    <input class="field" name="region" placeholder="Region (optional)">
    <input class="field" name="priority" type="number" min="1" max="999" value="100" placeholder="Priority (lower wins)">
    <div class="grid grid-cols-2 gap-2"><input class="field" name="hours_start" type="time" title="Business hours start"><input class="field" name="hours_end" type="time" title="Business hours end"></div>
    <div class="md:col-span-3"><button class="btn">Add route</button></div>
</form>
