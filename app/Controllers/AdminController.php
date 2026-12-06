<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\OrderService;
use App\Services\Rbac;
use App\Services\WalletService;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/** Every admin action goes through permission and CSRF checks, then writes an audit entry. */
final class AdminController
{
    public function __construct(
        private PDO $pdo,
        private Rbac $rbac,
        private WalletService $wallet,
        private OrderService $orders,
        private AuditLog $audit
    ) {
    }

    /** Returns the admin user id or stops the request. */
    public function guard(string $permission): int
    {
        $uid = Session::userId();
        if ($uid === null) {
            View::redirect('/login');
        }
        if (!$this->rbac->can($uid, $permission)) {
            http_response_code(403);
            View::render('admin/forbidden', ['permission' => $permission]);
            exit;
        }
        return $uid;
    }

    public function requireCsrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form. Reload the page and try again.');
        }
    }

    private function flash(string $type, string $msg): void
    {
        Session::flash($type, $msg);
    }

    public function dashboard(): void
    {
        $this->guard('view_dashboard');
        $stats = $this->pdo->query(
            'SELECT
                COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total END), 0) AS revenue,
                COUNT(*) AS total_orders,
                SUM(status = "pending") AS pending_orders
               FROM orders'
        )->fetch();
        $customers = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $recent = $this->pdo->query(
            'SELECT o.id, o.order_number, o.total, o.status, o.created_at, u.email, p.name AS product_name
               FROM orders o
               JOIN users u ON u.id = o.user_id
               JOIN products p ON p.id = o.product_id
              ORDER BY o.created_at DESC LIMIT 8'
        )->fetchAll();

        View::render('admin/dashboard', [
            'csrf'      => Session::csrfToken(),
            'stats'     => $stats,
            'customers' => $customers,
            'recent'    => $recent,
            'flash'     => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function orders(): void
    {
        $this->guard('manage_orders');
        $status = (string) ($_GET['status'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;

        $where = ['1=1'];
        $args = [];
        if ($status !== '' && in_array($status, OrderService::STATUSES, true)) {
            $where[] = 'o.status = ?';
            $args[] = $status;
        }
        if ($search !== '') {
            $where[] = '(o.order_number LIKE ? OR u.email LIKE ?)';
            $args[] = "%$search%";
            $args[] = "%$search%";
        }
        $whereSql = implode(' AND ', $where);

        $count = $this->pdo->prepare(
            "SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id WHERE $whereSql"
        );
        $count->execute($args);
        $total = (int) $count->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT o.id, o.order_number, o.total, o.status, o.payment_status, o.created_at,
                    u.email, p.name AS product_name
               FROM orders o
               JOIN users u ON u.id = o.user_id
               JOIN products p ON p.id = o.product_id
              WHERE $whereSql
              ORDER BY o.created_at DESC
              LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
        );
        $stmt->execute($args);

        View::render('admin/orders/index', [
            'rows'     => $stmt->fetchAll(),
            'status'   => $status,
            'search'   => $search,
            'page'     => $page,
            'pages'    => max(1, (int) ceil($total / $perPage)),
            'csrf'     => Session::csrfToken(),
            'statuses' => OrderService::STATUSES,
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function orderShow(string $id): void
    {
        $this->guard('manage_orders');
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.email, p.name AS product_name
               FROM orders o
               JOIN users u ON u.id = o.user_id
               JOIN products p ON p.id = o.product_id
              WHERE o.id = ?'
        );
        $stmt->execute([(int) $id]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            exit('Order not found.');
        }
        $history = $this->pdo->prepare(
            'SELECT h.status, h.note, h.created_at, u.email AS actor
               FROM order_status_history h
               LEFT JOIN users u ON u.id = h.actor_id
              WHERE h.order_id = ? ORDER BY h.created_at, h.id'
        );
        $history->execute([(int) $id]);

        View::render('admin/orders/show', [
            'order'   => $order,
            'history' => $history->fetchAll(),
            'next'    => OrderService::nextStatuses($order['status']),
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function orderUpdate(string $id): void
    {
        $actor = $this->guard('manage_orders');
        $this->requireCsrf();
        try {
            $this->orders->changeStatus(
                (int) $id,
                (string) ($_POST['status'] ?? ''),
                trim((string) ($_POST['note'] ?? '')),
                $actor
            );
            $this->flash('success', 'Order status updated.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        View::redirect('/admin/orders/' . (int) $id);
    }

    public function wallets(): void
    {
        $this->guard('manage_wallets');
        $rows = $this->pdo->query(
            'SELECT w.id, w.balance, u.id AS user_id, u.email, p.full_name
               FROM wallets w
               JOIN users u ON u.id = w.user_id
               LEFT JOIN user_profiles p ON p.user_id = u.id
              ORDER BY w.balance DESC, u.email LIMIT 200'
        )->fetchAll();

        View::render('admin/wallets/index', [
            'rows'  => $rows,
            'csrf'  => Session::csrfToken(),
            'flash' => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function walletLedger(string $userId): void
    {
        $this->guard('manage_wallets');
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.email, w.balance FROM users u
               JOIN wallets w ON w.user_id = u.id WHERE u.id = ?'
        );
        $stmt->execute([(int) $userId]);
        $wallet = $stmt->fetch();
        if (!$wallet) {
            http_response_code(404);
            exit('Wallet not found.');
        }
        $ledger = $this->pdo->prepare(
            'SELECT t.id, t.type, t.amount, t.balance_after, t.reference, t.reason,
                    t.created_at, a.email AS actor
               FROM wallet_transactions t
               JOIN wallets w ON w.id = t.wallet_id
               LEFT JOIN users a ON a.id = t.actor_id
              WHERE w.user_id = ?
              ORDER BY t.id DESC LIMIT 500'
        );
        $ledger->execute([(int) $userId]);

        View::render('admin/wallets/ledger', [
            'wallet' => $wallet,
            'ledger' => $ledger->fetchAll(),
            'csrf'   => Session::csrfToken(),
            'flash'  => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function walletAdjust(string $userId): void
    {
        $actor = $this->guard('manage_wallets');
        $this->requireCsrf();
        $type = (string) ($_POST['type'] ?? '');
        $amount = (float) ($_POST['amount'] ?? 0);
        $reason = (string) ($_POST['reason'] ?? '');
        $reference = 'ADMIN-' . bin2hex(random_bytes(8));
        try {
            $this->wallet->adjust((int) $userId, $type, $amount, $reason, $reference, $actor);
            $this->audit->log($actor, 'wallet.' . $type, 'user', (int) $userId, "amount={$amount}; reason={$reason}");
            $this->flash('success', 'Wallet adjusted and recorded in the ledger.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        View::redirect('/admin/wallets/' . (int) $userId);
    }

    public function auditLog(): void
    {
        $this->guard('manage_staff');
        $rows = $this->pdo->query(
            'SELECT l.action, l.entity, l.entity_id, l.details, l.ip_address, l.created_at, u.email AS actor
               FROM audit_logs l LEFT JOIN users u ON u.id = l.actor_id
              ORDER BY l.id DESC LIMIT 200'
        )->fetchAll();
        View::render('admin/audit', ['rows' => $rows]);
    }
}
