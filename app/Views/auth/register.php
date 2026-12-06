<?php
/** @var callable $e */
?>
<section class="auth-card">
    <h1>Create account</h1>
    <?php if ($errors !== []): ?>
        <ul class="alert alert-error">
            <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="/register" novalidate>
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Full name <input name="full_name" value="<?= $e($old['full_name'] ?? '') ?>" maxlength="120" required></label>
        <label>Email <input type="email" name="email" value="<?= $e($old['email'] ?? '') ?>" maxlength="190" required></label>
        <label>Phone <input name="phone" value="<?= $e($old['phone'] ?? '') ?>" maxlength="20"></label>
        <label>Country <input name="country" value="<?= $e($old['country'] ?? '') ?>" maxlength="80" required></label>
        <label>Password <input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
        <label>Confirm password <input type="password" name="password_confirmation" minlength="10" required autocomplete="new-password"></label>
        <button class="btn btn-primary" type="submit">Register</button>
    </form>
    <p>Already registered? <a href="/login">Sign in</a></p>
</section>
