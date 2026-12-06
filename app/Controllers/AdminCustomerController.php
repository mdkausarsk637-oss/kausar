<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\Rbac;
use App\Services\WalletService;
use PDO;
use RuntimeException;

final class AdminCustomerController
{
    use AdminGuard;

    private const STATUSES = ['active', 'disabled', 'unverified'];

    public function __construct(
        private PDO $pdo,
        private Rbac $rbac,
        private AuditLog $audit,
        private WalletService $wallet
    ) {
    }

    public function index(): void
    {
        $this->guard('manage_customers');
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;

        $where = ['1=1'];
        $args = [];
        if ($q !== '') {
            $where[] = '(u.email LIKE ? OR p.full_name LIKE ? OR p.phone LIKE ?)';
            array_push($args, "%$q%", "%$q%", "%$q%");
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'u.status = ?';
            $args[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $count = $this->pdo->prepare(
            "SELECT COUNT(*) FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE $whereSql"
        );
        $count->execute($args);
        $total = (int) $count->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.email, u.status, u.last_login_at, u.created_at,
                    p.full_name, p.phone, p.country, COALESCE(w.balance, 0) AS balance
               FROM users u
               LEFT JOIN user_profiles p ON p.user_id = u.id
               LEFT JOIN wallets w ON w.user_id = u.id
              WHERE $whereSql
              ORDER BY u.created_at DESC
              LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
        );
        $stmt->execute($args);

        View::render('admin/customers/index', [
            'rows'     => $stmt->fetchAll(),
            'q'        => $q,
            'status'   => $status,
            'page'     => $page,
            'pages'    => max(1, (int) ceil($total / $perPage)),
            'total'    => $total,
            'statuses' => self::STATUSES,
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        $this->guard('manage_customers');
        $this->renderForm(['full_name' => '', 'email' => '', 'phone' => '', 'country' => '', 'status' => 'active'], [], null);
    }

    public function store(): void
    {
        $actor = $this->guard('manage_customers');
        $this->requireCsrf();
        [$v, $errors] = $this->validate(false);

        $password = (string) ($_POST['password'] ?? '');
        if (strlen($password) < 10) {
            $errors[] = 'Temporary password must be at least 10 characters.';
        }
        if ($errors !== []) {
            $this->renderForm($v, $errors, null);
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO users (email, password_hash, status) VALUES (?, ?, ?)'
            )->execute([$v['email'], password_hash($password, PASSWORD_DEFAULT), $v['status']]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare(
                'INSERT INTO user_profiles (user_id, full_name, phone, country) VALUES (?, ?, ?, ?)'
            )->execute([$id, $v['full_name'], $v['phone'] ?: null, $v['country']]);
            $this->pdo->prepare('INSERT INTO wallets (user_id) VALUES (?)')->execute([$id]);
            $this->pdo->commit();
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            error_log('customer store: ' . $e->getMessage());
            $this->renderForm($v, ['That email is already registered.'], null);
            return;
        }

        $this->audit->log($actor, 'customer.created', 'user', $id, $v['email']);
        Session::flash('success', 'Customer created. Share the temporary password securely.');
        View::redirect('/admin/customers/' . $id);
    }

    public function show(string $id): void
    {
        $this->guard('manage_customers');
        $customer = $this->find((int) $id);

        $orders = $this->pdo->prepare(
            'SELECT o.id, o.order_number, o.total, o.status, o.created_at, p.name AS product_name
               FROM orders o JOIN products p ON p.id = o.product_id
              WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT 20'
        );
        $orders->execute([(int) $id]);

        $ledger = $this->pdo->prepare(
            'SELECT t.type, t.amount, t.balance_after, t.reference, t.reason, t.created_at
               FROM wallet_transactions t JOIN wallets w ON w.id = t.wallet_id
              WHERE w.user_id = ? ORDER BY t.id DESC LIMIT 20'
        );
        $ledger->execute([(int) $id]);

        $logins = $this->pdo->prepare(
            'SELECT ip_address, success, created_at FROM login_attempts
              WHERE email = ? ORDER BY id DESC LIMIT 20'
        );
        $logins->execute([$customer['email']]);

        View::render('admin/customers/show', [
            'c'       => $customer,
            'orders'  => $orders->fetchAll(),
            'ledger'  => $ledger->fetchAll(),
            'logins'  => $logins->fetchAll(),
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function edit(string $id): void
    {
        $this->guard('manage_customers');
        $c = $this->find((int) $id);
        $this->renderForm($c, [], (int) $id);
    }

    public function update(string $id): void
    {
        $actor = $this->guard('manage_customers');
        $this->requireCsrf();
        $customerId = (int) $id;
        $this->find($customerId);
        [$v, $errors] = $this->validate(true);
        if ($errors !== []) {
            $this->renderForm($v, $errors, $customerId);
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE users SET email = ?, status = ? WHERE id = ?')
                ->execute([$v['email'], $v['status'], $customerId]);
            $this->pdo->prepare(
                'INSERT INTO user_profiles (user_id, full_name, phone, country) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), country = VALUES(country)'
            )->execute([$customerId, $v['full_name'], $v['phone'] ?: null, $v['country']]);
            $this->pdo->commit();
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            error_log('customer update: ' . $e->getMessage());
            $this->renderForm($v, ['That email is already registered to another account.'], $customerId);
            return;
        }

        $this->audit->log($actor, 'customer.updated', 'user', $customerId, $v['email'] . ' status=' . $v['status']);
        Session::flash('success', 'Customer saved.');
        View::redirect('/admin/customers/' . $customerId);
    }

    /** Disabling takes effect on the customer's next request: the auth guard in public/index.php checks status. */
    public function setStatus(string $id): void
    {
        $actor = $this->guard('manage_customers');
        $this->requireCsrf();
        $customerId = (int) $id;
        if ($customerId === $actor) {
            Session::flash('error', 'You cannot change the status of your own account.');
            View::redirect('/admin/customers/' . $customerId);
        }
        $c = $this->find($customerId);
        $new = $c['status'] === 'active' ? 'disabled' : 'active';
        $this->pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$new, $customerId]);
        $this->audit->log($actor, 'customer.status', 'user', $customerId, "{$c['status']} -> $new");
        Session::flash('success', $new === 'active' ? 'Account enabled.' : 'Account disabled.');
        View::redirect('/admin/customers/' . $customerId);
    }

    /** Sends a password reset in place of ever showing an existing password. */
    public function resetPassword(string $id): void
    {
        $actor = $this->guard('manage_customers');
        $this->requireCsrf();
        $customerId = (int) $id;
        $this->find($customerId);

        $newPassword = bin2hex(random_bytes(8));
        $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $customerId]);
        $this->audit->log($actor, 'customer.password_reset', 'user', $customerId, 'admin-initiated');
        Session::flash('success', 'Temporary password set: ' . $newPassword . ' (shown once; share it securely).');
        View::redirect('/admin/customers/' . $customerId);
    }

    public function addNote(string $id): void
    {
        $actor = $this->guard('manage_customers');
        $this->requireCsrf();
        $customerId = (int) $id;
        $this->find($customerId);
        $note = trim((string) ($_POST['note'] ?? ''));
        if ($note === '' || mb_strlen($note) > 1000) {
            Session::flash('error', 'Notes must be 1 to 1000 characters.');
            View::redirect('/admin/customers/' . $customerId);
        }
        $this->audit->log($actor, 'customer.note', 'user', $customerId, mb_substr($note, 0, 480));
        Session::flash('success', 'Note recorded in the activity log.');
        View::redirect('/admin/customers/' . $customerId);
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        $s = $this->pdo->prepare(
            'SELECT u.id, u.email, u.status, u.last_login_at, u.created_at,
                    p.full_name, p.phone, p.country, COALESCE(w.balance, 0) AS balance
               FROM users u
               LEFT JOIN user_profiles p ON p.user_id = u.id
               LEFT JOIN wallets w ON w.user_id = u.id
              WHERE u.id = ?'
        );
        $s->execute([$id]);
        $row = $s->fetch();
        if (!$row) {
            http_response_code(404);
            exit('Customer not found.');
        }
        return $row;
    }

    /** @return array{0: array<string, mixed>, 1: list<string>} */
    private function validate(bool $editing): array
    {
        $in = static fn(string $k): string => trim((string) ($_POST[$k] ?? ''));
        $v = [
            'full_name' => $in('full_name'),
            'email'     => strtolower($in('email')),
            'phone'     => $in('phone'),
            'country'   => $in('country'),
            'status'    => $in('status'),
        ];
        $errors = [];
        if (mb_strlen($v['full_name']) < 2 || mb_strlen($v['full_name']) > 120) {
            $errors[] = 'Full name must be 2 to 120 characters.';
        }
        if (filter_var($v['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($v['email']) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($v['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{6,20}$/', $v['phone'])) {
            $errors[] = 'Phone number contains invalid characters.';
        }
        if ($v['country'] === '' || mb_strlen($v['country']) > 80) {
            $errors[] = 'Country is required (80 characters or fewer).';
        }
        if (!in_array($v['status'], self::STATUSES, true)) {
            $errors[] = 'Choose a valid account status.';
        }
        return [$v, $errors];
    }

    /** @param array<string, mixed> $values */
    private function renderForm(array $values, array $errors, ?int $id): void
    {
        View::render('admin/customers/form', [
            'c'        => $values,
            'id'       => $id,
            'errors'   => $errors,
            'statuses' => self::STATUSES,
            'csrf'     => Session::csrfToken(),
            'flash'    => Session::flash('success') ?? Session::flash('error'),
        ]);
    }
}
