<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\WithdrawalService;
use DomainException;
use RuntimeException;

final class WithdrawalController extends Controller
{
    public function index(): void
    {
        $rows = Database::pdo()->query(
            "SELECT w.*, u.email FROM withdrawal_requests w JOIN users u ON u.id = w.user_id
             WHERE w.status IN ('pending','under_review','approved','processing')
             ORDER BY w.id LIMIT 200"
        )->fetchAll();
        $this->render('admin/withdrawals', ['rows' => $rows]);
    }

    public function approve(): void
    {
        $this->run(fn () => WithdrawalService::approve(Auth::id(), Auth::user()['role'], (int) ($_POST['id'] ?? 0)), 'Withdrawal approved.');
    }

    public function reject(): void
    {
        $this->run(fn () => WithdrawalService::reject(Auth::id(), (int) ($_POST['id'] ?? 0), $this->input('reason', 500)), 'Withdrawal rejected and funds released.');
    }

    public function initiate(): void
    {
        $this->run(fn () => WithdrawalService::initiate(Auth::id(), (int) ($_POST['id'] ?? 0)), 'Payout sent to provider.');
    }

    private function run(callable $action, string $ok): void
    {
        try {
            $action();
            flash('success', $ok);
        } catch (DomainException | RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/withdrawals');
    }
}
