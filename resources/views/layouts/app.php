<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= e($title) ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="<?= e(url('/')) ?>" class="brand">SOCIAL REWARD PRO</a>
        <nav class="nav-links" aria-label="Main">
            <a href="<?= e(url('/products')) ?>">Shop</a>
            <?php if (\App\Core\Auth::check()): ?>
                <a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
                <a href="<?= e(url('/tasks')) ?>">Tasks</a>
                <a href="<?= e(url('/withdraw')) ?>">Withdraw</a>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form"><?= csrf_field() ?><button class="link-action danger">Sign out</button></form>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>">Sign in</a>
                <a class="btn btn-small" href="<?= e(url('/register')) ?>">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container" style="padding-top: var(--space-8); padding-bottom: var(--space-8);">
    <div class="stack">
        <?php foreach (flashes() as [$type, $message]): ?>
            <div class="flash <?= $type === 'error' ? 'flash-error' : 'flash-success' ?>" role="status"><?= e($message) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
</main>
</body>
</html>
