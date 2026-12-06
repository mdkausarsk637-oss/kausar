<form method="post" action="<?= e(url('/forgot-password')) ?>" class="glass p-6 max-w-md space-y-4">
    <?= csrf_field() ?>
    <h1 class="text-2xl font-bold">Forgot password</h1>
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="email" name="email" placeholder="Email" required>
    <button class="btn w-full" type="submit">Send reset link</button>
</form>
