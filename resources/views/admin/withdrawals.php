<section class="glass p-6 space-y-4">
    <h1 class="text-2xl font-bold">Open withdrawals</h1>
    <?php if (!$rows): ?>
        <p class="text-slate-400">No open withdrawals.</p>
    <?php endif; ?>
    <?php foreach ($rows as $w): ?>
        <div class="border-t border-violet-900/30 pt-4 space-y-2">
            <p><strong><?= e($w['reference']) ?></strong> · <?= e($w['email']) ?> · <?= e(\App\Helpers\Money::format((int) $w['amount_minor'])) ?> → <?= e($w['upi_id']) ?> · <?= e($w['status']) ?></p>
            <div class="flex flex-wrap gap-2">
                <?php if (in_array($w['status'], ['pending','under_review'], true)): ?>
                    <form method="post" action="<?= e(url('/admin/withdrawals/approve')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><button class="btn">Approve</button></form>
                <?php endif; ?>
                <?php if ($w['status'] === 'approved'): ?>
                    <form method="post" action="<?= e(url('/admin/withdrawals/initiate')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><button class="btn">Send to provider</button></form>
                <?php endif; ?>
                <?php if (in_array($w['status'], ['pending','under_review','approved'], true)): ?>
                    <form method="post" action="<?= e(url('/admin/withdrawals/reject')) ?>" class="flex gap-2">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $w['id'] ?>">
                        <input name="reason" required minlength="5" placeholder="Reason" class="p-2 rounded-xl bg-slate-900 border border-violet-900/40">
                        <button class="btn">Reject and release</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>
