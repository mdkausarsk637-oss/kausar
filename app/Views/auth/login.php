<?php
/** @var callable $e */
?>
<section class="auth-card">
    <h1>Sign in</h1>
    <?php if (!empty($success)): ?>
        <p class="alert alert-success"><?= $e($success) ?></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p class="alert alert-error"><?= $e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Email <input type="email" name="email" required autocomplete="username"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary" type="submit">Sign In</button>
    </form>
    <p>New here? <a href="/register">Create an account</a></p>
</section>
