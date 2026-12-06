<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $products */
$e = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GSM Service Hub</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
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
            <a class="btn btn-outline" href="/login">Sign In</a>
            <a class="btn btn-primary" href="/register">Sign Up</a>
        </div>
    </header>

    <main>
        <section class="hero">
            <p class="hero-kicker">All GSM Services in One Place</p>
            <h1>GSM <span>SERVICE HUB</span></h1>
            <p>IMEI Service | Server Service | Tool Rental &mdash; Fast &bull; Secure &bull; Automated</p>
            <a class="btn btn-primary" href="/products">Browse Services</a>
        </section>

        <section>
            <h2>Recently Added Products</h2>
            <?php if ($products === []): ?>
                <p class="empty-state">No products published yet.</p>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $p): ?>
                        <article class="product-card">
                            <span class="badge"><?= $e(str_replace('_', ' ', (string) $p['service_type'])) ?></span>
                            <h3><?= $e($p['name']) ?></h3>
                            <p class="price">
                                <?php if ($p['discount_price'] !== null): ?>
                                    &#8377;<?= $e(number_format((float) $p['discount_price'], 2)) ?>
                                    <s>&#8377;<?= $e(number_format((float) $p['regular_price'], 2)) ?></s>
                                <?php else: ?>
                                    &#8377;<?= $e(number_format((float) $p['regular_price'], 2)) ?>
                                <?php endif; ?>
                            </p>
                            <a class="btn btn-primary" href="/products/<?= $e($p['slug']) ?>">View Details</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> GSM Service Hub. All rights reserved.</p>
    </footer>
</body>
</html>
