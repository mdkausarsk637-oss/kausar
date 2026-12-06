<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> · Admin · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="<?= e(url('/admin')) ?>" class="brand" style="display:block; margin-bottom: var(--space-6);">SRP Admin</a>
        <nav aria-label="Admin">
            <?php
            $links = [
                '/admin' => 'Dashboard', '/admin/users' => 'Users', '/admin/wallet' => 'Wallets',
                '/admin/wallet/transactions' => 'Transactions', '/admin/withdrawals' => 'Withdrawals',
                '/admin/submissions' => 'Submissions', '/admin/tasks' => 'Tasks', '/admin/videos' => 'Videos',
                '/admin/products' => 'Products', '/admin/orders' => 'Orders', '/admin/whatsapp' => 'WhatsApp',
                '/admin/ads' => 'Ads', '/admin/fraud' => 'Fraud alerts', '/admin/audit' => 'Audit log',
                '/admin/settings' => 'Settings',
            ];
            foreach ($links as $path => $label): ?>
                <a href="<?= e(url($path)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <div style="padding-top: var(--space-4);">
                <a href="<?= e(url('/dashboard')) ?>">Back to user dashboard</a>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form" style="display:block; margin-top: var(--space-2);"><?= csrf_field() ?><button class="link-action danger">Sign out</button></form>
            </div>
        </nav>
    </aside>
    <div>
        <header class="admin-header">
            <h1 class="card-title" style="margin:0;"><?= e($title) ?></h1>
            <span class="muted" style="font-size:13px;"><?= e(\App\Core\Auth::user()['email'] ?? '') ?> · <span class="badge"><?= e(\App\Core\Auth::user()['role'] ?? '') ?></span></span>
        </header>
        <main class="admin-main">
            <?php foreach (flashes() as [$type, $message]): ?>
                <div class="flash <?= $type === 'error' ? 'flash-error' : 'flash-success' ?>" role="status"><?= e($message) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
</body>
</html>
