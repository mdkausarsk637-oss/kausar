<section class="glass p-8">
    <h1 class="text-3xl font-bold bg-gradient-to-r from-violet-400 to-cyan-400 bg-clip-text text-transparent">Earn rewards for authorized tasks</h1>
    <p class="mt-3 text-slate-300">Rewards are credited only after a reviewer approves your submission. Watching videos does not earn money by itself.</p>
    <div class="mt-6 flex gap-3">
        <a class="btn" href="<?= e(url('/register')) ?>">Create account</a>
        <a class="btn" href="<?= e(url('/products')) ?>">Browse products</a>
    </div>
</section>
<section class="glass p-6">
    <h2 class="text-xl font-semibold mb-4">Popular tasks</h2>
    <?php if (!$tasks): ?>
        <p class="text-slate-400">No open tasks right now. Check back soon.</p>
    <?php else: ?>
        <ul class="grid md:grid-cols-2 gap-3">
            <?php foreach ($tasks as $t): ?>
                <li class="p-4 rounded-xl border border-violet-900/40"><?= e($t['title']) ?> · <?= e(\App\Helpers\Money::format((int) $t['reward_minor'])) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
