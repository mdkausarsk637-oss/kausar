<section class="glass p-6 space-y-4">
    <h1 class="text-2xl font-bold">Submissions awaiting review</h1>
    <?php if (!$rows): ?>
        <p class="text-slate-400">Nothing to review.</p>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <div class="border-t border-violet-900/30 pt-4 space-y-2">
            <p><strong><?= e($r['title']) ?></strong> · <?= e($r['email']) ?> · <?= e(\App\Helpers\Money::format((int) $r['reward_minor'])) ?></p>
            <p class="text-sm text-slate-300"><?= nl2br(e($r['proof'])) ?></p>
            <div class="flex gap-2">
                <form method="post" action="<?= e(url('/admin/submissions/approve')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn">Approve</button></form>
                <form method="post" action="<?= e(url('/admin/submissions/reject')) ?>" class="flex gap-2">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <input name="note" placeholder="Reason" class="p-2 rounded-xl bg-slate-900 border border-violet-900/40">
                    <button class="btn">Reject</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</section>
