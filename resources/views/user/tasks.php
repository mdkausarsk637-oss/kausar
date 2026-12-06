<section class="space-y-4">
    <h1 class="text-2xl font-bold">Available tasks</h1>
    <?php if (!$tasks): ?>
        <div class="glass p-6 text-slate-400">No tasks are open right now.</div>
    <?php endif; ?>
    <?php foreach ($tasks as $t): $done = $statusByTask[$t['id']] ?? null; ?>
        <article class="glass p-6 space-y-3">
            <div class="flex justify-between gap-4">
                <h2 class="font-semibold"><?= e($t['title']) ?></h2>
                <span class="text-cyan-300"><?= e(\App\Helpers\Money::format((int) $t['reward_minor'])) ?></span>
            </div>
            <p class="text-sm text-slate-300"><?= nl2br(e($t['description'])) ?></p>
            <p class="text-sm text-slate-400"><?= nl2br(e($t['instructions'])) ?></p>
            <p class="text-xs text-slate-500"><?= (int) $t['current_participants'] ?> / <?= (int) $t['max_participants'] ?> participants</p>
            <?php if ($done): ?>
                <p class="text-sm">Your submission: <strong><?= e($done) ?></strong></p>
            <?php else: ?>
                <form method="post" action="<?= e(url('/tasks/submit')) ?>" class="space-y-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
                    <textarea name="proof" required minlength="10" maxlength="2000" rows="3" class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" placeholder="Describe how you completed the task"></textarea>
                    <button class="btn" type="submit">Submit for review</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
