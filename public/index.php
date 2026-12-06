<?php

declare(strict_types=1);

// All routes are registered here. Protected routes check permissions inside AdminController.

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Core\Database;
use App\Core\Env;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\AuthService;
use App\Services\OrderService;
use App\Services\Rbac;
use App\Services\WalletService;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/app.php';
date_default_timezone_set($config['timezone']);
if (strlen((string) $config['key']) !== 32) {
    http_response_code(500);
    exit('Server misconfigured: APP_KEY must be 32 characters.');
}
Session::start();

$pdo = Database::connection($config);
$rbac = new Rbac($pdo);
$audit = new AuditLog($pdo);
$wallet = new WalletService($pdo);
$orders = new OrderService($pdo, $wallet, $audit);
$auth = new AuthService($pdo);

$authCtl = new AuthController($pdo, $auth);
$dashCtl = new DashboardController($pdo);
$adminCtl = new AdminController($pdo, $rbac, $wallet, $orders, $audit);
$productCtl = new \App\Controllers\AdminProductController($pdo, $rbac, $audit);
$customerCtl = new \App\Controllers\AdminCustomerController($pdo, $rbac, $audit, $wallet);
$gateway = new \App\Services\RazorpayClient((string) getenv('RAZORPAY_KEY_ID'), (string) getenv('RAZORPAY_KEY_SECRET'));
$coupons = new \App\Services\CouponService($pdo, $audit);
$commerce = new \App\Services\CommerceService($pdo, $wallet, $audit, $coupons);
$deposits = new \App\Services\DepositService($pdo, $wallet, $audit, $gateway);
$shopCtl = new \App\Controllers\CustomerController($pdo, $commerce, $deposits, $gateway, $coupons);
$financeCtl = new \App\Controllers\AdminFinanceController($pdo, $rbac, $deposits, $audit);
$webhookCtl = new \App\Controllers\WebhookController($pdo, $deposits);
$couponCtl = new \App\Controllers\AdminCouponController($pdo, $rbac, $coupons, $audit);
$priceCtl = new \App\Controllers\AdminResellerPriceController($pdo, $rbac, $audit);

// Lets the admin sidebar hide links the current user cannot open.
View::$can = static fn(string $perm): bool => $rbac->can(Session::userId() ?? 0, $perm);

$requireAuth = static function () use ($pdo): int {
    $uid = Session::userId();
    if ($uid === null) {
        View::redirect('/login');
    }
    // A disabled or deleted account loses access on its next request.
    $s = $pdo->prepare('SELECT status FROM users WHERE id = ?');
    $s->execute([$uid]);
    if ($s->fetchColumn() !== 'active') {
        Session::destroy();
        View::redirect('/login');
    }
    return $uid;
};

$router = new Router();

$router->get('/', static function () use ($pdo): void {
    $products = $pdo->query(
        'SELECT name, slug, regular_price, discount_price, service_type
           FROM products WHERE is_active = 1
          ORDER BY display_order, id LIMIT 6'
    )->fetchAll();
    require __DIR__ . '/../app/Views/home.php';
});

$router->get('/register', [$authCtl, 'showRegister']);
$router->post('/register', [$authCtl, 'register']);
$router->get('/login', [$authCtl, 'showLogin']);
$router->post('/login', [$authCtl, 'login']);
$router->post('/logout', [$authCtl, 'logout']);

$router->get('/dashboard', static function () use ($dashCtl, $requireAuth): void {
    $dashCtl->index($requireAuth());
});

// Storefront shopping
$router->get('/products/{slug}', static fn(string $slug) => $shopCtl->product($slug, Session::userId()));
$router->get('/cart', static fn() => $shopCtl->cart($requireAuth()));
$router->post('/cart', static fn() => $shopCtl->addToCart($requireAuth()));
$router->post('/cart/{id}/update', static fn(string $id) => $shopCtl->updateItem($requireAuth(), $id));
$router->post('/cart/{id}/remove', static fn(string $id) => $shopCtl->removeItem($requireAuth(), $id));
$router->get('/checkout', static fn() => $shopCtl->checkout($requireAuth()));
$router->post('/checkout', static fn() => $shopCtl->placeOrder($requireAuth()));
$router->get('/wallet/deposit', static fn() => $shopCtl->depositPage($requireAuth()));
$router->post('/wallet/deposit', static fn() => $shopCtl->requestDeposit($requireAuth()));
$router->post('/wallet/deposit/gateway', static fn() => $shopCtl->createGatewayOrder($requireAuth()));
$router->get('/checkout/coupon', static fn() => $shopCtl->couponPreview($requireAuth()));

// Admin coupons and reseller prices
$router->get('/admin/coupons', [$couponCtl, 'index']);
$router->post('/admin/coupons', [$couponCtl, 'store']);
$router->post('/admin/coupons/{id}/toggle', [$couponCtl, 'toggle']);
$router->get('/admin/resellers/{userId}/prices', [$priceCtl, 'show']);
$router->post('/admin/resellers/{userId}/prices', [$priceCtl, 'save']);
$router->get('/reseller', static fn() => $shopCtl->resellerPage($requireAuth()));
$router->post('/reseller', static fn() => $shopCtl->applyReseller($requireAuth()));

// Payment gateway webhooks: signature-checked, no session or CSRF.
$router->post('/webhooks/razorpay', [$webhookCtl, 'razorpay']);

// Admin finance and resellers
$router->get('/admin/deposits', [$financeCtl, 'deposits']);
$router->post('/admin/deposits/{id}/approve', [$financeCtl, 'approveDeposit']);
$router->post('/admin/deposits/{id}/reject', [$financeCtl, 'rejectDeposit']);
$router->get('/admin/resellers', [$financeCtl, 'resellers']);
$router->post('/admin/resellers/{userId}/action', [$financeCtl, 'resellerAction']);

// Admin area
$router->get('/admin', [$adminCtl, 'dashboard']);
$router->get('/admin/orders', [$adminCtl, 'orders']);
$router->get('/admin/orders/{id}', [$adminCtl, 'orderShow']);
$router->post('/admin/orders/{id}/status', [$adminCtl, 'orderUpdate']);
$router->get('/admin/wallets', [$adminCtl, 'wallets']);
$router->get('/admin/wallets/{id}', [$adminCtl, 'walletLedger']);
$router->post('/admin/wallets/{id}/adjust', [$adminCtl, 'walletAdjust']);
$router->get('/admin/audit', [$adminCtl, 'auditLog']);

// Products. The export route is registered before the {id} routes.
$router->get('/admin/products', [$productCtl, 'index']);
$router->get('/admin/products/create', [$productCtl, 'create']);
$router->post('/admin/products', [$productCtl, 'store']);
$router->get('/admin/products/export', [$productCtl, 'exportCsv']);
$router->get('/admin/products/{id}/edit', [$productCtl, 'edit']);
$router->post('/admin/products/{id}/update', [$productCtl, 'update']);
$router->post('/admin/products/{id}/toggle', [$productCtl, 'toggle']);
$router->post('/admin/products/{id}/duplicate', [$productCtl, 'duplicate']);
$router->post('/admin/products/{id}/delete', [$productCtl, 'delete']);
$router->post('/admin/products/{id}/images', [$productCtl, 'uploadImage']);
$router->post('/admin/products/{id}/images/{imageId}/delete', [$productCtl, 'deleteImage']);

// Customers
$router->get('/admin/customers', [$customerCtl, 'index']);
$router->get('/admin/customers/create', [$customerCtl, 'create']);
$router->post('/admin/customers', [$customerCtl, 'store']);
$router->get('/admin/customers/{id}', [$customerCtl, 'show']);
$router->get('/admin/customers/{id}/edit', [$customerCtl, 'edit']);
$router->post('/admin/customers/{id}/update', [$customerCtl, 'update']);
$router->post('/admin/customers/{id}/status', [$customerCtl, 'setStatus']);
$router->post('/admin/customers/{id}/reset-password', [$customerCtl, 'resetPassword']);
$router->post('/admin/customers/{id}/note', [$customerCtl, 'addNote']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
