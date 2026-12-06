<form method="post" action="<?= e(url('/login')) ?>" class="glass p-6 max-w-md space-y-4">
    <?= csrf_field() ?>
    <h1 class="text-2xl font-bold">Sign in</h1>
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="email" name="email" placeholder="Email" required autocomplete="email">
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="password" name="password" placeholder="Password" required autocomplete="current-password">
    <button class="btn w-full" type="submit">Sign in</button>
    <p class="text-sm"><a href="<?= e(url('/forgot-password')) ?>" class="text-violet-300">Forgot password?</a></p>
</form>
