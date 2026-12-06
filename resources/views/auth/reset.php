<form method="post" action="<?= e(url('/reset-password')) ?>" class="glass p-6 max-w-md space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <h1 class="text-2xl font-bold">Set a new password</h1>
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="password" name="password" placeholder="New password (10+ characters)" required minlength="10" autocomplete="new-password">
    <button class="btn w-full" type="submit">Update password</button>
</form>
