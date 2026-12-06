<?php
/** @var callable $e */
?>
<header class="site-header">
    <a class="brand" href="/">GSM SERVICE HUB</a>
    <nav>
        <a href="/">Home</a>
        <a href="/imei">IMEI Service</a>
        <a href="/server">Server Service</a>
        <a href="/tools">Tool Rental</a>
        <a href="/products">Shop</a>
    </nav>
    <div class="header-actions">
        <?php if (\App\Core\Session::userId() !== null): ?>
            <a class="btn btn-outline" href="/cart">Cart</a>
            <a class="btn btn-outline" href="/wallet/deposit">Wallet</a>
            <a class="btn btn-outline" href="/dashboard">Dashboard</a>
            <form method="post" action="/logout" class="inline-form">
                <input type="hidden" name="_csrf" value="<?= $e(\App\Core\Session::csrfToken()) ?>">
                <button class="btn btn-primary" type="submit">Sign Out</button>
            </form>
        <?php else: ?>
            <a class="btn btn-outline" href="/login">Sign In</a>
            <a class="btn btn-primary" href="/register">Sign Up</a>
        <?php endif; ?>
    </div>
</header>
<main>
