<?php $money = fn (int $m): string => \App\Helpers\Money::format($m); ?>
<div class="grid md:grid-cols-2 gap-4">
    <form method="post" action="<?= e(url('/admin/products')) ?>" class="glass p-5 space-y-2">
        <?= csrf_field() ?>
        <h2 class="font-semibold">Add product</h2>
        <input class="field" name="name" placeholder="Name" required minlength="3">
        <select class="field" name="category_id"><option value="">No category</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
        <textarea class="field" name="description" rows="2" placeholder="Description"></textarea>
        <div class="grid grid-cols-2 gap-2"><input class="field" name="price" placeholder="Price ₹" required inputmode="decimal"><input class="field" name="stock" type="number" min="0" placeholder="Stock" required></div>
        <input class="field" name="image_url" placeholder="Image URL (https)">
        <button class="btn">Add product</button>
    </form>
    <form method="post" action="<?= e(url('/admin/products/categories')) ?>" class="glass p-5 space-y-2 h-fit">
        <?= csrf_field() ?>
        <h2 class="font-semibold">Add category</h2>
        <input class="field" name="name" placeholder="Category name" required minlength="2">
        <button class="btn">Add category</button>
    </form>
</div>
<div class="glass p-4 overflow-x-auto">
    <table>
        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Active</th><th>Update</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): $id = (int) $p['id']; ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category'] ?? '—') ?></td>
                <td colspan="1"><?= e($money((int) $p['price_minor'])) ?></td>
                <td><?= (int) $p['stock'] ?></td>
                <td><?= $p['is_active'] ? 'yes' : 'no' ?></td>
                <td>
                    <form method="post" action="<?= e(url('/admin/products/update')) ?>" class="flex flex-wrap gap-1">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <input class="field w-24" name="price" value="<?= e(number_format($p['price_minor'] / 100, 2, '.', '')) ?>" inputmode="decimal">
                        <input class="field w-20" name="stock" type="number" min="0" value="<?= (int) $p['stock'] ?>">
                        <label class="text-xs flex items-center gap-1"><input type="checkbox" name="is_active" <?= $p['is_active'] ? 'checked' : '' ?>> active</label>
                        <button class="btn">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="6" class="text-slate-400">No products yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
