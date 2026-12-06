<div class="glass p-4 overflow-x-auto">
    <div class="flex justify-between mb-3">
        <a class="btn" href="<?= e(url('/admin/videos/create')) ?>">New video</a>
    </div>
    <table>
        <thead><tr><th>Title</th><th>Provider</th><th>Category</th><th>Status</th><th>Featured</th><th>Publish at</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $v): $id = (int) $v['id']; ?>
            <tr>
                <td><?= e($v['title']) ?></td>
                <td><?= e($v['provider']) ?></td>
                <td><?= e($v['category'] ?? '—') ?></td>
                <td><?= e($v['status']) ?></td>
                <td><?= $v['is_featured'] ? 'yes' : 'no' ?></td>
                <td><?= e($v['publish_at'] ?? '—') ?></td>
                <td class="space-x-1 whitespace-nowrap">
                    <a class="text-violet-300" href="<?= e(url('/admin/videos/edit?id=' . $id)) ?>">Edit</a>
                    <form method="post" action="<?= e(url('/admin/videos/feature')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="text-cyan-300">Toggle featured</button></form>
                    <form method="post" action="<?= e(url('/admin/videos/status')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="status" value="<?= $v['status'] === 'published' ? 'disabled' : 'published' ?>"><button class="text-cyan-300"><?= $v['status'] === 'published' ? 'Disable' : 'Publish' ?></button></form>
                    <form method="post" action="<?= e(url('/admin/videos/delete')) ?>" class="inline" onsubmit="return confirm('Remove this video?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="text-red-300">Remove</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-slate-400">No videos yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<form method="post" action="<?= e(url('/admin/videos/categories')) ?>" class="glass p-4 flex gap-2 items-center">
    <?= csrf_field() ?>
    <input class="field md:w-64" name="name" placeholder="New category name" required minlength="2">
    <button class="btn">Add category</button>
    <span class="text-xs text-slate-400 ml-2">Categories: <?= e(implode(', ', array_column($categories, 'name'))) ?: 'none' ?></span>
</form>
