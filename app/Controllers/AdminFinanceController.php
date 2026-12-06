<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\DepositService;
use App\Services\Rbac;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class AdminFinanceController
{
    use AdminGuard;

    private const RESELLER_ACTIONS = [
        'approve'    => ['approved', ['pending', 'rejected']],
        'reject'     => ['rejected', ['pending']],
        'suspend'    => ['suspended', ['approved']],
        'reactivate' => ['approved', ['suspended']],
    ];

    public function __construct(
        private PDO $pdo,
        private Rbac $rbac,
        private DepositService $deposits,
        private AuditLog $audit
    ) {
    }

    public function deposits(): void
    {
        $this->guard('manage_payments');
        $status = (string) ($_GET['status'] ?? 'pending');
        $where = in_array($status, ['pending', 'approved', 'rejected'], true) ? 'd.status = ?' : '1=1';
        $args = $where === '1=1' ? [] : [$status];
        $s = $this->pdo->prepare(
            "SELECT d.*, u.email FROM deposits d JOIN users u ON u.id = d.user_id
              WHERE $where ORDER BY d.created_at DESC, d.id DESC LIMIT 100"
        );
        $s->execute($args);
        View::render('admin/deposits/index', [
            'rows'   => $s->fetchAll(),
            'status' => $status,
            'csrf'   => Session::csrfToken(),
            'flash'  => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function approveDeposit(string $id): void
    {
        $actor = $this->guard('manage_payments');
        $this->requireCsrf();
        try {
            $this->deposits->approve((int) $id, $actor);
            Session::flash('success', 'Deposit approved and credited to the wallet.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/admin/deposits');
    }

    public function rejectDeposit(string $id): void
    {
        $actor = $this->guard('manage_payments');
        $this->requireCsrf();
        try {
            $this->deposits->reject((int) $id, $actor, (string) ($_POST['reason'] ?? ''));
            Session::flash('success', 'Deposit rejected.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        View::redirect('/admin/deposits');
    }

    public function resellers(): void
    {
        $this->guard('manage_resellers');
        $rows = $this->pdo->query(
            "SELECT r.user_id, r.business_name, r.status, r.applied_at, r.decided_at, u.email
               FROM reseller_profiles r JOIN users u ON u.id = r.user_id
              ORDER BY FIELD(r.status, 'pending', 'approved', 'suspended', 'rejected'), r.applied_at DESC"
        )->fetchAll();
        View::render('admin/resellers/index', [
            'rows'  => $rows,
            'csrf'  => Session::csrfToken(),
            'flash' => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function resellerAction(string $userId): void
    {
        $actor = $this->guard('manage_resellers');
        $this->requireCsrf();
        $action = (string) ($_POST['action'] ?? '');
        $target = (int) $userId;
        if (!isset(self::RESELLER_ACTIONS[$action])) {
            Session::flash('error', 'Unknown action.');
            View::redirect('/admin/resellers');
        }
        if ($target === $actor) {
            Session::flash('error', 'You cannot change your own reseller status.');
            View::redirect('/admin/resellers');
        }
        [$newStatus, $allowedFrom] = self::RESELLER_ACTIONS[$action];

        $s = $this->pdo->prepare('SELECT status FROM reseller_profiles WHERE user_id = ? FOR UPDATE');
        $s->execute([$target]);
        $current = $s->fetchColumn();
        if ($current === false || !in_array($current, $allowedFrom, true)) {
            Session::flash('error', 'That action is not allowed from the current status.');
            View::redirect('/admin/resellers');
        }
        $this->pdo->prepare(
            'UPDATE reseller_profiles SET status = ?, decided_at = NOW(), decided_by = ? WHERE user_id = ?'
        )->execute([$newStatus, $actor, $target]);
        $this->audit->log($actor, "reseller.$action", 'user', $target, "$current -> $newStatus");
        Session::flash('success', 'Reseller status set to ' . $newStatus . '.');
        View::redirect('/admin/resellers');
    }
}
