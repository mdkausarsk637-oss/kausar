<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\CommerceService;
use App\Services\CouponService;
use App\Services\DepositService;
use App\Services\RazorpayClient;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/** Storefront product page, cart, checkout, wallet deposits and reseller application. */
final class CustomerController
{
    public function __construct(
        private PDO $pdo,
        private CommerceService $commerce,
        private DepositService $deposits,
        private RazorpayClient $gateway,
        private CouponService $coupons
    ) {
    }

    /** Validates a coupon for the preview on the checkout page without redeeming it. */
    public function couponPreview(int $uid): void
    {
        header('Content-Type: application/json');
        $sum = $this->commerce->summary($uid);
        $pricing = array_map(static fn(array $l): array => [
            'product_id' => (int) $l['product_id'],
            'line_paise' => (int) $l['line_paise'],
        ], $sum['lines']);
        try {
            $r = $this->coupons->evaluate((string) ($_GET['code'] ?? ''), $uid, $pricing);
            echo json_encode(['ok' => true, 'discount' => $r['discount_paise'] / 100]);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function product(string $slug, ?int $uid): void
    {
        $s = $this->pdo->prepare('SELECT * FROM products WHERE slug = ? AND is_active = 1');
        $s->execute([$slug]);
        $p = $s->fetch();
        if (!$p) {
            http_response_code(404);
            exit('Product not found.');
        }
        $reseller = $uid !== null && $this->commerce->isApprovedReseller($uid);
        View::render('customer/product', [
            'p'        => $p,
            'unit'     => CommerceService::unitPaise($p, $reseller),
            'reseller' => $reseller,
            'uid'      => $uid,
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function cart(int $uid): void
    {
        View::render('customer/cart', [
            'sum'   => $this->commerce->summary($uid),
            'csrf'  => Session::csrfToken(),
            'flash' => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function addToCart(int $uid): void
    {
        $this->csrf();
        try {
            $this->commerce->addToCart($uid, (int) ($_POST['product_id'] ?? 0), (int) ($_POST['quantity'] ?? 1));
            Session::flash('success', 'Added to your cart.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/cart');
    }

    public function updateItem(int $uid, string $id): void
    {
        $this->csrf();
        try {
            $this->commerce->setQuantity($uid, (int) $id, (int) ($_POST['quantity'] ?? 0));
            Session::flash('success', 'Cart updated.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/cart');
    }

    public function removeItem(int $uid, string $id): void
    {
        $this->csrf();
        $this->commerce->removeItem($uid, (int) $id);
        Session::flash('success', 'Item removed.');
        View::redirect('/cart');
    }

    public function checkout(int $uid): void
    {
        $sum = $this->commerce->summary($uid);
        if ($sum['lines'] === []) {
            View::redirect('/cart');
        }
        View::render('customer/checkout', [
            'sum'     => $sum,
            'balance' => $this->walletBalance($uid),
            'coupon'  => CouponService::normalize((string) ($_GET['coupon'] ?? '')),
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::flash('error'),
        ]);
    }

    public function placeOrder(int $uid): void
    {
        $this->csrf();
        try {
            $numbers = $this->commerce->placeOrder($uid, (string) ($_POST['coupon'] ?? ''));
            Session::flash('success', 'Order placed and paid from your wallet: ' . implode(', ', $numbers) . '.');
            View::redirect('/dashboard');
        } catch (RuntimeException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            View::redirect('/checkout');
        }
    }

    public function depositPage(int $uid): void
    {
        $s = $this->pdo->prepare(
            'SELECT amount, method, status, reference, utr, rejection_reason, created_at
               FROM deposits WHERE user_id = ? ORDER BY id DESC LIMIT 20'
        );
        $s->execute([$uid]);
        View::render('customer/deposit', [
            'balance'  => $this->walletBalance($uid),
            'rows'     => $s->fetchAll(),
            'gateway'  => $this->gateway->isConfigured(),
            'keyId'    => $this->gateway->keyId(),
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    /** Creates a Razorpay order for the amount. The browser then opens Razorpay Checkout with the returned order id. */
    public function createGatewayOrder(int $uid): void
    {
        $this->csrf();
        header('Content-Type: application/json');
        try {
            $order = $this->deposits->createGatewayDeposit($uid, (string) ($_POST['amount'] ?? ''));
            echo json_encode([
                'key'         => $this->gateway->keyId(),
                'order_id'    => $order['order_id'],
                'amount'      => $order['amount_paise'],
                'name'        => 'GSM Service Hub',
                'description' => 'Wallet top-up ' . $order['reference'],
            ]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function requestDeposit(int $uid): void
    {
        $this->csrf();
        try {
            $this->deposits->requestManual($uid, (string) ($_POST['amount'] ?? ''), (string) ($_POST['utr'] ?? ''));
            Session::flash('success', 'Deposit request submitted. It will be credited after an admin verifies the payment.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/wallet/deposit');
    }

    public function resellerPage(int $uid): void
    {
        $s = $this->pdo->prepare('SELECT business_name, status, applied_at, decided_at FROM reseller_profiles WHERE user_id = ?');
        $s->execute([$uid]);
        View::render('customer/reseller', [
            'profile' => $s->fetch() ?: null,
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function applyReseller(int $uid): void
    {
        $this->csrf();
        $name = trim((string) ($_POST['business_name'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            Session::flash('error', 'Business name must be 3 to 150 characters.');
            View::redirect('/reseller');
        }
        // Re-applying after a rejection returns the application to pending. Approved and suspended accounts keep their status.
        $this->pdo->prepare(
            "INSERT INTO reseller_profiles (user_id, business_name, status) VALUES (?, ?, 'pending')
             ON DUPLICATE KEY UPDATE
                business_name = IF(status IN ('pending','rejected'), VALUES(business_name), business_name),
                applied_at    = IF(status = 'rejected', NOW(), applied_at),
                status        = IF(status = 'rejected', 'pending', status)"
        )->execute([$uid, $name]);
        Session::flash('success', 'Application received. An admin will review it.');
        View::redirect('/reseller');
    }

    private function walletBalance(int $uid): float
    {
        $s = $this->pdo->prepare('SELECT balance FROM wallets WHERE user_id = ?');
        $s->execute([$uid]);
        return (float) ($s->fetchColumn() ?: 0);
    }

    private function csrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form. Reload the page and try again.');
        }
    }
}
