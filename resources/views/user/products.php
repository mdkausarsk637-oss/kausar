<section class="space-y-4">
    <h1 class="text-2xl font-bold">Digital marketplace</h1>
    <?php if (!$products): ?>
        <div class="glass p-6 text-slate-400">No products are in stock right now.</div>
    <?php endif; ?>
    <?php foreach ($products as $p): ?>
        <article class="glass p-6 space-y-3">
            <h2 class="font-semibold"><?= e($p['name']) ?> · <?= e(\App\Helpers\Money::format((int) $p['price_minor'])) ?></h2>
            <p class="text-sm text-slate-300"><?= nl2br(e($p['description'])) ?></p>
            <form method="post" action="<?= e(url('/orders')) ?>" class="grid gap-2 md:grid-cols-2">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <input class="p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="customer_name" placeholder="Your name" required maxlength="120">
                <input class="p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="customer_phone" placeholder="WhatsApp number with country code" required>
                <input class="p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="number" name="quantity" value="1" min="1" max="<?= min(50, (int) $p['stock']) ?>" required>
                <input class="p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="notes" placeholder="Notes (optional)" maxlength="500">
                <button class="btn md:col-span-2" type="submit">Order on WhatsApp</button>
            </form>
        </article>
    <?php endforeach; ?>
</section>
