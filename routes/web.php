<?php
declare(strict_types=1);

/** @var App\Core\Router $router */

// Public
$router->get('/', 'HomeController@index');
$router->get('/products', 'ProductController@index');
$router->post('/orders', 'OrderController@store');

// Guest auth
$router->get('/login', 'AuthController@showLogin', ['guest']);
$router->post('/login', 'AuthController@login', ['guest']);
$router->get('/register', 'AuthController@showRegister', ['guest']);
$router->post('/register', 'AuthController@register', ['guest']);
$router->get('/forgot-password', 'AuthController@showForgot', ['guest']);
$router->post('/forgot-password', 'AuthController@sendReset', ['guest']);
$router->get('/reset-password', 'AuthController@showReset', ['guest']);
$router->post('/reset-password', 'AuthController@resetPassword', ['guest']);
$router->get('/verify-email', 'AuthController@verifyEmail');
$router->post('/logout', 'AuthController@logout', ['auth']);

// Authenticated user
$router->get('/dashboard', 'DashboardController@index', ['auth']);
$router->get('/tasks', 'TaskController@index', ['auth']);
$router->post('/tasks/submit', 'TaskController@submit', ['auth', 'verified']);
$router->get('/withdraw', 'WithdrawalController@form', ['auth']);
$router->post('/withdraw', 'WithdrawalController@store', ['auth', 'verified']);

// Provider webhook (signature-verified, no CSRF token)
$router->post('/webhooks/payout', 'WebhookController@payout', ['webhook']);

// Admin
$router->get('/admin', 'Admin\DashboardController@index', ['admin']);
$router->get('/admin/submissions', 'Admin\SubmissionController@index', ['admin']);
$router->post('/admin/submissions/approve', 'Admin\SubmissionController@approve', ['admin']);
$router->post('/admin/submissions/reject', 'Admin\SubmissionController@reject', ['admin']);
$router->get('/admin/withdrawals', 'Admin\WithdrawalController@index', ['admin']);
$router->post('/admin/withdrawals/approve', 'Admin\WithdrawalController@approve', ['admin']);
$router->post('/admin/withdrawals/reject', 'Admin\WithdrawalController@reject', ['admin']);
$router->post('/admin/withdrawals/initiate', 'Admin\WithdrawalController@initiate', ['admin']);

$router->get('/admin/users', 'Admin\UserController@index', ['admin']);
$router->get('/admin/users/show', 'Admin\UserController@show', ['admin']);
$router->post('/admin/users/suspend', 'Admin\UserController@suspend', ['admin']);
$router->post('/admin/users/reactivate', 'Admin\UserController@reactivate', ['admin']);
$router->post('/admin/users/role', 'Admin\UserController@setRole', ['admin']);
$router->post('/admin/users/verify', 'Admin\UserController@verify', ['admin']);
$router->post('/admin/users/reset-security', 'Admin\UserController@resetSecurity', ['admin']);

$router->get('/admin/wallet', 'Admin\WalletController@index', ['admin']);
$router->get('/admin/wallet/transactions', 'Admin\WalletController@transactions', ['admin']);
$router->post('/admin/wallet/adjust', 'Admin\WalletController@adjust', ['admin']);
$router->post('/admin/wallet/reverse', 'Admin\WalletController@reverse', ['admin']);

$router->get('/admin/tasks', 'Admin\TaskController@index', ['admin']);
$router->get('/admin/tasks/create', 'Admin\TaskController@create', ['admin']);
$router->post('/admin/tasks', 'Admin\TaskController@store', ['admin']);
$router->get('/admin/tasks/edit', 'Admin\TaskController@edit', ['admin']);
$router->post('/admin/tasks/update', 'Admin\TaskController@update', ['admin']);
$router->post('/admin/tasks/status', 'Admin\TaskController@setStatus', ['admin']);

$router->get('/admin/videos', 'Admin\VideoController@index', ['admin']);
$router->get('/admin/videos/create', 'Admin\VideoController@create', ['admin']);
$router->post('/admin/videos', 'Admin\VideoController@store', ['admin']);
$router->get('/admin/videos/edit', 'Admin\VideoController@edit', ['admin']);
$router->post('/admin/videos/update', 'Admin\VideoController@update', ['admin']);
$router->post('/admin/videos/status', 'Admin\VideoController@setStatus', ['admin']);
$router->post('/admin/videos/feature', 'Admin\VideoController@toggleFeature', ['admin']);
$router->post('/admin/videos/delete', 'Admin\VideoController@delete', ['admin']);
$router->post('/admin/videos/categories', 'Admin\VideoController@storeCategory', ['admin']);

$router->get('/admin/products', 'Admin\ProductController@index', ['admin']);
$router->post('/admin/products', 'Admin\ProductController@store', ['admin']);
$router->post('/admin/products/update', 'Admin\ProductController@update', ['admin']);
$router->post('/admin/products/categories', 'Admin\ProductController@storeCategory', ['admin']);

$router->get('/admin/orders', 'Admin\OrderController@index', ['admin']);
$router->post('/admin/orders/status', 'Admin\OrderController@setStatus', ['admin']);

$router->get('/admin/whatsapp', 'Admin\WhatsAppController@index', ['admin']);
$router->post('/admin/whatsapp', 'Admin\WhatsAppController@store', ['admin']);
$router->post('/admin/whatsapp/toggle', 'Admin\WhatsAppController@toggle', ['admin']);
$router->post('/admin/whatsapp/delete', 'Admin\WhatsAppController@delete', ['admin']);

$router->get('/admin/ads', 'Admin\AdController@index', ['admin']);
$router->post('/admin/ads/networks', 'Admin\AdController@storeNetwork', ['admin']);
$router->post('/admin/ads/placements', 'Admin\AdController@storePlacement', ['admin']);
$router->post('/admin/ads/placements/toggle', 'Admin\AdController@togglePlacement', ['admin']);
$router->post('/admin/ads/campaigns', 'Admin\AdController@storeCampaign', ['admin']);
$router->post('/admin/ads/campaigns/status', 'Admin\AdController@setCampaignStatus', ['admin']);

$router->get('/admin/settings', 'Admin\SettingsController@index', ['admin']);
$router->post('/admin/settings', 'Admin\SettingsController@save', ['admin']);
$router->get('/admin/audit', 'Admin\AuditController@index', ['admin']);
$router->get('/admin/fraud', 'Admin\FraudController@index', ['admin']);
$router->post('/admin/fraud/status', 'Admin\FraudController@setStatus', ['admin']);
