<section class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <?php foreach ($stats as $label => $value): ?>
        <div class="glass p-5">
            <p class="text-sm text-slate-400"><?= e($label) ?></p>
            <p class="text-2xl font-bold"><?= e(number_format((int) $value)) ?></p>
        </div>
    <?php endforeach; ?>
</section>
<nav class="flex gap-4">
    <a class="text-violet-300" href="<?= e(url('/admin/submissions')) ?>">Review submissions</a>
    <a class="text-violet-300" href="<?= e(url('/admin/withdrawals')) ?>">Manage withdrawals</a>
</nav>
