<form method="post" action="<?= e(url('/register')) ?>" class="glass p-6 max-w-md space-y-4">
    <?= csrf_field() ?>
    <h1 class="text-2xl font-bold">Create account</h1>
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" name="name" placeholder="Full name" required maxlength="120">
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="email" name="email" placeholder="Email" required>
    <input class="w-full p-3 rounded-xl bg-slate-900 border border-violet-900/40" type="password" name="password" placeholder="Password (10+ characters)" required minlength="10" autocomplete="new-password">
    <label class="flex gap-2 text-sm"><input type="checkbox" name="terms" required> I accept the Terms &amp; Conditions</label>
    <button class="btn w-full" type="submit">Register</button>
</form>
