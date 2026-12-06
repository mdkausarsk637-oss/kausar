<?php
/** @var callable $e */
/** @var callable $can */
$nav = [
    ['/admin', 'Dashboard', 'view_dashboard'],
    ['/admin/orders', 'Orders', 'manage_orders'],
    ['/admin/products', 'Products', 'manage_products'],
    ['/admin/customers', 'Customers', 'manage_customers'],
    ['/admin/deposits', 'Deposits', 'manage_payments'],
    ['/admin/coupons', 'Coupons', 'manage_payments'],
    ['/admin/resellers', 'Resellers', 'manage_resellers'],
    ['/admin/wallets', 'Wallet Management', 'manage_wallets'],
    ['/admin/audit', 'Activity Logs', 'manage_staff'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Admin · GSM Service Hub</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-brand">GSM SERVICE HUB<small>Admin Control Panel</small></div>
        <nav>
            <?php foreach ($nav as [$href, $label, $perm]): ?>
                <?php if ($can($perm)): ?>
                    <a href="<?= $e($href) ?>"><?= $e($label) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="/logout">
            <input type="hidden" name="_csrf" value="<?= $e(\App\Core\Session::csrfToken()) ?>">
            <button class="btn btn-outline" type="submit">Logout</button>
        </form>
    </aside>
    <section class="admin-main">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-success" role="status"><?= $e($flash) ?></div>
        <?php endif; ?>
